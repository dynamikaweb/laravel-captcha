<?php

namespace DynamikaSolucoesWeb\LaravelCaptcha;

use DynamikaSolucoesWeb\LaravelCaptcha\Contracts\Driver;
use DynamikaSolucoesWeb\LaravelCaptcha\Drivers\HCaptcha;
use DynamikaSolucoesWeb\LaravelCaptcha\Drivers\RecaptchaV2;
use DynamikaSolucoesWeb\LaravelCaptcha\Drivers\RecaptchaV3;
use DynamikaSolucoesWeb\LaravelCaptcha\Drivers\Turnstile;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

/**
 * Todos os serviços funcionam igual: um script desenha o widget (chave pública), o widget põe um token num campo oculto
 * e o servidor confirma esse token com o serviço (chave secreta). Muda só o script, o nome do campo e o endereço de verificação.
 */
class CaptchaManager
{
    /** @var array<string, string> nome => classe que implementa Driver */
    protected array $drivers = [
        'turnstile' => Turnstile::class,
        'hcaptcha' => HCaptcha::class,
        'recaptcha' => RecaptchaV2::class,
        'recaptcha_v3' => RecaptchaV3::class,
    ];

    /** @var array<string, Driver> */
    protected array $resolved = [];

    public function __construct(protected Application $app)
    {
        $this->drivers = array_merge($this->drivers, (array) $this->config('drivers', []));
    }

    /** Registra (ou substitui) um serviço em tempo de execução. */
    public function extend(string $name, string|Driver $driver): static
    {
        unset($this->resolved[$name]);

        if ($driver instanceof Driver) {
            $this->resolved[$name] = $driver;
            $this->drivers[$name] = $driver::class;
        } else {
            $this->drivers[$name] = $driver;
        }

        return $this;
    }

    /** @return array<string, string> nome => rótulo, por exemplo para um select de configurações */
    public function options(bool $withDisabled = true): array
    {
        $options = [];
        foreach (array_keys($this->drivers) as $name) {
            $key = "captcha::captcha.labels.{$name}";
            $options[$name] = trans()->has($key) ? __($key) : $this->driver($name)->label();
        }

        return $withDisabled ? ['' => __('captcha::captcha.labels.disabled')] + $options : $options;
    }

    public function has(?string $name): bool
    {
        return $name !== null && isset($this->drivers[$name]);
    }

    public function driver(?string $name = null): Driver
    {
        $name ??= $this->provider() ?? throw new InvalidArgumentException('Captcha is disabled: no provider configured.');

        if (! $this->has($name)) {
            throw new InvalidArgumentException("Captcha driver [{$name}] is not defined.");
        }

        return $this->resolved[$name] ??= $this->app->make($this->drivers[$name]);
    }

    public function provider(): ?string
    {
        $name = $this->config('provider');

        return $this->has($name) && $this->config('site_key') && $this->config('secret_key') ? $name : null;
    }

    public function enabled(): bool
    {
        return $this->provider() !== null;
    }

    public function invisible(?string $provider = null): bool
    {
        $provider ??= $this->provider();

        return $provider !== null && $this->driver($provider)->invisible();
    }

    public function language(): string
    {
        return $this->config('language') ?: str_replace('_', '-', $this->app->getLocale());
    }

    public function minScore(): float
    {
        return (float) $this->config('min_score', 0.5);
    }

    public function errorField(): string
    {
        return $this->config('error_field', 'captcha');
    }

    public function tokenField(): string
    {
        return $this->config('token_field', 'captcha_token');
    }

    public function scripts(): HtmlString
    {
        return new HtmlString($this->enabled() ? $this->driver()->scripts($this->siteKey(), $this->language()) : '');
    }

    public function widget(): HtmlString
    {
        return new HtmlString($this->enabled() ? $this->driver()->widget($this->siteKey(), $this->language()) : '');
    }

    public function verify(?string $token, ?string $ip = null, ?string $provider = null, ?string $secret = null): VerificationResult
    {
        $driver = $this->driver($provider);
        $secret ??= $this->config('secret_key');

        try {
            $response = Http::asForm()
                ->timeout((int) $this->config('timeout', 5))
                ->post($driver->verifyUrl(), array_filter(['secret' => $secret, 'response' => (string) $token, 'remoteip' => $ip]));

            $body = $response->json();
            if ($response->serverError() || ! is_array($body)) {
                throw new \RuntimeException("HTTP {$response->status()}");
            }
        } catch (\Throwable $e) {
            Log::warning('Captcha (' . ($provider ?? $this->provider()) . ") unavailable: {$e->getMessage()}");

            return VerificationResult::unavailable();
        }

        $success = ($body['success'] ?? false) === true;
        $score = $driver->invisible() && isset($body['score']) ? (float) $body['score'] : null;

        return new VerificationResult(
            success: $success,
            errorCodes: (array) ($body['error-codes'] ?? []),
            hostname: $body['hostname'] ?? null,
            score: $score,
            lowScore: $success && $driver->invisible() && ($score ?? 0.0) < $this->minScore(),
        );
    }

    public function errorFor(Request $request): ?string
    {
        if (! $this->enabled()) {
            return null;
        }

        $driver = $this->driver();
        $token = $request->input($driver->responseField()) ?: $request->input($this->tokenField());

        if (! is_string($token) || $token === '') {
            return __($driver->invisible() ? 'captcha::captcha.missing_invisible' : 'captcha::captcha.missing');
        }

        $result = $this->verify($token, $request->ip());

        return match (true) {
            $result->passed() => null,
            $result->unavailable => __('captcha::captcha.unavailable'),
            $result->lowScore => __('captcha::captcha.low_score'),
            default => __('captcha::captcha.failed'),
        };
    }

    /** Para controllers: lança ValidationException no grupo de erros indicado quando o captcha falha. */
    public function ensure(Request $request, string $errorBag = 'default'): void
    {
        if ($message = $this->errorFor($request)) {
            throw ValidationException::withMessages([$this->errorField() => $message])->errorBag($errorBag);
        }
    }

    /** Para validators/FormRequests: só consulta o serviço quando o restante do formulário já é válido. */
    public function validate(Request $request, Validator $validator): void
    {
        if ($validator->errors()->isEmpty() && ($message = $this->errorFor($request))) {
            $validator->errors()->add($this->errorField(), $message);
        }
    }

    /** Mensagem para o botão "testar chaves" de uma tela de configurações. */
    public function describe(VerificationResult $result): string
    {
        $score = fn (float $value) => number_format($value, 1, __('captcha::captcha.decimal_separator'), '');

        return match (true) {
            $result->passed() => __('captcha::captcha.test.ok', [
                'host' => $result->hostname ? __('captcha::captcha.test.host', ['host' => $result->hostname]) : '',
                'score' => $result->score !== null ? __('captcha::captcha.test.score', ['score' => $score($result->score)]) : '',
            ]),
            $result->lowScore => __('captcha::captcha.test.low_score', ['score' => $score((float) $result->score), 'min' => $score($this->minScore())]),
            $result->unavailable => __('captcha::captcha.test.unavailable'),
            $result->hasError('invalid-input-secret', 'missing-input-secret', 'invalid-secret') => __('captcha::captcha.test.invalid_secret'),
            $result->hasError('sitekey-secret-mismatch') => __('captcha::captcha.test.mismatch'),
            $result->hasError('timeout-or-duplicate', 'invalid-or-already-seen-response') => __('captcha::captcha.test.expired'),
            default => __('captcha::captcha.test.rejected', ['codes' => implode(', ', $result->errorCodes) ?: '-']),
        };
    }

    /** Dados para o navegador usados pelo <x-captcha::tester />. */
    public function testerConfig(): array
    {
        $language = $this->language();
        $config = [];
        foreach (array_keys($this->drivers) as $name) {
            $config[$name] = $this->driver($name)->client($language);
        }

        return $config;
    }

    /**
     * Configuração pública para frontends em JavaScript (componente Vue, Inertia, SPA). Não contém a chave secreta.
     * Com o captcha desativado devolve só ['enabled' => false], e o componente não desenha nada.
     *
     * @return array{enabled: bool, provider?: string, siteKey?: string, language?: string, invisible?: bool, script?: string, global?: string, field?: string, action?: string}
     */
    public function clientConfig(): array
    {
        if (! $this->enabled()) {
            return ['enabled' => false];
        }

        $client = $this->driver()->client($this->language());

        return [
            'enabled' => true,
            'provider' => $this->provider(),
            'siteKey' => $this->siteKey(),
            'language' => strtolower($this->language()),
            'invisible' => (bool) $client['invisible'],
            'script' => $client['script'],
            'global' => $client['global'],
            'field' => $this->tokenField(),
            'action' => RecaptchaV3::ACTION,
        ];
    }

    // Login: captchas visíveis só depois de algumas tentativas erradas do mesmo IP; os invisíveis valem sempre.
    public function requiredForLogin(Request $request): bool
    {
        return $this->enabled() && ($this->invisible() || RateLimiter::attempts($this->loginKey($request)) >= (int) $this->config('login.max_attempts', 3));
    }

    public function recordFailedLogin(Request $request): void
    {
        RateLimiter::hit($this->loginKey($request), (int) $this->config('login.decay_seconds', 3600));
    }

    public function clearFailedLogins(Request $request): void
    {
        RateLimiter::clear($this->loginKey($request));
    }

    protected function loginKey(Request $request): string
    {
        return 'captcha-login|' . $request->ip();
    }

    protected function config(string $key, mixed $default = null): mixed
    {
        return $this->app->make('config')->get("captcha.{$key}", $default);
    }

    protected function siteKey(): string
    {
        return (string) $this->config('site_key');
    }
}

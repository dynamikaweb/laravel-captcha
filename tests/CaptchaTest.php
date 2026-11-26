<?php

namespace DynamikaSolucoesWeb\LaravelCaptcha\Tests;

use DynamikaSolucoesWeb\LaravelCaptcha\Concerns\ValidatesCaptcha;
use DynamikaSolucoesWeb\LaravelCaptcha\Contracts\Driver;
use DynamikaSolucoesWeb\LaravelCaptcha\Drivers\Turnstile;
use DynamikaSolucoesWeb\LaravelCaptcha\Facades\Captcha;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class CaptchaTest extends TestCase
{
    public static function providers(): array
    {
        return [
            'turnstile' => ['turnstile', 'cf-turnstile-response', 'challenges.cloudflare.com/*', 'class="cf-turnstile"'],
            'hcaptcha' => ['hcaptcha', 'h-captcha-response', 'api.hcaptcha.com/*', 'class="h-captcha"'],
            'recaptcha' => ['recaptcha', 'g-recaptcha-response', 'www.google.com/recaptcha/*', 'class="g-recaptcha"'],
        ];
    }

    #[Test]
    public function it_is_disabled_without_provider_or_keys(): void
    {
        $this->useProvider(null);
        $this->assertFalse(Captcha::enabled());
        $this->assertSame('', (string) Captcha::scripts());
        $this->assertNull(Captcha::errorFor(Request::create('/', 'POST')));

        $this->useProvider('turnstile', siteKey: '');
        $this->assertFalse(Captcha::enabled());

        $this->useProvider('unknown');
        $this->assertFalse(Captcha::enabled());
    }

    #[Test]
    #[DataProvider('providers')]
    public function it_renders_and_verifies_each_provider(string $provider, string $field, string $endpoint, string $markup): void
    {
        $this->useProvider($provider);
        Http::fake([$endpoint => Http::response(['success' => true, 'hostname' => 'example.com'])]);

        $this->assertStringContainsString($markup, (string) Captcha::widget());
        $this->assertStringContainsString('<script', (string) Captcha::scripts());
        $this->assertSame($field, Captcha::driver()->responseField());

        $this->assertNull(Captcha::errorFor(Request::create('/', 'POST', [$field => 'token'])));
        Http::assertSent(fn ($request) => $request['secret'] === 'secret' && $request['response'] === 'token');
    }

    #[Test]
    public function it_reports_missing_rejected_and_unavailable(): void
    {
        $this->app->setLocale('pt_BR');
        $this->useProvider('turnstile');

        $this->assertStringContainsString('não sou um robô', Captcha::errorFor(Request::create('/', 'POST')));

        $response = Http::response(['success' => false, 'error-codes' => ['invalid-input-response']]);
        Http::fake(['*' => function () use (&$response) { return $response; }]);
        $this->assertStringContainsString('falhou ou expirou', Captcha::errorFor(Request::create('/', 'POST', ['cf-turnstile-response' => 'x'])));

        $response = Http::response('oops', 503);
        $this->assertStringContainsString('Tente novamente em instantes', Captcha::errorFor(Request::create('/', 'POST', ['cf-turnstile-response' => 'x'])));
    }

    #[Test]
    public function a_wrong_secret_with_http_400_is_not_unavailable(): void
    {
        $this->useProvider('turnstile');
        Http::fake(['*' => Http::response(['success' => false, 'error-codes' => ['invalid-input-secret']], 400)]);

        $result = Captcha::verify('x');
        $this->assertFalse($result->unavailable);
        $this->assertTrue($result->hasError('invalid-input-secret'));
        $this->assertSame(__('captcha::captcha.test.invalid_secret'), Captcha::describe($result));
    }

    #[Test]
    public function recaptcha_v3_is_invisible_and_checks_the_score(): void
    {
        $this->useProvider('recaptcha_v3', siteKey: 'v3-key');
        $score = 0.9;
        Http::fake(['*' => function () use (&$score) { return Http::response(['success' => true, 'score' => $score]); }]);

        $this->assertTrue(Captcha::invisible());
        $this->assertStringContainsString('data-captcha-v3', (string) Captcha::widget());
        $this->assertStringContainsString('render=v3-key', (string) Captcha::scripts());

        $request = Request::create('/', 'POST', ['g-recaptcha-response' => 't']);
        $this->assertNull(Captcha::errorFor($request));

        $score = 0.3;
        $this->assertSame(__('captcha::captcha.low_score'), Captcha::errorFor($request));

        config(['captcha.min_score' => 0.2]);
        $this->assertNull(Captcha::errorFor($request));
    }

    #[Test]
    public function score_is_ignored_for_visible_providers(): void
    {
        $this->useProvider('recaptcha');
        Http::fake(['*' => Http::response(['success' => true, 'score' => 0.1])]);

        $result = Captcha::verify('t');
        $this->assertTrue($result->passed());
        $this->assertNull($result->score);
    }

    #[Test]
    public function ensure_throws_in_the_given_error_bag(): void
    {
        $this->useProvider('turnstile');

        try {
            Captcha::ensure(Request::create('/', 'POST'), 'login');
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertSame('login', $e->errorBag);
            $this->assertArrayHasKey('captcha', $e->errors());
        }
    }

    #[Test]
    public function form_requests_validate_only_after_other_rules_and_keep_token_out_of_validated(): void
    {
        $this->useProvider('turnstile');
        Http::fake(['*' => Http::response(['success' => true])]);
        Route::post('/form', fn (CaptchaFormRequest $request) => $request->validated())->middleware('web');

        $this->postJson('/form', ['name' => ''])->assertJsonValidationErrors('name')->assertJsonMissingValidationErrors('captcha');
        Http::assertNothingSent();

        $this->postJson('/form', ['name' => 'Ana'])->assertJsonValidationErrors('captcha');

        $this->postJson('/form', ['name' => 'Ana', 'cf-turnstile-response' => 'token'])->assertOk()->assertExactJson(['name' => 'Ana']);
    }

    #[Test]
    public function login_requires_visible_captcha_after_failed_attempts(): void
    {
        $this->useProvider('turnstile');
        $request = Request::create('/', 'POST', server: ['REMOTE_ADDR' => '10.0.0.1']);

        foreach (range(1, 3) as $attempt) {
            $this->assertFalse(Captcha::requiredForLogin($request));
            Captcha::recordFailedLogin($request);
        }
        $this->assertTrue(Captcha::requiredForLogin($request));

        Captcha::clearFailedLogins($request);
        $this->assertFalse(Captcha::requiredForLogin($request));

        $this->useProvider('recaptcha_v3');
        $this->assertTrue(Captcha::requiredForLogin($request));
    }

    #[Test]
    public function blade_component_and_directive_render(): void
    {
        $this->useProvider('turnstile');

        $this->assertStringContainsString('cf-turnstile', Blade::render('<x-captcha::widget />'));
        $this->assertStringContainsString('turnstile/v0/api.js', Blade::render('@captchaScripts'));

        $html = Blade::render('<x-captcha::tester endpoint="/test" />');
        $this->assertStringContainsString('data-captcha-test', $html);
        $this->assertStringContainsString('"recaptcha_v3"', $html);

        $this->useProvider(null);
        $this->assertSame('', trim(Blade::render('<x-captcha::widget />')));
    }

    #[Test]
    public function options_are_translated_and_drivers_can_be_extended(): void
    {
        $this->app->setLocale('pt_BR');
        $this->assertSame(['', 'turnstile', 'hcaptcha', 'recaptcha', 'recaptcha_v3'], array_keys(Captcha::options()));
        $this->assertSame('Desativado', Captcha::options()['']);
        $this->assertSame('Google reCAPTCHA v3 (invisível)', Captcha::options()['recaptcha_v3']);

        Captcha::extend('custom', new class extends Turnstile {
            public function label(): string
            {
                return 'Custom';
            }
        });
        $this->assertInstanceOf(Driver::class, Captcha::driver('custom'));
        $this->assertSame('Custom', Captcha::options(false)['custom']);
    }

    #[Test]
    public function client_config_exposes_only_public_data_for_javascript_frontends(): void
    {
        $this->useProvider(null);
        $this->assertSame(['enabled' => false], Captcha::clientConfig());

        $this->app->setLocale('pt_BR');
        $this->useProvider('turnstile');
        $config = Captcha::clientConfig();
        $this->assertTrue($config['enabled']);
        $this->assertSame('turnstile', $config['provider']);
        $this->assertSame('site-key', $config['siteKey']);
        $this->assertSame('pt-br', $config['language']);
        $this->assertFalse($config['invisible']);
        $this->assertSame('turnstile', $config['global']);
        $this->assertStringContainsString('render=explicit', $config['script']);
        $this->assertSame('captcha_token', $config['field']);
        $this->assertStringNotContainsString('secret', json_encode($config));

        $this->useProvider('recaptcha_v3');
        $config = Captcha::clientConfig();
        $this->assertTrue($config['invisible']);
        $this->assertSame('grecaptcha', $config['global']);
        $this->assertStringContainsString('render={siteKey}', $config['script']);
    }

    #[Test]
    public function the_generic_token_field_is_accepted_for_every_provider(): void
    {
        Http::fake(fn ($request) => Http::response(['success' => $request['response'] === 'token']));

        foreach (['turnstile', 'hcaptcha', 'recaptcha'] as $provider) {
            $this->useProvider($provider);
            $this->assertNull(Captcha::errorFor(Request::create('/', 'POST', ['captcha_token' => 'token'])), $provider);
            $this->assertNotNull(Captcha::errorFor(Request::create('/', 'POST', ['captcha_token' => ''])), $provider);
        }

        // JSON (axios/fetch) também funciona, e o campo nativo do serviço tem prioridade.
        $this->useProvider('turnstile');
        $json = Request::create('/', 'POST', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode(['captcha_token' => 'token']));
        $this->assertNull(Captcha::errorFor($json));
        $this->assertNotNull(Captcha::errorFor(Request::create('/', 'POST', ['cf-turnstile-response' => 'other', 'captcha_token' => 'token'])));

        $this->assertContains(realpath(__DIR__ . '/../resources/js'), array_map('realpath', array_keys(\Illuminate\Support\ServiceProvider::pathsToPublish(\DynamikaSolucoesWeb\LaravelCaptcha\CaptchaServiceProvider::class, 'captcha-js'))));

        config(['captcha.token_field' => 'recaptcha']);
        $this->assertNull(Captcha::errorFor(Request::create('/', 'POST', ['recaptcha' => 'token'])));
    }

    #[Test]
    public function form_requests_return_json_422_under_the_captcha_key(): void
    {
        $this->useProvider('turnstile');
        $success = false;
        Http::fake(function () use (&$success) {
            return Http::response(['success' => $success]);
        });
        Route::post('/vue', fn (CaptchaFormRequest $request) => $request->validated());

        $this->postJson('/vue', ['name' => 'Ana', 'captcha_token' => 'bad'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['captcha']);

        $success = true;
        $this->postJson('/vue', ['name' => 'Ana', 'captcha_token' => 'ok'])
            ->assertOk()
            ->assertExactJson(['name' => 'Ana']);
    }
}

class CaptchaFormRequest extends FormRequest
{
    use ValidatesCaptcha;

    public function rules(): array
    {
        return ['name' => 'required'];
    }
}

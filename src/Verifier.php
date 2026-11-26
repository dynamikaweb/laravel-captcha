<?php

namespace DynamikaSolucoesWeb\LaravelCaptcha;

use DynamikaSolucoesWeb\LaravelCaptcha\Contracts\Driver;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/** Confirma o token com o serviço (chave secreta) e transforma a resposta num VerificationResult. */
class Verifier
{
    public function __construct(
        protected int $timeout = 5,
        protected float $minScore = 0.5,
    ) {}

    public function verify(Driver $driver, string $providerName, ?string $token, ?string $ip, ?string $secret): VerificationResult
    {
        try {
            $body = $this->request($driver, $token, $ip, $secret);
        } catch (ConnectionException|RequestException|RuntimeException $e) {
            Log::warning("Captcha ({$providerName}) unavailable: {$e->getMessage()}");

            return VerificationResult::unavailable();
        }

        return $this->result($driver, $body);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ConnectionException|RequestException|RuntimeException
     */
    protected function request(Driver $driver, ?string $token, ?string $ip, ?string $secret): array
    {
        $response = Http::asForm()
            ->timeout($this->timeout)
            ->post($driver->verifyUrl(), array_filter(['secret' => $secret, 'response' => (string) $token, 'remoteip' => $ip]));

        $body = $response->json();
        if ($response->serverError() || ! is_array($body)) {
            throw new RuntimeException("HTTP {$response->status()}");
        }

        return $body;
    }

    /** @param  array<string, mixed>  $body */
    protected function result(Driver $driver, array $body): VerificationResult
    {
        $success = ($body['success'] ?? false) === true;
        $score = $driver->invisible() && isset($body['score']) ? (float) $body['score'] : null;
        $hostname = $body['hostname'] ?? null;

        return new VerificationResult(
            success: $success,
            errorCodes: array_map('strval', (array) ($body['error-codes'] ?? [])),
            hostname: is_string($hostname) ? $hostname : null,
            score: $score,
            lowScore: $success && $driver->invisible() && ($score ?? 0.0) < $this->minScore,
        );
    }
}

<?php

namespace DynamikaSolucoesWeb\LaravelCaptcha;

/** Mensagem do botão "testar chaves" de uma tela de configurações. */
class ResultDescriber
{
    public function __construct(protected float $minScore = 0.5) {}

    public function describe(VerificationResult $result): string
    {
        return match (true) {
            $result->passed() => $this->success($result),
            $result->lowScore => __('captcha::captcha.test.low_score', ['score' => $this->score((float) $result->score), 'min' => $this->score($this->minScore)]),
            $result->unavailable => __('captcha::captcha.test.unavailable'),
            default => $this->rejection($result),
        };
    }

    protected function success(VerificationResult $result): string
    {
        return __('captcha::captcha.test.ok', [
            'host' => $result->hostname ? __('captcha::captcha.test.host', ['host' => $result->hostname]) : '',
            'score' => $result->score !== null ? __('captcha::captcha.test.score', ['score' => $this->score($result->score)]) : '',
        ]);
    }

    protected function rejection(VerificationResult $result): string
    {
        return match (true) {
            $result->hasError('invalid-input-secret', 'missing-input-secret', 'invalid-secret') => __('captcha::captcha.test.invalid_secret'),
            $result->hasError('sitekey-secret-mismatch') => __('captcha::captcha.test.mismatch'),
            $result->hasError('timeout-or-duplicate', 'invalid-or-already-seen-response') => __('captcha::captcha.test.expired'),
            default => __('captcha::captcha.test.rejected', ['codes' => implode(', ', $result->errorCodes) ?: '-']),
        };
    }

    protected function score(float $value): string
    {
        return number_format($value, 1, __('captcha::captcha.decimal_separator'), '');
    }
}

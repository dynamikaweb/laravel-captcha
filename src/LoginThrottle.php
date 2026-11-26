<?php

namespace DynamikaSolucoesWeb\LaravelCaptcha;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/** Conta logins errados por IP, para só exigir captchas visíveis depois de algumas tentativas. */
class LoginThrottle
{
    public function __construct(
        protected int $maxAttempts = 3,
        protected int $decaySeconds = 3600,
    ) {}

    public function exceeded(Request $request): bool
    {
        return RateLimiter::attempts($this->key($request)) >= $this->maxAttempts;
    }

    public function hit(Request $request): void
    {
        RateLimiter::hit($this->key($request), $this->decaySeconds);
    }

    public function clear(Request $request): void
    {
        RateLimiter::clear($this->key($request));
    }

    protected function key(Request $request): string
    {
        return 'captcha-login|' . $request->ip();
    }
}

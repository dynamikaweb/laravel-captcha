<?php

namespace DynamikaSolucoesWeb\LaravelCaptcha\Drivers;

class Turnstile extends Driver
{
    public function label(): string
    {
        return 'Cloudflare Turnstile';
    }

    public function responseField(): string
    {
        return 'cf-turnstile-response';
    }

    public function verifyUrl(): string
    {
        return 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
    }

    public function dashboardUrl(): string
    {
        return 'https://dash.cloudflare.com/?to=/:account/turnstile';
    }

    protected function scriptUrl(string $language): string
    {
        return 'https://challenges.cloudflare.com/turnstile/v0/api.js';
    }

    protected function widgetClass(): string
    {
        return 'cf-turnstile';
    }

    protected function widgetAttributes(string $language): string
    {
        return ' data-language="' . e(strtolower($language)) . '"';
    }

    public function client(string $language): array
    {
        return [
            'script' => 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload={onload}',
            'global' => 'turnstile',
            'invisible' => false,
        ];
    }
}

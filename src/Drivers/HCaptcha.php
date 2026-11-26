<?php

namespace DynamikaSolucoesWeb\LaravelCaptcha\Drivers;

class HCaptcha extends Driver
{
    public function label(): string
    {
        return 'hCaptcha';
    }

    public function responseField(): string
    {
        return 'h-captcha-response';
    }

    public function verifyUrl(): string
    {
        return 'https://api.hcaptcha.com/siteverify';
    }

    public function dashboardUrl(): string
    {
        return 'https://dashboard.hcaptcha.com/sites';
    }

    protected function scriptUrl(string $language): string
    {
        return 'https://js.hcaptcha.com/1/api.js?hl=' . urlencode($language);
    }

    protected function widgetClass(): string
    {
        return 'h-captcha';
    }

    public function client(string $language): array
    {
        return [
            'script' => 'https://js.hcaptcha.com/1/api.js?render=explicit&hl=' . urlencode($language) . '&onload={onload}',
            'global' => 'hcaptcha',
            'invisible' => false,
        ];
    }
}

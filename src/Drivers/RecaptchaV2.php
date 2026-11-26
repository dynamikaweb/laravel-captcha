<?php

namespace DynamikaSolucoesWeb\LaravelCaptcha\Drivers;

class RecaptchaV2 extends Driver
{
    public function label(): string
    {
        return 'Google reCAPTCHA v2';
    }

    public function responseField(): string
    {
        return 'g-recaptcha-response';
    }

    public function verifyUrl(): string
    {
        return 'https://www.google.com/recaptcha/api/siteverify';
    }

    public function dashboardUrl(): string
    {
        return 'https://www.google.com/recaptcha/admin';
    }

    protected function scriptUrl(string $language): string
    {
        return 'https://www.google.com/recaptcha/api.js?hl=' . urlencode($language);
    }

    protected function widgetClass(): string
    {
        return 'g-recaptcha';
    }

    public function client(string $language): array
    {
        return [
            'script' => 'https://www.google.com/recaptcha/api.js?render=explicit&hl=' . urlencode($language) . '&onload={onload}',
            'global' => 'grecaptcha',
            'invisible' => false,
        ];
    }
}

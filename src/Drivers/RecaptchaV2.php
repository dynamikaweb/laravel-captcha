<?php

namespace DynamikaSolucoesWeb\LaravelCaptcha\Drivers;

class RecaptchaV2 extends Driver
{
    protected string $label = 'Google reCAPTCHA v2';

    protected string $responseField = 'g-recaptcha-response';

    protected string $verifyUrl = 'https://www.google.com/recaptcha/api/siteverify';

    protected string $dashboardUrl = 'https://www.google.com/recaptcha/admin';

    protected string $global = 'grecaptcha';

    protected function scriptUrl(string $language): string
    {
        return 'https://www.google.com/recaptcha/api.js?hl=' . urlencode($language);
    }

    protected function clientScriptUrl(string $language): string
    {
        return 'https://www.google.com/recaptcha/api.js?render=explicit&hl=' . urlencode($language) . '&onload={onload}';
    }

    protected function widgetClass(): string
    {
        return 'g-recaptcha';
    }
}

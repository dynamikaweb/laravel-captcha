<?php

namespace DynamikaSolucoesWeb\LaravelCaptcha\Drivers;

class HCaptcha extends Driver
{
    protected string $label = 'hCaptcha';

    protected string $responseField = 'h-captcha-response';

    protected string $verifyUrl = 'https://api.hcaptcha.com/siteverify';

    protected string $dashboardUrl = 'https://dashboard.hcaptcha.com/sites';

    protected string $global = 'hcaptcha';

    protected function scriptUrl(string $language): string
    {
        return 'https://js.hcaptcha.com/1/api.js?hl=' . urlencode($language);
    }

    protected function clientScriptUrl(string $language): string
    {
        return 'https://js.hcaptcha.com/1/api.js?render=explicit&hl=' . urlencode($language) . '&onload={onload}';
    }

    protected function widgetClass(): string
    {
        return 'h-captcha';
    }
}

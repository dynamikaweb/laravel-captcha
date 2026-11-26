<?php

namespace DynamikaSolucoesWeb\LaravelCaptcha\Drivers;

class Turnstile extends Driver
{
    protected string $label = 'Cloudflare Turnstile';

    protected string $responseField = 'cf-turnstile-response';

    protected string $verifyUrl = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    protected string $dashboardUrl = 'https://dash.cloudflare.com/?to=/:account/turnstile';

    protected string $global = 'turnstile';

    protected function scriptUrl(string $language): string
    {
        return 'https://challenges.cloudflare.com/turnstile/v0/api.js';
    }

    protected function clientScriptUrl(string $language): string
    {
        return 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload={onload}';
    }

    protected function widgetClass(): string
    {
        return 'cf-turnstile';
    }

    protected function widgetAttributes(string $language): string
    {
        return ' data-language="' . e(strtolower($language)) . '"';
    }
}

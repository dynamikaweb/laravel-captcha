<?php

namespace DynamikaSolucoesWeb\LaravelCaptcha\Drivers;

use DynamikaSolucoesWeb\LaravelCaptcha\Contracts\Driver as DriverContract;

/**
 * Base dos serviços: cada um só declara seus valores (rótulo, campo, URLs, objeto global) e o que muda no script.
 */
abstract class Driver implements DriverContract
{
    protected string $label = '';

    protected string $responseField = '';

    protected string $verifyUrl = '';

    protected string $dashboardUrl = '';

    /** Nome do objeto global da API no navegador (ex.: "turnstile"). */
    protected string $global = '';

    abstract protected function scriptUrl(string $language): string;

    /** URL do script em modo de renderização explícita, com os marcadores "{onload}" e "{siteKey}". */
    abstract protected function clientScriptUrl(string $language): string;

    abstract protected function widgetClass(): string;

    public function label(): string
    {
        return $this->label;
    }

    public function responseField(): string
    {
        return $this->responseField;
    }

    public function verifyUrl(): string
    {
        return $this->verifyUrl;
    }

    public function dashboardUrl(): string
    {
        return $this->dashboardUrl;
    }

    public function invisible(): bool
    {
        return false;
    }

    public function scripts(string $siteKey, string $language): string
    {
        return '<script src="' . e($this->scriptUrl($language)) . '" async defer></script>';
    }

    public function widget(string $siteKey, string $language): string
    {
        return sprintf('<div class="%s" data-sitekey="%s"%s></div>', $this->widgetClass(), e($siteKey), $this->widgetAttributes($language));
    }

    public function client(string $language): array
    {
        return [
            'script' => $this->clientScriptUrl($language),
            'global' => $this->global,
            'invisible' => $this->invisible(),
        ];
    }

    protected function widgetAttributes(string $language): string
    {
        return '';
    }
}

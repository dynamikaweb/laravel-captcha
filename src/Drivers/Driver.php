<?php

namespace DynamikaSolucoesWeb\LaravelCaptcha\Drivers;

use DynamikaSolucoesWeb\LaravelCaptcha\Contracts\Driver as DriverContract;

abstract class Driver implements DriverContract
{
    abstract protected function scriptUrl(string $language): string;

    abstract protected function widgetClass(): string;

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

    protected function widgetAttributes(string $language): string
    {
        return '';
    }
}

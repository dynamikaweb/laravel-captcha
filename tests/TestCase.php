<?php

namespace DynamikaSolucoesWeb\LaravelCaptcha\Tests;

use DynamikaSolucoesWeb\LaravelCaptcha\CaptchaServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [CaptchaServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:' . base64_encode(str_repeat('a', 32)));
    }

    protected function useProvider(?string $provider, string $siteKey = 'site-key', string $secret = 'secret'): void
    {
        config(['captcha.provider' => $provider, 'captcha.site_key' => $siteKey, 'captcha.secret_key' => $secret]);
    }
}

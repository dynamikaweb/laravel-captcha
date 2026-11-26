<?php

namespace DynamikaSolucoesWeb\LaravelCaptcha;

use DynamikaSolucoesWeb\LaravelCaptcha\Facades\Captcha;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class CaptchaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/captcha.php', 'captcha');

        $this->app->singleton(CaptchaManager::class, fn ($app) => new CaptchaManager($app));
        $this->app->alias(CaptchaManager::class, 'captcha');
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__ . '/../lang', 'captcha');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'captcha');
        Blade::anonymousComponentPath(__DIR__ . '/../resources/views/components', 'captcha');

        Blade::directive('captchaScripts', fn () => '<?php echo \\' . Captcha::class . '::scripts(); ?>');

        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__ . '/../config/captcha.php' => config_path('captcha.php')], 'captcha-config');
            $this->publishes([__DIR__ . '/../lang' => $this->app->langPath('vendor/captcha')], 'captcha-lang');
            $this->publishes([__DIR__ . '/../resources/views' => resource_path('views/vendor/captcha')], 'captcha-views');
            $this->publishes([__DIR__ . '/../resources/js' => resource_path('js/vendor/captcha')], 'captcha-js');
        }
    }
}

<?php

namespace DynamikaSolucoesWeb\LaravelCaptcha\Facades;

use DynamikaSolucoesWeb\LaravelCaptcha\CaptchaManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \DynamikaSolucoesWeb\LaravelCaptcha\CaptchaManager extend(string $name, string|\DynamikaSolucoesWeb\LaravelCaptcha\Contracts\Driver $driver)
 * @method static array options(bool $withDisabled = true)
 * @method static bool has(?string $name)
 * @method static \DynamikaSolucoesWeb\LaravelCaptcha\Contracts\Driver driver(?string $name = null)
 * @method static string|null provider()
 * @method static bool enabled()
 * @method static bool invisible(?string $provider = null)
 * @method static string language()
 * @method static float minScore()
 * @method static string errorField()
 * @method static string tokenField()
 * @method static \Illuminate\Support\HtmlString scripts()
 * @method static \Illuminate\Support\HtmlString widget()
 * @method static \DynamikaSolucoesWeb\LaravelCaptcha\VerificationResult verify(?string $token, ?string $ip = null, ?string $provider = null, ?string $secret = null)
 * @method static string|null errorFor(\Illuminate\Http\Request $request)
 * @method static void ensure(\Illuminate\Http\Request $request, string $errorBag = 'default')
 * @method static void validate(\Illuminate\Http\Request $request, \Illuminate\Validation\Validator $validator)
 * @method static string describe(\DynamikaSolucoesWeb\LaravelCaptcha\VerificationResult $result)
 * @method static array testerConfig()
 * @method static array clientConfig()
 * @method static bool requiredForLogin(\Illuminate\Http\Request $request)
 * @method static void recordFailedLogin(\Illuminate\Http\Request $request)
 * @method static void clearFailedLogins(\Illuminate\Http\Request $request)
 *
 * @see \DynamikaSolucoesWeb\LaravelCaptcha\CaptchaManager
 */
class Captcha extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return CaptchaManager::class;
    }
}

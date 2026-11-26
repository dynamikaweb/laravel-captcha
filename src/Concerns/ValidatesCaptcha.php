<?php

namespace DynamikaSolucoesWeb\LaravelCaptcha\Concerns;

use DynamikaSolucoesWeb\LaravelCaptcha\Facades\Captcha;
use Illuminate\Http\Request;
use Illuminate\Validation\Validator;

/**
 * Para FormRequests: exige o captcha configurado. O erro vai para a chave "captcha" (veja <x-captcha::widget />) e o token nunca aparece no validated().
 *
 * Se o request já tiver um after(), chame Captcha::validate($this, $validator) dentro dele.
 */
trait ValidatesCaptcha
{
    public function after(): array
    {
        /** @var Request $request Esta trait é feita para FormRequests, que estendem Illuminate\Http\Request. */
        $request = $this;

        return [
            function (Validator $validator) use ($request) {
                if ($this->shouldValidateCaptcha()) {
                    Captcha::validate($request, $validator);
                }
            },
        ];
    }

    /** Sobrescreva para dispensar o captcha em alguns casos (ex.: na edição). */
    protected function shouldValidateCaptcha(): bool
    {
        return true;
    }
}

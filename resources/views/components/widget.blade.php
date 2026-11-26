{{-- Widget do serviço configurado + erro de validação. Não gera nada enquanto o captcha estiver desativado. --}}
{{-- Nos invisíveis (reCAPTCHA v3) gera só o campo oculto; o token é preenchido no envio pelo @captchaScripts. --}}
@props(['bag' => null, 'centered' => true])

@if (\DynamikaSolucoesWeb\LaravelCaptcha\Facades\Captcha::enabled())
    @php
        $bag ??= isset($errors) ? $errors->getBag('default') : new \Illuminate\Support\MessageBag;
        $error = $bag->first(\DynamikaSolucoesWeb\LaravelCaptcha\Facades\Captcha::errorField());
    @endphp

    @if (\DynamikaSolucoesWeb\LaravelCaptcha\Facades\Captcha::invisible())
        {{ \DynamikaSolucoesWeb\LaravelCaptcha\Facades\Captcha::widget() }}
        @if ($error)
            <div {{ $attributes->class(['invalid-feedback d-block', 'text-center' => $centered]) }} role="alert"><strong>{{ $error }}</strong></div>
        @endif
    @else
        <div {{ $attributes->class(['captcha-field', 'd-flex flex-column align-items-center' => $centered]) }}>
            {{ \DynamikaSolucoesWeb\LaravelCaptcha\Facades\Captcha::widget() }}

            @if ($error)
                <div class="invalid-feedback d-block {{ $centered ? 'text-center' : '' }}" role="alert">
                    <strong>{{ $error }}</strong>
                </div>
            @endif
        </div>
    @endif
@endif

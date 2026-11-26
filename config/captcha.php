<?php

return [

    /*
    | Serviço ativo: "turnstile", "hcaptcha", "recaptcha" (v2, caixinha), "recaptcha_v3" (invisível) ou null para desativar.
    | O captcha só é exigido quando o serviço E as duas chaves estão preenchidos; config vazia nunca bloqueia os formulários.
    | Os valores também podem ser trocados em tempo de execução (ex.: vindos de uma tabela de configurações) com config([...]).
    */
    'provider' => env('CAPTCHA_PROVIDER'),

    'site_key' => env('CAPTCHA_SITE_KEY'),

    'secret_key' => env('CAPTCHA_SECRET_KEY'),

    // Só reCAPTCHA v3: envios com nota abaixo desta (0 = robô, 1 = pessoa) são recusados. O Google sugere começar em 0.5.
    'min_score' => (float) env('CAPTCHA_MIN_SCORE', 0.5),

    // Idioma passado aos widgets (null = idioma da aplicação).
    'language' => env('CAPTCHA_LANGUAGE'),

    // Segundos de espera pela verificação no serviço.
    'timeout' => 5,

    // Os erros de validação ficam sempre nesta chave, qualquer que seja o serviço.
    'error_field' => 'captcha',

    // Campo genérico aceito além do campo próprio de cada serviço. Usado pelos frontends em JavaScript (componente Vue), que assim não precisam saber qual serviço está ativo.
    'token_field' => 'captcha_token',

    // Captcha::requiredForLogin(): captchas visíveis só depois desta quantidade de logins errados do mesmo IP (os invisíveis valem sempre).
    'login' => [
        'max_attempts' => 3,
        'decay_seconds' => 3600,
    ],

    // Serviços extras ou substitutos: 'nome' => classe que implementa DynamikaSolucoesWeb\LaravelCaptcha\Contracts\Driver.
    'drivers' => [],

];

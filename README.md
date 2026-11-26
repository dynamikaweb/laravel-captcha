dynamikasolucoesweb/laravel-captcha
=========================
![php version](https://img.shields.io/packagist/php-v/dynamikasolucoesweb/laravel-captcha)
![pkg version](https://img.shields.io/packagist/v/dynamikasolucoesweb/laravel-captcha)
![license](https://img.shields.io/packagist/l/dynamikasolucoesweb/laravel-captcha)
![quality](https://img.shields.io/scrutinizer/quality/g/dynamikaweb/laravel-captcha)
![build](https://img.shields.io/scrutinizer/build/g/dynamikaweb/laravel-captcha)

Uma única API de captcha para Laravel. Troque entre **Cloudflare Turnstile**, **hCaptcha**, **Google reCAPTCHA v2** e **Google reCAPTCHA v3** mudando um valor de configuração, inclusive em tempo de execução, sem mexer nos formulários.

- Um componente Blade para todos os serviços: `<x-captcha::widget />`
- Trait para FormRequest e helper para controllers. O token nunca aparece no `validated()`.
- Nota mínima do reCAPTCHA v3, com o token gerado no envio do formulário, para não expirar.
- Helper opcional de "captcha só depois de N senhas erradas" no login.
- Componente de teste das chaves ao vivo, para telas de configuração.
- Componente Vue 3 e núcleo em JS puro para frontends híbridos (Inertia, SPA), sem biblioteca npm de cada serviço.
- Mensagens em português (`pt_BR`) e inglês.

Requer PHP 8.2+ e Laravel 11, 12 ou 13.

## Instalação

```bash
composer require dynamikasolucoesweb/laravel-captcha
```

```dotenv
CAPTCHA_PROVIDER=turnstile          # turnstile | hcaptcha | recaptcha | recaptcha_v3 (vazio = desativado)
CAPTCHA_SITE_KEY=
CAPTCHA_SECRET_KEY=
CAPTCHA_MIN_SCORE=0.5               # só para o reCAPTCHA v3
```

O captcha só é exigido quando o serviço **e as duas chaves** estão preenchidos. Uma configuração vazia nunca bloqueia os formulários, o que é prático em desenvolvimento local.

Para personalizar a configuração, as traduções ou as views, publique os arquivos:

```bash
php artisan vendor:publish --tag=captcha-config
php artisan vendor:publish --tag=captcha-lang
php artisan vendor:publish --tag=captcha-views
```

## Uso

### 1. Carregue o script uma vez, no `<head>` do layout

```blade
@captchaScripts
```

### 2. Coloque o widget dentro de cada formulário

```blade
<form method="POST" action="/contato">
    @csrf
    ...
    <x-captcha::widget />
    <button>Enviar</button>
</form>
```

O erro sempre vem na chave `captcha`, qualquer que seja o serviço. Para um grupo de erros com nome:

```blade
<x-captcha::widget :bag="$errors->getBag('login')" class="mb-3" />
```

No reCAPTCHA v3, o componente gera só um campo oculto. No envio, o script gera um token novo e reenvia o formulário com ele.

### 3. Valide

Num FormRequest:

```php
use DynamikaSolucoesWeb\LaravelCaptcha\Concerns\ValidatesCaptcha;

class ContatoRequest extends FormRequest
{
    use ValidatesCaptcha;

    // Opcional: dispensa o captcha em alguns casos.
    protected function shouldValidateCaptcha(): bool
    {
        return $this->isMethod('POST');
    }
}
```

O serviço só é consultado depois que todas as outras regras passam, então um formulário com erros não gasta verificação. Se o request já tiver um `after()`, chame `Captcha::validate($this, $validator)` dentro dele.

Num controller:

```php
use DynamikaSolucoesWeb\LaravelCaptcha\Facades\Captcha;

Captcha::ensure($request);            // lança ValidationException no grupo de erros padrão
Captcha::ensure($request, 'login');   // ...ou num grupo com nome
```

### Login: captcha só depois de tentativas erradas

```php
if (Captcha::requiredForLogin($request)) {
    Captcha::ensure($request, 'login');
}

if (! Auth::attempt($credenciais)) {
    Captcha::recordFailedLogin($request);
    // ...
}

Captcha::clearFailedLogins($request);
```

```blade
@if (Captcha::requiredForLogin(request()))
    <x-captcha::widget />
@endif
```

Os captchas visíveis aparecem depois de `captcha.login.max_attempts` erros do mesmo IP. Os invisíveis (reCAPTCHA v3) valem sempre.

### Chaves guardadas no banco

Sobrescreva a configuração em tempo de execução, por exemplo num service provider:

```php
config([
    'captcha.provider' => $configuracao->captcha_provider,
    'captcha.site_key' => $configuracao->captcha_site_key,
    'captcha.secret_key' => $configuracao->captcha_secret_key,
]);
```

Num select de configurações, use `Captcha::options()`, que devolve `nome => rótulo` com a opção "Desativado". `Captcha::driver($nome)->dashboardUrl()` dá o link do painel onde as chaves são criadas.

### Teste das chaves ao vivo (telas de configuração)

```blade
<x-captcha::tester :endpoint="route('configuracoes.testar-captcha')"
    provider-field="captcha_provider" site-key-field="captcha_site_key" secret-field="captcha_secret_key" />
```

O testador lê o serviço e as chaves dos campos do formulário, mesmo antes de salvar, e desenha o widget real. Quando o usuário resolve, ele envia `provider`, `token` e `secret` para o seu endpoint:

```php
Route::post('/configuracoes/testar-captcha', function (Request $request) {
    $resultado = Captcha::verify($request->token, $request->ip(), $request->provider, $request->secret);

    return response()->json(['ok' => $resultado->passed(), 'message' => Captcha::describe($resultado)], $resultado->passed() ? 200 : 422);
})->middleware(['auth', 'throttle:10,1']);
```

O `describe()` transforma o resultado numa mensagem legível: funcionando, chave secreta inválida, token expirado, nota baixa, serviço inacessível etc.

### Verificação direta

```php
$resultado = Captcha::verify($token, $request->ip());

$resultado->passed();       // sucesso (e, no v3, nota >= min_score)
$resultado->score;          // só no v3
$resultado->errorCodes;     // ex.: ['invalid-input-secret']
$resultado->unavailable;    // erro de rede ou HTTP 5xx do serviço
```

## Frontends em JavaScript (Vue 3, Inertia, SPA)

A validação no servidor é a mesma do Blade: `ValidatesCaptcha` e `Captcha::ensure()` funcionam com requisições JSON (axios/fetch), e o erro volta em 422 na chave `captcha`. Muda só quem desenha o widget. Não é preciso instalar biblioteca npm de nenhum serviço: o pacote traz um núcleo em JS que conversa direto com a API oficial de cada um, e um componente Vue 3 por cima dele.

### 1. Publique os arquivos JS

```bash
php artisan vendor:publish --tag=captcha-js
```

Eles vão para `resources/js/vendor/captcha/`:

- `captcha.js`: núcleo sem dependências (`createCaptcha`, `loadCaptcha`), útil em qualquer framework ou em JS puro;
- `vue/Captcha.js`: componente Vue 3, sem arquivo `.vue`, por isso não precisa de compilador de templates.

Para atualizar depois de um `composer update`, rode o comando de novo com `--force`.

### 2. Entregue a configuração pública ao frontend

`Captcha::clientConfig()` devolve só dados públicos (serviço, chave pública, idioma, URL do script). A chave secreta nunca vai para o navegador. Com o captcha desativado, devolve `['enabled' => false]` e o componente não desenha nada.

```php
// Inertia (HandleInertiaRequests::share)
'captcha' => fn () => Captcha::clientConfig(),
```

```blade
{{-- "Ilha" Vue montada numa view Blade --}}
<div id="contato" data-captcha='@json(Captcha::clientConfig())'></div>
```

```php
// SPA separada
Route::get('/api/captcha-config', fn () => Captcha::clientConfig());
```

### 3. Use o componente

```vue
<script setup>
import { reactive, ref } from 'vue'
import axios from 'axios'
import Captcha from '@/vendor/captcha/vue/Captcha.js'

const props = defineProps({ captcha: Object }) // Captcha::clientConfig()
const form = reactive({ nome: '', mensagem: '', captcha_token: '' })
const errors = ref({})
const captcha = ref(null)

async function enviar() {
    form.captcha_token = await captcha.value.execute() // no v3 gera o token agora; nos visíveis devolve o atual
    try {
        await axios.post('/contato', form)
    } catch (e) {
        errors.value = e.response?.data?.errors ?? {}
        captcha.value.reset() // o token só vale uma vez: depois de um envio recusado, resolva de novo
    }
}
</script>

<template>
    <form @submit.prevent="enviar">
        ...
        <Captcha v-model="form.captcha_token" :config="props.captcha" ref="captcha" />
        <div v-if="errors.captcha" class="invalid-feedback d-block">{{ errors.captcha[0] }}</div>
        <button>Enviar</button>
    </form>
</template>
```

O token vai no campo genérico `captcha_token` (configurável em `captcha.token_field`), aceito pelo servidor para qualquer serviço. O campo próprio do serviço (`cf-turnstile-response` etc.) continua valendo e tem prioridade.

| Método do componente | O que faz |
|---|---|
| `execute()` | Devolve o token. No reCAPTCHA v3 gera um novo a cada chamada (vale 2 minutos, por isso chame no envio, nunca ao montar a tela). |
| `reset()` | Limpa o `v-model` e reinicia o widget. Chame depois de qualquer envio recusado. |
| `ready()` | Promise que resolve quando o script carregou e o widget foi desenhado. |

Eventos: `update:modelValue`, `expired` (o token venceu sem ser enviado) e `error` (script bloqueado ou chave pública recusada).

### Sem Vue

```js
import { createCaptcha } from '@/vendor/captcha/captcha.js'

const captcha = createCaptcha(document.querySelector('#captcha'), config, {
    onToken: (token) => (form.captcha_token = token),
})
form.captcha_token = await captcha.execute()
captcha.reset()
captcha.destroy()
```

### Login com "captcha depois de N erros"

O frontend precisa saber quando mostrar o widget. Informe isso na resposta do login e na configuração da tela:

```php
if (! Auth::attempt($credenciais)) {
    Captcha::recordFailedLogin($request);

    return response()->json([
        'message' => 'E-mail ou senha incorretos.',
        'captcha_required' => Captcha::requiredForLogin($request),
    ], 422);
}
```

```vue
<Captcha v-if="captchaRequired" v-model="form.captcha_token" :config="captchaConfig" ref="captcha" />
```

## Serviços próprios

Implemente `DynamikaSolucoesWeb\LaravelCaptcha\Contracts\Driver` e registre:

```php
Captcha::extend('friendly', FriendlyCaptchaDriver::class);
// ou em config/captcha.php: 'drivers' => ['friendly' => FriendlyCaptchaDriver::class]
```

## Chaves de teste

Cada serviço publica chaves fixas, úteis em desenvolvimento:

| Serviço | Chave pública | Chave secreta |
|---|---|---|
| Turnstile (sempre passa) | `1x00000000000000000000AA` | `1x0000000000000000000000000000000AA` |
| Turnstile (sempre falha) | `2x00000000000000000000AB` | `2x0000000000000000000000000000000AA` |
| hCaptcha | `10000000-ffff-ffff-ffff-000000000001` | `0x0000000000000000000000000000000000000000` |
| reCAPTCHA v2 | `6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI` | `6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe` |

O reCAPTCHA v3 não tem chave de teste. Use uma chave real com o seu domínio cadastrado (`localhost` é aceito).

## Desenvolvimento

```bash
composer install
composer test   # PHP

npm install
npm test        # JavaScript (núcleo e componente Vue, com jsdom)
```

## Licença

MIT

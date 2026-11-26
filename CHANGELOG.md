# Changelog

## 1.0.1

- Refatoração interna sem mudança de API: `Verifier`, `LoginThrottle` e `ResultDescriber` extraídos do `CaptchaManager`; drivers com valores declarados em propriedades.
- `verify()` passa a capturar só erros de conexão e de resposta inválida (antes capturava qualquer `Throwable`).
- Correções de docblocks apontadas pelo Scrutinizer.

## 1.0.0 - não lançada

- Cloudflare Turnstile, hCaptcha, Google reCAPTCHA v2 e v3 na mesma API, com troca em tempo de execução.
- `<x-captcha::widget />`, `@captchaScripts`, trait `ValidatesCaptcha` para FormRequests e `Captcha::ensure()` para controllers.
- Nota mínima do reCAPTCHA v3, helper de login (captcha depois de N tentativas erradas) e componente de teste das chaves ao vivo.
- Mensagens em português (pt_BR) e inglês.
- Frontends em JavaScript: `Captcha::clientConfig()`, campo genérico `captcha_token`, núcleo `captcha.js` sem dependências e componente Vue 3 (`vendor:publish --tag=captcha-js`).

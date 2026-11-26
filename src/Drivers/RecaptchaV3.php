<?php

namespace DynamikaSolucoesWeb\LaravelCaptcha\Drivers;

/**
 * Google reCAPTCHA v3: sem widget. No envio de um formulário que tenha o campo oculto, um token novo é gerado
 * (os tokens expiram em 2 minutos) e o formulário é reenviado com ele. O servidor confere a nota.
 */
class RecaptchaV3 extends RecaptchaV2
{
    public const ACTION = 'submit';

    protected string $label = 'Google reCAPTCHA v3 (invisible)';

    public function invisible(): bool
    {
        return true;
    }

    public function scripts(string $siteKey, string $language): string
    {
        $url = 'https://www.google.com/recaptcha/api.js?hl=' . urlencode($language) . '&render=' . urlencode($siteKey);

        $js = <<<'JS'
            document.addEventListener('submit', function (e) {
                var form = e.target, field = form.querySelector('input[data-captcha-v3]');
                if (!field || !window.grecaptcha) return;
                if (form.dataset.captchaReady === '1') { form.dataset.captchaReady = ''; return; }
                e.preventDefault();
                e.stopImmediatePropagation();
                var resubmit = function (token) {
                    field.value = token || '';
                    form.dataset.captchaReady = '1';
                    form.requestSubmit ? form.requestSubmit(e.submitter || undefined) : form.submit();
                };
                grecaptcha.ready(function () {
                    grecaptcha.execute(__KEY__, { action: __ACTION__ }).then(resubmit, function () { resubmit(''); });
                });
            }, true);
            JS;

        return '<script src="' . e($url) . '" async defer></script>'
            . '<script>' . strtr($js, ['__KEY__' => json_encode($siteKey), '__ACTION__' => json_encode(self::ACTION)]) . '</script>';
    }

    public function widget(string $siteKey, string $language): string
    {
        return '<input type="hidden" name="' . $this->responseField() . '" data-captcha-v3>';
    }

    protected function clientScriptUrl(string $language): string
    {
        return 'https://www.google.com/recaptcha/api.js?hl=' . urlencode($language) . '&render={siteKey}&onload={onload}';
    }
}

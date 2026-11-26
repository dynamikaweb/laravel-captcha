{{--
    Testador de chaves para telas de configuração. Lê o serviço e as chaves dos campos do formulário (mesmo sem salvar),
    desenha o widget real com a chave pública e envia o token para `endpoint`, que deve responder:
        $result = Captcha::verify($request->token, $request->ip(), $request->provider, $secret);
        return response()->json(['ok' => $result->passed(), 'message' => Captcha::describe($result)], $result->passed() ? 200 : 422);
--}}
@props([
    'endpoint',
    'providerField' => 'captcha_provider',
    'siteKeyField' => 'captcha_site_key',
    'secretField' => 'captcha_secret_key',
    'buttonClass' => 'btn btn-sm btn-outline-info fw-bold',
])

@php
    $id = 'captcha-tester-' . \Illuminate\Support\Str::random(6);
    $texts = trans('captcha::captcha.test');
@endphp

<div {{ $attributes->merge(['id' => $id, 'class' => 'captcha-tester']) }}>
    <div class="captcha-tester-actions">
        <button type="button" class="{{ $buttonClass }}" data-captcha-test><i class="fas fa-robot me-1"></i> {{ $texts['button'] }}</button>
        <small class="text-muted">{{ $texts['hint'] }}</small>
    </div>
    <div class="captcha-tester-widget" data-captcha-area></div>
    <div class="captcha-tester-result" role="status" data-captcha-result hidden></div>
</div>

@once
    <style>
        .captcha-tester-actions { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
        .captcha-tester-widget:not(:empty) { margin-top: .5rem; }
        .captcha-tester-result { margin-top: .6rem; font-size: .875rem; font-weight: 600; }
        .captcha-tester-result.ok { color: #1f8f4e; } .captcha-tester-result.error { color: #c0392b; }
    </style>
@endonce

<script>
    (() => {
        const box = document.getElementById(@json($id));
        const drivers = @json(\DynamikaSolucoesWeb\LaravelCaptcha\Facades\Captcha::testerConfig());
        const t = @json($texts);
        const endpoint = @json($endpoint);
        const field = (id) => document.getElementById(id);
        const area = box.querySelector('[data-captcha-area]');
        const result = box.querySelector('[data-captcha-result]');
        const fill = (text, params = {}) => Object.entries(params).reduce((s, [k, v]) => s.replace(':' + k, v), text);
        const loaded = {};
        let googleLoaded = null;

        const show = (ok, text) => {
            result.className = 'captcha-tester-result ' + (ok ? 'ok' : 'error');
            result.innerHTML = `<i class="fas ${ok ? 'fa-check-circle' : 'fa-times-circle'} me-1"></i>`;
            result.append(document.createTextNode(text));
            result.hidden = false;
        };

        const load = (name, siteKey) => loaded[name] ??= new Promise((resolve, reject) => {
            const callback = '__captchaTester_' + name;
            window[callback] = () => resolve(window[drivers[name].global]);
            const tag = document.createElement('script');
            tag.src = drivers[name].script.replace('{onload}', callback).replace('{siteKey}', encodeURIComponent(siteKey));
            tag.async = true;
            tag.onerror = () => { delete loaded[name]; reject(); };
            document.head.appendChild(tag);
        });

        const check = async (provider, token) => {
            show(true, t.checking);
            try {
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? @json(csrf_token()), 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: new URLSearchParams({ provider, token, secret: field(@json($secretField))?.value ?? '' }),
                });
                const json = (await response.json().catch(() => null)) || {};
                if (json.message && typeof json.ok === 'boolean') show(json.ok, json.message);
                else if (json.errors) show(false, Object.values(json.errors).flat().join(' '));
                else if (response.status === 429) show(false, t.too_many);
                else show(false, fill(t.no_response, { status: response.status }));
            } catch (e) {
                show(false, t.network);
            }
        };

        field(@json($providerField))?.addEventListener('change', () => { area.innerHTML = ''; result.hidden = true; });

        box.querySelector('[data-captcha-test]').addEventListener('click', async () => {
            const provider = field(@json($providerField))?.value;
            const siteKey = (field(@json($siteKeyField))?.value ?? '').trim();
            result.hidden = true;
            area.innerHTML = '';

            if (!drivers[provider]) return show(false, t.choose_provider);
            if (!siteKey) return show(false, t.missing_site_key);

            if (drivers[provider].global === 'grecaptcha') {
                const signature = drivers[provider].invisible ? provider + ':' + siteKey : provider;
                if (googleLoaded && googleLoaded !== signature) return show(false, t.reload);
                googleLoaded = signature;
            }

            let api;
            try { api = await load(provider, siteKey); } catch (e) { return show(false, t.script_failed); }

            if (drivers[provider].invisible) {
                show(true, t.invisible_running);
                api.ready(() => api.execute(siteKey, { action: 'test' }).then(
                    (token) => check(provider, token),
                    () => show(false, fill(t.invisible_rejected, { host: location.hostname })),
                ));
                return;
            }

            const target = document.createElement('div');
            area.appendChild(target);
            try {
                api.render(target, {
                    sitekey: siteKey,
                    language: @json(strtolower(\DynamikaSolucoesWeb\LaravelCaptcha\Facades\Captcha::language())),
                    callback: (token) => check(provider, token),
                    'error-callback': () => show(false, fill(t.site_key_rejected, { host: location.hostname })),
                });
                show(true, t.solve);
            } catch (e) {
                show(false, fill(t.site_key_rejected, { host: location.hostname }));
            }
        });
    })();
</script>

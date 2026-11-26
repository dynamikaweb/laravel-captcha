import { test } from 'node:test'
import assert from 'node:assert/strict'
import { configs, setupBrowser, tick } from './setup.js'

// Cada teste importa uma cópia nova do módulo, para o cache de scripts não vazar entre os testes.
let copy = 0
const freshCore = () => import(`../../resources/js/captcha.js?copy=${copy++}`)

for (const provider of ['turnstile', 'hcaptcha', 'recaptcha']) {
    test(`${provider}: desenha o widget, entrega o token, reinicia e remove`, async () => {
        const browser = setupBrowser()
        const { createCaptcha } = await freshCore()
        const element = document.createElement('div')
        const tokens = []
        let expired = 0

        const captcha = createCaptcha(element, configs[provider], { onToken: (t) => tokens.push(t), onExpire: () => expired++ })
        await captcha.ready

        assert.equal(browser.calls.scripts.length, 1)
        assert.match(browser.calls.scripts[0], /onload=__captchaOnload_/)
        assert.equal(browser.calls.render.length, 1)
        assert.equal(browser.calls.render[0].options.sitekey, configs[provider].siteKey)
        assert.equal(browser.calls.render[0].options.language, 'pt-br')

        const id = element.firstChild.getAttribute('data-widget')
        assert.equal(await captcha.execute(), '', 'antes de resolver não há token')

        browser.solve(id, 'abc')
        assert.equal(await captcha.execute(), 'abc')
        assert.deepEqual(tokens, ['abc'])

        browser.expire(id)
        assert.equal(await captcha.execute(), '')
        assert.equal(expired, 1)

        captcha.reset()
        assert.deepEqual(browser.calls.reset, [id])

        captcha.destroy()
        assert.equal(element.childNodes.length, 0)
        assert.deepEqual(browser.calls.remove, provider === 'recaptcha' ? [] : [id])
    })
}

test('o script de cada serviço é carregado uma vez só, mesmo com vários widgets', async () => {
    const browser = setupBrowser()
    const { createCaptcha } = await freshCore()
    const a = createCaptcha(document.createElement('div'), configs.turnstile)
    const b = createCaptcha(document.createElement('div'), configs.turnstile)
    await Promise.all([a.ready, b.ready])

    assert.equal(browser.calls.scripts.length, 1)
    assert.equal(browser.calls.render.length, 2)
})

test('reCAPTCHA v3: não desenha nada e gera um token novo a cada execute()', async () => {
    const browser = setupBrowser()
    const { createCaptcha } = await freshCore()
    const element = document.createElement('div')
    const tokens = []

    const captcha = createCaptcha(element, configs.recaptcha_v3, { onToken: (t) => tokens.push(t), action: 'contato' })
    await captcha.ready

    assert.equal(browser.calls.render.length, 0)
    assert.equal(element.childNodes.length, 0)
    assert.match(browser.calls.scripts[0], /render=v3%20key/, 'a chave pública vai codificada na URL')

    assert.equal(await captcha.execute(), 'v3-token-1')
    assert.equal(await captcha.execute(), 'v3-token-2')
    assert.deepEqual(browser.calls.execute.map((c) => c.options.action), ['contato', 'contato'])
    assert.deepEqual(tokens, ['v3-token-1', 'v3-token-2'])
})

test('captcha desativado vira operação vazia e não carrega script', async () => {
    const browser = setupBrowser()
    const { createCaptcha } = await freshCore()
    const captcha = createCaptcha(document.createElement('div'), { enabled: false })

    assert.equal(await captcha.execute(), '')
    captcha.reset()
    captcha.destroy()
    assert.equal(browser.calls.scripts.length, 0)
})

test('falha ao carregar o script chama onError e permite tentar de novo', async () => {
    const browser = setupBrowser({ failScripts: true })
    const { createCaptcha, loadCaptcha } = await freshCore()
    const errors = []

    const captcha = createCaptcha(document.createElement('div'), configs.hcaptcha, { onError: (e) => errors.push(e) })
    await assert.rejects(captcha.execute())
    await tick()
    assert.equal(errors.length, 1)

    await assert.rejects(loadCaptcha(configs.hcaptcha))
    assert.equal(browser.calls.scripts.length, 2, 'o cache foi limpo depois do erro')
})

test('aproveita a API já carregada pelo @captchaScripts (página híbrida Blade + Vue)', async () => {
    const browser = setupBrowser()
    const { createCaptcha } = await freshCore()
    window.turnstile = { render: () => 'pre', reset() {}, remove() {} }

    const captcha = createCaptcha(document.createElement('div'), configs.turnstile)
    await captcha.ready
    assert.equal(browser.calls.scripts.length, 0)
})

import { test } from 'node:test'
import assert from 'node:assert/strict'
import { configs, setupBrowser, tick } from './setup.js'

// Um navegador para o arquivo todo: o componente usa o módulo captcha.js compartilhado (com cache de scripts).
const browser = setupBrowser()
const { createApp, defineComponent, h, nextTick, reactive, ref } = await import('vue')
const { default: Captcha } = await import('../../resources/js/vue/Captcha.js')

/** Monta um formulário como o de um projeto: <Captcha v-model="form.captcha_token" :config="config" ref="captcha" />. */
function mountForm(config) {
    const state = reactive({ config, form: { captcha_token: '' }, events: [] })
    const captcha = ref(null)
    const root = document.createElement('div')
    document.body.appendChild(root)

    const app = createApp(defineComponent({
        setup: () => () => h(Captcha, {
            ref: captcha,
            config: state.config,
            modelValue: state.form.captcha_token,
            'onUpdate:modelValue': (value) => (state.form.captcha_token = value),
            onExpired: () => state.events.push('expired'),
        }),
    }))
    app.mount(root)

    return { state, captcha, root, unmount: () => app.unmount() }
}

test('serviço visível: v-model recebe o token, reset() limpa e expirado avisa', async () => {
    const { state, captcha, root, unmount } = mountForm(configs.turnstile)
    await captcha.value.ready()

    const field = root.querySelector('.captcha-field')
    assert.ok(field, 'desenha o contêiner')
    const id = field.firstChild.getAttribute('data-widget')

    browser.solve(id, 'tok-1')
    await nextTick()
    assert.equal(state.form.captcha_token, 'tok-1')
    assert.equal(await captcha.value.execute(), 'tok-1')

    captcha.value.reset()
    await nextTick()
    assert.equal(state.form.captcha_token, '')
    assert.ok(browser.calls.reset.includes(id))

    browser.solve(id, 'tok-2')
    browser.expire(id)
    await nextTick()
    assert.equal(state.form.captcha_token, '')
    assert.deepEqual(state.events, ['expired'])

    unmount()
    assert.ok(browser.calls.remove.includes(id), 'remove o widget ao desmontar')
})

test('reCAPTCHA v3: não desenha nada e execute() preenche o v-model', async () => {
    const { state, captcha, root, unmount } = mountForm(configs.recaptcha_v3)
    await captcha.value.ready()

    assert.equal(root.querySelector('.captcha-field'), null)
    const token = await captcha.value.execute()
    await nextTick()
    assert.match(token, /^v3-token-/)
    assert.equal(state.form.captcha_token, token)
    unmount()
})

test('captcha desativado: não desenha e execute() devolve vazio', async () => {
    const { captcha, root, unmount } = mountForm({ enabled: false })
    await tick()

    assert.equal(root.innerHTML, '<!---->')
    assert.equal(await captcha.value.execute(), '')
    unmount()
})

test('trocar a configuração redesenha com o novo serviço', async () => {
    const { state, captcha, root, unmount } = mountForm(configs.turnstile)
    await captcha.value.ready()
    const antes = browser.calls.render.length

    state.config = configs.hcaptcha
    await nextTick()
    await captcha.value.ready()

    assert.equal(browser.calls.render.length, antes + 1)
    assert.equal(browser.calls.render.at(-1).name, 'hcaptcha')
    assert.equal(root.querySelectorAll('[data-widget]').length, 1)
    unmount()
})

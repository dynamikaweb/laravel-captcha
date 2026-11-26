// Ambiente de navegador falso (jsdom) com APIs simuladas de Turnstile, hCaptcha e reCAPTCHA.
// Os scripts não são baixados: ao inserir o <script>, o global da API é criado e o callback "onload" é chamado.
import { JSDOM } from 'jsdom'

export function setupBrowser({ failScripts = false } = {}) {
    const dom = new JSDOM('<!doctype html><html><head></head><body></body></html>', { url: 'https://portal.test/' })
    const { window } = dom
    for (const key of ['window', 'document', 'HTMLElement', 'Element', 'Node', 'SVGElement', 'MathMLElement']) {
        Object.defineProperty(globalThis, key, { value: key === 'window' ? window : window[key], configurable: true, writable: true })
    }

    const calls = { scripts: [], render: [], reset: [], remove: [], execute: [] }
    const widgets = {}
    let nextId = 0

    const visibleApi = (name) => ({
        render(element, options) {
            const id = `${name}-${nextId++}`
            widgets[id] = options
            element.setAttribute('data-widget', id)
            calls.render.push({ name, element, options })
            return id
        },
        reset: (id) => calls.reset.push(id),
        remove: (id) => calls.remove.push(id),
    })

    const apis = {
        turnstile: () => visibleApi('turnstile'),
        hcaptcha: () => visibleApi('hcaptcha'),
        grecaptcha: () => ({
            ...visibleApi('grecaptcha'),
            remove: undefined,
            ready: (cb) => cb(),
            execute: (siteKey, options) => {
                calls.execute.push({ siteKey, options })
                return Promise.resolve(`v3-token-${calls.execute.length}`)
            },
        }),
    }

    const appendChild = window.document.head.appendChild.bind(window.document.head)
    window.document.head.appendChild = (node) => {
        appendChild(node)
        if (node.tagName === 'SCRIPT') {
            calls.scripts.push(node.src)
            setTimeout(() => {
                if (failScripts) return node.onerror?.()
                const url = new URL(node.src)
                const global = url.hostname.includes('cloudflare') ? 'turnstile' : url.hostname.includes('hcaptcha') ? 'hcaptcha' : 'grecaptcha'
                window[global] = apis[global]()
                window[url.searchParams.get('onload')]?.()
            })
        }
        return node
    }

    /** Simula a pessoa resolvendo o widget (ou ele expirando). */
    const solve = (id, token = 'token-' + id) => widgets[id].callback(token)
    const expire = (id) => widgets[id]['expired-callback']()

    return { window, calls, widgets, solve, expire }
}

export const configs = {
    turnstile: {
        enabled: true, provider: 'turnstile', siteKey: '1x00000000000000000000AA', language: 'pt-br', invisible: false,
        script: 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload={onload}', global: 'turnstile',
        field: 'captcha_token', action: 'submit',
    },
    hcaptcha: {
        enabled: true, provider: 'hcaptcha', siteKey: 'h-key', language: 'pt-br', invisible: false,
        script: 'https://js.hcaptcha.com/1/api.js?render=explicit&hl=pt-BR&onload={onload}', global: 'hcaptcha',
        field: 'captcha_token', action: 'submit',
    },
    recaptcha: {
        enabled: true, provider: 'recaptcha', siteKey: 'g-key', language: 'pt-br', invisible: false,
        script: 'https://www.google.com/recaptcha/api.js?render=explicit&hl=pt-BR&onload={onload}', global: 'grecaptcha',
        field: 'captcha_token', action: 'submit',
    },
    recaptcha_v3: {
        enabled: true, provider: 'recaptcha_v3', siteKey: 'v3 key', language: 'pt-br', invisible: true,
        script: 'https://www.google.com/recaptcha/api.js?hl=pt-BR&render={siteKey}&onload={onload}', global: 'grecaptcha',
        field: 'captcha_token', action: 'submit',
    },
}

export const tick = () => new Promise((resolve) => setTimeout(resolve, 5))

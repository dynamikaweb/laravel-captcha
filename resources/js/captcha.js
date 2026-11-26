/**
 * Núcleo do captcha para frontends em JavaScript, sem dependências e sem framework.
 *
 * Recebe a configuração gerada por Captcha::clientConfig() no Laravel e conversa direto com a API oficial de cada
 * serviço (turnstile.render, hcaptcha.render, grecaptcha.render / grecaptcha.execute), carregando o script deles
 * sob demanda. Não precisa de biblioteca npm de nenhum serviço.
 *
 *   const captcha = createCaptcha(elemento, config, { onToken: (token) => (form.captcha_token = token) })
 *   form.captcha_token = await captcha.execute()   // antes de enviar (obrigatório no reCAPTCHA v3)
 *   captcha.reset()                                 // depois de um envio recusado: o token só vale uma vez
 *   captcha.destroy()                               // ao desmontar a tela
 */

const scripts = {}

/** Carrega (uma vez por serviço) o script oficial e devolve o objeto global da API. */
export function loadCaptcha(config) {
    const existing = window[config.global]
    if (existing && typeof existing.render === 'function' && !scripts[config.provider]) {
        return (scripts[config.provider] = Promise.resolve(existing))
    }

    return (scripts[config.provider] ??= new Promise((resolve, reject) => {
        const callback = '__captchaOnload_' + config.provider.replace(/\W/g, '_')
        window[callback] = () => {
            delete window[callback]
            resolve(window[config.global])
        }

        const tag = document.createElement('script')
        tag.src = config.script
            .replace('{onload}', callback)
            .replace('{siteKey}', encodeURIComponent(config.siteKey))
        tag.async = true
        tag.defer = true
        tag.onerror = () => {
            delete scripts[config.provider]
            reject(new Error('Não foi possível carregar o script do captcha (' + config.provider + ').'))
        }
        document.head.appendChild(tag)
    }))
}

/**
 * Cria um captcha. Nos serviços visíveis, desenha o widget dentro de `element`; no reCAPTCHA v3 (invisível), não desenha
 * nada e gera o token em execute(). Com o captcha desativado (config.enabled === false), tudo vira operação vazia e
 * execute() devolve ''.
 *
 * @param {HTMLElement|null} element
 * @param {{enabled: boolean, provider?: string, siteKey?: string, language?: string, invisible?: boolean, script?: string, global?: string, action?: string}} config
 * @param {{onToken?: (token: string) => void, onExpire?: () => void, onError?: (error: unknown) => void, action?: string}} [options]
 */
export function createCaptcha(element, config, options = {}) {
    const { onToken = () => {}, onExpire = () => {}, onError = () => {} } = options
    const action = options.action || config.action || 'submit'

    if (!config || !config.enabled) {
        return { ready: Promise.resolve(), execute: async () => '', reset() {}, destroy() {} }
    }

    let api = null
    let widgetId = null
    let token = ''
    let destroyed = false

    const setToken = (value) => {
        token = value || ''
        onToken(token)
    }

    const ready = loadCaptcha(config).then((loaded) => {
        api = loaded
        if (destroyed || config.invisible) return

        if (!element) throw new Error('O captcha precisa de um elemento para desenhar o widget.')

        const target = document.createElement('div')
        element.replaceChildren(target)
        widgetId = api.render(target, {
            sitekey: config.siteKey,
            language: config.language,
            callback: setToken,
            'expired-callback': () => {
                setToken('')
                onExpire()
            },
            'error-callback': (code) => {
                setToken('')
                onError(code)
            },
        })
    })
    ready.catch(onError)

    return {
        /** Resolve quando o script carregou e o widget foi desenhado. */
        ready,

        /**
         * Token para enviar ao servidor. No reCAPTCHA v3 gera um token novo a cada chamada (vale 2 minutos, por isso
         * é chamado no envio, nunca ao montar a tela); nos visíveis devolve o token atual ('' se ainda não resolvido).
         */
        async execute() {
            await ready
            if (!config.invisible) return token

            const fresh = await new Promise((resolve, reject) => {
                api.ready(() => api.execute(config.siteKey, { action }).then(resolve, reject))
            })
            setToken(fresh)
            return fresh
        },

        /** Limpa o token e reinicia o widget (necessário depois de um envio recusado). */
        reset() {
            setToken('')
            if (api && widgetId !== null && !config.invisible) {
                try {
                    api.reset(widgetId)
                } catch (e) {
                    // widget já removido da página
                }
            }
        },

        /** Remove o widget (ao desmontar o componente). */
        destroy() {
            destroyed = true
            if (api && widgetId !== null && typeof api.remove === 'function') {
                try {
                    api.remove(widgetId)
                } catch (e) {
                }
            }
            widgetId = null
            if (element) element.replaceChildren()
        },
    }
}

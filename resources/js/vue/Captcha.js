/**
 * Componente Vue 3 do captcha. Um só componente para Turnstile, hCaptcha, reCAPTCHA v2 e v3: o serviço vem da
 * configuração do Laravel (Captcha::clientConfig()), então trocar de serviço não muda o código Vue.
 *
 *   <Captcha v-model="form.captcha_token" :config="captchaConfig" ref="captcha" />
 *
 *   async function enviar() {
 *       form.captcha_token = await captcha.value.execute()   // gera o token no v3; nos visíveis devolve o atual
 *       try { await axios.post('/contato', form) }
 *       catch (e) { captcha.value.reset() }                   // o token só vale uma vez
 *   }
 *
 * Escrito com função de renderização (sem arquivo .vue) para funcionar sem compilador de templates.
 */
import { defineComponent, h, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { createCaptcha } from '../captcha.js'

export default defineComponent({
    name: 'Captcha',

    props: {
        /** Resultado de Captcha::clientConfig(). */
        config: { type: Object, required: true },
        /** Token (use com v-model). */
        modelValue: { type: String, default: '' },
        /** Ação informada ao reCAPTCHA v3 (aparece no painel do Google). */
        action: { type: String, default: null },
    },

    emits: ['update:modelValue', 'expired', 'error'],

    setup(props, { emit, expose }) {
        const element = ref(null)
        let captcha = null

        const mount = () => {
            captcha?.destroy()
            captcha = createCaptcha(element.value, props.config, {
                action: props.action,
                onToken: (token) => emit('update:modelValue', token),
                onExpire: () => emit('expired'),
                onError: (error) => emit('error', error),
            })
        }

        onMounted(mount)
        onBeforeUnmount(() => captcha?.destroy())
        // Ao trocar de serviço ou de chave (ex.: configuração recarregada), desenha de novo.
        watch(() => [props.config?.enabled, props.config?.provider, props.config?.siteKey, props.config?.invisible], mount, { flush: 'post' })

        expose({
            /** Token para enviar; no reCAPTCHA v3 gera um novo a cada chamada. */
            execute: () => (captcha ? captcha.execute() : Promise.resolve('')),
            /** Limpa e reinicia o widget depois de um envio recusado. */
            reset: () => captcha?.reset(),
            /** Resolve quando o widget está pronto. */
            ready: () => captcha?.ready ?? Promise.resolve(),
        })

        return () => (props.config?.enabled && !props.config.invisible ? h('div', { ref: element, class: 'captcha-field' }) : null)
    },
})

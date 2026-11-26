<?php

return [
    'missing' => 'Confirme a verificação de segurança ("não sou um robô") antes de enviar.',
    'missing_invisible' => 'A verificação de segurança não foi concluída. Recarregue a página e envie novamente (bloqueadores de anúncio podem impedir a verificação).',
    'failed' => 'A verificação de segurança falhou ou expirou. Confirme novamente e reenvie.',
    'low_score' => 'Não conseguimos confirmar que este envio foi feito por uma pessoa. Aguarde alguns instantes e tente novamente.',
    'unavailable' => 'Não foi possível confirmar a verificação de segurança agora. Tente novamente em instantes.',
    'decimal_separator' => ',',

    'labels' => [
        'disabled' => 'Desativado',
        'recaptcha_v3' => 'Google reCAPTCHA v3 (invisível)',
    ],

    'test' => [
        'ok' => 'Captcha funcionando: o serviço confirmou a verificação com estas chaves:host:score. Salve para aplicar no site.',
        'host' => ' (domínio :host)',
        'score' => ', nota :score',
        'low_score' => 'As chaves estão corretas, mas a nota desta verificação foi :score, abaixo do mínimo de :min. Visitantes com nota assim teriam o envio recusado.',
        'unavailable' => 'Não foi possível falar com o serviço a partir do servidor (rede ou firewall bloqueando a saída).',
        'invalid_secret' => 'Chave secreta inválida para este serviço.',
        'mismatch' => 'A chave secreta não pertence à mesma conta/site da chave pública.',
        'expired' => 'O token expirou ou já foi usado. Gere a verificação de novo.',
        'rejected' => 'O serviço recusou a verificação (:codes). Confira se a chave secreta é a par da chave pública.',

        'button' => 'Exibir captcha de teste',
        'hint' => 'Resolva o captcha que aparecer: o servidor confere o resultado com a chave secreta.',
        'choose_provider' => 'Escolha o serviço de captcha.',
        'missing_site_key' => 'Informe a chave pública.',
        'script_failed' => 'Não foi possível carregar o script do serviço (bloqueado pela rede ou por extensão do navegador?).',
        'site_key_rejected' => 'O serviço recusou a chave pública, ou este domínio (:host) não está autorizado para ela.',
        'solve' => 'Resolva o captcha acima. Se o quadro mostrar erro, a chave pública ou o domínio cadastrado no serviço estão incorretos.',
        'invisible_running' => 'Gerando a verificação invisível...',
        'invisible_rejected' => 'O Google recusou a chave pública. Confira se ela é de reCAPTCHA v3 e se o domínio (:host) está cadastrado.',
        'reload' => 'O script do Google já foi carregado com outra versão ou chave nesta página. Recarregue a página (F5) e teste de novo.',
        'checking' => 'Conferindo com o serviço...',
        'too_many' => 'Muitos testes seguidos. Aguarde um minuto.',
        'no_response' => 'O teste não respondeu (HTTP :status). Tente novamente.',
        'network' => 'Não foi possível executar o teste. Verifique sua conexão.',
    ],
];

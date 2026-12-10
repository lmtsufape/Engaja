<?php

return [
    'default_origin' => 'https://www.alfaejabrasil.org.br',

    'participante_tag' => 'Como Alfabetizar com Paulo Freire',

    'modalidades' => [
        'interativa' => [
            'label' => 'Modalidade Interativa',
            'descricao' => 'Com videoaulas gravadas, interações na plataforma, lives ampliadas e participação na criação de e-books.',
            'redirect_url' => env('CAPF_REDIRECT_INTERATIVA_URL', '{CAPF_IFRAME_ALLOWED_ORIGINS}/confirmacao-inscricao-interativa'),
        ],
        'autoformacao' => [
            'label' => 'Modalidade Autoformação',
            'descricao' => 'Com acesso a 2 lives de orientação geral e dúvidas.',
            'redirect_url' => env('CAPF_REDIRECT_AUTOFORMACAO_URL', '{CAPF_IFRAME_ALLOWED_ORIGINS}/confirmacao-inscricao-autoformacao'),
        ],
    ],

    'termos_url' => env('CAPF_TERMOS_URL', '#'),

    'iframe_allowed_origins' => array_values(array_filter(
        preg_split('/[\s,]+/', (string) env('CAPF_IFRAME_ALLOWED_ORIGINS', '')) ?: []
    )),

    'token_ttl_minutes' => (int) env('CAPF_FORM_TOKEN_TTL', 240),

    'recaptcha' => [
        'site_key' => env('CAPF_RECAPTCHA_SITE_KEY', ''),
        'secret_key' => env('CAPF_RECAPTCHA_SECRET_KEY', ''),
        'verify_url' => 'https://www.google.com/recaptcha/api/siteverify',
    ],

    'mensagem_confirmacao' => [
        'titulo' => 'Inscrição realizada com sucesso!',
        'descricao' => 'Seu cadastro no curso Como Alfabetizar com Paulo Freire foi concluído. Você receberá no e-mail informado uma notificação assim que o seu acesso estiver disponível na plataforma.',
    ],
];

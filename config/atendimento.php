<?php

/*
 * Caixa de atendimento omnichannel. WhatsApp, Instagram Direct e Messenger chegam pelo webhook da Meta
 * (POST /webhooks/meta, assinado com o segredo do app); o Suporte do site e do app vem da API de gestão
 * do site (config/freeflex.php). Canal sem credencial fica desligado para envio.
 */
return [
    'meta' => [
        'graph_url' => 'https://graph.facebook.com',
        'versao' => env('META_GRAPH_VERSION', 'v25.0'),

        // Segredo do app (confere a assinatura X-Hub-Signature-256) e o token de verificação escolhido no painel da Meta.
        'app_secret' => env('META_APP_SECRET'),
        'verify_token' => env('META_WEBHOOK_VERIFY_TOKEN'),

        // WhatsApp Business (Cloud API): o mesmo número que o site usa para os avisos.
        'whatsapp_phone_number_id' => env('META_WHATSAPP_PHONE_NUMBER_ID'),
        'whatsapp_token' => env('META_WHATSAPP_TOKEN'),

        // Página do Facebook (Messenger) e Instagram profissional ligado a ela: o token da página responde os dois.
        'page_token' => env('META_PAGE_TOKEN'),
        'instagram_token' => env('META_INSTAGRAM_TOKEN'),
    ],

    // Fora desta janela depois da última mensagem da pessoa, a Meta não aceita resposta livre.
    'janela_resposta_horas' => 24,

    'timeout' => 20,

    // Mensagens do site buscadas por chamada; a sincronização repete enquanto houver mais.
    'site_lote' => 200,
    'site_max_lotes' => 10,
];

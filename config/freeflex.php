<?php

/*
 * Conexão com a API de gestão do site FreeFlex (FreeFlex9/freeflex2.0, rotas /api/gestao/v1).
 * A chave é a mesma GESTAO_API_TOKEN configurada no .env do site.
 */
return [
    'url' => rtrim((string) env('FREEFLEX_API_URL', ''), '/'),

    'token' => env('FREEFLEX_API_TOKEN'),

    'timeout' => (int) env('FREEFLEX_API_TIMEOUT', 60),

    'fuso' => 'America/Sao_Paulo',
];

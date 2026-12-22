<?php

namespace App\Http\Controllers\Atendimento;

use App\Http\Controllers\Controller;
use App\Services\Atendimento\WebhookMetaService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Webhook do app da Meta (WhatsApp, Instagram e Messenger). Sem login: vale a assinatura do app. */
class WebhookMetaController extends Controller
{
    /** Verificação do painel da Meta: devolve o hub.challenge quando o token confere. */
    public function verificar(Request $request): Response
    {
        $token = (string) config('atendimento.meta.verify_token');

        // O PHP troca o ponto de "hub.mode" por "_" na query string.
        $valido = $request->query('hub_mode') === 'subscribe'
            && $token !== ''
            && hash_equals($token, (string) $request->query('hub_verify_token'));

        return $valido ? response((string) $request->query('hub_challenge'), 200) : response('Token de verificação inválido.', 403);
    }

    public function receber(Request $request, WebhookMetaService $webhook): Response
    {
        if (! WebhookMetaService::assinaturaValida($request->getContent(), $request->header('X-Hub-Signature-256'))) {
            return response('Assinatura inválida.', 403);
        }

        $webhook->processar($request->json()->all());

        return response('EVENT_RECEIVED', 200);
    }
}

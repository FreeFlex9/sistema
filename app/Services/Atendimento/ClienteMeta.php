<?php

namespace App\Services\Atendimento;

use App\Support\Canais;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Envio pela Graph API da Meta: WhatsApp Cloud API e Send API do Messenger/Instagram. */
class ClienteMeta
{
    /** @return string id da mensagem na Meta */
    public function enviar(string $canal, string $destinatario, string $texto): string
    {
        return match ($canal) {
            Canais::WHATSAPP => $this->enviarWhatsapp($destinatario, $texto),
            Canais::MESSENGER => $this->enviarSendApi($this->token('page_token', 'Messenger'), $destinatario, $texto),
            Canais::INSTAGRAM => $this->enviarSendApi(
                config('atendimento.meta.instagram_token') ?: $this->token('page_token', 'Instagram'), $destinatario, $texto,
            ),
        };
    }

    /** Nome público de quem escreveu no Instagram ou no Messenger (melhor esforço: sem permissão, fica sem nome). */
    public function nomePerfil(string $canal, string $idPessoa): ?string
    {
        $token = $canal === Canais::INSTAGRAM
            ? (config('atendimento.meta.instagram_token') ?: config('atendimento.meta.page_token'))
            : config('atendimento.meta.page_token');

        if (! $token) {
            return null;
        }

        try {
            $resposta = $this->http($token)->get($idPessoa, ['fields' => $canal === Canais::INSTAGRAM ? 'name,username' : 'name']);
        } catch (Throwable) {
            return null;
        }

        if (! $resposta->successful()) {
            return null;
        }

        return $resposta->json('name') ?: ($resposta->json('username') ? '@'.$resposta->json('username') : null);
    }

    private function enviarWhatsapp(string $numero, string $texto): string
    {
        $telefoneId = (string) config('atendimento.meta.whatsapp_phone_number_id');

        if ($telefoneId === '') {
            throw new CanalIndisponivelException('Configure META_WHATSAPP_PHONE_NUMBER_ID e META_WHATSAPP_TOKEN para responder pelo WhatsApp.');
        }

        $resposta = $this->post($this->token('whatsapp_token', 'WhatsApp'), $telefoneId.'/messages', [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $numero,
            'type' => 'text',
            'text' => ['preview_url' => false, 'body' => $texto],
        ]);

        return (string) $resposta->json('messages.0.id');
    }

    private function enviarSendApi(string $token, string $idPessoa, string $texto): string
    {
        $resposta = $this->post($token, 'me/messages', [
            'recipient' => ['id' => $idPessoa],
            'messaging_type' => 'RESPONSE',
            'message' => ['text' => $texto],
        ]);

        return (string) $resposta->json('message_id');
    }

    /** @param  array<string, mixed>  $dados */
    private function post(string $token, string $caminho, array $dados): Response
    {
        try {
            $resposta = $this->http($token)->post($caminho, $dados);
        } catch (ConnectionException $e) {
            throw new CanalIndisponivelException('Não foi possível falar com a Meta: '.$e->getMessage(), previous: $e);
        }

        if (! $resposta->successful()) {
            throw new CanalIndisponivelException(self::erro($resposta));
        }

        return $resposta;
    }

    private function http(string $token): PendingRequest
    {
        $base = rtrim((string) config('atendimento.meta.graph_url'), '/').'/'.config('atendimento.meta.versao').'/';

        return Http::baseUrl($base)->withToken($token)->acceptJson()->timeout((int) config('atendimento.timeout'));
    }

    private function token(string $chave, string $canal): string
    {
        $token = (string) config('atendimento.meta.'.$chave);

        if ($token === '') {
            throw new CanalIndisponivelException("O {$canal} não está configurado no sistema (falta o token da Meta no .env).");
        }

        return $token;
    }

    private static function erro(Response $resposta): string
    {
        $codigo = $resposta->json('error.code');
        $mensagem = $resposta->json('error.message') ?? 'erro '.$resposta->status();

        return match (true) {
            in_array($codigo, [131047, 10], true) => 'A Meta só aceita resposta até 24 h depois da última mensagem da pessoa.',
            $codigo === 190 => 'O token da Meta expirou ou é inválido. Gere outro no painel da Meta.',
            default => 'A Meta recusou o envio: '.$mensagem,
        };
    }
}

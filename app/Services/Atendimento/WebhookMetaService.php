<?php

namespace App\Services\Atendimento;

use App\Models\Mensagem;
use App\Support\Canais;
use Illuminate\Support\Carbon;

/**
 * Lê o webhook da Meta: WhatsApp (`whatsapp_business_account`), Instagram (`instagram`) e Messenger (`page`).
 * Mensagens da pessoa entram como `entrada`; o que a equipe responde direto no app do canal (eco) entra como `saida`.
 * Os status do WhatsApp (entregue, lida, falhou) atualizam as mensagens enviadas pelo sistema.
 */
class WebhookMetaService
{
    /** @var array<string, string> */
    private const TIPOS_SEM_TEXTO = [
        'image' => 'Imagem',
        'video' => 'Vídeo',
        'audio' => 'Áudio',
        'document' => 'Documento',
        'sticker' => 'Figurinha',
        'location' => 'Localização',
        'contacts' => 'Contato',
        'file' => 'Arquivo',
        'share' => 'Compartilhamento',
        'story_mention' => 'Menção no story',
        'reel' => 'Reel',
        'ig_reel' => 'Reel',
    ];

    public function __construct(private CaixaAtendimentoService $caixa, private ClienteMeta $meta) {}

    /** Assinatura X-Hub-Signature-256 = sha256 HMAC do corpo com o segredo do app. */
    public static function assinaturaValida(string $corpo, ?string $assinatura): bool
    {
        $segredo = (string) config('atendimento.meta.app_secret');

        if ($segredo === '' || ! $assinatura || ! str_starts_with($assinatura, 'sha256=')) {
            return false;
        }

        return hash_equals('sha256='.hash_hmac('sha256', $corpo, $segredo), $assinatura);
    }

    /** @param  array<string, mixed>  $evento */
    public function processar(array $evento): int
    {
        return match ($evento['object'] ?? null) {
            'whatsapp_business_account' => $this->whatsapp($evento['entry'] ?? []),
            'instagram' => $this->sendApi(Canais::INSTAGRAM, $evento['entry'] ?? []),
            'page' => $this->sendApi(Canais::MESSENGER, $evento['entry'] ?? []),
            default => 0,
        };
    }

    /** @param  list<array<string, mixed>>  $entradas */
    private function whatsapp(array $entradas): int
    {
        $gravadas = 0;

        foreach ($entradas as $entrada) {
            foreach ($entrada['changes'] ?? [] as $mudanca) {
                $valor = $mudanca['value'] ?? [];
                $nomes = collect($valor['contacts'] ?? [])->mapWithKeys(fn ($c) => [(string) ($c['wa_id'] ?? '') => $c['profile']['name'] ?? null]);

                foreach ($valor['messages'] ?? [] as $msg) {
                    $numero = (string) ($msg['from'] ?? '');

                    if ($numero === '') {
                        continue;
                    }

                    $gravada = $this->caixa->receber(
                        Canais::WHATSAPP,
                        $numero,
                        ['nome' => $nomes[$numero] ?? null, 'telefone' => $numero],
                        Mensagem::ENTRADA,
                        $this->textoWhatsapp($msg),
                        self::quando($msg['timestamp'] ?? null),
                        $msg['id'] ?? null,
                    );
                    $gravadas += $gravada ? 1 : 0;
                }

                foreach ($valor['statuses'] ?? [] as $status) {
                    $this->statusWhatsapp($status);
                }
            }
        }

        return $gravadas;
    }

    /** @param  list<array<string, mixed>>  $entradas */
    private function sendApi(string $canal, array $entradas): int
    {
        $gravadas = 0;

        foreach ($entradas as $entrada) {
            foreach ($entrada['messaging'] ?? [] as $evento) {
                $msg = $evento['message'] ?? null;

                if (! is_array($msg) || ! empty($msg['is_deleted']) || ! empty($msg['is_unsupported'])) {
                    continue;
                }

                $eco = ! empty($msg['is_echo']);
                $pessoa = (string) ($eco ? ($evento['recipient']['id'] ?? '') : ($evento['sender']['id'] ?? ''));

                if ($pessoa === '') {
                    continue;
                }

                $gravada = $this->caixa->receber(
                    $canal,
                    $pessoa,
                    ['nome' => $eco ? null : $this->meta->nomePerfil($canal, $pessoa)],
                    $eco ? Mensagem::SAIDA : Mensagem::ENTRADA,
                    $this->textoSendApi($msg),
                    self::quando(isset($evento['timestamp']) ? intdiv((int) $evento['timestamp'], 1000) : null),
                    $msg['mid'] ?? null,
                );
                $gravadas += $gravada ? 1 : 0;
            }
        }

        return $gravadas;
    }

    /** @param  array<string, mixed>  $msg */
    private function textoWhatsapp(array $msg): string
    {
        $tipo = $msg['type'] ?? 'text';

        $texto = match ($tipo) {
            'text' => $msg['text']['body'] ?? null,
            'button' => $msg['button']['text'] ?? null,
            'interactive' => $msg['interactive']['button_reply']['title'] ?? $msg['interactive']['list_reply']['title'] ?? null,
            'reaction' => isset($msg['reaction']['emoji']) ? 'Reagiu com '.$msg['reaction']['emoji'] : null,
            default => $msg[$tipo]['caption'] ?? null,
        };

        if ($tipo !== 'text' && isset(self::TIPOS_SEM_TEXTO[$tipo])) {
            return '['.self::TIPOS_SEM_TEXTO[$tipo].']'.($texto ? ' '.$texto : '');
        }

        return $texto ?: '[Mensagem sem texto]';
    }

    /** @param  array<string, mixed>  $msg */
    private function textoSendApi(array $msg): string
    {
        $texto = $msg['text'] ?? null;
        $anexos = collect($msg['attachments'] ?? [])
            ->map(fn ($a) => '['.(self::TIPOS_SEM_TEXTO[$a['type'] ?? ''] ?? 'Anexo').']')
            ->implode(' ');

        return trim($anexos.' '.($texto ?? '')) ?: '[Mensagem sem texto]';
    }

    /** @param  array<string, mixed>  $status */
    private function statusWhatsapp(array $status): void
    {
        $situacao = match ($status['status'] ?? null) {
            'sent' => 'enviada',
            'delivered' => 'entregue',
            'read' => 'lida',
            'failed' => 'falhou',
            default => null,
        };

        if (! $situacao || empty($status['id'])) {
            return;
        }

        $mensagem = Mensagem::where('id_externo', $status['id'])->where('direcao', Mensagem::SAIDA)->first();

        if (! $mensagem || ($mensagem->status_envio === 'lida' && $situacao !== 'falhou')) {
            return;
        }

        $mensagem->forceFill([
            'status_envio' => $situacao,
            'erro' => $situacao === 'falhou' ? mb_substr((string) ($status['errors'][0]['title'] ?? 'Falha na entrega'), 0, 250) : null,
        ])->save();
    }

    private static function quando(int|string|null $timestamp): Carbon
    {
        return $timestamp ? Carbon::createFromTimestamp((int) $timestamp) : now();
    }
}

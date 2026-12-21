<?php

namespace App\Services\Atendimento;

use App\Models\Conversa;
use App\Models\Mensagem;
use App\Models\User;
use App\Services\Site\ClienteApiSite;
use App\Services\Site\SiteIndisponivelException;
use App\Support\Canais;
use Illuminate\Support\Facades\DB;

/** A equipe responde pela caixa: a mensagem sai pelo mesmo canal em que a pessoa escreveu. */
class RespostaService
{
    public function __construct(private ClienteMeta $meta, private ClienteApiSite $site) {}

    /** @throws CanalIndisponivelException quando o canal recusa ou a janela de 24 h fechou */
    public function responder(Conversa $conversa, User $atendente, string $texto): Mensagem
    {
        if (! $conversa->podeResponder()) {
            throw new CanalIndisponivelException('Passaram 24 h desde a última mensagem da pessoa: o '.Canais::ROTULOS[$conversa->canal].' só aceita resposta depois que ela escrever de novo.');
        }

        $mensagem = $conversa->canal === Canais::SITE
            ? $this->responderSite($conversa, $atendente, $texto)
            : $this->responderMeta($conversa, $atendente, $texto);

        $conversa->forceFill([
            'nao_lidas' => 0,
            'user_id' => $conversa->user_id ?? $atendente->id,
            'status' => 'pendente',
        ]);
        $conversa->registrar($mensagem);

        return $mensagem;
    }

    private function responderMeta(Conversa $conversa, User $atendente, string $texto): Mensagem
    {
        $idExterno = $this->meta->enviar($conversa->canal, $conversa->chave_externa, $texto);

        return $conversa->mensagens()->create([
            'direcao' => Mensagem::SAIDA,
            'texto' => $texto,
            'user_id' => $atendente->id,
            'id_externo' => $idExterno ?: null,
            'status_envio' => 'enviada',
            'enviada_em' => now(),
        ]);
    }

    /** A sincronização pode trazer a mesma mensagem antes de gravarmos: o id do site evita a duplicata. */
    private function responderSite(Conversa $conversa, User $atendente, string $texto): Mensagem
    {
        try {
            $enviada = $this->site->responderAtendimento($conversa->site_tipo, (int) $conversa->site_id, $conversa->site_demanda_id, $texto);
        } catch (SiteIndisponivelException $e) {
            throw new CanalIndisponivelException($e->getMessage(), previous: $e);
        }

        return DB::transaction(fn () => Mensagem::updateOrCreate(
            ['site_mensagem_id' => (int) $enviada['id']],
            [
                'conversa_id' => $conversa->id,
                'direcao' => Mensagem::SAIDA,
                'texto' => $texto,
                'user_id' => $atendente->id,
                'status_envio' => 'enviada',
                'enviada_em' => isset($enviada['enviada_em']) ? $enviada['enviada_em'] : now(),
            ],
        ));
    }
}

<?php

namespace App\Services\Atendimento;

use App\Models\Contato;
use App\Models\Conversa;
use App\Models\Mensagem;
use App\Support\Telefone;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Entrada única dos canais: acha (ou cria) o contato e a conversa e grava a mensagem sem duplicar.
 * O mesmo contato junta WhatsApp (telefone), Instagram/Messenger (quando o telefone ou e-mail é informado)
 * e o cadastro do site (prestador ou empresa).
 */
class CaixaAtendimentoService
{
    /**
     * @param  array{nome?: ?string, telefone?: ?string, email?: ?string, site_tipo?: ?string, site_id?: ?int}  $pessoa
     * @param  array<string, mixed>  $conversaExtra  colunas do site (tipo, id e demanda) para conversas do Suporte
     */
    public function receber(
        string $canal,
        string $chaveExterna,
        array $pessoa,
        string $direcao,
        string $texto,
        Carbon $enviadaEm,
        ?string $idExterno = null,
        ?int $siteMensagemId = null,
        array $conversaExtra = [],
    ): ?Mensagem {
        return DB::transaction(function () use ($canal, $chaveExterna, $pessoa, $direcao, $texto, $enviadaEm, $idExterno, $siteMensagemId, $conversaExtra) {
            if ($siteMensagemId !== null && Mensagem::where('site_mensagem_id', $siteMensagemId)->exists()) {
                return null;
            }

            $conversa = Conversa::where('canal', $canal)->where('chave_externa', $chaveExterna)->lockForUpdate()->first();

            if ($conversa && $idExterno !== null && $conversa->mensagens()->where('id_externo', $idExterno)->exists()) {
                return null;
            }

            if (! $conversa) {
                $conversa = Conversa::create([
                    'contato_id' => $this->contato($pessoa)->id,
                    'canal' => $canal,
                    'chave_externa' => $chaveExterna,
                    ...$conversaExtra,
                ]);
            } elseif ($conversaExtra !== []) {
                $conversa->fill($conversaExtra);
            }

            $mensagem = $conversa->mensagens()->create([
                'direcao' => $direcao,
                'texto' => $texto,
                'id_externo' => $idExterno,
                'site_mensagem_id' => $siteMensagemId,
                'status_envio' => $direcao === Mensagem::SAIDA ? 'enviada' : null,
                'enviada_em' => $enviadaEm,
            ]);

            $conversa->registrar($mensagem);

            return $mensagem;
        });
    }

    /**
     * Contato pelo cadastro do site, depois pelo telefone e pelo e-mail. Completa o que faltava.
     *
     * @param  array{nome?: ?string, telefone?: ?string, email?: ?string, site_tipo?: ?string, site_id?: ?int}  $pessoa
     */
    public function contato(array $pessoa): Contato
    {
        $telefone = Telefone::normalizar($pessoa['telefone'] ?? null);
        $email = isset($pessoa['email']) && $pessoa['email'] !== '' ? mb_strtolower(trim($pessoa['email'])) : null;
        $siteTipo = $pessoa['site_tipo'] ?? null;
        $siteId = $pessoa['site_id'] ?? null;

        $contato = null;

        if ($siteTipo && $siteId) {
            $contato = Contato::where('site_tipo', $siteTipo)->where('site_id', $siteId)->first();
        }

        $semCadastro = fn ($q) => $siteTipo && $siteId ? $q->whereNull('site_id') : $q;

        if (! $contato && $telefone) {
            $contato = Contato::whereIn('telefone', Telefone::variantes($telefone))->where($semCadastro)->orderBy('id')->first();
        }

        if (! $contato && $email) {
            $contato = Contato::where('email', $email)->where($semCadastro)->orderBy('id')->first();
        }

        $contato ??= new Contato;
        $contato->nome = $contato->site_id ? ($pessoa['nome'] ?? $contato->nome) : ($contato->nome ?: ($pessoa['nome'] ?? null));
        $contato->telefone ??= $telefone;
        $contato->email ??= $email;

        if ($siteTipo && $siteId) {
            $contato->site_tipo = $siteTipo;
            $contato->site_id = $siteId;
        }

        $contato->save();

        return $contato;
    }
}

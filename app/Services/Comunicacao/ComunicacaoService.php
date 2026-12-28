<?php

namespace App\Services\Comunicacao;

use App\Models\ConversaInterna;
use App\Models\MensagemInterna;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Regras da comunicação interna. O mural geral avisa todos; o pedido a uma área avisa quem é da área de destino,
 * da de origem e quem já escreveu nele; a conversa direta avisa as duas pessoas.
 */
class ComunicacaoService
{
    /** @return list<string> as áreas em que a pessoa atua, que recebem os pedidos como dela */
    public function areasDe(User $user): array
    {
        return $user->areasPermitidas();
    }

    public function geral(): ConversaInterna
    {
        return ConversaInterna::firstOrCreate(['chave' => 'geral'], ['tipo' => ConversaInterna::GERAL, 'assunto' => 'Toda a equipe']);
    }

    /** @param  list<array<string, mixed>>  $resultados */
    public function pedirParaArea(User $autor, string $destino, ?string $origem, string $assunto, ?string $texto, array $resultados = []): ConversaInterna
    {
        return DB::transaction(function () use ($autor, $destino, $origem, $assunto, $texto, $resultados) {
            $conversa = ConversaInterna::create([
                'tipo' => ConversaInterna::AREA, 'area_origem' => $origem, 'area_destino' => $destino,
                'assunto' => $assunto, 'user_id' => $autor->id,
            ]);
            $this->enviar($conversa, $autor, $texto, $resultados);

            return $conversa;
        });
    }

    /** Abre a conversa entre as duas pessoas, sempre a mesma. */
    public function direta(User $autor, User $outra): ConversaInterna
    {
        $ids = [$autor->id, $outra->id];
        sort($ids);

        $conversa = ConversaInterna::firstOrCreate(
            ['chave' => 'direta:'.implode('-', $ids)],
            ['tipo' => ConversaInterna::DIRETA, 'user_id' => $autor->id],
        );

        foreach ($ids as $id) {
            $conversa->participantes()->firstOrCreate(['user_id' => $id], ['acompanha' => true]);
        }

        return $conversa;
    }

    /**
     * Mensagem nova reabre o pedido resolvido. Sem autor, é um aviso automático do sistema.
     *
     * @param  list<array<string, mixed>>  $resultados
     */
    public function enviar(ConversaInterna $conversa, ?User $autor, ?string $texto, array $resultados = []): MensagemInterna
    {
        return DB::transaction(function () use ($conversa, $autor, $texto, $resultados) {
            $mensagem = $conversa->mensagens()->create([
                'user_id' => $autor?->id, 'automatica' => $autor === null, 'texto' => $texto, 'resultados' => $resultados ?: null,
            ]);
            $conversa->update(['ultima_mensagem_em' => $mensagem->created_at, 'resolvida_em' => null]);

            if ($autor) {
                $conversa->participantes()->updateOrCreate(['user_id' => $autor->id], ['acompanha' => true, 'ultima_lida_id' => $mensagem->id]);
            }

            return $mensagem;
        });
    }

    public function marcarLida(ConversaInterna $conversa, User $user): void
    {
        $ultima = (int) $conversa->mensagens()->max('id');
        $participante = $conversa->participantes()->firstOrCreate(['user_id' => $user->id]);

        if ($ultima > (int) $participante->ultima_lida_id) {
            $participante->update(['ultima_lida_id' => $ultima]);
        }
    }

    /** Quem trata o pedido: a área de destino, a de origem e quem já participa. */
    public function podeResolver(ConversaInterna $conversa, User $user): bool
    {
        return $conversa->tipo === ConversaInterna::AREA && (
            array_intersect([$conversa->area_destino, $conversa->area_origem], $this->areasDe($user)) !== []
            || $conversa->participantes()->where('user_id', $user->id)->where('acompanha', true)->exists()
        );
    }

    /** @return array<int, int> mensagens não lidas por conversa, só das que avisam a pessoa */
    public function naoLidas(User $user, bool $semDiretas = false): array
    {
        $areas = $this->areasDe($user);

        return MensagemInterna::query()
            ->join('comunicacao_conversas as c', 'c.id', '=', 'comunicacao_mensagens.conversa_id')
            ->leftJoin('comunicacao_participantes as p', fn ($j) => $j->on('p.conversa_id', '=', 'c.id')->where('p.user_id', $user->id))
            ->where(fn ($q) => $q->whereNull('comunicacao_mensagens.user_id')->orWhere('comunicacao_mensagens.user_id', '!=', $user->id))
            ->whereRaw('comunicacao_mensagens.id > coalesce(p.ultima_lida_id, 0)')
            ->when($semDiretas, fn ($q) => $q->where('c.tipo', '!=', ConversaInterna::DIRETA))
            // Quem entrou agora na equipe não começa com o histórico todo como novidade.
            ->when($user->created_at, fn ($q, $desde) => $q->where('comunicacao_mensagens.created_at', '>=', $desde))
            ->where(fn ($q) => $q
                ->where('c.tipo', ConversaInterna::GERAL)
                ->orWhere('p.acompanha', true)
                ->orWhere(fn ($q) => $q->where('c.tipo', ConversaInterna::AREA)
                    ->where(fn ($q) => $q->whereIn('c.area_destino', $areas)->orWhereIn('c.area_origem', $areas))))
            ->groupBy('c.id')
            ->selectRaw('c.id as conversa, count(*) as total')
            ->pluck('total', 'conversa')
            ->map(fn ($total) => (int) $total)
            ->all();
    }
}

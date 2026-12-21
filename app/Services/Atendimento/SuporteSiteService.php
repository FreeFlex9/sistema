<?php

namespace App\Services\Atendimento;

use App\Models\Mensagem;
use App\Services\Site\ClienteApiSite;
use App\Support\Canais;
use Illuminate\Support\Carbon;

/**
 * Conversas de Suporte do site e do app (prestadores e empresas), trazidas da API de gestão do site.
 * A busca continua do último id já guardado, então rodar de novo não duplica.
 */
class SuporteSiteService
{
    public function __construct(private ClienteApiSite $site, private CaixaAtendimentoService $caixa) {}

    /** @return int mensagens novas gravadas */
    public function sincronizar(): int
    {
        $gravadas = 0;
        $apos = (int) Mensagem::max('site_mensagem_id');

        for ($lote = 0; $lote < (int) config('atendimento.site_max_lotes'); $lote++) {
            $resposta = $this->site->mensagensAtendimento($apos, (int) config('atendimento.site_lote'));

            foreach ($resposta['mensagens'] ?? [] as $mensagem) {
                $gravadas += $this->gravar($mensagem) ? 1 : 0;
            }

            $apos = max($apos, (int) ($resposta['ultimo_id'] ?? $apos));

            if (empty($resposta['tem_mais'])) {
                break;
            }
        }

        return $gravadas;
    }

    public static function chave(string $tipo, int $id, ?int $demandaId): string
    {
        return $tipo.':'.$id.($demandaId ? ':demanda:'.$demandaId : '');
    }

    /** @param  array<string, mixed>  $m */
    private function gravar(array $m): ?Mensagem
    {
        $conversa = $m['conversa'];
        $tipo = (string) $conversa['tipo'];
        $id = (int) $conversa['id'];
        $demandaId = isset($conversa['demanda_id']) ? (int) $conversa['demanda_id'] : null;
        $pessoa = $m['pessoa'] ?? [];

        return $this->caixa->receber(
            Canais::SITE,
            self::chave($tipo, $id, $demandaId),
            [...$pessoa, 'site_tipo' => $tipo, 'site_id' => $id],
            ($m['autor'] ?? 'pessoa') === 'suporte' ? Mensagem::SAIDA : Mensagem::ENTRADA,
            (string) $m['texto'],
            Carbon::parse($m['enviada_em']),
            siteMensagemId: (int) $m['id'],
            conversaExtra: [
                'site_tipo' => $tipo,
                'site_id' => $id,
                'site_demanda_id' => $demandaId,
                'site_demanda_titulo' => $conversa['demanda_titulo'] ?? null,
            ],
        );
    }
}

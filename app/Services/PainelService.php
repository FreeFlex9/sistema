<?php

namespace App\Services;

use App\Models\Estrategia;
use App\Models\HistoricoSituacao;
use App\Models\LeituraSite;
use App\Models\Meta;
use App\Support\Areas;
use Carbon\CarbonImmutable;

/**
 * Monta os painéis a partir das leituras guardadas do site: o de cada área (indicadores com comparação,
 * metas do mês, situação com evolução, séries, rankings e estratégias) e o geral de Gestão (GEROT).
 */
class PainelService
{
    public function __construct(
        private readonly NumerosMensaisService $numeros,
        private readonly LancamentosService $lancamentos,
    ) {}

    /** @return array<string, mixed>|null o relatório da área no período, como o site mandou */
    public function relatorio(string $area, string $periodo): ?array
    {
        return LeituraSite::where('periodo', $periodo)->first()?->area($area);
    }

    /** @return array<string, mixed> */
    public function area(string $area, string $periodo): array
    {
        $relatorio = $this->relatorio($area, $periodo);
        $leitura = LeituraSite::where('periodo', $periodo)->first();

        return [
            'relatorio' => $relatorio ? [
                ...$relatorio,
                'indicadores' => array_map(fn (array $i) => [...$i, 'variacao' => self::variacao($i)], $relatorio['indicadores'] ?? []),
                'situacao' => $this->comHistorico($area, $relatorio['situacao'] ?? []),
            ] : null,
            'buscada_em' => $leitura?->buscada_em?->toIso8601String(),
            'metas' => $this->metas($area),
            'numeros' => $this->numeros->area($area),
            'estrategias' => Estrategia::where('area', $area)->orderByRaw("CASE status WHEN 'em_andamento' THEN 0 WHEN 'planejada' THEN 1 WHEN 'pausada' THEN 2 ELSE 3 END")
                ->orderBy('prazo')->get()->map(fn (Estrategia $e) => self::estrategiaResumo($e))->all(),
        ];
    }

    /**
     * Metas da área comparadas com o valor de "Este mês".
     *
     * @return list<array<string, mixed>>
     */
    public function metas(string $area): array
    {
        $mes = $this->relatorio($area, 'mes');
        $indicadores = collect($mes['indicadores'] ?? [])->keyBy('chave');

        return Meta::where('area', $area)->orderBy('indicador')->get()->map(function (Meta $meta) use ($indicadores) {
            $indicador = $indicadores->get($meta->indicador);
            $valor = $indicador['valor'] ?? null;
            $melhor = $indicador['melhor'] ?? 'maior';

            return [
                'id' => $meta->id,
                'indicador' => $meta->indicador,
                'rotulo' => $indicador['rotulo'] ?? $meta->indicador,
                'formato' => $indicador['formato'] ?? 'numero',
                'melhor' => $melhor,
                'valor_alvo' => $meta->valor_alvo,
                'valor' => $valor,
                'atingida' => self::atingida($valor, $meta->valor_alvo, $melhor),
                'progresso' => self::progresso($valor, $meta->valor_alvo, $melhor),
            ];
        })->all();
    }

    /** @return array<string, mixed> painel de Gestão (GEROT) */
    public function geral(string $periodo): array
    {
        $leitura = LeituraSite::where('periodo', $periodo)->first();

        $areas = array_map(function (string $area) use ($leitura) {
            $relatorio = $leitura?->area($area);
            $metas = $this->metas($area);
            $estrategias = Estrategia::where('area', $area)->whereIn('status', Estrategia::ATIVAS)->get();

            return [
                'chave' => $area,
                'rotulo' => Areas::rotulo($area),
                'descricao' => Areas::TODAS[$area]['descricao'],
                'destaques' => collect($relatorio['indicadores'] ?? [])->where('destaque', true)
                    ->map(fn (array $i) => [...$i, 'variacao' => self::variacao($i)])->values()->all(),
                'numeros' => $area === 'financeiro' ? $this->lancamentos->resumo() : $this->numeros->resumo($area),
                'metas_total' => count($metas),
                'metas_atingidas' => collect($metas)->where('atingida', true)->count(),
                'estrategias_ativas' => $estrategias->count(),
                'estrategias_atrasadas' => $estrategias->filter->atrasada()->count(),
            ];
        }, Areas::doSite());

        $todas = Estrategia::whereIn('status', Estrategia::ATIVAS)->orderBy('prazo')->get();

        return [
            'areas' => $areas,
            'buscada_em' => $leitura?->buscada_em?->toIso8601String(),
            'estrategias' => [
                'ativas' => $todas->count(),
                'atrasadas' => $todas->filter->atrasada()->count(),
                'concluidas_no_mes' => Estrategia::where('status', 'concluida')
                    ->where('updated_at', '>=', now(config('freeflex.fuso'))->startOfMonth()->utc())->count(),
                'proximas' => $todas->filter(fn (Estrategia $e) => $e->prazo !== null)->take(6)
                    ->map(fn (Estrategia $e) => self::estrategiaResumo($e))->values()->all(),
            ],
            'metas' => [
                'total' => collect($areas)->sum('metas_total'),
                'atingidas' => collect($areas)->sum('metas_atingidas'),
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function estrategiaResumo(Estrategia $e): array
    {
        return [
            'id' => $e->id,
            'area' => $e->area,
            'area_rotulo' => Areas::rotulo($e->area),
            'titulo' => $e->titulo,
            'descricao' => $e->descricao,
            'responsavel' => $e->responsavel,
            'status' => $e->status,
            'status_rotulo' => Estrategia::STATUS[$e->status] ?? $e->status,
            'progresso' => $e->progresso,
            'indicador' => $e->indicador,
            'inicio' => $e->inicio?->toDateString(),
            'prazo' => $e->prazo?->toDateString(),
            'atrasada' => $e->atrasada(),
        ];
    }

    /**
     * Situação com os últimos 90 dias do histórico de cada item.
     *
     * @param  list<array<string, mixed>>  $situacao
     * @return list<array<string, mixed>>
     */
    private function comHistorico(string $area, array $situacao): array
    {
        $desde = CarbonImmutable::now(config('freeflex.fuso'))->subDays(89)->toDateString();
        $historico = HistoricoSituacao::where('area', $area)->where('data', '>=', $desde)->orderBy('data')->get()->groupBy('chave');

        return array_map(fn (array $item) => [
            ...$item,
            'historico' => ($historico->get($item['chave']) ?? collect())
                ->map(fn (HistoricoSituacao $h) => ['data' => substr((string) $h->data, 0, 10), 'valor' => $h->valor])->values()->all(),
        ], $situacao);
    }

    /**
     * Mudança em relação ao período anterior e se ela é boa, ruim ou neutra.
     *
     * @param  array<string, mixed>  $indicador
     * @return array{percentual: float|null, diferenca: float|null, sentido: string}|null
     */
    public static function variacao(array $indicador): ?array
    {
        $valor = $indicador['valor'] ?? null;
        $anterior = $indicador['anterior'] ?? null;

        if (! is_numeric($valor) || ! is_numeric($anterior)) {
            return null;
        }

        $diferenca = round((float) $valor - (float) $anterior, 2);
        $melhor = $indicador['melhor'] ?? null;

        $sentido = match (true) {
            $diferenca == 0.0 || $melhor === null => 'neutro',
            ($diferenca > 0) === ($melhor === 'maior') => 'bom',
            default => 'ruim',
        };

        return [
            'diferenca' => $diferenca,
            'percentual' => (float) $anterior != 0.0 ? round($diferenca * 100 / abs((float) $anterior), 1) : null,
            'sentido' => $sentido,
        ];
    }

    public static function atingida(mixed $valor, float $alvo, ?string $melhor): ?bool
    {
        if (! is_numeric($valor)) {
            return null;
        }

        return $melhor === 'menor' ? (float) $valor <= $alvo : (float) $valor >= $alvo;
    }

    /** Quanto da meta já foi alcançado, de 0 a 100. */
    public static function progresso(mixed $valor, float $alvo, ?string $melhor): ?int
    {
        if (! is_numeric($valor)) {
            return null;
        }

        $valor = (float) $valor;

        if ($melhor === 'menor') {
            return $valor <= $alvo ? 100 : ($valor > 0 ? (int) round(min(100, $alvo * 100 / $valor)) : 100);
        }

        return $alvo > 0 ? (int) round(min(100, $valor * 100 / $alvo)) : 100;
    }
}

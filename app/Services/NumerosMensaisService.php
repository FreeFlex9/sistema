<?php

namespace App\Services;

use App\Models\NumeroMensal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Números que não existem no site e são digitados uma vez por mês: seguidores das redes (Marketing).
 * Aparecem na página da área e no resumão da dashboard.
 */
class NumerosMensaisService
{
    /** Meses oferecidos para preencher, contando o atual. */
    public const MESES = 12;

    /** @var array<string, array<string, array{rotulo: string, formato: string}>> */
    public const CAMPOS = [
        'marketing' => [
            'seguidores_instagram' => ['rotulo' => 'Seguidores no Instagram', 'formato' => 'numero'],
            'seguidores_tiktok' => ['rotulo' => 'Seguidores no TikTok', 'formato' => 'numero'],
        ],
    ];

    /** @return list<string> do mês atual para trás, no formato AAAA-MM */
    public static function meses(): array
    {
        $atual = CarbonImmutable::now(config('freeflex.fuso'))->startOfMonth();

        return array_map(fn (int $i) => $atual->subMonths($i)->format('Y-m'), range(0, self::MESES - 1));
    }

    /**
     * Campos e valores da área para preencher; null quando a área não tem números digitados.
     *
     * @return array{campos: list<array<string, string>>, meses: list<array<string, mixed>>}|null
     */
    public function area(string $area): ?array
    {
        if (! isset(self::CAMPOS[$area])) {
            return null;
        }

        $porMes = $this->porMes($area);

        return [
            'campos' => collect(self::CAMPOS[$area])->map(fn (array $campo, string $chave) => ['chave' => $chave, ...$campo])->values()->all(),
            'meses' => array_map(fn (string $mes) => [
                'mes' => $mes,
                'rotulo' => self::nomeMes($mes).' de '.substr($mes, 0, 4),
                'valores' => (object) $porMes->get($mes, []),
            ], self::meses()),
        ];
    }

    /**
     * Grava os números do mês. Campo vazio apaga o valor daquele mês.
     *
     * @param  array<string, int|float|string|null>  $valores
     */
    public function salvar(string $area, string $mes, array $valores, int $usuarioId): void
    {
        DB::transaction(function () use ($area, $mes, $valores, $usuarioId) {
            foreach (array_intersect_key($valores, self::CAMPOS[$area]) as $chave => $valor) {
                $registro = ['area' => $area, 'chave' => $chave, 'mes' => $mes];

                if ($valor === null) {
                    NumeroMensal::where($registro)->delete();
                } else {
                    NumeroMensal::updateOrCreate($registro, ['valor' => $valor, 'user_id' => $usuarioId]);
                }
            }
        });
    }

    /**
     * Linhas da área no resumão: o último mês preenchido comparado com o mês anterior a ele.
     * Sem nenhum mês preenchido, `valor` vem null.
     *
     * @return list<array<string, mixed>>
     */
    public function resumo(string $area): array
    {
        $porMes = $this->porMes($area);

        return match ($area) {
            'marketing' => [
                self::linha('seguidores_instagram', 'Instagram', 'numero', $porMes->map(fn (array $v) => $v['seguidores_instagram'] ?? null)),
                self::linha('seguidores_tiktok', 'TikTok', 'numero', $porMes->map(fn (array $v) => $v['seguidores_tiktok'] ?? null)),
            ],
            default => [],
        };
    }

    /**
     * Linha do resumão: o último mês com valor, comparado com o mês anterior a ele.
     *
     * @param  Collection<string, float|null>  $valores  por mês
     * @return array<string, mixed>
     */
    public static function linha(string $chave, string $rotulo, string $formato, Collection $valores, string $melhor = 'maior'): array
    {
        $mes = collect(self::meses())->first(fn (string $m) => $valores->get($m) !== null);
        $mesAnterior = $mes ? CarbonImmutable::parse("{$mes}-01")->subMonth()->format('Y-m') : null;
        $valor = $mes ? $valores->get($mes) : null;
        $anterior = $mesAnterior ? $valores->get($mesAnterior) : null;
        $variacao = PainelService::variacao(['valor' => $valor, 'anterior' => $anterior, 'melhor' => $melhor]);

        // Percentual sobre prejuízo engana (de -100 para 50 seria "+150%"): nesse caso fica só a diferença.
        if ($variacao && $anterior < 0) {
            $variacao['percentual'] = null;
        }

        return [
            'chave' => $chave,
            'rotulo' => $rotulo,
            'formato' => $formato,
            'valor' => $valor,
            'anterior' => $anterior,
            'variacao' => $variacao,
            'mes' => $mes ? self::nomeMes($mes) : null,
            'mes_anterior' => $mesAnterior ? self::nomeMes($mesAnterior) : null,
        ];
    }

    /** @return Collection<string, array<string, float>> AAAA-MM => [chave => valor] */
    private function porMes(string $area): Collection
    {
        return NumeroMensal::where('area', $area)->get()->groupBy('mes')
            ->map(fn (Collection $doMes) => $doMes->pluck('valor', 'chave')->all());
    }

    public static function nomeMes(string $mes): string
    {
        return CarbonImmutable::parse("{$mes}-01")->locale('pt_BR')->isoFormat('MMMM');
    }
}

<?php

namespace Tests\Feature\Concerns;

use App\Models\LeituraSite;

/** Respostas no formato da API de gestão do site (/api/gestao/v1/resumo). */
trait RespostasDoSite
{
    /** @return array<string, mixed> */
    private function relatorioArea(string $area, array $indicadores = [], array $situacao = []): array
    {
        return [
            'area' => $area,
            'rotulo' => ucfirst($area),
            'periodo' => ['de' => '2026-12-01', 'ate' => '2026-12-21'],
            'periodo_anterior' => ['de' => '2026-11-10', 'ate' => '2026-11-30'],
            'indicadores' => $indicadores ?: [
                ['chave' => 'demandas_criadas', 'rotulo' => 'Demandas criadas', 'formato' => 'numero', 'melhor' => 'maior', 'destaque' => true, 'valor' => 12, 'anterior' => 10],
                ['chave' => 'faltas', 'rotulo' => 'Faltas', 'formato' => 'numero', 'melhor' => 'menor', 'destaque' => false, 'valor' => 4, 'anterior' => 2],
            ],
            'situacao' => $situacao ?: [
                ['chave' => 'demandas_abertas', 'rotulo' => 'Demandas abertas', 'formato' => 'numero', 'valor' => 7],
                ['chave' => 'versao', 'rotulo' => 'Versão', 'formato' => 'texto', 'valor' => '2026-11-10'],
            ],
            'series' => [],
            'rankings' => [],
        ];
    }

    /** @return array<string, mixed> */
    private function resumo(array $areas = ['operacional']): array
    {
        return ['gerado_em' => '2026-12-21T12:00:00-03:00', 'areas' => array_map(fn ($a) => $this->relatorioArea($a), $areas)];
    }

    private function guardarLeitura(string $periodo, array $dados): LeituraSite
    {
        return LeituraSite::create(['periodo' => $periodo, 'de' => '2026-12-01', 'ate' => '2026-12-21', 'dados' => $dados, 'buscada_em' => now()]);
    }
}

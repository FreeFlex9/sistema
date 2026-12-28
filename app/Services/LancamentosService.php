<?php

namespace App\Services;

use App\Models\Lancamento;
use Illuminate\Support\Collection;

/** Ganhos e gastos lançados pelo Financeiro: a lista do mês na página da área e o lucro no resumão. */
class LancamentosService
{
    /**
     * Lançamentos de um mês (AAAA-MM; o atual quando o pedido não vale).
     *
     * @return array<string, mixed>
     */
    public function mes(?string $mes): array
    {
        $meses = NumerosMensaisService::meses();
        $mes = in_array($mes, $meses, true) ? $mes : $meses[0];
        $itens = Lancamento::with('user:id,name')->where('data', 'like', "{$mes}-%")->orderByDesc('data')->orderByDesc('id')->get();

        return [
            'mes' => $mes,
            'meses' => array_map(fn (string $m) => ['mes' => $m, 'rotulo' => NumerosMensaisService::nomeMes($m).' de '.substr($m, 0, 4)], $meses),
            'totais' => self::totais($itens),
            'itens' => $itens->map(fn (Lancamento $l) => [
                ...$l->only('id', 'tipo', 'descricao', 'valor', 'data'),
                'autor' => $l->user?->name,
            ])->all(),
        ];
    }

    /**
     * Lucro, ganhos e gastos do último mês com lançamentos, comparados com o mês anterior a ele.
     *
     * @return list<array<string, mixed>>
     */
    public function resumo(): array
    {
        $porMes = Lancamento::where('data', '>=', collect(NumerosMensaisService::meses())->last().'-01')->get(['tipo', 'valor', 'data'])
            ->groupBy(fn (Lancamento $l) => substr($l->data, 0, 7))->map(self::totais(...));

        $lucro = NumerosMensaisService::linha('lucro', 'Lucro', 'moeda', $porMes->map(fn (array $t) => $t['lucro']));

        return $porMes->isEmpty() ? [$lucro] : [
            $lucro,
            NumerosMensaisService::linha('ganhos', 'Ganhos', 'moeda', $porMes->map(fn (array $t) => $t['ganhos'])),
            NumerosMensaisService::linha('gastos', 'Gastos', 'moeda', $porMes->map(fn (array $t) => $t['gastos']), 'menor'),
        ];
    }

    /**
     * @param  Collection<int, Lancamento>  $itens
     * @return array{ganhos: float, gastos: float, lucro: float}
     */
    private static function totais(Collection $itens): array
    {
        $ganhos = round((float) $itens->where('tipo', Lancamento::GANHO)->sum('valor'), 2);
        $gastos = round((float) $itens->where('tipo', Lancamento::GASTO)->sum('valor'), 2);

        return ['ganhos' => $ganhos, 'gastos' => $gastos, 'lucro' => round($ganhos - $gastos, 2)];
    }
}

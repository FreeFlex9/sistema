<?php

namespace App\Services\Comunicacao;

use App\Models\LeituraSite;
use App\Services\PainelService;
use App\Support\Areas;
use App\Support\Periodos;

/** Resultados das áreas que podem ir numa mensagem, com o valor do momento do envio. */
class ResultadosService
{
    /**
     * Os destaques de cada área, que toda a equipe pode ver, e os demais indicadores das áreas da pessoa.
     *
     * @param  list<string>  $areasDaPessoa
     * @return list<array<string, mixed>>
     */
    public function disponiveis(string $periodo, array $areasDaPessoa = []): array
    {
        $leitura = LeituraSite::where('periodo', $periodo)->first();
        $resultados = [];

        foreach (Areas::doSite() as $area) {
            foreach ($leitura?->area($area)['indicadores'] ?? [] as $indicador) {
                if (! ($indicador['destaque'] ?? false) && ! in_array($area, $areasDaPessoa, true)) {
                    continue;
                }

                $resultados[] = [
                    'area' => $area,
                    'area_rotulo' => Areas::rotulo($area),
                    'chave' => $indicador['chave'],
                    'rotulo' => $indicador['rotulo'],
                    'formato' => $indicador['formato'] ?? 'numero',
                    'destaque' => (bool) ($indicador['destaque'] ?? false),
                    'valor' => $indicador['valor'] ?? null,
                    'anterior' => $indicador['anterior'] ?? null,
                    'variacao' => PainelService::variacao($indicador),
                    'periodo' => $periodo,
                    'periodo_rotulo' => Periodos::ROTULOS[$periodo],
                    'buscada_em' => $leitura->buscada_em?->toIso8601String(),
                ];
            }
        }

        return $resultados;
    }

    /**
     * Os resultados escolhidos ("area.indicador"), lidos aqui e não do que o navegador mandou.
     *
     * @param  list<string>  $escolhidos
     * @param  list<string>  $areasDaPessoa
     * @return list<array<string, mixed>>
     */
    public function escolher(array $escolhidos, string $periodo, array $areasDaPessoa): array
    {
        return array_values(array_filter(
            $this->disponiveis($periodo, $areasDaPessoa),
            fn (array $r) => in_array($r['area'].'.'.$r['chave'], $escolhidos, true),
        ));
    }
}

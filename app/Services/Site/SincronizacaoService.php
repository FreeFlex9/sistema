<?php

namespace App\Services\Site;

use App\Models\HistoricoSituacao;
use App\Models\LeituraSite;
use App\Models\Sincronizacao;
use App\Support\Periodos;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Busca no site o resumo de todas as áreas para cada período do painel e guarda a última leitura.
 * A leitura de "hoje" também grava a situação do dia no histórico, para acompanhar a evolução.
 */
class SincronizacaoService
{
    public function __construct(private ClienteApiSite $cliente) {}

    public function sincronizar(string $origem = 'agendada'): Sincronizacao
    {
        $registro = Sincronizacao::create(['origem' => $origem, 'iniciada_em' => now()]);

        try {
            foreach (array_keys(Periodos::ROTULOS) as $periodo) {
                $datas = Periodos::datas($periodo);
                $dados = $this->cliente->resumo($datas['de'], $datas['ate']);

                LeituraSite::updateOrCreate(['periodo' => $periodo], [
                    ...$datas, 'dados' => $dados, 'buscada_em' => now(),
                ]);

                if ($periodo === 'hoje') {
                    $this->gravarHistorico($datas['ate'], $dados);
                }
            }

            $registro->update(['sucesso' => true, 'concluida_em' => now()]);
        } catch (Throwable $e) {
            report($e);
            $registro->update(['sucesso' => false, 'concluida_em' => now(), 'erro' => mb_substr($e->getMessage(), 0, 1000)]);
        }

        return $registro;
    }

    /** @param  array{areas?: list<array<string, mixed>>}  $dados */
    private function gravarHistorico(string $dia, array $dados): void
    {
        foreach ($dados['areas'] ?? [] as $area) {
            foreach ($area['situacao'] ?? [] as $item) {
                if (! is_numeric($item['valor'] ?? null)) {
                    continue;
                }

                HistoricoSituacao::updateOrCreate(
                    ['data' => $dia, 'area' => $area['area'], 'chave' => $item['chave']],
                    ['valor' => $item['valor']],
                );
            }
        }
    }

    public static function ultima(): ?Sincronizacao
    {
        return Sincronizacao::latest('iniciada_em')->latest('id')->first();
    }

    public static function ultimaComSucesso(): ?CarbonImmutable
    {
        $data = Sincronizacao::where('sucesso', true)->max('concluida_em');

        return $data ? CarbonImmutable::parse($data) : null;
    }
}

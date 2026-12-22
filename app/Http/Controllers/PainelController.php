<?php

namespace App\Http\Controllers;

use App\Services\PainelService;
use App\Services\Site\SincronizacaoService;
use App\Support\Periodos;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Gestão (GEROT): o resultado de todas as áreas, metas e estratégias em um painel. */
class PainelController extends Controller
{
    public function __invoke(Request $request, PainelService $painel): Response
    {
        $periodo = self::periodo($request);
        $ultima = SincronizacaoService::ultima();

        return Inertia::render('Gestao/Painel', [
            ...$painel->geral($periodo),
            'periodo' => $periodo,
            'periodos' => Periodos::lista(),
            'sincronizacao' => $ultima ? [
                'sucesso' => $ultima->sucesso,
                'erro' => $ultima->erro,
                'concluida_em' => $ultima->concluida_em?->toIso8601String(),
            ] : null,
        ]);
    }

    public static function periodo(Request $request): string
    {
        $periodo = (string) $request->query('periodo', Periodos::PADRAO);

        return Periodos::existe($periodo) ? $periodo : Periodos::PADRAO;
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Estrategia;
use App\Services\LancamentosService;
use App\Services\PainelService;
use App\Support\Areas;
use App\Support\Periodos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Painel de uma área: indicadores do site, metas do mês, situação, evolução e estratégias. */
class AreaController extends Controller
{
    public function show(Request $request, string $area, PainelService $painel, LancamentosService $lancamentos): Response|RedirectResponse
    {
        abort_unless(Areas::existe($area), 404);

        if ($area === Areas::GESTAO) {
            return redirect()->route('dashboard', $request->only('periodo'));
        }

        Gate::authorize('ver-area', $area);

        $periodo = PainelController::periodo($request);

        return Inertia::render('Gestao/Area', [
            ...$painel->area($area, $periodo),
            'area' => ['chave' => $area, 'rotulo' => Areas::rotulo($area), 'descricao' => Areas::TODAS[$area]['descricao']],
            'periodo' => $periodo,
            'periodos' => Periodos::lista(),
            'lancamentos' => $area === 'financeiro' ? $lancamentos->mes($request->string('mes')->toString()) : null,
            'status_estrategia' => Estrategia::STATUS,
        ]);
    }
}

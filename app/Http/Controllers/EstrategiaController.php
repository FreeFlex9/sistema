<?php

namespace App\Http\Controllers;

use App\Models\Estrategia;
use App\Services\PainelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Definição e acompanhamento das estratégias de cada área. */
class EstrategiaController extends Controller
{
    public function index(Request $request): Response
    {
        $permitidas = $request->user()->areasPermitidas();

        $filtros = $request->validate([
            'area' => ['nullable', Rule::in($permitidas)],
            'status' => ['nullable', Rule::in(array_keys(Estrategia::STATUS))],
        ]);

        $estrategias = Estrategia::query()
            ->whereIn('area', $permitidas)
            ->when($filtros['area'] ?? null, fn ($q, $area) => $q->where('area', $area))
            ->when($filtros['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->with(['atualizacoes.user:id,name'])
            ->orderByRaw("CASE status WHEN 'em_andamento' THEN 0 WHEN 'planejada' THEN 1 WHEN 'pausada' THEN 2 ELSE 3 END")
            ->orderBy('prazo')->orderByDesc('id')
            ->get();

        return Inertia::render('Gestao/Estrategias', [
            'estrategias' => $estrategias->map(fn (Estrategia $e) => [
                ...PainelService::estrategiaResumo($e),
                'atualizacoes' => $e->atualizacoes->map(fn ($a) => [
                    'id' => $a->id, 'texto' => $a->texto, 'status' => $a->status, 'progresso' => $a->progresso,
                    'autor' => $a->user?->name, 'em' => $a->created_at?->toIso8601String(),
                ])->all(),
            ])->all(),
            'filtros' => ['area' => $filtros['area'] ?? '', 'status' => $filtros['status'] ?? ''],
            'status_estrategia' => Estrategia::STATUS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Estrategia::create([...$this->validar($request), 'user_id' => $request->user()->id]);

        return back()->with('flash.banner', 'Estratégia criada.');
    }

    public function update(Request $request, Estrategia $estrategia): RedirectResponse
    {
        Gate::authorize('ver-area', $estrategia->area);

        $dados = $this->validar($request);

        // O indicador é da área: ao mudar de área, o indicador antigo não vale mais.
        if ($dados['area'] !== $estrategia->area && ($dados['indicador'] ?? null) === $estrategia->indicador) {
            $dados['indicador'] = null;
        }

        $estrategia->update($dados);

        return back()->with('flash.banner', 'Estratégia atualizada.');
    }

    public function destroy(Estrategia $estrategia): RedirectResponse
    {
        Gate::authorize('ver-area', $estrategia->area);

        $estrategia->delete();

        return back()->with('flash.banner', 'Estratégia excluída.');
    }

    /** Registra o acompanhamento e, se informados, o novo status e o progresso. */
    public function acompanhar(Request $request, Estrategia $estrategia): RedirectResponse
    {
        Gate::authorize('ver-area', $estrategia->area);

        $dados = $request->validate([
            'texto' => ['required', 'string', 'max:5000'],
            'status' => ['nullable', Rule::in(array_keys(Estrategia::STATUS))],
            'progresso' => ['nullable', 'integer', 'between:0,100'],
        ]);

        $estrategia->atualizacoes()->create([...$dados, 'user_id' => $request->user()->id]);
        $estrategia->update(array_filter(
            ['status' => $dados['status'] ?? null, 'progresso' => $dados['progresso'] ?? null],
            fn ($v) => $v !== null,
        ));

        return back()->with('flash.banner', 'Acompanhamento registrado.');
    }

    /** @return array<string, mixed> */
    private function validar(Request $request): array
    {
        return $request->validate([
            'area' => ['required', Rule::in($request->user()->areasPermitidas())],
            'titulo' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:5000'],
            'responsavel' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(array_keys(Estrategia::STATUS))],
            'progresso' => ['required', 'integer', 'between:0,100'],
            'indicador' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/'],
            'inicio' => ['nullable', 'date'],
            'prazo' => ['nullable', 'date', 'after_or_equal:inicio'],
        ]);
    }
}

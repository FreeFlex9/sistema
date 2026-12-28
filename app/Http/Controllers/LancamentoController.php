<?php

namespace App\Http\Controllers;

use App\Models\Lancamento;
use App\Services\NumerosMensaisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Ganhos e gastos lançados pelo Financeiro (rotas só para quem vê a área). */
class LancamentoController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        Lancamento::create([...$this->validar($request), 'user_id' => $request->user()->id]);

        return back()->with('flash.banner', 'Lançamento salvo.');
    }

    public function update(Request $request, Lancamento $lancamento): RedirectResponse
    {
        $lancamento->update($this->validar($request));

        return back()->with('flash.banner', 'Lançamento atualizado.');
    }

    public function destroy(Lancamento $lancamento): RedirectResponse
    {
        $lancamento->delete();

        return back()->with('flash.banner', 'Lançamento removido.');
    }

    /** @return array<string, mixed> */
    private function validar(Request $request): array
    {
        $meses = NumerosMensaisService::meses();

        return $request->validate([
            'tipo' => ['required', Rule::in([Lancamento::GANHO, Lancamento::GASTO])],
            'descricao' => ['required', 'string', 'max:255'],
            'valor' => ['required', 'numeric', 'min:0.01', 'max:9999999999999'],
            'data' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.end($meses).'-01', 'before_or_equal:'.now(config('freeflex.fuso'))->toDateString()],
        ], [
            'data.before_or_equal' => 'A data não pode ser futura.',
            'data.after_or_equal' => 'A data precisa ser dos últimos 12 meses.',
        ], ['descricao' => 'descrição']);
    }
}

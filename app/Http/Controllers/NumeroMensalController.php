<?php

namespace App\Http\Controllers;

use App\Services\NumerosMensaisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Números digitados uma vez por mês: seguidores das redes (Marketing). */
class NumeroMensalController extends Controller
{
    public function store(Request $request, NumerosMensaisService $numeros): RedirectResponse
    {
        $dados = $request->validate([
            'area' => ['required', Rule::in(array_keys(NumerosMensaisService::CAMPOS))],
            'mes' => ['required', Rule::in(NumerosMensaisService::meses())],
            'valores' => ['required', 'array'],
            'valores.*' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
        ], [], ['mes' => 'mês', 'valores.*' => 'valor']);

        Gate::authorize('ver-area', $dados['area']);

        $numeros->salvar($dados['area'], $dados['mes'], $dados['valores'], $request->user()->id);

        return back()->with('flash.banner', 'Números do mês salvos.');
    }
}

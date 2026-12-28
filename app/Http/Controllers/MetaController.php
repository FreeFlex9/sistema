<?php

namespace App\Http\Controllers;

use App\Models\Meta;
use App\Support\Areas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Metas mensais dos indicadores de cada área (uma por indicador). */
class MetaController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'area' => ['required', Rule::in(Areas::doSite())],
            'indicador' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/'],
            'valor_alvo' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
        ], [], ['valor_alvo' => 'meta']);

        Gate::authorize('ver-area', $dados['area']);

        Meta::updateOrCreate(
            ['area' => $dados['area'], 'indicador' => $dados['indicador']],
            ['valor_alvo' => $dados['valor_alvo'], 'user_id' => $request->user()->id],
        );

        return back()->with('flash.banner', 'Meta salva.');
    }

    public function destroy(Meta $meta): RedirectResponse
    {
        Gate::authorize('ver-area', $meta->area);

        $meta->delete();

        return back()->with('flash.banner', 'Meta removida.');
    }
}

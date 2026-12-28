<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Tema (claro ou escuro) escolhido pela pessoa no perfil. Fica na conta e vale em qualquer aparelho. */
class TemaController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $dados = $request->validate(['tema' => ['required', 'in:claro,escuro']]);

        $request->user()->forceFill($dados)->save();

        return back(303);
    }
}

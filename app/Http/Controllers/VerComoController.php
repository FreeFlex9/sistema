<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\VerComo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Entra e sai do "Ver como": o administrador vê o sistema como outra pessoa, só para olhar. */
class VerComoController extends Controller
{
    public function store(Request $request, User $usuario): RedirectResponse
    {
        if (! VerComo::permitido($usuario)) {
            throw ValidationException::withMessages(['usuario' => 'Só dá para ver como uma pessoa ativa que não seja administradora.']);
        }

        VerComo::iniciar($request, $usuario);

        return redirect()->route('dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        VerComo::encerrar($request);

        return redirect()->route($request->user()->can('gerenciar-usuarios') ? 'usuarios.index' : 'dashboard', status: 303);
    }
}

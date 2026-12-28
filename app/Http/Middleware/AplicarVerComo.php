<?php

namespace App\Http\Middleware;

use App\Support\VerComo;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * No "Ver como", faz o pedido correr como a pessoa vista: menus, áreas e dados saem das permissões dela. Troca só o
 * usuário deste pedido e o devolve no fim, porque o AuthenticateSession grava na sessão a senha de quem está nele.
 */
class AplicarVerComo
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! VerComo::iniciado($request)) {
            return $next($request);
        }

        $real = $request->user();
        $pessoa = $real?->admin ? VerComo::pessoa($request) : null;

        if (! $pessoa) {
            VerComo::encerrar($request);

            return redirect()->route($real?->admin ? 'usuarios.index' : 'dashboard')
                ->with('flash', ['banner' => 'O "Ver como" foi encerrado: esta pessoa não está mais disponível.', 'bannerStyle' => 'danger']);
        }

        Auth::setUser($pessoa);
        VerComo::marcarAtivo($request, true);

        try {
            return $next($request);
        } finally {
            Auth::setUser($real);
            VerComo::marcarAtivo($request, false);
        }
    }
}

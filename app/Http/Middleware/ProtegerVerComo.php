<?php

namespace App\Http\Middleware;

use App\Support\VerComo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * No "Ver como", nada é alterado e só abrem as telas que mostram a pessoa vista. Perfil, senha e o que mais for
 * registrado fora do grupo com AplicarVerComo mostraria a conta do administrador, então fica fechado.
 */
class ProtegerVerComo
{
    private const LIBERADAS = ['ver-como.encerrar', 'logout'];

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! VerComo::iniciado($request) || $request->routeIs(...self::LIBERADAS) || $request->is('/')) {
            return $next($request);
        }

        if (! $request->isMethodSafe()) {
            $mensagem = 'Nada foi alterado: no "Ver como" você só olha. Volte para a sua conta para fazer isso.';

            return $this->querJson($request) ? response()->json(['message' => $mensagem], 403) : VerComo::recusar(back(), $mensagem);
        }

        if (! in_array(AplicarVerComo::class, $request->route()?->gatherMiddleware() ?? [], true)) {
            $mensagem = 'Esta página é pessoal e não abre no "Ver como". Volte para a sua conta para usá-la.';

            return $this->querJson($request) ? response()->json(['message' => $mensagem], 403) : VerComo::recusar(redirect()->route('dashboard'), $mensagem);
        }

        return $next($request);
    }

    private function querJson(Request $request): bool
    {
        return $request->expectsJson() && ! $request->header('X-Inertia');
    }
}

<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Ver como" da tela Usuários: o administrador abre o sistema como outra pessoa vê, só para olhar. O login continua
 * sendo o do administrador; a sessão guarda quem está sendo visto. A troca é feita por AplicarVerComo e o bloqueio de
 * alterações por ProtegerVerComo.
 */
class VerComo
{
    private const SESSAO = 'ver_como';

    private const ATRIBUTO = 'ver_como_ativo';

    public static function iniciar(Request $request, User $usuario): void
    {
        $request->session()->put(self::SESSAO, $usuario->id);
    }

    public static function encerrar(Request $request): void
    {
        $request->session()->forget(self::SESSAO);
    }

    /** A sessão está em "Ver como", mesmo que a pessoa ainda não tenha sido trocada neste pedido. */
    public static function iniciado(Request $request): bool
    {
        return $request->hasSession() && $request->session()->has(self::SESSAO);
    }

    /** A pessoa a mostrar, ou null se ela não existe mais, foi desativada ou é administradora. */
    public static function pessoa(Request $request): ?User
    {
        $usuario = User::find($request->session()->get(self::SESSAO));

        return $usuario && self::permitido($usuario) ? $usuario : null;
    }

    public static function permitido(User $usuario): bool
    {
        return $usuario->ativo && ! $usuario->admin;
    }

    public static function marcarAtivo(Request $request, bool $ativo): void
    {
        $request->attributes->set(self::ATRIBUTO, $ativo);
    }

    /** Neste pedido, `$request->user()` é a pessoa vista: nada pode ser gravado e o que é privado dela não aparece. */
    public static function ativo(Request $request): bool
    {
        return (bool) $request->attributes->get(self::ATRIBUTO, false);
    }

    /** O aviso vai como erro para os formulários não se fecharem como se tivessem salvado; a faixa do topo o mostra. */
    public static function recusar(RedirectResponse $destino, string $mensagem): RedirectResponse
    {
        return $destino->setStatusCode(303)->withErrors(['ver_como' => $mensagem]);
    }
}

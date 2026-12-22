<?php

namespace App\Http\Controllers;

use App\Services\Site\SincronizacaoService;
use Illuminate\Http\RedirectResponse;

/** "Atualizar agora": busca os dados do site na hora, sem esperar a sincronização de hora em hora. */
class SincronizacaoController extends Controller
{
    public function store(SincronizacaoService $servico): RedirectResponse
    {
        $registro = $servico->sincronizar('manual');

        return back()->with('flash', $registro->sucesso
            ? ['banner' => 'Dados do site atualizados.', 'bannerStyle' => 'success']
            : ['banner' => 'Não foi possível atualizar: '.$registro->erro, 'bannerStyle' => 'danger']);
    }
}

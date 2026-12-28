<?php

use App\Http\Controllers\AreaController;
use App\Http\Controllers\Atendimento\AtendimentoController;
use App\Http\Controllers\Atendimento\WebhookMetaController;
use App\Http\Controllers\ComunicacaoController;
use App\Http\Controllers\EstrategiaController;
use App\Http\Controllers\LancamentoController;
use App\Http\Controllers\MetaController;
use App\Http\Controllers\NumeroMensalController;
use App\Http\Controllers\PainelController;
use App\Http\Controllers\SincronizacaoController;
use App\Http\Controllers\TemaController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\VerComoController;
use App\Http\Middleware\AplicarVerComo;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Webhook do app da Meta (WhatsApp, Instagram, Messenger): sem login, conferido pela assinatura do app.
Route::get('/webhooks/meta', [WebhookMetaController::class, 'verificar'])->name('webhooks.meta.verificar');
Route::post('/webhooks/meta', [WebhookMetaController::class, 'receber'])->middleware('throttle:600,1')->name('webhooks.meta');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
    AplicarVerComo::class,
])->group(function () {
    Route::get('/dashboard', PainelController::class)->name('dashboard');
    Route::get('/areas/{area}', [AreaController::class, 'show'])->name('areas.show');

    Route::post('/metas', [MetaController::class, 'store'])->name('metas.store');
    Route::delete('/metas/{meta}', [MetaController::class, 'destroy'])->name('metas.destroy');

    Route::post('/numeros-mensais', [NumeroMensalController::class, 'store'])->name('numeros-mensais.store');

    Route::middleware('can:ver-area,"financeiro"')->group(function () {
        Route::post('/lancamentos', [LancamentoController::class, 'store'])->name('lancamentos.store');
        Route::put('/lancamentos/{lancamento}', [LancamentoController::class, 'update'])->name('lancamentos.update');
        Route::delete('/lancamentos/{lancamento}', [LancamentoController::class, 'destroy'])->name('lancamentos.destroy');
    });

    Route::get('/estrategias', [EstrategiaController::class, 'index'])->name('estrategias.index');
    Route::post('/estrategias', [EstrategiaController::class, 'store'])->name('estrategias.store');
    Route::put('/estrategias/{estrategia}', [EstrategiaController::class, 'update'])->name('estrategias.update');
    Route::delete('/estrategias/{estrategia}', [EstrategiaController::class, 'destroy'])->name('estrategias.destroy');
    Route::post('/estrategias/{estrategia}/acompanhamento', [EstrategiaController::class, 'acompanhar'])->name('estrategias.acompanhar');

    Route::middleware('can:atender')->group(function () {
        Route::get('/atendimento', [AtendimentoController::class, 'index'])->name('atendimento.index');
        Route::post('/atendimento/sincronizar', [AtendimentoController::class, 'sincronizar'])->middleware('throttle:10,1')->name('atendimento.sincronizar');
        Route::post('/atendimento/{conversa}/mensagens', [AtendimentoController::class, 'responder'])->name('atendimento.responder');
        Route::patch('/atendimento/{conversa}', [AtendimentoController::class, 'atualizar'])->name('atendimento.atualizar');
    });

    Route::get('/comunicacao', [ComunicacaoController::class, 'index'])->name('comunicacao.index');
    Route::post('/comunicacao', [ComunicacaoController::class, 'store'])->middleware('throttle:30,1')->name('comunicacao.store');
    Route::post('/comunicacao/{conversa}/mensagens', [ComunicacaoController::class, 'responder'])->middleware('throttle:60,1')->name('comunicacao.responder');
    Route::patch('/comunicacao/{conversa}', [ComunicacaoController::class, 'atualizar'])->name('comunicacao.atualizar');

    Route::put('/perfil/tema', [TemaController::class, 'update'])->name('perfil.tema');

    Route::middleware('can:gerenciar-usuarios')->group(function () {
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
        Route::post('/usuarios/{usuario}/link-senha', [UsuarioController::class, 'linkSenha'])->name('usuarios.link-senha');
        Route::post('/usuarios/{usuario}/ver-como', [VerComoController::class, 'store'])->name('usuarios.ver-como');
    });

    Route::post('/sincronizar', [SincronizacaoController::class, 'store'])->middleware('throttle:6,1')->name('sincronizar');

    Route::delete('/ver-como', [VerComoController::class, 'destroy'])->withoutMiddleware(AplicarVerComo::class)->name('ver-como.encerrar');
});

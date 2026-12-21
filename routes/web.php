<?php

use App\Http\Controllers\AreaController;
use App\Http\Controllers\EstrategiaController;
use App\Http\Controllers\MetaController;
use App\Http\Controllers\PainelController;
use App\Http\Controllers\SincronizacaoController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', PainelController::class)->name('dashboard');
    Route::get('/areas/{area}', [AreaController::class, 'show'])->name('areas.show');

    Route::post('/metas', [MetaController::class, 'store'])->name('metas.store');
    Route::delete('/metas/{meta}', [MetaController::class, 'destroy'])->name('metas.destroy');

    Route::get('/estrategias', [EstrategiaController::class, 'index'])->name('estrategias.index');
    Route::post('/estrategias', [EstrategiaController::class, 'store'])->name('estrategias.store');
    Route::put('/estrategias/{estrategia}', [EstrategiaController::class, 'update'])->name('estrategias.update');
    Route::delete('/estrategias/{estrategia}', [EstrategiaController::class, 'destroy'])->name('estrategias.destroy');
    Route::post('/estrategias/{estrategia}/acompanhamento', [EstrategiaController::class, 'acompanhar'])->name('estrategias.acompanhar');

    Route::post('/sincronizar', [SincronizacaoController::class, 'store'])->middleware('throttle:6,1')->name('sincronizar');
});

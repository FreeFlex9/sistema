<?php

use App\Http\Middleware\AplicarVerComo;
use App\Http\Middleware\ConferirUsuarioAtivo;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ProtegerVerComo;
use Illuminate\Contracts\Session\Middleware\AuthenticatesSessions;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            ConferirUsuarioAtivo::class,
            HandleInertiaRequests::class,
            ProtegerVerComo::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // O "Ver como" vem logo depois do login: as permissões (`can:`) já valem para a pessoa vista.
        $middleware->appendToPriorityList(AuthenticatesSessions::class, AplicarVerComo::class);
        $middleware->prependToPriorityList(AplicarVerComo::class, ProtegerVerComo::class);

        // O webhook da Meta não tem token CSRF: vale a assinatura X-Hub-Signature-256.
        $middleware->validateCsrfTokens(except: ['webhooks/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

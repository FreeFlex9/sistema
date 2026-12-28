<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->definirPermissoes();
    }

    /** Permissões definidas pelo administrador na tela Usuários. O resumo da dashboard é aberto a todos. */
    private function definirPermissoes(): void
    {
        Gate::define('ver-area', fn (User $usuario, string $area) => $usuario->podeVerArea($area));
        Gate::define('atender', fn (User $usuario) => $usuario->podeVerArea('suporte'));
        Gate::define('gerenciar-usuarios', fn (User $usuario) => $usuario->admin);
    }
}

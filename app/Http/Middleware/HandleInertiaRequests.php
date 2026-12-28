<?php

namespace App\Http\Middleware;

use App\Services\Comunicacao\ComunicacaoService;
use App\Support\Areas;
use App\Support\VerComo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            // Só as áreas que a pessoa pode abrir. O bloqueio de verdade fica no servidor (AppServiceProvider).
            'areas' => fn () => Areas::lista($request->user()?->areasPermitidas() ?? []),
            'permissoes' => fn () => [
                'areas' => $request->user()?->areasPermitidas() ?? [],
                'atendimento' => $request->user()?->can('atender') ?? false,
                'usuarios' => $request->user()?->can('gerenciar-usuarios') ?? false,
            ],
            // Vai em toda resposta, até nas parciais: outra aba aberta também precisa mostrar a faixa.
            'ver_como' => Inertia::always(fn () => VerComo::ativo($request) ? ['nome' => $request->user()->name] : null),
            'comunicacao_nao_lidas' => fn () => $request->user() ? array_sum(app(ComunicacaoService::class)->naoLidas($request->user(), semDiretas: VerComo::ativo($request))) : 0,
            'ziggy' => fn () => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
        ];
    }
}

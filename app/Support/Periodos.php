<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** Períodos que o sistema busca no site e oferece nos painéis (dias de São Paulo). */
final class Periodos
{
    public const PADRAO = '30d';

    /** @var array<string, string> */
    public const ROTULOS = [
        'hoje' => 'Hoje',
        '7d' => 'Últimos 7 dias',
        '30d' => 'Últimos 30 dias',
        'mes' => 'Este mês',
        'mes_anterior' => 'Mês passado',
        '90d' => 'Últimos 90 dias',
    ];

    public static function existe(string $periodo): bool
    {
        return isset(self::ROTULOS[$periodo]);
    }

    /** @return array{de: string, ate: string} */
    public static function datas(string $periodo, ?CarbonImmutable $agora = null): array
    {
        $hoje = ($agora ?? CarbonImmutable::now())->setTimezone(config('freeflex.fuso'))->startOfDay();

        [$de, $ate] = match ($periodo) {
            'hoje' => [$hoje, $hoje],
            '7d' => [$hoje->subDays(6), $hoje],
            'mes' => [$hoje->startOfMonth(), $hoje],
            'mes_anterior' => [$hoje->subMonthNoOverflow()->startOfMonth(), $hoje->subMonthNoOverflow()->endOfMonth()],
            '90d' => [$hoje->subDays(89), $hoje],
            default => [$hoje->subDays(29), $hoje],
        };

        return ['de' => $de->toDateString(), 'ate' => $ate->toDateString()];
    }

    /** @return list<array{chave: string, rotulo: string}> */
    public static function lista(): array
    {
        return array_map(fn ($chave, $rotulo) => ['chave' => $chave, 'rotulo' => $rotulo], array_keys(self::ROTULOS), self::ROTULOS);
    }
}

<?php

namespace App\Support;

/** Canais da caixa de atendimento. */
class Canais
{
    public const WHATSAPP = 'whatsapp';

    public const INSTAGRAM = 'instagram';

    public const MESSENGER = 'messenger';

    public const SITE = 'site';

    /** @var array<string, string> */
    public const ROTULOS = [
        self::WHATSAPP => 'WhatsApp',
        self::INSTAGRAM => 'Instagram',
        self::MESSENGER => 'Messenger',
        self::SITE => 'Site e app',
    ];

    /** @return list<array{chave: string, rotulo: string}> */
    public static function lista(): array
    {
        return array_map(fn ($chave, $rotulo) => ['chave' => $chave, 'rotulo' => $rotulo], array_keys(self::ROTULOS), self::ROTULOS);
    }

    public static function temJanela(string $canal): bool
    {
        return $canal !== self::SITE;
    }
}

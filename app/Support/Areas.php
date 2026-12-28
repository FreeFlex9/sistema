<?php

namespace App\Support;

/**
 * As 8 áreas do sistema de gestão. As sete primeiras vêm da API do site; Gestão junta os destaques de todas,
 * as metas e as estratégias (GEROT).
 */
final class Areas
{
    public const GESTAO = 'gestao';

    /** @var array<string, array{rotulo: string, descricao: string}> */
    public const TODAS = [
        'suporte' => ['rotulo' => 'Suporte', 'descricao' => 'Atendimento a prestadores e empresas: volume, tempo de resposta e conversas aguardando.'],
        'juridico' => ['rotulo' => 'Jurídico', 'descricao' => 'Termos de Serviço, LGPD, bloqueios, penalidades e denúncias.'],
        'rh' => ['rotulo' => 'RH', 'descricao' => 'Prestadores: cadastro, aprovação, quem trabalhou, interesse em CLT e atendentes.'],
        'marketing' => ['rotulo' => 'Marketing', 'descricao' => 'Aquisição: vagas públicas, cadastros, mural de oportunidades e comunidades.'],
        'comercial' => ['rotulo' => 'Comercial', 'descricao' => 'Empresas: novas, ativas, recorrentes, inativas e convites para contratar de novo.'],
        'financeiro' => ['rotulo' => 'Financeiro', 'descricao' => 'Valor das demandas e pagamentos das diárias.'],
        'operacional' => ['rotulo' => 'Operacional', 'descricao' => 'Demandas, contratações, diárias, presença e avaliações.'],
        self::GESTAO => ['rotulo' => 'Gestão (GEROT)', 'descricao' => 'Resultado de todas as áreas, metas e acompanhamento das estratégias.'],
    ];

    /** @return list<string> */
    public static function chaves(): array
    {
        return array_keys(self::TODAS);
    }

    /** @return list<string> as áreas com dados do site (todas menos Gestão) */
    public static function doSite(): array
    {
        return array_values(array_diff(self::chaves(), [self::GESTAO]));
    }

    public static function existe(string $area): bool
    {
        return isset(self::TODAS[$area]);
    }

    public static function rotulo(string $area): string
    {
        return self::TODAS[$area]['rotulo'] ?? $area;
    }

    /**
     * @param  list<string>|null  $chaves  só estas áreas (null = todas)
     * @return list<array{chave: string, rotulo: string, descricao: string}>
     */
    public static function lista(?array $chaves = null): array
    {
        return array_map(fn (string $chave) => ['chave' => $chave, ...self::TODAS[$chave]], $chaves ?? self::chaves());
    }
}

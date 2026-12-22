<?php

namespace App\Support;

/**
 * Telefones no formato do WhatsApp (só dígitos, com o 55 do Brasil), para achar a mesma pessoa
 * no WhatsApp e no cadastro do site. O WhatsApp às vezes entrega celular brasileiro sem o nono dígito.
 */
class Telefone
{
    public static function normalizar(?string $telefone): ?string
    {
        $digitos = preg_replace('/\D/', '', (string) $telefone);

        if ($digitos === '' || strlen($digitos) < 10) {
            return null;
        }

        if (strlen($digitos) <= 11) {
            $digitos = '55'.ltrim($digitos, '0');
        }

        return $digitos;
    }

    /** @return list<string> o número e, para celular do Brasil, a forma com e sem o nono dígito */
    public static function variantes(?string $telefone): array
    {
        $numero = self::normalizar($telefone);

        if ($numero === null) {
            return [];
        }

        $variantes = [$numero];

        if (str_starts_with($numero, '55')) {
            $ddd = substr($numero, 2, 2);
            $resto = substr($numero, 4);

            if (strlen($resto) === 9 && $resto[0] === '9') {
                $variantes[] = '55'.$ddd.substr($resto, 1);
            } elseif (strlen($resto) === 8 && in_array($resto[0], ['6', '7', '8', '9'], true)) {
                $variantes[] = '55'.$ddd.'9'.$resto;
            }
        }

        return $variantes;
    }
}

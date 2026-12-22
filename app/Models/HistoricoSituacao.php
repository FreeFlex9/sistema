<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Valor de um item da situação de uma área no fim de cada dia (a última sincronização do dia vale).
 * `data` fica como texto AAAA-MM-DD (sem cast de data) para a busca por dia funcionar igual no SQLite e no MySQL.
 */
class HistoricoSituacao extends Model
{
    protected $table = 'historico_situacao';

    protected $fillable = ['data', 'area', 'chave', 'valor'];

    protected function casts(): array
    {
        return ['valor' => 'float'];
    }
}

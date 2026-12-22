<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Cada busca de dados no site, agendada ou pedida no painel. */
class Sincronizacao extends Model
{
    protected $table = 'sincronizacoes';

    protected $fillable = ['origem', 'iniciada_em', 'concluida_em', 'sucesso', 'erro'];

    protected function casts(): array
    {
        return ['iniciada_em' => 'datetime', 'concluida_em' => 'datetime', 'sucesso' => 'boolean'];
    }
}

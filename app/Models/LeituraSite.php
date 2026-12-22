<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Última resposta do /api/gestao/v1/resumo do site para um período (hoje, 7d, 30d...). */
class LeituraSite extends Model
{
    protected $table = 'leituras_site';

    protected $fillable = ['periodo', 'de', 'ate', 'dados', 'buscada_em'];

    protected function casts(): array
    {
        return ['dados' => 'array', 'buscada_em' => 'datetime', 'de' => 'date', 'ate' => 'date'];
    }

    /** @return array<string, mixed>|null o relatório de uma área nesta leitura */
    public function area(string $area): ?array
    {
        return collect($this->dados['areas'] ?? [])->firstWhere('area', $area);
    }
}

<?php

namespace App\Models;

use Database\Factories\MetaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Meta mensal de um indicador de uma área, comparada com o valor de "Este mês". */
class Meta extends Model
{
    /** @use HasFactory<MetaFactory> */
    use HasFactory;

    protected $fillable = ['area', 'indicador', 'valor_alvo', 'user_id'];

    protected function casts(): array
    {
        return ['valor_alvo' => 'float'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

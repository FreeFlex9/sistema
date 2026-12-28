<?php

namespace App\Models;

use Database\Factories\NumeroMensalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Valor digitado pela equipe para um mês (`mes` = AAAA-MM). Os campos de cada área ficam em NumerosMensaisService. */
class NumeroMensal extends Model
{
    /** @use HasFactory<NumeroMensalFactory> */
    use HasFactory;

    protected $table = 'numeros_mensais';

    protected $fillable = ['area', 'chave', 'mes', 'valor', 'user_id'];

    protected function casts(): array
    {
        return ['valor' => 'float'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

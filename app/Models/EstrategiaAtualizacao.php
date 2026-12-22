<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Registro do acompanhamento de uma estratégia: o que foi feito e, se mudou, o novo status e progresso. */
class EstrategiaAtualizacao extends Model
{
    protected $table = 'estrategia_atualizacoes';

    protected $fillable = ['estrategia_id', 'user_id', 'texto', 'status', 'progresso'];

    public function estrategia(): BelongsTo
    {
        return $this->belongsTo(Estrategia::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

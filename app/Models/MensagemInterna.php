<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Mensagem da Comunicação. `resultados` guarda os indicadores como estavam na hora do envio. */
class MensagemInterna extends Model
{
    protected $table = 'comunicacao_mensagens';

    protected $fillable = ['conversa_id', 'user_id', 'automatica', 'texto', 'resultados'];

    protected function casts(): array
    {
        return ['automatica' => 'boolean', 'resultados' => 'array'];
    }

    public function conversa(): BelongsTo
    {
        return $this->belongsTo(ConversaInterna::class, 'conversa_id');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Até onde a pessoa leu a conversa e se ela é avisada das mensagens novas (`acompanha`). */
class ParticipanteInterno extends Model
{
    protected $table = 'comunicacao_participantes';

    protected $fillable = ['conversa_id', 'user_id', 'acompanha', 'ultima_lida_id'];

    protected function casts(): array
    {
        return ['acompanha' => 'boolean', 'ultima_lida_id' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

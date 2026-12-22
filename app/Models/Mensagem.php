<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Mensagem de uma conversa: `entrada` (da pessoa) ou `saida` (da equipe, pelo sistema ou pelo próprio canal). */
class Mensagem extends Model
{
    public const ENTRADA = 'entrada';

    public const SAIDA = 'saida';

    protected $table = 'atendimento_mensagens';

    protected $fillable = ['conversa_id', 'direcao', 'texto', 'user_id', 'id_externo', 'site_mensagem_id', 'status_envio', 'erro', 'enviada_em'];

    protected function casts(): array
    {
        return ['enviada_em' => 'datetime'];
    }

    public function conversa(): BelongsTo
    {
        return $this->belongsTo(Conversa::class);
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

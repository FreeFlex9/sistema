<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Pessoa atendida: junta as conversas dela em todos os canais (pelo telefone, e-mail ou cadastro do site). */
class Contato extends Model
{
    protected $table = 'atendimento_contatos';

    protected $fillable = ['nome', 'telefone', 'email', 'site_tipo', 'site_id'];

    public function conversas(): HasMany
    {
        return $this->hasMany(Conversa::class)->orderByDesc('ultima_mensagem_em');
    }
}

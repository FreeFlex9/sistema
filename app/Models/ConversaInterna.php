<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Conversa da equipe na Comunicação: o mural `geral` (uma só), um pedido a uma `area` (todos leem, a área é avisada)
 * ou uma conversa `direta` entre duas pessoas (só elas leem).
 */
class ConversaInterna extends Model
{
    public const GERAL = 'geral';

    public const AREA = 'area';

    public const DIRETA = 'direta';

    protected $table = 'comunicacao_conversas';

    protected $fillable = ['tipo', 'chave', 'area_origem', 'area_destino', 'assunto', 'user_id', 'resolvida_em', 'ultima_mensagem_em'];

    protected function casts(): array
    {
        return ['resolvida_em' => 'datetime', 'ultima_mensagem_em' => 'datetime'];
    }

    public function mensagens(): HasMany
    {
        return $this->hasMany(MensagemInterna::class, 'conversa_id');
    }

    public function ultimaMensagem(): HasOne
    {
        return $this->hasOne(MensagemInterna::class, 'conversa_id')->latestOfMany();
    }

    public function participantes(): HasMany
    {
        return $this->hasMany(ParticipanteInterno::class, 'conversa_id');
    }

    public function criador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Tudo é aberto à equipe, menos as conversas diretas dos outros. */
    public function scopeVisivelPara(Builder $query, User $user): void
    {
        $query->where(fn (Builder $q) => $q
            ->where('tipo', '!=', self::DIRETA)
            ->orWhereHas('participantes', fn (Builder $p) => $p->where('user_id', $user->id)));
    }

    public function podeSerLidaPor(User $user): bool
    {
        return $this->tipo !== self::DIRETA || $this->participantes()->where('user_id', $user->id)->exists();
    }
}

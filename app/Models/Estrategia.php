<?php

namespace App\Models;

use Database\Factories\EstrategiaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Estratégia (ação planejada) de uma área, opcionalmente ligada a um indicador do site. */
class Estrategia extends Model
{
    /** @use HasFactory<EstrategiaFactory> */
    use HasFactory;

    /** @var array<string, string> */
    public const STATUS = [
        'planejada' => 'Planejada',
        'em_andamento' => 'Em andamento',
        'pausada' => 'Pausada',
        'concluida' => 'Concluída',
        'cancelada' => 'Cancelada',
    ];

    public const ATIVAS = ['planejada', 'em_andamento', 'pausada'];

    protected $fillable = ['area', 'titulo', 'descricao', 'responsavel', 'status', 'progresso', 'indicador', 'inicio', 'prazo', 'user_id'];

    protected function casts(): array
    {
        return ['inicio' => 'date:Y-m-d', 'prazo' => 'date:Y-m-d', 'progresso' => 'integer'];
    }

    public function atualizacoes(): HasMany
    {
        return $this->hasMany(EstrategiaAtualizacao::class)->latest()->latest('id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function atrasada(): bool
    {
        return $this->prazo !== null && in_array($this->status, self::ATIVAS, true) && $this->prazo->lt(now(config('freeflex.fuso'))->startOfDay());
    }
}

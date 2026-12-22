<?php

namespace App\Models;

use App\Support\Canais;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/** Conversa de um contato em um canal. Mensagem nova da pessoa reabre a conversa resolvida. */
class Conversa extends Model
{
    protected $table = 'atendimento_conversas';

    /** @var array<string, string> */
    public const STATUS = [
        'aberta' => 'Aberta',
        'pendente' => 'Aguardando a pessoa',
        'resolvida' => 'Resolvida',
    ];

    protected $fillable = [
        'contato_id', 'canal', 'chave_externa', 'site_tipo', 'site_id', 'site_demanda_id', 'site_demanda_titulo',
        'status', 'user_id', 'nao_lidas', 'ultima_mensagem_texto', 'ultima_mensagem_em', 'ultima_entrada_em',
    ];

    protected $attributes = ['status' => 'aberta', 'nao_lidas' => 0];

    protected function casts(): array
    {
        return ['ultima_mensagem_em' => 'datetime', 'ultima_entrada_em' => 'datetime', 'nao_lidas' => 'integer'];
    }

    public function contato(): BelongsTo
    {
        return $this->belongsTo(Contato::class);
    }

    public function responsavel(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function mensagens(): HasMany
    {
        return $this->hasMany(Mensagem::class)->orderBy('enviada_em')->orderBy('id');
    }

    /**
     * WhatsApp, Instagram e Messenger só aceitam resposta livre até 24 h depois da última mensagem da pessoa.
     * O Suporte do site e do app não tem janela.
     */
    public function janelaFechaEm(): ?Carbon
    {
        if (! Canais::temJanela($this->canal)) {
            return null;
        }

        return $this->ultima_entrada_em?->copy()->addHours((int) config('atendimento.janela_resposta_horas'));
    }

    public function podeResponder(): bool
    {
        if (! Canais::temJanela($this->canal)) {
            return true;
        }

        return $this->janelaFechaEm()?->isFuture() ?? false;
    }

    /** Registra a mensagem no resumo da conversa (lista da caixa). */
    public function registrar(Mensagem $mensagem): void
    {
        if ($this->ultima_mensagem_em === null || $mensagem->enviada_em->gte($this->ultima_mensagem_em)) {
            $this->ultima_mensagem_texto = $mensagem->texto;
            $this->ultima_mensagem_em = $mensagem->enviada_em;
        }

        if ($mensagem->direcao === Mensagem::ENTRADA) {
            if ($this->ultima_entrada_em === null || $mensagem->enviada_em->gt($this->ultima_entrada_em)) {
                $this->ultima_entrada_em = $mensagem->enviada_em;
            }
            $this->nao_lidas++;
            if ($this->status !== 'aberta') {
                $this->status = 'aberta';
            }
        }

        $this->save();
    }
}

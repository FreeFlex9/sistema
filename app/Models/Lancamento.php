<?php

namespace App\Models;

use Database\Factories\LancamentoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Um ganho ou gasto da FreeFlex. `data` fica como texto AAAA-MM-DD para filtrar por mês igual no SQLite e no MySQL. */
class Lancamento extends Model
{
    /** @use HasFactory<LancamentoFactory> */
    use HasFactory;

    public const GANHO = 'ganho';

    public const GASTO = 'gasto';

    protected $table = 'lancamentos';

    protected $fillable = ['tipo', 'descricao', 'valor', 'data', 'user_id'];

    protected function casts(): array
    {
        return ['valor' => 'float'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

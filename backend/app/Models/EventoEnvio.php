<?php

namespace App\Models;

use App\Models\Enums\EstadoEnvio;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property EstadoEnvio $estado
 * @property Carbon $created_at
 */
#[Fillable(['user_id', 'estado', 'nota'])]
class EventoEnvio extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'eventos_envio';

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['estado' => EstadoEnvio::class];
    }
}

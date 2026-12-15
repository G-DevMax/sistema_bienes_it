<?php

namespace App\Models\Tickets;

use App\Models\Bienes\items;
use App\Models\User;
use App\Traits\LogsHistory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketRecordatorio extends Model
{
    use LogsHistory;

    public const CACHE_KEY_VIGENTES = 'tickets.recordatorios.vigentes';

    public const MAX_BADGE = 99;

    protected $table = 'ticket_recordatorios';

    protected $fillable = [
        'titulo',
        'descripcion',
        'item_id',
        'creado_por',
        'cerrado_por',
        'cerrado_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cerrado_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVigentes(Builder $query): Builder
    {
        return $query->whereNull('cerrado_at');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeCerrados(Builder $query): Builder
    {
        return $query->whereNotNull('cerrado_at');
    }

    public function estaCerrado(): bool
    {
        return $this->cerrado_at !== null;
    }

    public static function conteoBadge(int $vigentes): ?int
    {
        return $vigentes > 0 ? min($vigentes, self::MAX_BADGE) : null;
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(items::class, 'item_id');
    }

    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function cerradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cerrado_por');
    }
}

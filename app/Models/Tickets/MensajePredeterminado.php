<?php

namespace App\Models\Tickets;

use App\Traits\LogsHistory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MensajePredeterminado extends Model
{
    use LogsHistory;

    protected $table = 'mensajes_predeterminados';

    protected $fillable = [
        'titulo',
        'mensaje',
        'nivel',
        'activo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function avisos(): HasMany
    {
        return $this->hasMany(TicketAviso::class, 'mensaje_predeterminado_id');
    }
}

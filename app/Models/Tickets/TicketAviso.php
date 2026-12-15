<?php

namespace App\Models\Tickets;

use App\Models\User;
use App\Traits\LogsHistory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketAviso extends Model
{
    use LogsHistory;

    public const MAX_VIGENTES = 2;

    public const NIVEL_INFO = 'Info';

    public const NIVEL_WARNING = 'Warning';

    public const NIVEL_DANGER = 'Danger';

    public const NIVELES = [
        self::NIVEL_INFO,
        self::NIVEL_WARNING,
        self::NIVEL_DANGER,
    ];

    /**
     * Estilos de alto contraste para la vista pública (sin backdrop-blur).
     *
     * @var array<string, array{etiqueta: string, contenedor: string, badge: string, icono: string}>
     */
    private const ESTILOS_NIVEL = [
        self::NIVEL_INFO => [
            'etiqueta' => 'Aviso',
            'contenedor' => 'bg-sky-950 border-sky-500/50 text-sky-100',
            'badge' => 'bg-sky-500/20 text-sky-200 border-sky-400/40',
            'icono' => 'text-sky-400',
        ],
        self::NIVEL_WARNING => [
            'etiqueta' => 'Atención',
            'contenedor' => 'bg-amber-950/70 border-amber-500/50 text-amber-100',
            'badge' => 'bg-amber-500/20 text-amber-200 border-amber-400/40',
            'icono' => 'text-amber-400',
        ],
        self::NIVEL_DANGER => [
            'etiqueta' => 'Información importante',
            'contenedor' => 'bg-red-950/80 border-red-500/50 text-red-100',
            'badge' => 'bg-red-500/20 text-red-200 border-red-400/40',
            'icono' => 'text-red-400',
        ],
    ];

    protected $table = 'ticket_avisos';

    protected $fillable = [
        'mensaje_predeterminado_id',
        'mensaje',
        'nivel',
        'publicado_por',
        'expira_at',
        'desactivado_at',
        'desactivado_por',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expira_at' => 'datetime',
            'desactivado_at' => 'datetime',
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
        return $query->whereNull('desactivado_at')->where('expira_at', '>', now());
    }

    public function estaVigente(): bool
    {
        return $this->desactivado_at === null
            && $this->expira_at !== null
            && $this->expira_at->isFuture();
    }

    /**
     * @return array{etiqueta: string, contenedor: string, badge: string, icono: string}
     */
    public static function estiloNivel(string $nivel): array
    {
        return self::ESTILOS_NIVEL[$nivel] ?? self::ESTILOS_NIVEL[self::NIVEL_WARNING];
    }

    public function plantilla(): BelongsTo
    {
        return $this->belongsTo(MensajePredeterminado::class, 'mensaje_predeterminado_id');
    }

    public function publicadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'publicado_por');
    }

    public function desactivadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'desactivado_por');
    }
}

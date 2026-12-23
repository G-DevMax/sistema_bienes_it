<?php

namespace App\Models\Bienes;

use App\Models\funcionarios;
use App\Models\User;
use App\Traits\BuscadorUniversal;
use App\Traits\LogsHistory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class movimientos extends Model
{
    use BuscadorUniversal, HasFactory, LogsHistory;

    // tipos de movimiento
    public const INGRESO = 'ingreso';

    public const PRESTAMO = 'prestamo';

    public const TRANSFERENCIA = 'transferencia';

    public const DEVOLUCION = 'devolucion';

    public const BAJA = 'baja';

    public const SQL_HIJOS_ACTIVOS = '(SELECT COALESCE(SUM(h.cantidad), 0) FROM movimientos h WHERE h.movimiento_origen_id = movimientos.id AND h.anulado_at IS NULL)';

    public const ETIQUETAS = [
        self::INGRESO => 'Ingreso',
        self::PRESTAMO => 'Préstamo',
        self::TRANSFERENCIA => 'Transferencia',
        self::DEVOLUCION => 'Devolución',
        self::BAJA => 'Baja',
    ];

    // definicion de columnas para el buscadorUniversal
    protected array $buscador = [
        'item.descripcion',
        'item.codigo_patrimonial',
        'funcionario.nombre',
    ];

    protected $table = 'movimientos';

    protected $fillable = [
        'lote_id',
        'item_id',
        'funcionario_id',
        'user_id',
        'tipo_movimiento',
        'movimiento_origen_id',
        'fecha_movimiento',
        'fecha_devolucion_prevista',
        'cantidad',
        'motivo',
        'observaciones',
        'anulado_at',
        'anulado_por',
        'motivo_anulacion',
    ];

    protected function casts(): array
    {
        return [
            'fecha_movimiento' => 'datetime',
            'fecha_devolucion_prevista' => 'date',
            'anulado_at' => 'datetime',
            'cantidad' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    // relacion muchos a uno con la tabla items
    public function item()
    {
        return $this->belongsTo(items::class, 'item_id');
    }

    // relacion muchos a uno con la tabla funcionarios
    public function funcionario()
    {
        return $this->belongsTo(funcionarios::class, 'funcionario_id');
    }

    // usuario que registro el movimiento
    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // usuario que anulo el movimiento
    public function anuladoPor()
    {
        return $this->belongsTo(User::class, 'anulado_por');
    }

    // prestamo/transferencia original (para devoluciones y bajas de items entregados)
    public function origen()
    {
        return $this->belongsTo(movimientos::class, 'movimiento_origen_id');
    }

    // devoluciones/bajas registradas contra este movimiento
    public function hijos()
    {
        return $this->hasMany(movimientos::class, 'movimiento_origen_id');
    }

    // movimientos que comparten el mismo lote_id (cuando se registran varios items juntos)
    public function lote(): HasMany
    {
        return $this->hasMany(self::class, 'lote_id', 'lote_id')
            ->whereNotNull('lote_id')
            ->orderBy('id');
    }

    public function scopeActivos($query)
    {
        return $query->whereNull('anulado_at');
    }

    public function scopePrestamosPendientes($query)
    {
        return $query->activos()
            ->where('tipo_movimiento', self::PRESTAMO)
            ->whereRaw('cantidad > '.self::SQL_HIJOS_ACTIVOS);
    }

    public function estaAnulado(): bool
    {
        return $this->anulado_at !== null;
    }

    // prestamos y transferencias son los unicos que dejan unidades "afuera"
    public function esEntrega(): bool
    {
        return in_array($this->tipo_movimiento, [self::PRESTAMO, self::TRANSFERENCIA], true);
    }

    // cantidad que todavia no volvio (ni fue dada de baja) de un prestamo/transferencia
    public function cantidadPendiente(): int
    {
        if (! $this->esEntrega() || $this->estaAnulado()) {
            return 0;
        }

        // usa el valor precargado con withSum si existe, para evitar consultas extra
        if (array_key_exists('hijos_activos', $this->attributes)) {
            $resuelto = $this->attributes['hijos_activos'];
        } elseif (array_key_exists('hijos_activos_sum_cantidad', $this->attributes)) {
            $resuelto = $this->attributes['hijos_activos_sum_cantidad'];
        } else {
            $resuelto = $this->hijos()->activos()->sum('cantidad');
        }

        return max(0, $this->cantidad - (int) $resuelto);
    }

    /**
     * @return Collection<int, self>
     */
    public function movimientosLote(): Collection
    {
        if (! $this->lote_id) {
            return collect([$this]);
        }

        $filas = $this->relationLoaded('lote') ? $this->lote : $this->lote()->get();

        return $filas->isNotEmpty() ? $filas : collect([$this]);
    }

    public function esLote(): bool
    {
        if (! $this->lote_id) {
            return false;
        }

        if (array_key_exists('lote_count', $this->attributes)) {
            return (int) $this->attributes['lote_count'] > 1;
        }

        return $this->movimientosLote()->count() > 1;
    }

    public function cantidadTotalLote(): int
    {
        return (int) $this->movimientosLote()->sum('cantidad');
    }

    public function cantidadPendienteLote(): int
    {
        return (int) $this->movimientosLote()->sum(fn (self $m): int => $m->cantidadPendiente());
    }

    public function estaAnuladoLote(): bool
    {
        return $this->movimientosLote()->every(fn (self $m): bool => $m->estaAnulado());
    }

    public function estaVencidoLote(): bool
    {
        return $this->tipo_movimiento === self::PRESTAMO
            && $this->fecha_devolucion_prevista !== null
            && $this->fecha_devolucion_prevista->isPast()
            && ! $this->fecha_devolucion_prevista->isToday()
            && $this->cantidadPendienteLote() > 0;
    }

    public function estaVencido(): bool
    {
        return $this->tipo_movimiento === self::PRESTAMO
            && $this->fecha_devolucion_prevista !== null
            && $this->fecha_devolucion_prevista->isPast()
            && ! $this->fecha_devolucion_prevista->isToday()
            && $this->cantidadPendiente() > 0;
    }

    public function etiquetaTipo(): string
    {
        return self::ETIQUETAS[$this->tipo_movimiento] ?? ucfirst($this->tipo_movimiento);
    }
}

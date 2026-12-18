<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Tickets\Ticket;
use App\Traits\LogsHistory;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, LogsHistory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'rol_id',
        'password',
        'estado_user',
    ];

    // relacion muchos a uno con la tabla roles
    public function rol()
    {
        return $this->belongsTo(rol::class);
    }

    public function ticketsAsignados(): HasMany
    {
        return $this->hasMany(Ticket::class, 'asignado_a')
            ->where('estado', Ticket::ESTADO_ASIGNADO);
    }

    public function scopeTecnicosActivos(Builder $query): Builder
    {
        return $query->where('estado_user', 1)
            ->whereIn('rol_id', [rol::ADMIN, rol::TECNICO_TERCERIZADO]);
    }

    public function esAdmin(): bool
    {
        return (int) $this->rol_id === rol::ADMIN;
    }

    public function tieneRol(int ...$roles): bool
    {
        return in_array((int) $this->rol_id, $roles, true);
    }

    public function puedeIniciarSesion(): bool
    {
        return (int) $this->estado_user === 1 && ! $this->tieneRol(rol::FUNCIONARIO);
    }

    public function rutaInicio(): string
    {
        return match ((int) $this->rol_id) {
            rol::TECNICO_TERCERIZADO => route('tickets.dashboard'),
            default => route('menu_bientes'),
        };
    }

    /**
     * Devuelve el nombre del usuario sin el sufijo operativo "(Ti)" usado en cuentas técnicas.
     */
    public function nombreParaMostrar(): string
    {
        $limpio = preg_replace('/\s*\(\s*ti\s*\)\s*/iu', ' ', (string) $this->name) ?? (string) $this->name;
        $limpio = trim((string) preg_replace('/\s+/u', ' ', $limpio));

        return $limpio !== '' ? $limpio : trim((string) $this->name);
    }

    /**
     * Genera hasta 2 iniciales a partir del nombre limpio (sin "(Ti)").
     */
    public function iniciales(): string
    {
        $partes = preg_split('/\s+/u', $this->nombreParaMostrar(), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($partes === []) {
            return 'US';
        }

        if (count($partes) === 1) {
            return mb_strtoupper(mb_substr($partes[0], 0, 2, 'UTF-8'), 'UTF-8');
        }

        return mb_strtoupper(
            mb_substr($partes[0], 0, 1, 'UTF-8').mb_substr($partes[1], 0, 1, 'UTF-8'),
            'UTF-8'
        );
    }

    /**
     * Devuelve la etiqueta del rol sin disparar consultas adicionales en cada render del layout.
     */
    public function nombreRol(): string
    {
        if ($this->relationLoaded('rol') && $this->rol !== null) {
            return (string) $this->rol->nombre;
        }

        return match ((int) $this->rol_id) {
            rol::ADMIN => 'Administrador IT',
            rol::SUPERVISOR => 'Supervisor IT',
            rol::DIRECTOR => 'Director/Jefe de Área',
            rol::FUNCIONARIO => 'Funcionario',
            rol::TECNICO_TERCERIZADO => 'Técnico Tercerizado',
            default => 'Usuario',
        };
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'rol_id' => 'integer',
            'estado_user' => 'integer',
        ];
    }
}

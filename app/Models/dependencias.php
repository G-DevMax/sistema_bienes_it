<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class dependencias extends Model
{
    use \App\Traits\BuscadorUniversal, \App\Traits\LogsHistory, HasFactory;

    protected $table = 'dependencias';

    protected array $buscador = [
        'nombre',
    ];

    /** @var array<int, string> */
    protected array $buscadorSiglas = [
        'nombre',
    ];

    protected $fillable = [
        'nombre',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    // relacion uno a muchos con la tabla funcionarios
    public function funcionarios()
    {
        return $this->hasMany(funcionarios::class, 'dependencia_id');
    }
}

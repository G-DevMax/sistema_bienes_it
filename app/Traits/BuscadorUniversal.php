<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/*
    @mixin \Illuminate\Database\Eloquent\Model
    @property array<int, string> $buscador
    @property array<int, string> $buscadorSiglas
*/

trait BuscadorUniversal
{
    // scope dinamico para buscar en las columnas definidas en $buscador de cada modelo
    public function scopeBuscadorUniversal(Builder $query, ?string $term): void
    {
        $rawTerm = trim($term ?? '');

        // Si el término está vacío o el modelo no tiene columnas configuradas, no hace nada
        if ($rawTerm === '' || empty($this->buscador)) {
            return;
        }

        $escapedTerm = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $rawTerm);
        $buscadorSiglas = $this->buscadorSiglas ?? [];
        $patronSiglas = $buscadorSiglas !== [] ? $this->construirPatronSiglas($rawTerm) : null;

        // Agrupación de las condciones WHERE
        $query->where(function (Builder $subQuery) use ($escapedTerm, $buscadorSiglas, $patronSiglas): void {
            foreach ($this->buscador as $column) {
                $patronColumna = in_array($column, $buscadorSiglas, true) ? $patronSiglas : null;

                // Si la columna incluye un punto (ej: 'departamento.nombre'), busca en la relación
                if (Str::contains($column, '.')) {
                    [$relation, $relationColumn] = explode('.', $column, 2);

                    $subQuery->orWhereHas($relation, function (Builder $relQuery) use ($relationColumn, $escapedTerm, $patronColumna): void {
                        $relQuery->where(function (Builder $colQuery) use ($relationColumn, $escapedTerm, $patronColumna): void {
                            $this->aplicarCondicionBusqueda($colQuery, $colQuery->qualifyColumn($relationColumn), $escapedTerm, $patronColumna);
                        });
                    });
                } else {
                    // Si es una columna normal de la tabla actual, se califica con el nombre de la tabla
                    // para evitar errores de "ambiguous column" si se hacen joins manuales
                    $this->aplicarCondicionBusqueda($subQuery, $this->qualifyColumn($column), $escapedTerm, $patronColumna);
                }
            }
        });
    }

    private function aplicarCondicionBusqueda(Builder $query, string $qualifiedColumn, string $escapedTerm, ?string $patronSiglas): void
    {
        $query->orWhere($qualifiedColumn, 'LIKE', "%{$escapedTerm}%");

        if ($patronSiglas !== null) {
            // ponytail: busca iniciales literales con LIKE (full scan en catálogo chico); migrar a columna siglas indexada si se necesitan siglas irregulares (ej. RRHH) o crece el catálogo.
            $wrappedColumn = $query->getQuery()->getGrammar()->wrap($qualifiedColumn);
            $query->orWhereRaw("CONCAT(' ', {$wrappedColumn}) LIKE ?", [$patronSiglas]);
        }
    }

    private function construirPatronSiglas(string $term): ?string
    {
        $limpio = str_replace('.', '', $term);

        if (preg_match('/^\p{L}{2,10}$/u', $limpio) !== 1) {
            return null;
        }

        return '% '.implode('% ', mb_str_split($limpio)).'%';
    }
}

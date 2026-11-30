<?php

namespace Tests\Feature;

use App\Models\dependencias;
use App\Models\funcionarios;
use App\Models\rol;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class BuscadorSiglasTest extends TestCase
{
    use DatabaseTransactions;

    private function crearAdmin(): User
    {
        return User::withoutEvents(fn (): User => User::factory()->create([
            'rol_id' => rol::ADMIN,
            'estado_user' => 1,
        ]));
    }

    public function test_funcionarios_busca_dependencia_por_siglas_sin_aplicar_siglas_a_nombre_de_persona(): void
    {
        $admin = $this->crearAdmin();
        $sufijo = (string) random_int(100000, 999999);

        $depDgaf = dependencias::withoutEvents(fn (): dependencias => dependencias::create([
            'nombre' => 'Dirección General de Administración y Finanzas '.$sufijo,
        ]));
        $depOtra = dependencias::withoutEvents(fn (): dependencias => dependencias::create([
            'nombre' => 'Unidad de Soporte Técnico '.$sufijo,
        ]));

        $funcDgaf = funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
            'nombre' => 'Carlos Méndez '.$sufijo,
            'dependencia_id' => $depDgaf->id,
            'estado_funcionario' => 1,
        ]));
        $funcNombreIniciales = funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
            'nombre' => 'Diego Gabriel Acosta Fernandez '.$sufijo,
            'dependencia_id' => $depOtra->id,
            'estado_funcionario' => 1,
        ]));

        foreach (['DGAF', 'dgaf', 'D.G.A.F.'] as $termino) {
            $this->actingAs($admin)
                ->get(route('funcionarios.index', ['search' => $termino]))
                ->assertOk()
                ->assertSee($funcDgaf->nombre)
                ->assertDontSee($funcNombreIniciales->nombre);
        }
    }

    public function test_funcionarios_busca_dependencia_por_siglas_ignorando_tildes(): void
    {
        $admin = $this->crearAdmin();
        $sufijo = (string) random_int(100000, 999999);

        $depDit = dependencias::withoutEvents(fn (): dependencias => dependencias::create([
            'nombre' => 'Departamento de Informática y Tecnología '.$sufijo,
        ]));
        $depOtra = dependencias::withoutEvents(fn (): dependencias => dependencias::create([
            'nombre' => 'Coordinación de Compras '.$sufijo,
        ]));

        $funcDit = funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
            'nombre' => 'Laura Benítez '.$sufijo,
            'dependencia_id' => $depDit->id,
            'estado_funcionario' => 1,
        ]));
        $funcOtra = funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
            'nombre' => 'Mario Ríos '.$sufijo,
            'dependencia_id' => $depOtra->id,
            'estado_funcionario' => 1,
        ]));

        $this->actingAs($admin)
            ->get(route('funcionarios.index', ['search' => 'DIT']))
            ->assertOk()
            ->assertSee($funcDit->nombre)
            ->assertDontSee($funcOtra->nombre);
    }

    public function test_dependencias_busca_por_siglas(): void
    {
        $admin = $this->crearAdmin();
        $sufijo = (string) random_int(100000, 999999);

        $depDgaf = dependencias::withoutEvents(fn (): dependencias => dependencias::create([
            'nombre' => 'Dirección General de Administración y Finanzas '.$sufijo,
        ]));
        $depOtra = dependencias::withoutEvents(fn (): dependencias => dependencias::create([
            'nombre' => 'Coordinación de Patrimonio '.$sufijo,
        ]));

        $this->actingAs($admin)
            ->get(route('dependencias.index', ['search' => 'DGAF']))
            ->assertOk()
            ->assertSee($depDgaf->nombre)
            ->assertDontSee($depOtra->nombre);
    }

    public function test_buscador_mantiene_busqueda_normal_y_escapa_comodines_de_forma_segura(): void
    {
        $admin = $this->crearAdmin();
        $sufijo = (string) random_int(100000, 999999);

        $depDgaf = dependencias::withoutEvents(fn (): dependencias => dependencias::create([
            'nombre' => 'Dirección General de Administración y Finanzas '.$sufijo,
        ]));
        $depOtra = dependencias::withoutEvents(fn (): dependencias => dependencias::create([
            'nombre' => 'Secretaría de Prensa '.$sufijo,
        ]));

        $funcDgaf = funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
            'nombre' => 'Ana Duarte '.$sufijo,
            'dependencia_id' => $depDgaf->id,
            'estado_funcionario' => 1,
        ]));
        $funcOtra = funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
            'nombre' => 'Pedro Gómez '.$sufijo,
            'dependencia_id' => $depOtra->id,
            'estado_funcionario' => 1,
        ]));

        // Búsqueda multipalabra tradicional
        $this->actingAs($admin)
            ->get(route('funcionarios.index', ['search' => 'Administración y Finanzas '.$sufijo]))
            ->assertOk()
            ->assertSee($funcDgaf->nombre)
            ->assertDontSee($funcOtra->nombre);

        // Un solo carácter no dispara patrón de siglas ni rompe
        $this->actingAs($admin)
            ->get(route('funcionarios.index', ['search' => 'q']))
            ->assertOk()
            ->assertDontSee($funcOtra->nombre);

        // Comodín LIKE literal escapado: no debe filtrar ni devolver registros ajenos
        $this->actingAs($admin)
            ->get(route('funcionarios.index', ['search' => '%']))
            ->assertOk()
            ->assertDontSee($funcDgaf->nombre)
            ->assertDontSee($funcOtra->nombre);
    }
}

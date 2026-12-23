<?php

namespace Tests\Feature;

use App\Models\Bienes\categorias;
use App\Models\Bienes\estados;
use App\Models\Bienes\items;
use App\Models\dependencias;
use App\Models\funcionarios;
use App\Models\rol;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CatalogosCrudTest extends TestCase
{
    use DatabaseTransactions;

    private function crearAdmin(): User
    {
        return User::withoutEvents(fn (): User => User::factory()->create([
            'rol_id' => rol::ADMIN,
            'estado_user' => 1,
        ]));
    }

    public function test_rutas_show_eliminadas_no_existen_en_catalogos_sin_vista_detalle(): void
    {
        $admin = $this->crearAdmin();

        foreach (['dependencias.show', 'categorias.show', 'funcionarios.show', 'usuarios.show', 'items.show'] as $nombreRuta) {
            $this->assertFalse(Route::has($nombreRuta), "La ruta {$nombreRuta} no debería existir.");
        }

        $this->actingAs($admin)->get('/dependencias/1')->assertMethodNotAllowed();
        $this->actingAs($admin)->get('/categorias/1')->assertMethodNotAllowed();
        $this->actingAs($admin)->get('/funcionarios/1')->assertMethodNotAllowed();
        $this->actingAs($admin)->get('/usuarios/1')->assertMethodNotAllowed();
        $this->actingAs($admin)->get('/items/1')->assertMethodNotAllowed();
    }

    public function test_dependencias_crud_completo_valida_duplicados_y_bloquea_eliminacion_con_funcionarios(): void
    {
        $admin = $this->crearAdmin();
        $sufijo = (string) random_int(100000, 999999);
        $nombreEsperado = 'Dependencia Qa '.$sufijo;
        $nombreEditadoEsperado = 'Dependencia Qa Editada '.$sufijo;

        $this->actingAs($admin)->get(route('dependencias.index'))->assertOk();
        $this->actingAs($admin)->get(route('dependencias.create'))->assertOk();

        $this->actingAs($admin)
            ->post(route('dependencias.store'), ['nombre' => 'dependencia qa '.$sufijo])
            ->assertRedirect(route('dependencias.index'))
            ->assertSessionHas('success', 'Dependencia creada exitosamente.');

        $dependencia = dependencias::where('nombre', $nombreEsperado)->first();
        $this->assertNotNull($dependencia);

        // Nombre duplicado rechazado con mensaje esperado
        $this->actingAs($admin)
            ->post(route('dependencias.store'), ['nombre' => $dependencia->nombre])
            ->assertRedirect(route('dependencias.index'))
            ->assertSessionHas('error', 'Ya existe una dependencia con este nombre.');

        $this->actingAs($admin)
            ->get(route('dependencias.edit', $dependencia))
            ->assertOk()
            ->assertSee($dependencia->nombre);

        $this->actingAs($admin)
            ->put(route('dependencias.update', $dependencia), ['nombre' => 'dependencia qa editada '.$sufijo])
            ->assertRedirect(route('dependencias.index'))
            ->assertSessionHas('success', 'Dependencia actualizada exitosamente.');

        $dependencia->refresh();
        $this->assertSame($nombreEditadoEsperado, $dependencia->nombre);

        // Bloquea eliminación cuando tiene funcionarios asignados
        $funcionario = funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
            'nombre' => 'Funcionario Dep Qa',
            'dependencia_id' => $dependencia->id,
            'estado_funcionario' => 1,
        ]));

        $this->actingAs($admin)
            ->delete(route('dependencias.destroy', $dependencia))
            ->assertRedirect(route('dependencias.index'))
            ->assertSessionHas('error', 'No se puede eliminar la dependencia porque tiene funcionarios asignados.');
        $this->assertModelExists($dependencia);

        // Sin funcionarios se elimina correctamente
        funcionarios::withoutEvents(fn () => $funcionario->delete());

        $this->actingAs($admin)
            ->delete(route('dependencias.destroy', $dependencia))
            ->assertRedirect(route('dependencias.index'))
            ->assertSessionHas('success', 'Dependencia eliminada exitosamente.');
        $this->assertModelMissing($dependencia);

        $this->actingAs($admin)->get(route('dependencias.edit', 99999999))->assertNotFound();
    }

    public function test_categorias_crud_completo_valida_duplicados_y_bloquea_eliminacion_con_items(): void
    {
        $admin = $this->crearAdmin();
        $sufijo = (string) random_int(100000, 999999);
        $nombreEsperado = 'Categoria Qa '.$sufijo;
        $nombreEditadoEsperado = 'Categoria Qa Editada '.$sufijo;

        $this->actingAs($admin)->get(route('categorias.index'))->assertOk();
        $this->actingAs($admin)->get(route('categorias.create'))->assertOk();

        $this->actingAs($admin)
            ->post(route('categorias.store'), ['nombre' => 'categoria qa '.$sufijo])
            ->assertRedirect(route('categorias.index'))
            ->assertSessionHas('success', 'Categoría creada exitosamente.');

        $categoria = categorias::where('nombre', $nombreEsperado)->first();
        $this->assertNotNull($categoria);

        $this->actingAs($admin)
            ->post(route('categorias.store'), ['nombre' => $categoria->nombre])
            ->assertRedirect(route('categorias.index'))
            ->assertSessionHas('error', 'Ya existe una categoría con este nombre.');

        $this->actingAs($admin)
            ->get(route('categorias.edit', $categoria))
            ->assertOk()
            ->assertSee($categoria->nombre);

        $this->actingAs($admin)
            ->put(route('categorias.update', $categoria), ['nombre' => 'categoria qa editada '.$sufijo])
            ->assertRedirect(route('categorias.index'))
            ->assertSessionHas('success', 'Categoría actualizada exitosamente.');

        $categoria->refresh();
        $this->assertSame($nombreEditadoEsperado, $categoria->nombre);

        $item = items::withoutEvents(fn (): items => items::create([
            'categoria_id' => $categoria->id,
            'descripcion' => 'Item Cat Qa',
            'stock_total' => 2,
            'stock_disponible' => 2,
            'estado_id' => estados::NO_APLICA,
        ]));

        $this->actingAs($admin)
            ->delete(route('categorias.destroy', $categoria))
            ->assertRedirect(route('categorias.index'))
            ->assertSessionHas('error', 'No se puede eliminar la categoría porque tiene items asociados.');
        $this->assertModelExists($categoria);

        items::withoutEvents(fn () => $item->delete());

        $this->actingAs($admin)
            ->delete(route('categorias.destroy', $categoria))
            ->assertRedirect(route('categorias.index'))
            ->assertSessionHas('success', 'Categoría eliminada exitosamente.');
        $this->assertModelMissing($categoria);

        $this->actingAs($admin)->get(route('categorias.edit', 99999999))->assertNotFound();
    }

    public function test_funcionarios_crear_editar_actualizar_y_validar_campos(): void
    {
        $admin = $this->crearAdmin();
        $dependencia = dependencias::withoutEvents(
            fn (): dependencias => dependencias::create(['nombre' => 'Dep Func Qa '.uniqid()])
        );
        $nombre = 'Juan Perez Qa '.uniqid();
        $nombreEditado = 'Juan Perez Editado '.uniqid();

        $this->actingAs($admin)->get(route('funcionarios.create'))->assertOk();

        $this->actingAs($admin)
            ->post(route('funcionarios.store'), [
                'nombre' => '',
                'dependencia_id' => 99999999,
            ])
            ->assertRedirect(route('funcionarios.index'))
            ->assertSessionHas('error', 'El nombre del funcionario es obligatorio.');

        $this->actingAs($admin)
            ->post(route('funcionarios.store'), [
                'nombre' => strtolower($nombre),
                'dependencia_id' => $dependencia->id,
            ])
            ->assertRedirect(route('funcionarios.index'))
            ->assertSessionHas('success', 'Funcionario registrado exitosamente.');

        $funcionario = funcionarios::where('dependencia_id', $dependencia->id)->latest('id')->first();
        $this->assertNotNull($funcionario);
        $this->assertSame(1, (int) $funcionario->estado_funcionario);

        $this->actingAs($admin)
            ->get(route('funcionarios.edit', $funcionario))
            ->assertOk()
            ->assertSee($funcionario->nombre);

        $this->actingAs($admin)
            ->put(route('funcionarios.update', $funcionario), [
                'nombre' => $nombreEditado,
                'dependencia_id' => $dependencia->id,
                'estado_funcionario' => '1',
            ])
            ->assertRedirect(route('funcionarios.index'))
            ->assertSessionHas('success', 'Funcionario actualizado exitosamente.');

        $this->assertSame($nombreEditado, $funcionario->fresh()->nombre);
    }

    public function test_funcionarios_valida_ci_numerica_unica_filtra_sin_ci_y_restringe_gestion_a_admin(): void
    {
        $admin = $this->crearAdmin();
        $supervisor = User::withoutEvents(fn (): User => User::factory()->create([
            'rol_id' => rol::SUPERVISOR,
            'estado_user' => 1,
        ]));
        $dependencia = dependencias::withoutEvents(
            fn (): dependencias => dependencias::create(['nombre' => 'Dep Ci Qa '.uniqid()])
        );
        $ciUnica = (string) random_int(50000000, 99999999);

        // Rechaza CI con puntos o letras
        foreach (['4.567.890', '4567abc', '1234'] as $ciInvalida) {
            $this->actingAs($admin)
                ->post(route('funcionarios.store'), [
                    'nombre' => 'Funcionario Ci Invalida',
                    'cedula' => $ciInvalida,
                    'dependencia_id' => $dependencia->id,
                ])
                ->assertRedirect(route('funcionarios.index'))
                ->assertSessionHas('error', 'La cédula debe contener solo números (entre 5 y 15 dígitos).');
        }

        // Crea funcionario con CI numérica válida
        $this->actingAs($admin)
            ->post(route('funcionarios.store'), [
                'nombre' => 'Ana Con Cedula '.uniqid(),
                'cedula' => ' '.$ciUnica.' ',
                'dependencia_id' => $dependencia->id,
            ])
            ->assertRedirect(route('funcionarios.index'))
            ->assertSessionHas('success', 'Funcionario registrado exitosamente.');

        $funcConCi = funcionarios::where('cedula', $ciUnica)->firstOrFail();

        // Rechaza CI duplicada
        $this->actingAs($admin)
            ->post(route('funcionarios.store'), [
                'nombre' => 'Duplicado Ci',
                'cedula' => $ciUnica,
                'dependencia_id' => $dependencia->id,
            ])
            ->assertRedirect(route('funcionarios.index'))
            ->assertSessionHas('error', 'Ya existe un funcionario registrado con esa cédula.');

        // Funcionario sin CI aparece al filtrar ?sin_ci=1 y no aparece quien ya tiene CI
        $funcSinCi = funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
            'nombre' => 'Pedro Sin Cedula '.uniqid(),
            'dependencia_id' => $dependencia->id,
            'estado_funcionario' => 1,
        ]));

        $this->actingAs($admin)
            ->get(route('funcionarios.index', ['sin_ci' => 1, 'search' => $dependencia->nombre]))
            ->assertOk()
            ->assertSee($funcSinCi->nombre)
            ->assertDontSee($funcConCi->nombre);

        // Búsqueda por CI encuentra al funcionario
        $this->actingAs($admin)
            ->get(route('funcionarios.index', ['search' => $ciUnica]))
            ->assertOk()
            ->assertSee($funcConCi->nombre)
            ->assertSee($ciUnica);

        // Permite actualizar manteniendo su propia CI y solo Admin puede editar CI
        $this->actingAs($admin)
            ->put(route('funcionarios.update', $funcConCi), [
                'nombre' => $funcConCi->nombre,
                'cedula' => $ciUnica,
                'dependencia_id' => $dependencia->id,
                'estado_funcionario' => '1',
            ])
            ->assertRedirect(route('funcionarios.index'))
            ->assertSessionHas('success', 'Funcionario actualizado exitosamente.');

        $this->actingAs($supervisor)
            ->put(route('funcionarios.update', $funcSinCi), [
                'nombre' => $funcSinCi->nombre,
                'cedula' => (string) random_int(50000000, 99999999),
                'dependencia_id' => $dependencia->id,
                'estado_funcionario' => '1',
            ])
            ->assertForbidden();
    }

    public function test_usuarios_crear_editar_y_validar_correo_duplicado(): void
    {
        $admin = $this->crearAdmin();
        $correo = 'nuevo_usuario_'.uniqid().'@example.com';

        $this->actingAs($admin)
            ->get(route('usuarios.create'))
            ->assertOk()
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('Generar Contraseña')
            ->assertSee('aria-label="Mostrar u ocultar contraseñas"', false);

        $this->actingAs($admin)
            ->post(route('usuarios.store'), [
                'name' => 'maria lopez qa',
                'email' => strtoupper($correo),
                'password' => 'clave1234',
                'password_confirmation' => 'clave1234',
                'rol_id' => rol::DIRECTOR,
            ])
            ->assertRedirect(route('usuarios.index'))
            ->assertSessionHas('success', 'Usuario creado exitosamente.');

        $usuario = User::where('email', $correo)->first();
        $this->assertNotNull($usuario);
        $this->assertSame('Maria Lopez Qa', $usuario->name);
        $this->assertSame(rol::DIRECTOR, $usuario->rol_id);
        $this->assertSame(1, $usuario->estado_user);

        // Correo duplicado rechazado
        $this->actingAs($admin)
            ->post(route('usuarios.store'), [
                'name' => 'Otro Usuario',
                'email' => $correo,
                'password' => 'clave1234',
                'password_confirmation' => 'clave1234',
                'rol_id' => rol::DIRECTOR,
            ])
            ->assertRedirect(route('usuarios.index'))
            ->assertSessionHas('error', 'Este correo electrónico ya se encuentra registrado.');

        $this->actingAs($admin)
            ->get(route('usuarios.edit', $usuario))
            ->assertOk()
            ->assertSee($usuario->name)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('Generar Contraseña')
            ->assertSee('aria-label="Mostrar u ocultar contraseñas"', false);

        $this->actingAs($admin)->get(route('usuarios.edit', 99999999))->assertNotFound();
    }

    public function test_usuarios_requiere_confirmacion_de_contrasena_al_crear_y_cambiar(): void
    {
        $admin = $this->crearAdmin();
        $correoRechazado = 'sin_confirmacion_'.uniqid().'@example.com';

        $this->actingAs($admin)
            ->post(route('usuarios.store'), [
                'name' => 'Usuario Sin Confirmar',
                'email' => $correoRechazado,
                'password' => 'clave1234',
                'password_confirmation' => 'otra1234',
                'rol_id' => rol::DIRECTOR,
            ])
            ->assertRedirect(route('usuarios.index'))
            ->assertSessionHas('error', 'La confirmación de la contraseña no coincide.');

        $this->assertDatabaseMissing('users', ['email' => $correoRechazado]);

        $usuario = User::withoutEvents(fn (): User => User::factory()->create([
            'password' => 'inicial123',
            'rol_id' => rol::DIRECTOR,
            'estado_user' => 1,
        ]));

        // Confirmación distinta al actualizar contraseña es rechazada
        $this->actingAs($admin)
            ->put(route('usuarios.update', $usuario), [
                'name' => $usuario->name,
                'email' => $usuario->email,
                'password' => 'nueva1234',
                'password_confirmation' => 'distinta1234',
                'rol_id' => $usuario->rol_id,
                'estado_user' => 1,
            ])
            ->assertRedirect(route('usuarios.index'))
            ->assertSessionHas('error', 'La confirmación de la contraseña no coincide.');

        $this->assertTrue(Hash::check('inicial123', $usuario->fresh()->password));

        // Confirmación sin contraseña nueva también es rechazada
        $this->actingAs($admin)
            ->put(route('usuarios.update', $usuario), [
                'name' => $usuario->name,
                'email' => $usuario->email,
                'password' => '',
                'password_confirmation' => 'nueva1234',
                'rol_id' => $usuario->rol_id,
                'estado_user' => 1,
            ])
            ->assertRedirect(route('usuarios.index'))
            ->assertSessionHas('error', 'Debe ingresar la nueva contraseña para confirmarla.');

        // Sin contraseña ni confirmación: conserva la actual
        $this->actingAs($admin)
            ->put(route('usuarios.update', $usuario), [
                'name' => 'Nombre Editado',
                'email' => $usuario->email,
                'password' => '',
                'password_confirmation' => '',
                'rol_id' => $usuario->rol_id,
                'estado_user' => 1,
            ])
            ->assertRedirect(route('usuarios.index'))
            ->assertSessionHas('success', 'Usuario actualizado exitosamente.');

        $this->assertTrue(Hash::check('inicial123', $usuario->fresh()->password));

        // Con contraseña y confirmación coincidentes: actualiza la contraseña
        $this->actingAs($admin)
            ->put(route('usuarios.update', $usuario), [
                'name' => 'Nombre Editado',
                'email' => $usuario->email,
                'password' => 'nueva1234',
                'password_confirmation' => 'nueva1234',
                'rol_id' => $usuario->rol_id,
                'estado_user' => 1,
            ])
            ->assertRedirect(route('usuarios.index'))
            ->assertSessionHas('success', 'Usuario actualizado exitosamente.');

        $this->assertTrue(Hash::check('nueva1234', $usuario->fresh()->password));
    }
}

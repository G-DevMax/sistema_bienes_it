<?php

namespace Tests\Feature;

use App\Models\Bienes\items;
use App\Models\historial_cambios;
use App\Models\rol;
use App\Models\Tickets\MensajePredeterminado;
use App\Models\Tickets\TicketAviso;
use App\Models\Tickets\TicketRecordatorio;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class TicketAvisosYRecordatoriosTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function como(User $usuario): static
    {
        $this->flushSession();

        return $this->actingAs($usuario);
    }

    private function crearUsuarioConRol(int $rolId): User
    {
        return User::withoutEvents(fn (): User => User::factory()->create([
            'rol_id' => $rolId,
            'estado_user' => 1,
            'password' => 'secret123',
        ]));
    }

    private function crearPlantilla(array $atributos = []): MensajePredeterminado
    {
        return MensajePredeterminado::withoutEvents(fn (): MensajePredeterminado => MensajePredeterminado::create(array_merge([
            'titulo' => 'Stock bajo prueba',
            'mensaje' => 'Stock limitado de insumos en depósito.',
            'nivel' => TicketAviso::NIVEL_WARNING,
            'activo' => true,
        ], $atributos)));
    }

    public function test_solo_admin_y_tecnico_pueden_acceder_a_avisos_y_recordatorios(): void
    {
        $this->get(route('tickets.avisos.index'))->assertRedirect(route('login'));
        $this->get(route('tickets.recordatorios.index'))->assertRedirect(route('login'));

        $supervisor = $this->crearUsuarioConRol(rol::SUPERVISOR);
        $this->como($supervisor)->get(route('tickets.avisos.index'))->assertForbidden();
        $this->como($supervisor)->post(route('tickets.avisos.store'), [])->assertForbidden();
        $this->como($supervisor)->post(route('tickets.mensajes-predeterminados.store'), [])->assertForbidden();
        $this->como($supervisor)->get(route('tickets.recordatorios.index'))->assertForbidden();
        $this->como($supervisor)->post(route('tickets.recordatorios.store'), [])->assertForbidden();

        $tecnico = $this->crearUsuarioConRol(rol::TECNICO_TERCERIZADO);
        $this->como($tecnico)->get(route('tickets.avisos.index'))->assertOk();
        $this->como($tecnico)->getJson(route('tickets.recordatorios.index'))->assertOk();

        $admin = $this->crearUsuarioConRol(rol::ADMIN);
        $this->como($admin)->get(route('tickets.avisos.index'))->assertOk();
    }

    public function test_gestion_de_plantillas_predeterminadas_y_auditoria(): void
    {
        $tecnico = $this->crearUsuarioConRol(rol::TECNICO_TERCERIZADO);

        $rutaPlantillas = route('tickets.avisos.index', ['seccion' => 'plantillas']);

        $this->actingAs($tecnico)
            ->post(route('tickets.mensajes-predeterminados.store'), [
                'titulo' => 'Sin hojas A4',
                'mensaje' => 'Las resmas de hojas están demoradas hasta el viernes.',
                'nivel' => TicketAviso::NIVEL_INFO,
            ])
            ->assertRedirect($rutaPlantillas);

        $plantilla = MensajePredeterminado::where('titulo', 'Sin hojas A4')->firstOrFail();
        $this->assertTrue($plantilla->activo);

        $this->assertDatabaseHas('historial_cambios', [
            'entidad' => MensajePredeterminado::class,
            'entidad_id' => $plantilla->id,
            'accion' => 'Create',
            'user_id' => $tecnico->id,
        ]);

        $this->actingAs($tecnico)
            ->patch(route('tickets.mensajes-predeterminados.update', $plantilla), [
                'titulo' => 'Sin hojas A4 ni Oficio',
                'mensaje' => 'Reposición prevista para el lunes.',
                'nivel' => TicketAviso::NIVEL_DANGER,
            ])
            ->assertRedirect($rutaPlantillas);

        $plantilla->refresh();
        $this->assertSame('Sin hojas A4 ni Oficio', $plantilla->titulo);
        $this->assertSame(TicketAviso::NIVEL_DANGER, $plantilla->nivel);

        $this->actingAs($tecnico)
            ->post(route('tickets.mensajes-predeterminados.toggle', $plantilla))
            ->assertRedirect($rutaPlantillas);

        $this->assertFalse($plantilla->fresh()->activo);
    }

    public function test_avisos_vigentes_aparecen_arriba_del_formulario_publico_y_no_en_manual_ni_vencidos(): void
    {
        $tecnico = $this->crearUsuarioConRol(rol::TECNICO_TERCERIZADO);
        TicketAviso::vigentes()->update(['desactivado_at' => now()]);
        $plantilla = $this->crearPlantilla();

        $this->actingAs($tecnico)
            ->post(route('tickets.avisos.store'), [
                'mensaje_predeterminado_id' => $plantilla->id,
                'mensaje' => 'Demora en entrega de toners por reposición.',
                'nivel' => TicketAviso::NIVEL_WARNING,
                'expira_at' => now()->addHours(12)->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('tickets.avisos.index', ['seccion' => 'publicar']));

        TicketAviso::withoutEvents(fn (): TicketAviso => TicketAviso::create([
            'mensaje_predeterminado_id' => $plantilla->id,
            'mensaje' => 'Aviso expirado que no debe verse.',
            'nivel' => TicketAviso::NIVEL_INFO,
            'publicado_por' => $tecnico->id,
            'expira_at' => now()->subMinute(),
        ]));

        $respuestaPublica = $this->get(route('tickets.create'));
        $respuestaPublica->assertOk();
        $respuestaPublica->assertSee('Demora en entrega de toners por reposición.');
        $respuestaPublica->assertDontSee('Aviso expirado que no debe verse.');
        $respuestaPublica->assertSeeInOrder([
            'Demora en entrega de toners por reposición.',
            'id="form-ticket-usuario"',
        ], false);

        $respuestaManual = $this->actingAs($tecnico)->get(route('tickets.create-manual'));
        $respuestaManual->assertOk();
        $respuestaManual->assertDontSee('Demora en entrega de toners por reposición.');
    }

    public function test_limite_estricto_de_dos_avisos_vigentes_y_desactivacion_sin_borrado_fisico(): void
    {
        $tecnico = $this->crearUsuarioConRol(rol::TECNICO_TERCERIZADO);
        TicketAviso::vigentes()->update(['desactivado_at' => now()]);
        $plantilla = $this->crearPlantilla();

        // Un aviso ya vencido no debe consumir cupo
        TicketAviso::withoutEvents(fn (): TicketAviso => TicketAviso::create([
            'mensaje_predeterminado_id' => $plantilla->id,
            'mensaje' => 'Vencido antiguo',
            'nivel' => TicketAviso::NIVEL_INFO,
            'publicado_por' => $tecnico->id,
            'expira_at' => now()->subHour(),
        ]));

        $this->actingAs($tecnico)->post(route('tickets.avisos.store'), [
            'mensaje_predeterminado_id' => $plantilla->id,
            'mensaje' => 'Primer aviso vigente',
            'nivel' => TicketAviso::NIVEL_INFO,
            'expira_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertSessionHas('success');

        $this->actingAs($tecnico)->post(route('tickets.avisos.store'), [
            'mensaje_predeterminado_id' => $plantilla->id,
            'mensaje' => 'Segundo aviso vigente',
            'nivel' => TicketAviso::NIVEL_DANGER,
            'expira_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertSessionHas('success');

        $this->actingAs($tecnico)->post(route('tickets.avisos.store'), [
            'mensaje_predeterminado_id' => $plantilla->id,
            'mensaje' => 'Tercer aviso bloqueado',
            'nivel' => TicketAviso::NIVEL_WARNING,
            'expira_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertSessionHas('error', fn (string $error): bool => str_contains($error, 'Primer aviso vigente')
            && str_contains($error, 'Segundo aviso vigente'));

        $this->assertSame(2, TicketAviso::vigentes()->count());

        $primero = TicketAviso::where('mensaje', 'Primer aviso vigente')->firstOrFail();
        $this->actingAs($tecnico)
            ->post(route('tickets.avisos.desactivar', $primero))
            ->assertSessionHas('success');

        $primero->refresh();
        $this->assertNotNull($primero->desactivado_at);
        $this->assertSame($tecnico->id, $primero->desactivado_por);
        $this->assertSame(1, TicketAviso::vigentes()->count());

        $this->actingAs($tecnico)->post(route('tickets.avisos.store'), [
            'mensaje_predeterminado_id' => $plantilla->id,
            'mensaje' => 'Tercer aviso ahora permitido',
            'nivel' => TicketAviso::NIVEL_WARNING,
            'expira_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertSessionHas('success');

        $this->assertSame(2, TicketAviso::vigentes()->count());
    }

    public function test_recordatorios_crear_cerrar_sin_borrado_fisico_y_actualizar_cache(): void
    {
        $tecnico = $this->crearUsuarioConRol(rol::TECNICO_TERCERIZADO);
        TicketRecordatorio::vigentes()->update(['cerrado_at' => now()]);
        $item = items::first();

        $respuestaCrear = $this->actingAs($tecnico)->postJson(route('tickets.recordatorios.store'), [
            'titulo' => 'Pedir teclados USB',
            'descripcion' => 'Quedan menos de 3 en depósito',
            'item_id' => $item?->id,
        ]);

        $respuestaCrear->assertCreated()
            ->assertJsonPath('vigentes_count', 1)
            ->assertJsonPath('badge', 1);

        $recordatorio = TicketRecordatorio::where('titulo', 'Pedir teclados USB')->firstOrFail();
        $this->assertNull($recordatorio->cerrado_at);
        $this->assertSame($item?->id, $recordatorio->item_id);

        $this->assertTrue(historial_cambios::where('entidad', TicketRecordatorio::class)
            ->where('entidad_id', $recordatorio->id)
            ->where('accion', 'Create')
            ->exists());

        $respuestaCerrar = $this->actingAs($tecnico)
            ->postJson(route('tickets.recordatorios.cerrar', $recordatorio));

        $respuestaCerrar->assertOk()
            ->assertJsonPath('vigentes_count', 0)
            ->assertJsonPath('badge', null);

        $recordatorio->refresh();
        $this->assertNotNull($recordatorio->cerrado_at);
        $this->assertSame($tecnico->id, $recordatorio->cerrado_por);
    }

    public function test_badge_recordatorios_respeta_rango_cero_a_noventa_y_nueve_en_nav_links(): void
    {
        $this->assertNull(TicketRecordatorio::conteoBadge(0));
        $this->assertSame(1, TicketRecordatorio::conteoBadge(1));
        $this->assertSame(99, TicketRecordatorio::conteoBadge(99));
        $this->assertSame(99, TicketRecordatorio::conteoBadge(105));

        $tecnico = $this->crearUsuarioConRol(rol::TECNICO_TERCERIZADO);
        TicketRecordatorio::vigentes()->update(['cerrado_at' => now()]);
        $this->actingAs($tecnico);

        // 0 vigentes: no debe renderizar el span del contador
        $sinBadge = $this->view('layouts.nav-links', [
            'esModuloInformes' => false,
            'esModuloTickets' => true,
        ]);
        $sinBadge->assertSee('Recordatorios');
        $sinBadge->assertDontSee('data-recordatorios-badge', false);

        Cache::flush();
        TicketRecordatorio::withoutEvents(function () use ($tecnico): void {
            for ($i = 1; $i <= 3; $i++) {
                TicketRecordatorio::create([
                    'titulo' => "Recordatorio {$i}",
                    'creado_por' => $tecnico->id,
                ]);
            }
        });

        $conTres = $this->view('layouts.nav-links', [
            'esModuloInformes' => false,
            'esModuloTickets' => true,
        ]);
        $conTres->assertSee('data-recordatorios-badge', false);
        $conTres->assertSee('3');

        // Simular >99 en caché para verificar el tope visual en 99
        Cache::put(TicketRecordatorio::CACHE_KEY_VIGENTES, 105, 300);
        $conTope = $this->view('layouts.nav-links', [
            'esModuloInformes' => false,
            'esModuloTickets' => true,
        ]);
        $conTope->assertSee('99');
        $conTope->assertDontSee('105');
    }

    public function test_navegacion_de_avisos_en_tres_secciones_y_paginacion_de_historial(): void
    {
        $tecnico = $this->crearUsuarioConRol(rol::TECNICO_TERCERIZADO);
        TicketAviso::vigentes()->update(['desactivado_at' => now()]);
        $plantilla = $this->crearPlantilla();

        // Por defecto entra en Publicar
        $publicar = $this->como($tecnico)->get(route('tickets.avisos.index'));
        $publicar->assertOk();
        $publicar->assertSee('Publicar Avisos');
        $publicar->assertSee('Publicá hasta 2 avisos vigentes');
        $publicar->assertSeeInOrder([
            'Publicar',
            'Plantillas',
            'Historial',
            'Ver formulario público',
        ]);

        // Sección Plantillas
        $plantillas = $this->como($tecnico)->get(route('tickets.avisos.index', ['seccion' => 'plantillas']));
        $plantillas->assertOk();
        $plantillas->assertSee('Plantillas predeterminadas');
        $plantillas->assertSee('Crea, edita y activa/desactiva plantillas de mensajes');

        // Crear 12 avisos para verificar paginación de 10 en Historial
        for ($i = 1; $i <= 12; $i++) {
            TicketAviso::withoutEvents(fn (): TicketAviso => TicketAviso::create([
                'mensaje_predeterminado_id' => $plantilla->id,
                'mensaje' => sprintf('Aviso historial #%02d', $i),
                'nivel' => TicketAviso::NIVEL_INFO,
                'publicado_por' => $tecnico->id,
                'expira_at' => now()->subDays($i),
            ]));
        }

        $pagina1 = $this->como($tecnico)->get(route('tickets.avisos.index', ['seccion' => 'historial']));
        $pagina1->assertOk();
        $pagina1->assertSee('Historial de avisos');
        $pagina1->assertSee('Aviso historial #12');
        $pagina1->assertSee('Aviso historial #03');
        $pagina1->assertDontSee('Aviso historial #02');

        $pagina2 = $this->como($tecnico)->get(route('tickets.avisos.index', ['seccion' => 'historial', 'page' => 2]));
        $pagina2->assertOk();
        $pagina2->assertSee('Aviso historial #02');
        $pagina2->assertSee('Aviso historial #01');
    }

    public function test_limite_maximo_de_ocho_plantillas_predeterminadas(): void
    {
        $tecnico = $this->crearUsuarioConRol(rol::TECNICO_TERCERIZADO);
        $existentes = MensajePredeterminado::count();

        for ($i = $existentes + 1; $i <= MensajePredeterminado::MAX_PLANTILLAS; $i++) {
            $this->como($tecnico)
                ->post(route('tickets.mensajes-predeterminados.store'), [
                    'titulo' => "Plantilla {$i}",
                    'mensaje' => "Mensaje predeterminado número {$i}",
                    'nivel' => TicketAviso::NIVEL_INFO,
                ])
                ->assertRedirect(route('tickets.avisos.index', ['seccion' => 'plantillas']))
                ->assertSessionHas('success');
        }

        $this->assertSame(MensajePredeterminado::MAX_PLANTILLAS, MensajePredeterminado::count());

        $this->como($tecnico)
            ->post(route('tickets.mensajes-predeterminados.store'), [
                'titulo' => 'Plantilla excedente',
                'mensaje' => 'No debería guardarse por superar el tope.',
                'nivel' => TicketAviso::NIVEL_WARNING,
            ])
            ->assertRedirect(route('tickets.avisos.index', ['seccion' => 'plantillas']))
            ->assertSessionHas('error');

        $this->assertSame(MensajePredeterminado::MAX_PLANTILLAS, MensajePredeterminado::count());
    }
}

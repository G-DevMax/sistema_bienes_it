<?php

namespace Tests\Feature;

use App\Enums\TipoProblema;
use App\Models\dependencias;
use App\Models\funcionarios;
use App\Models\rol;
use App\Models\Tickets\Ticket;
use App\Models\User;
use App\Services\Tickets\InformeMensualTicketsPdfService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TicketInformeMensualTest extends TestCase
{
    use DatabaseTransactions;

    private function crearUsuario(int $rolId): User
    {
        return User::withoutEvents(fn (): User => User::factory()->create([
            'rol_id' => $rolId,
            'estado_user' => 1,
        ]));
    }

    private function crearFuncionario(): funcionarios
    {
        $dependencia = dependencias::first() ?? dependencias::withoutEvents(
            fn (): dependencias => dependencias::create(['nombre' => 'Dependencia Informe Mensual'])
        );

        return funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
            'nombre' => 'Funcionario Informe Mensual',
            'dependencia_id' => $dependencia->id,
            'estado_funcionario' => 1,
        ]));
    }

    public function test_invitado_es_redirigido_y_roles_sin_permiso_reciben_forbidden(): void
    {
        $this->post(route('tickets.estadisticas.informe'), ['mes' => '2026-11'])
            ->assertRedirect(route('login'));

        foreach ([rol::FUNCIONARIO, rol::DIRECTOR] as $rolId) {
            $usuario = $this->crearUsuario($rolId);

            $this->actingAs($usuario)
                ->post(route('tickets.estadisticas.informe'), ['mes' => '2026-11'])
                ->assertForbidden();
        }
    }

    public function test_descarga_pdf_mensual_sin_asignados_ordena_categorias_y_omite_nota(): void
    {
        $tecnico = $this->crearUsuario(rol::TECNICO_TERCERIZADO);
        $funcionario = $this->crearFuncionario();
        $this->actingAs($tecnico);

        $tipos = TipoProblema::values();
        $tipoMayor = $tipos[2]; // Internet
        $tipoMenor = $tipos[0]; // Equipo/Dispositivo

        for ($i = 0; $i < 3; $i++) {
            Ticket::create([
                'funcionario_id' => $funcionario->id,
                'tipo_problema' => $tipoMayor,
                'descripcion_problema' => 'Internet cerrado '.$i,
                'estado' => Ticket::ESTADO_CERRADO,
                'asignado_a' => $tecnico->id,
                'fecha_creacion' => '2026-04-05',
                'fecha_cierre' => '2026-04-06',
            ]);
        }

        Ticket::create([
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => $tipoMenor,
            'descripcion_problema' => 'Equipo cerrado sin fecha_cierre',
            'estado' => Ticket::ESTADO_CERRADO,
            'asignado_a' => $tecnico->id,
            'fecha_creacion' => '2026-04-12',
            'fecha_cierre' => null,
        ]);

        // Ticket cerrado en otro mes no debe sumarse
        Ticket::create([
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => $tipoMenor,
            'descripcion_problema' => 'Cerrado en mayo',
            'estado' => Ticket::ESTADO_CERRADO,
            'asignado_a' => $tecnico->id,
            'fecha_creacion' => '2026-05-02',
            'fecha_cierre' => '2026-05-03',
        ]);

        $response = $this->post(route('tickets.estadisticas.informe'), [
            'mes' => '2026-04',
        ]);

        $response->assertOk();
        $response->assertDownload('Informe_Asistencias_Abril_2026.pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $service = app(InformeMensualTicketsPdfService::class);
        $datos = $service->obtenerDatos('2026-04', 'Nota ignorada sin asignados');

        $this->assertSame(4, $datos['cerrados']);
        $this->assertSame(0, $datos['asignados']);
        $this->assertSame(4, $datos['totalAsistencias']);
        $this->assertNull($datos['nota']);
        $this->assertSame($tipoMayor, $datos['filasProblemas'][0]['label']);
        $this->assertSame(3, $datos['filasProblemas'][0]['total']);
        $this->assertSame($tipoMenor, $datos['filasProblemas'][1]['label']);
        $this->assertSame(1, $datos['filasProblemas'][1]['total']);

        $html = view('Tickets.informe_mensual_pdf', $datos)->render();
        $this->assertStringContainsString('ABRIL 2026', $html);
        $this->assertStringContainsString($tipoMayor, $html);
        $this->assertStringNotContainsString('Nota ignorada sin asignados', $html);
        $this->assertTrue(strpos($html, $tipoMayor) < strpos($html, $tipoMenor));
    }

    public function test_exige_nota_cuando_existen_tickets_asignados_y_la_incluye_escapada_en_pdf(): void
    {
        $tecnico = $this->crearUsuario(rol::TECNICO_TERCERIZADO);
        $funcionario = $this->crearFuncionario();
        $this->actingAs($tecnico);

        Ticket::create([
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => TipoProblema::Internet->value,
            'descripcion_problema' => 'Ticket cerrado',
            'estado' => Ticket::ESTADO_CERRADO,
            'asignado_a' => $tecnico->id,
            'fecha_creacion' => '2026-08-10',
            'fecha_cierre' => '2026-08-11',
        ]);

        Ticket::create([
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => TipoProblema::Insumos->value,
            'descripcion_problema' => 'Ticket asignado pendiente',
            'estado' => Ticket::ESTADO_ASIGNADO,
            'asignado_a' => $tecnico->id,
            'fecha_creacion' => '2026-08-25',
        ]);

        $mensajeEsperado = 'Debe escribir una nota explicando el motivo de los tickets asignados sin cerrar antes de generar el informe.';

        $this->post(route('tickets.estadisticas.informe'), [
            'mes' => '2026-08',
            'nota' => '   ',
        ])
            ->assertSessionHasErrors([
                'nota' => $mensajeEsperado,
            ]);

        $nota = 'A la espera de repuestos <script>alert(1)</script> del proveedor.';

        $response = $this->post(route('tickets.estadisticas.informe'), [
            'mes' => '2026-08',
            'nota' => $nota,
        ]);

        $response->assertOk();
        $response->assertDownload('Informe_Asistencias_Agosto_2026.pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $datos = app(InformeMensualTicketsPdfService::class)->obtenerDatos('2026-08', $nota);
        $this->assertSame(1, $datos['cerrados']);
        $this->assertSame(1, $datos['asignados']);
        $this->assertSame(2, $datos['totalAsistencias']);
        $this->assertSame($nota, $datos['nota']);

        $html = view('Tickets.informe_mensual_pdf', $datos)->render();
        $this->assertStringContainsString('<strong>Nota:</strong>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }

    #[DataProvider('mesesInvalidosProvider')]
    public function test_rechaza_mes_invalido_o_fuera_de_rango(string $mesInvalido): void
    {
        $tecnico = $this->crearUsuario(rol::TECNICO_TERCERIZADO);

        $this->actingAs($tecnico)
            ->post(route('tickets.estadisticas.informe'), ['mes' => $mesInvalido])
            ->assertSessionHasErrors('mes');
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function mesesInvalidosProvider(): array
    {
        return [
            'vacio' => [''],
            'formato incorrecto' => ['2026/04'],
            'mes 13' => ['2026-13'],
            'anio anterior al minimo' => ['2025-12'],
        ];
    }

    public function test_vista_estadisticas_muestra_boton_modal_y_json_incluye_cerrados_y_asignados(): void
    {
        $tecnico = $this->crearUsuario(rol::TECNICO_TERCERIZADO);
        $funcionario = $this->crearFuncionario();
        $this->actingAs($tecnico);

        Ticket::create([
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => TipoProblema::Consulta->value,
            'descripcion_problema' => 'Consulta cerrada',
            'estado' => Ticket::ESTADO_CERRADO,
            'asignado_a' => $tecnico->id,
            'fecha_creacion' => '2026-09-03',
            'fecha_cierre' => '2026-09-03',
        ]);

        Ticket::create([
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => TipoProblema::Consulta->value,
            'descripcion_problema' => 'Consulta asignada',
            'estado' => Ticket::ESTADO_ASIGNADO,
            'asignado_a' => $tecnico->id,
            'fecha_creacion' => '2026-09-04',
        ]);

        $this->get(route('tickets.estadisticas', ['mes' => '2026-09']))
            ->assertOk()
            ->assertSee('Descargar Informe Mensual')
            ->assertSee('id="modalInformeMensual"', false)
            ->assertSee(route('tickets.estadisticas.informe'), false);

        $this->getJson(route('tickets.estadisticas.datos', ['mes' => '2026-09']))
            ->assertOk()
            ->assertJson([
                'mes' => '2026-09',
                'cerrados' => 1,
                'asignados' => 1,
            ]);
    }
}

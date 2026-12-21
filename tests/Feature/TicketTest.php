<?php

namespace Tests\Feature;

use App\Enums\TipoProblema;
use App\Http\Controllers\Tickets\TicketController;
use App\Models\dependencias;
use App\Models\funcionarios;
use App\Models\Informes\detalles_problemas;
use App\Models\Informes\detalles_soluciones;
use App\Models\Informes\informes;
use App\Models\rol;
use App\Models\Tickets\Ticket;
use App\Models\Tickets\TicketHistory;
use App\Models\User;
use App\Services\Informes\InformePdfService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\Rule;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use DatabaseTransactions;

    public function test_welcome_enlaza_al_dashboard_de_tickets(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee(route('tickets.dashboard'));
        $response->assertSee('Tickets');
    }

    public function test_invitado_es_redirigido_al_login_en_rutas_de_tecnico_pero_rutas_de_usuario_son_publicas(): void
    {
        $this->get(route('tickets.dashboard'))->assertRedirect(route('login'));
        $this->get(route('tickets.pendientes-status'))->assertRedirect(route('login'));
        $this->get(route('tickets.index'))->assertRedirect(route('login'));
        $this->get(route('tickets.create-manual'))->assertRedirect(route('login'));
        $this->post(route('tickets.store-manual'))->assertRedirect(route('login'));
        $this->post(route('tickets.asignar', 1))->assertRedirect(route('login'));
        $this->post(route('tickets.cerrar', 1))->assertRedirect(route('login'));

        $rutaCrear = app('router')->getRoutes()->getByName('tickets.create');
        $rutaGuardar = app('router')->getRoutes()->getByName('tickets.store');

        $this->assertNotNull($rutaCrear);
        $this->assertNotNull($rutaGuardar);
        $this->assertNotContains('auth', $rutaCrear->gatherMiddleware());
        $this->assertNotContains('auth', $rutaGuardar->gatherMiddleware());
    }

    public function test_buscador_universal_de_ticket_consulta_por_nombre_de_funcionario(): void
    {
        $query = Ticket::query()->buscadorUniversal('Carlos');
        $sql = $query->toSql();

        $this->assertStringContainsString('numero_ticket', $sql);
        $this->assertStringContainsString('funcionarios', $sql);
        $this->assertStringContainsString('nombre', $sql);
        $this->assertSame(['%Carlos%', '%Carlos%'], $query->getBindings());

        $queryEscapada = Ticket::query()->buscadorUniversal('100%_\\test');
        $this->assertSame(['%100\\%\\_\\\\test%', '%100\\%\\_\\\\test%'], $queryEscapada->getBindings());
    }

    public function test_formulario_usuario_tickets_renderiza_tomselect_radios_contador_y_diseno_solido(): void
    {
        View::share('errors', new ViewErrorBag);

        $funcionario = new funcionarios(['nombre' => 'Carlos Benítez']);
        $funcionario->id = 4;

        $vista = $this->view('Tickets.create', [
            'funcionarios' => collect([$funcionario]),
            'tiposProblema' => TipoProblema::values(),
            'detallesProblemas' => collect([new detalles_problemas(['tipo_problema' => 'Internet', 'detalle' => 'Sin acceso Wi-Fi'])]),
        ]);

        $vista->assertSee('Crear Ticket de Soporte');
        $vista->assertSee('searchable-select', false);
        $vista->assertSee('Carlos Benítez');
        $vista->assertSee('type="radio"', false);
        foreach (TipoProblema::values() as $tipo) {
            $vista->assertSee($tipo);
        }
        $vista->assertSee('bloque-select-detalle', false);
        $vista->assertSee('name="detalle_id"', false);
        $vista->assertSee('Otro (especificar)');
        $vista->assertSee('Sin acceso Wi-Fi');
        $vista->assertSee('0 / 100 palabras');
        $vista->assertSee('Especificar cantidad');
        $vista->assertSee('name="cantidad_insumo"', false);
        $vista->assertSee('min="1"', false);
        $vista->assertSee('max="12"', false);
        $vista->assertSee('value="1"', false);
        $vista->assertSee('campos-reunion', false);
        $vista->assertSee('type="date"', false);
        $vista->assertSeeInOrder(['name="fecha_reunion"', 'name="horario_reunion"', 'name="detalles_reunion"'], false);
        $vista->assertSee('bg-neutral-950', false);
        $vista->assertSee('bg-indigo-600', false);
        $vista->assertDontSee('backdrop-blur', false);
        $vista->assertSee(route('tickets.store'));
    }

    public function test_formulario_manual_tecnico_renderiza_diseno_del_sistema_y_mismos_campos(): void
    {
        View::share('errors', new ViewErrorBag);

        $funcionario = new funcionarios(['nombre' => 'Carlos Benítez']);
        $funcionario->id = 4;

        $vista = $this->view('Tickets.create_manual', [
            'funcionarios' => collect([$funcionario]),
            'tiposProblema' => TipoProblema::values(),
            'detallesProblemas' => collect([new detalles_problemas(['tipo_problema' => 'Internet', 'detalle' => 'Sin acceso Wi-Fi'])]),
        ]);

        $vista->assertSee('Crear Ticket Manual');
        $vista->assertSee('enctype="multipart/form-data"', false);
        $vista->assertSee('searchable-select', false);
        $vista->assertSee('Carlos Benítez');
        $vista->assertSee('type="radio"', false);
        foreach (TipoProblema::values() as $tipo) {
            $vista->assertSee($tipo);
        }
        $vista->assertSee('bloque-select-detalle', false);
        $vista->assertSee('name="detalle_id"', false);
        $vista->assertSee('Otro (especificar)');
        $vista->assertSee('Sin acceso Wi-Fi');
        $vista->assertSee('0 / 100 palabras');
        $vista->assertSee('Especificar cantidad');
        $vista->assertSee('name="cantidad_insumo"', false);
        $vista->assertSee('min="1"', false);
        $vista->assertSee('max="12"', false);
        $vista->assertSee('value="1"', false);
        $vista->assertSee('campos-reunion', false);
        $vista->assertSee('type="date"', false);
        $vista->assertSeeInOrder(['name="fecha_reunion"', 'name="horario_reunion"', 'name="detalles_reunion"'], false);
        $vista->assertSee('name="imagen_problema"', false);
        $vista->assertSee('bg-slate-900/60', false);
        $vista->assertDontSee('backdrop-blur', false);
        $vista->assertSee(route('tickets.store-manual'));
    }

    public function test_validacion_titulo_hasta_100_palabras_y_tipos_incluyen_impresora(): void
    {
        $tipoPrueba = TipoProblema::values()[0];

        $reglaPalabras = function (string $attribute, mixed $value, \Closure $fail): void {
            $palabras = preg_split('/\s+/u', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY);
            if (count($palabras) > 100) {
                $fail('El título del problema no puede superar las 100 palabras.');
            }
        };

        $valido = Validator::make(
            [
                'tipo_problema' => $tipoPrueba,
                'descripcion_problema' => implode(' ', array_fill(0, 100, 'a')),
            ],
            [
                'tipo_problema' => ['required', Rule::enum(TipoProblema::class)],
                'descripcion_problema' => ['required', 'string', 'max:255', $reglaPalabras],
            ]
        );
        $this->assertFalse($valido->fails());

        $invalido = Validator::make(
            [
                'tipo_problema' => $tipoPrueba,
                'descripcion_problema' => implode(' ', array_fill(0, 101, 'a')),
            ],
            [
                'tipo_problema' => ['required', Rule::enum(TipoProblema::class)],
                'descripcion_problema' => ['required', 'string', 'max:255', $reglaPalabras],
            ]
        );
        $this->assertTrue($invalido->fails());
        $this->assertArrayHasKey('descripcion_problema', $invalido->errors()->toArray());
    }

    public function test_vistas_de_tickets_renderizan_dashboard_listado_y_detalle(): void
    {
        View::share('errors', new ViewErrorBag);

        $admin = new User(['name' => 'Admin', 'email' => 'admin@example.com', 'rol_id' => rol::ADMIN]);
        $admin->id = 1;
        $this->be($admin);

        $dependencia = new dependencias(['nombre' => 'Secretaría General']);
        $funcionario = new funcionarios(['nombre' => 'Carlos Benítez']);
        $funcionario->id = 4;
        $funcionario->setRelation('dependencia', $dependencia);

        $tecnico = new User(['name' => 'Ana Soporte', 'email' => 'ana@example.com', 'rol_id' => rol::TECNICO_TERCERIZADO]);
        $tecnico->id = 2;

        $tecnicoTi = new User(['name' => 'Gustavo Martinez (Ti)', 'email' => 'gustavo@example.com']);
        $tecnicoTi->id = 3;

        $ticketPendiente = new Ticket([
            'numero_ticket' => 'ABCD-1234',
            'funcionario_id' => 4,
            'tipo_problema' => 'Hardware',
            'descripcion_problema' => 'Monitor sin señal HDMI',
            'estado' => Ticket::ESTADO_PENDIENTE,
            'fecha_creacion' => now(),
        ]);
        $ticketPendiente->id = 15;
        $ticketPendiente->created_at = now()->setTime(9, 15);
        $ticketPendiente->setRelation('funcionario', $funcionario);
        $ticketPendiente->setRelation('tecnicoAsignado', null);
        $ticketPendiente->setRelation('historial', collect());

        $ticketCerradoReciente = new Ticket([
            'numero_ticket' => 'WXYZ-9999',
            'funcionario_id' => 4,
            'tipo_problema' => 'Internet',
            'descripcion_problema' => 'Sin conexión en oficina',
            'estado' => Ticket::ESTADO_CERRADO,
            'asignado_a' => 3,
            'fecha_creacion' => now(),
        ]);
        $ticketCerradoReciente->id = 16;
        $ticketCerradoReciente->created_at = now()->setTime(10, 45);
        $ticketCerradoReciente->setRelation('funcionario', $funcionario);
        $ticketCerradoReciente->setRelation('tecnicoAsignado', $tecnicoTi);
        $ticketCerradoReciente->setRelation('historial', collect());

        $dashboard = $this->view('Tickets.dashboard', [
            'pendientes' => 3,
            'asignados' => 2,
            'cerrados' => 7,
            'ticketsRecientes' => collect([$ticketPendiente, $ticketCerradoReciente]),
        ]);
        $dashboard->assertSee('Tickets pendientes');
        $dashboard->assertSee('Tickets Asignados');
        $dashboard->assertSee('Tickets Cerrados');
        $dashboard->assertSee('id="contador-asignados"', false);
        $dashboard->assertSee('id="contador-cerrados"', false);
        $dashboard->assertSee('Tickets recientes');
        $dashboard->assertDontSee('N° Ticket');
        $dashboard->assertSee('#ABCD-1234');
        $dashboard->assertSee('#WXYZ-9999');
        $dashboard->assertSee('Carlos Benítez');
        $dashboard->assertSee('Monitor sin señal HDMI');
        $dashboard->assertSee('Pendiente');
        $dashboard->assertSee('Por Gustavo');
        $dashboard->assertDontSee('Gustavo Martinez (Ti)');

        $paginador = new LengthAwarePaginator(collect([$ticketPendiente, $ticketCerradoReciente]), 2, 10, 1);
        $index = $this->view('Tickets.index', [
            'tickets' => $paginador,
            'tiposProblema' => TipoProblema::values(),
        ]);
        $index->assertSee('Listado de Tickets');
        $index->assertDontSee('N° Ticket');
        $index->assertSee('Técnico');
        $index->assertSee('#ABCD-1234');
        $index->assertSee('#WXYZ-9999');
        $index->assertSee('Carlos Benítez');
        $index->assertSee('Hardware');
        $index->assertSee('Monitor sin señal HDMI');
        $index->assertSee('Gustavo');
        $index->assertDontSee('Gustavo Martinez (Ti)');
        $index->assertSee($ticketPendiente->created_at->format('d/m/Y'));
        $index->assertSee($ticketPendiente->created_at->format('H:i'));
        $index->assertSee(route('tickets.show', 15));

        $showPendiente = $this->view('Tickets.show', [
            'ticket' => $ticketPendiente,
            'tecnicos' => collect([$tecnico]),
            'solucionesComunes' => collect(),
        ]);
        $showPendiente->assertSee('Ticket #ABCD-1234');
        $showPendiente->assertSee($ticketPendiente->created_at->format('d/m/Y H:i'));
        $showPendiente->assertSee('Asignar Técnico');
        $showPendiente->assertSee('Ana Soporte');
        $showPendiente->assertSee(route('tickets.asignar', 15));

        $solucionComun = new detalles_soluciones(['tipo_problema' => 'Hardware', 'solucion' => 'Cambio de cable HDMI']);
        $solucionComun->id = 7;

        $ticketAsignado = new Ticket([
            'numero_ticket' => 'EFGH-5678',
            'funcionario_id' => 4,
            'tipo_problema' => 'Hardware',
            'descripcion_problema' => 'Monitor sin señal HDMI',
            'estado' => Ticket::ESTADO_ASIGNADO,
            'asignado_a' => 2,
            'fecha_creacion' => now(),
        ]);
        $ticketAsignado->id = 17;
        $ticketAsignado->setRelation('funcionario', $funcionario);
        $ticketAsignado->setRelation('tecnicoAsignado', $tecnico);
        $ticketAsignado->setRelation('historial', collect());

        $showAsignadoAdmin = $this->view('Tickets.show', [
            'ticket' => $ticketAsignado,
            'tecnicos' => collect([$tecnico]),
            'solucionesComunes' => collect([$solucionComun]),
        ]);
        $showAsignadoAdmin->assertDontSee(route('tickets.cerrar', 17));
        $showAsignadoAdmin->assertSee('Solo Ana Soporte puede cerrar este ticket');
        $showAsignadoAdmin->assertSee(route('tickets.asignar', 17));

        $this->be($tecnico);
        $showAsignado = $this->view('Tickets.show', [
            'ticket' => $ticketAsignado,
            'tecnicos' => collect([$tecnico]),
            'solucionesComunes' => collect([$solucionComun]),
        ]);
        $showAsignado->assertSee('Solución Común (Hardware)');
        $showAsignado->assertSee('Cambio de cable HDMI');
        $showAsignado->assertSee('Otro (especificar)');
        $showAsignado->assertSee(route('tickets.cerrar', 17));
        $this->be($admin);

        $eventoCreacion = new TicketHistory([
            'accion' => 'Ticket creado',
            'fecha' => now()->subDay(),
        ]);
        $eventoCreacion->created_at = now()->subDay()->setTime(8, 30);
        $eventoCreacion->setRelation('responsable', null);
        $eventoCreacion->setRelation('funcionario', $funcionario);

        $eventoAsignacion = new TicketHistory([
            'accion' => 'Ticket asignado a Ana Soporte',
            'fecha' => now(),
        ]);
        $eventoAsignacion->created_at = now()->setTime(10, 45);
        $eventoAsignacion->setRelation('responsable', $tecnico);
        $eventoAsignacion->setRelation('funcionario', $funcionario);

        $eventoCierre = new TicketHistory([
            'accion' => 'Ticket cerrado (Cable HDMI defectuoso): Se cambió el cable HDMI',
            'fecha' => now(),
        ]);
        $eventoCierre->created_at = now()->setTime(14, 20);
        $eventoCierre->setRelation('responsable', $tecnico);
        $eventoCierre->setRelation('funcionario', $funcionario);

        $ticketCerrado = new Ticket([
            'numero_ticket' => 'WXYZ-9012',
            'funcionario_id' => 4,
            'tipo_problema' => 'Hardware',
            'solucion_id' => 7,
            'descripcion_problema' => 'Monitor sin señal HDMI',
            'estado' => Ticket::ESTADO_CERRADO,
            'asignado_a' => 2,
            'fecha_creacion' => now()->subDay(),
            'fecha_cierre' => now(),
            'observacion' => 'Se cambió el cable HDMI.',
        ]);
        $ticketCerrado->id = 16;
        $ticketCerrado->created_at = $eventoCreacion->created_at;
        $ticketCerrado->updated_at = $eventoCierre->created_at;
        $ticketCerrado->setRelation('funcionario', $funcionario);
        $ticketCerrado->setRelation('tecnicoAsignado', $tecnico);
        $ticketCerrado->setRelation('solucion', $solucionComun);
        $ticketCerrado->setRelation('historial', collect([$eventoCierre, $eventoAsignacion, $eventoCreacion]));

        $showCerrado = $this->view('Tickets.show', [
            'ticket' => $ticketCerrado,
            'tecnicos' => collect([$tecnico]),
            'solucionesComunes' => collect([$solucionComun]),
        ]);
        $showCerrado->assertSee('Ticket Cerrado');
        $showCerrado->assertSee('Fecha y Hora de Cierre');
        $showCerrado->assertSee($eventoCreacion->created_at->format('d/m/Y H:i'));
        $showCerrado->assertSee($eventoAsignacion->created_at->format('d/m/Y H:i'));
        $showCerrado->assertSee($eventoCierre->created_at->format('d/m/Y H:i'));
        $showCerrado->assertSee('Cambio de cable HDMI');
        $showCerrado->assertSee('Se cambió el cable HDMI.');
        $showCerrado->assertSee('Ana Soporte');
        $showCerrado->assertSee('Ticket creado');
        $showCerrado->assertSee('Por Carlos Benítez');
    }

    public function test_mapeo_de_tipo_para_detalles_y_validacion_observacion_en_cierre(): void
    {
        $detalle = new detalles_problemas(['detalle' => 'Fallo de red']);
        $conDetalle = new Ticket(['detalles_id' => 3]);
        $conDetalle->setRelation('detalle', $detalle);
        $this->assertSame('Fallo de red', $conDetalle->detalleTexto());

        $sinDetalle = new Ticket(['detalles_id' => null]);
        $this->assertSame('Otro (especificar)', $sinDetalle->detalleTexto());

        $valOtroSinObservacion = Validator::make(
            ['detalle_id' => null, 'observacion' => ''],
            ['observacion' => [Rule::requiredIf(true), 'nullable', 'string', 'max:2000']]
        );
        $this->assertTrue($valOtroSinObservacion->fails());
        $this->assertArrayHasKey('observacion', $valOtroSinObservacion->errors()->toArray());

        $valConDetalleSinObservacion = Validator::make(
            ['detalle_id' => 3, 'observacion' => null],
            ['observacion' => [Rule::requiredIf(false), 'nullable', 'string', 'max:2000']]
        );
        $this->assertFalse($valConDetalleSinObservacion->fails());
    }

    public function test_controlador_impide_asignar_cerrado_y_cerrar_pendiente(): void
    {
        $controller = new TicketController;

        $cerrado = new Ticket(['estado' => Ticket::ESTADO_CERRADO]);
        $cerrado->id = 99;

        $respAsignar = $controller->asignar(Request::create('/', 'POST', ['asignado_a' => 1]), $cerrado);
        $this->assertSame(route('tickets.show', $cerrado), $respAsignar->getTargetUrl());
        $this->assertTrue(session()->has('error'));

        session()->forget('error');

        $pendiente = new Ticket(['estado' => Ticket::ESTADO_PENDIENTE]);
        $pendiente->id = 100;

        $respCerrar = $controller->cerrar(Request::create('/', 'POST', []), $pendiente);
        $this->assertSame(route('tickets.show', $pendiente), $respCerrar->getTargetUrl());
        $this->assertTrue(session()->has('error'));
    }

    public function test_navbar_tickets_muestra_inicio_listado_y_crear_ticket_en_layout(): void
    {
        $tecnico = new User(['name' => 'Tecnico', 'email' => 'tec@example.com', 'rol_id' => rol::TECNICO_TERCERIZADO]);
        $tecnico->id = 1;
        $this->be($tecnico);

        $route = app('router')->getRoutes()->getByName('tickets.dashboard');
        $request = Request::create('/tickets', 'GET');
        $request->setRouteResolver(fn () => $route);
        app()->instance('request', $request);

        $html = view('layouts.app', ['pendientes' => 4])->render();

        $this->assertMatchesRegularExpression('/<title>\s*\(4\) Sistema de Bienes IT\s*<\/title>/', $html);
        $this->assertStringContainsString('InfraDesk - Tickets IT', $html);
        $this->assertStringContainsString('Inicio', $html);
        $this->assertStringContainsString('Listado de Tickets', $html);
        $this->assertStringContainsString('Crear Ticket', $html);
        $this->assertStringContainsString(route('tickets.dashboard'), $html);
        $this->assertStringContainsString(route('tickets.index'), $html);
        $this->assertStringContainsString(route('tickets.create-manual'), $html);

        $routeIndex = app('router')->getRoutes()->getByName('tickets.index');
        $requestIndex = Request::create('/tickets/listado', 'GET');
        $requestIndex->setRouteResolver(fn () => $routeIndex);
        app()->instance('request', $requestIndex);

        $htmlIndex = view('layouts.app', ['pendientes' => 4])->render();
        $this->assertMatchesRegularExpression('/<title>\s*Sistema de Bienes IT\s*<\/title>/', $htmlIndex);
    }

    public function test_dashboard_filtro_por_mes_renderiza_boton_calendario_y_filtra_estadisticas(): void
    {
        View::share('errors', new ViewErrorBag);

        // Vista en el mes actual (por defecto sin botón de restablecer y acotada a >= 2026)
        $mesActual = now()->format('Y-m');
        $anioActual = now()->year;
        $vistaActual = $this->view('Tickets.dashboard', [
            'pendientes' => 3,
            'asignados' => 1,
            'cerrados' => 5,
            'ticketsRecientes' => collect(),
            'ultimoPendienteId' => 10,
            'mes' => $mesActual,
            'nombreMes' => 'Noviembre 2026',
            'nombreMesSimple' => 'Noviembre',
            'anio' => (string) $anioActual,
            'anioMinimo' => Ticket::ANIO_MINIMO,
            'anioMaximo' => $anioActual,
        ]);

        $vistaActual->assertSee('Mes de Noviembre');
        $vistaActual->assertSee('type="month"', false);
        $vistaActual->assertSee('name="mes"', false);
        $vistaActual->assertSee('value="'.$mesActual.'"', false);
        $vistaActual->assertSee('min="2026-01"', false);
        $vistaActual->assertSee('max="'.$anioActual.'-12"', false);
        $vistaActual->assertDontSee('Volver al mes actual');

        // Vista en un mes filtrado diferente dentro del rango permitido
        $mesDistinto = now()->month === 1 ? $anioActual.'-02' : $anioActual.'-01';
        $vistaOtroMes = $this->view('Tickets.dashboard', [
            'pendientes' => 0,
            'asignados' => 0,
            'cerrados' => 2,
            'ticketsRecientes' => collect(),
            'ultimoPendienteId' => 10,
            'mes' => $mesDistinto,
            'nombreMes' => 'Enero '.$anioActual,
            'nombreMesSimple' => 'Enero',
            'anio' => (string) $anioActual,
            'anioMinimo' => 2026,
            'anioMaximo' => max(2028, $anioActual),
        ]);

        $vistaOtroMes->assertSee('Mes de Enero');
        $vistaOtroMes->assertSee('value="'.$mesDistinto.'"', false);
        $vistaOtroMes->assertSee('min="2026-01"', false);
        $vistaOtroMes->assertSee('max="'.max(2028, $anioActual).'-12"', false);
        $vistaOtroMes->assertSee('Volver al mes actual');

        // Comprobación de consulta para filtrado de estadísticas por mes y año
        $queryPendientes = Ticket::where('estado', Ticket::ESTADO_PENDIENTE)
            ->whereYear('fecha_creacion', 2026)
            ->whereMonth('fecha_creacion', 8);

        $sql = $queryPendientes->toSql();
        $this->assertStringContainsString('fecha_creacion', $sql);
        $this->assertStringContainsString('estado', $sql);

        // Validación de rango dinámico (>= 2026, hasta año máximo, meses reales 01..12)
        $this->assertSame('2026-11', Ticket::mesValidoEnRango('2026-11', 2026, 2026));
        $this->assertSame('2026-05', Ticket::mesValidoEnRango('2026-05', 2026, 2028));
        $this->assertNull(Ticket::mesValidoEnRango('2025-12', 2026, 2026));
        $this->assertNull(Ticket::mesValidoEnRango('2027-01', 2026, 2026));
        $this->assertNull(Ticket::mesValidoEnRango('2026-13', 2026, 2026));
        $this->assertNull(Ticket::mesValidoEnRango('2026-00', 2026, 2026));
        $this->assertNull(Ticket::mesValidoEnRango('mes-invalido', 2026, 2026));
    }

    public function test_ticket_insumos_enlaza_a_movimientos_con_funcionario_y_create_lo_preselecciona(): void
    {
        View::share('errors', new ViewErrorBag);

        $admin = new User(['name' => 'Admin', 'email' => 'admin@example.com', 'rol_id' => rol::ADMIN]);
        $admin->id = 1;
        $this->be($admin);

        $funcionario = new funcionarios(['nombre' => 'Carlos Benítez']);
        $funcionario->id = 4;

        $otroFuncionario = new funcionarios(['nombre' => 'Lucía Gómez']);
        $otroFuncionario->id = 9;

        $ticketAbierto = new Ticket([
            'funcionario_id' => 4,
            'tipo_problema' => 'Insumos',
            'descripcion_problema' => 'Tóner agotado',
            'estado' => Ticket::ESTADO_ASIGNADO,
            'fecha_creacion' => now(),
        ]);
        $ticketAbierto->id = 21;
        $ticketAbierto->setRelation('funcionario', $funcionario);
        $ticketAbierto->setRelation('tecnicoAsignado', null);
        $ticketAbierto->setRelation('historial', collect());

        $showAbierto = $this->view('Tickets.show', [
            'ticket' => $ticketAbierto,
            'tecnicos' => collect(),
            'solucionesComunes' => collect(),
        ]);
        $showAbierto->assertSee(route('movimientos.create', ['funcionario_id' => 4]), false);
        $showAbierto->assertSee('Ir a Movimientos para');

        $ticketCerrado = clone $ticketAbierto;
        $ticketCerrado->estado = Ticket::ESTADO_CERRADO;

        $showCerrado = $this->view('Tickets.show', [
            'ticket' => $ticketCerrado,
            'tecnicos' => collect(),
            'solucionesComunes' => collect(),
        ]);
        $showCerrado->assertDontSee('Ir a Movimientos para');

        $createMovimiento = $this->view('Bienes.movimientos.create', [
            'items' => collect(),
            'funcionarios' => collect([$funcionario, $otroFuncionario]),
            'tipoSeleccionado' => 'prestamo',
            'itemSeleccionado' => null,
            'funcionarioSeleccionado' => 4,
        ]);

        $html = preg_replace('/\s+/', ' ', (string) $createMovimiento);
        $this->assertStringContainsString('<option value="4" selected>', $html);
        $this->assertStringNotContainsString('<option value="9" selected>', $html);
    }

    public function test_asistencia_reunion_formatea_descripcion_y_exige_horario_y_detalles(): void
    {
        $descripcionReunion = Ticket::formatearDescripcion(
            Ticket::TIPO_ASISTENCIA_REUNION,
            'Texto alterado manualmente',
            '2026-11-20',
            '09:00 a 11:00 aprox.',
            'Sala Piso 2 - Proyector'
        );

        $this->assertSame(
            "Asistencia a Reunión\nFecha: 20/11/2026\nHorario aproximado: 09:00 a 11:00 aprox.\nDetalles de la reunión: Sala Piso 2 - Proyector",
            $descripcionReunion
        );

        $descripcionNormal = Ticket::formatearDescripcion(
            'Internet',
            '  Sin conexión en oficina  ',
            '2026-11-20',
            '09:00 a 11:00',
            'Ignorado'
        );
        $this->assertSame('Sin conexión en oficina', $descripcionNormal);

        $esReunion = true;
        $reglas = [
            'fecha_reunion' => [Rule::requiredIf($esReunion), 'nullable', 'date', 'after_or_equal:2026-01-01'],
            'horario_reunion' => [Rule::requiredIf($esReunion), 'nullable', 'string', 'max:100'],
            'detalles_reunion' => [Rule::requiredIf($esReunion), 'nullable', 'string', 'max:500'],
        ];

        $invalido = Validator::make([
            'fecha_reunion' => '',
            'horario_reunion' => '',
            'detalles_reunion' => '',
        ], $reglas);
        $this->assertTrue($invalido->fails());
        $this->assertArrayHasKey('fecha_reunion', $invalido->errors()->toArray());
        $this->assertArrayHasKey('horario_reunion', $invalido->errors()->toArray());
        $this->assertArrayHasKey('detalles_reunion', $invalido->errors()->toArray());

        $valido = Validator::make([
            'fecha_reunion' => '2026-11-20',
            'horario_reunion' => '14:00 a 15:30 aprox.',
            'detalles_reunion' => 'Auditorio - micrófono y HDMI',
        ], $reglas);
        $this->assertFalse($valido->fails());
    }

    public function test_datos_para_informe_mapea_ticket_cerrado_al_modulo_de_informes(): void
    {
        $ticket = new Ticket([
            'funcionario_id' => 9,
            'tipo_problema' => 'Cuentas y Accesos',
            'detalles_id' => 3,
            'descripcion_problema' => '  Restablecer contraseña de correo institucional  ',
            'asignado_a' => 7,
        ]);
        $ticket->id = 42;

        $datos = $ticket->datosParaInforme(5, 'Se restableció la clave.', 1);

        $this->assertSame([
            'ticket_id' => 42,
            'user_id' => 7,
            'titulo' => 'Restablecer contraseña de correo institucional',
            'funcionario_id' => 9,
            'tipo_problema' => 'Cuentas y Accesos',
            'detalle_id' => 3,
            'solucion_id' => 5,
            'observacion' => 'Se restableció la clave.',
            'imagen_problema' => null,
        ], $datos);

        $ticketReunion = new Ticket([
            'funcionario_id' => 12,
            'tipo_problema' => Ticket::TIPO_ASISTENCIA_REUNION,
            'descripcion_problema' => str_repeat('a', 520),
        ]);

        $datosReunion = $ticketReunion->datosParaInforme(null, 'Todo funcionó correctamente.', 3);

        $this->assertNull($datosReunion['ticket_id']);
        $this->assertSame(3, $datosReunion['user_id']);
        $this->assertSame(495, strlen($datosReunion['titulo']));
        $this->assertSame(12, $datosReunion['funcionario_id']);
        $this->assertSame(Ticket::TIPO_ASISTENCIA_REUNION, $datosReunion['tipo_problema']);
        $this->assertNull($datosReunion['detalle_id']);
        $this->assertNull($datosReunion['solucion_id']);
        $this->assertSame('Todo funcionó correctamente.', $datosReunion['observacion']);
    }

    public function test_post_tickets_acepta_cada_valor_de_tipos_problema(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        config(['app.tickets_usar_cedula' => false]);

        $funcionario = funcionarios::where('estado_funcionario', 1)->first();

        if ($funcionario === null) {
            $dependencia = dependencias::first() ?? dependencias::withoutEvents(
                fn (): dependencias => dependencias::create(['nombre' => 'Dependencia Test'])
            );

            $funcionario = funcionarios::withoutEvents(
                fn (): funcionarios => funcionarios::create([
                    'nombre' => 'Funcionario Test',
                    'dependencia_id' => $dependencia->id,
                    'estado_funcionario' => 1,
                ])
            );
        }

        foreach (TipoProblema::values() as $tipo) {
            $payload = [
                'funcionario_id' => $funcionario->id,
                'tipo_problema' => $tipo,
            ];

            if ($tipo === Ticket::TIPO_ASISTENCIA_REUNION) {
                $payload['fecha_reunion'] = '2026-11-20';
                $payload['horario_reunion'] = '09:00 a 10:00';
                $payload['detalles_reunion'] = 'Sala de reuniones - proyector';
            } else {
                $payload['descripcion_problema'] = 'Prueba de ticket para '.$tipo;
                if ($tipo === Ticket::TIPO_INSUMOS) {
                    $payload['cantidad_insumo'] = 1;
                }
            }

            $response = $this->post(route('tickets.store'), $payload);

            $response->assertRedirect(route('tickets.visual'));
            $response->assertSessionHas('ultimo_ticket_creado_numero');
            $response->assertSessionMissing('error');
            $this->assertDatabaseHas('tickets', [
                'funcionario_id' => $funcionario->id,
                'tipo_problema' => $tipo,
            ]);
        }
    }

    public function test_cerrar_y_asignar_bloquean_si_el_ticket_ya_fue_cerrado_concurrentemente(): void
    {
        $admin = User::withoutEvents(fn (): User => User::factory()->create([
            'rol_id' => rol::ADMIN,
            'estado_user' => 1,
        ]));
        $this->be($admin);

        $funcionario = funcionarios::where('estado_funcionario', 1)->first()
            ?? funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
                'nombre' => 'Funcionario Lock Test',
                'dependencia_id' => (dependencias::first() ?? dependencias::withoutEvents(
                    fn (): dependencias => dependencias::create(['nombre' => 'Dependencia Lock Test'])
                ))->id,
                'estado_funcionario' => 1,
            ]));

        $ticketEnMemoria = Ticket::create([
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => TipoProblema::values()[0],
            'descripcion_problema' => 'Prueba de concurrencia al cerrar',
            'estado' => Ticket::ESTADO_ASIGNADO,
            'asignado_a' => $admin->id,
            'fecha_creacion' => now()->toDateString(),
        ]);

        // Simula otro request concurrente que cerró el ticket en BD mientras este modelo seguía en memoria
        Ticket::where('id', $ticketEnMemoria->id)->update([
            'estado' => Ticket::ESTADO_CERRADO,
            'fecha_cierre' => now()->toDateString(),
        ]);

        $controller = new TicketController;

        $respCerrar = $controller->cerrar(
            Request::create('/', 'POST', ['observacion' => 'Segundo cierre simultáneo']),
            $ticketEnMemoria
        );

        $this->assertSame(route('tickets.show', $ticketEnMemoria), $respCerrar->getTargetUrl());
        $this->assertSame('El ticket ya se encuentra cerrado.', session('error'));
        $this->assertSame(0, informes::where('funcionario_id', $funcionario->id)->where('titulo', 'Prueba de concurrencia al cerrar')->count());
        $this->assertSame(0, TicketHistory::where('ticket_id', $ticketEnMemoria->id)->count());

        session()->forget('error');

        $respAsignar = $controller->asignar(
            Request::create('/', 'POST', ['asignado_a' => $admin->id]),
            $ticketEnMemoria
        );

        $this->assertSame(route('tickets.show', $ticketEnMemoria), $respAsignar->getTargetUrl());
        $this->assertSame('No se puede asignar un ticket que ya se encuentra cerrado.', session('error'));
        $this->assertSame(Ticket::ESTADO_CERRADO, $ticketEnMemoria->fresh()->estado);
        $this->assertSame(0, TicketHistory::where('ticket_id', $ticketEnMemoria->id)->count());
    }

    public function test_cerrar_bloquea_si_el_ticket_fue_reasignado_concurrentemente(): void
    {
        $admin = User::withoutEvents(fn (): User => User::factory()->create([
            'rol_id' => rol::ADMIN,
            'estado_user' => 1,
        ]));
        $otroTecnico = User::withoutEvents(fn (): User => User::factory()->create([
            'rol_id' => rol::TECNICO_TERCERIZADO,
            'estado_user' => 1,
        ]));
        $this->be($admin);

        $funcionario = funcionarios::where('estado_funcionario', 1)->first()
            ?? funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
                'nombre' => 'Funcionario Reasignacion Test',
                'dependencia_id' => (dependencias::first() ?? dependencias::withoutEvents(
                    fn (): dependencias => dependencias::create(['nombre' => 'Dependencia Reasignacion Test'])
                ))->id,
                'estado_funcionario' => 1,
            ]));

        $ticketEnMemoria = Ticket::create([
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => TipoProblema::values()[0],
            'descripcion_problema' => 'Prueba de reasignación concurrente al cerrar',
            'estado' => Ticket::ESTADO_ASIGNADO,
            'asignado_a' => $admin->id,
            'fecha_creacion' => now()->toDateString(),
        ]);

        // Simula una reasignación concurrente en BD mientras el modelo en memoria seguía asignado a $admin
        Ticket::where('id', $ticketEnMemoria->id)->update([
            'asignado_a' => $otroTecnico->id,
        ]);

        $controller = new TicketController;

        $respCerrar = $controller->cerrar(
            Request::create('/', 'POST', ['observacion' => 'Cierre tras reasignación']),
            $ticketEnMemoria
        );

        $this->assertSame(route('tickets.show', $ticketEnMemoria), $respCerrar->getTargetUrl());
        $this->assertSame('Solo el técnico asignado puede cerrar este ticket.', session('error'));
        $this->assertSame(Ticket::ESTADO_ASIGNADO, $ticketEnMemoria->fresh()->estado);
        $this->assertSame(0, informes::where('ticket_id', $ticketEnMemoria->id)->count());
        $this->assertSame(0, TicketHistory::where('ticket_id', $ticketEnMemoria->id)->count());
    }

    public function test_enum_tipo_problema_columnas_string_y_estados_sin_resuelto(): void
    {
        $this->assertNotContains('Resuelto', Ticket::ESTADOS);
        $this->assertSame(
            [
                'Equipo/Dispositivo',
                'Programa/Sistema',
                'Internet',
                'Impresora/Escáner',
                'Cuentas y Accesos',
                'Asistencia a Reunión',
                'Consulta',
                'Insumos',
            ],
            TipoProblema::values()
        );

        $validadorInvalido = Validator::make(
            ['tipo_problema' => 'Tipo Inexistente'],
            ['tipo_problema' => ['required', Rule::enum(TipoProblema::class)]]
        );
        $this->assertTrue($validadorInvalido->fails());

        $admin = User::withoutEvents(fn (): User => User::factory()->create([
            'rol_id' => rol::ADMIN,
            'estado_user' => 1,
        ]));
        $funcionario = funcionarios::where('estado_funcionario', 1)->first()
            ?? funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
                'nombre' => 'Funcionario String Test',
                'dependencia_id' => (dependencias::first() ?? dependencias::withoutEvents(
                    fn (): dependencias => dependencias::create(['nombre' => 'Dependencia String Test'])
                ))->id,
                'estado_funcionario' => 1,
            ]));

        // Las 3 tablas aceptan un nuevo string directamente sin alterar el esquema de BD
        $nuevoTipo = 'Nuevo Tipo Sin Migración';

        $detalle = detalles_problemas::withoutEvents(fn (): detalles_problemas => detalles_problemas::create([
            'tipo_problema' => $nuevoTipo,
            'detalle' => 'Detalle de prueba flexible',
        ]));

        $ticket = Ticket::create([
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => $nuevoTipo,
            'detalles_id' => $detalle->id,
            'descripcion_problema' => 'Ticket con tipo flexible',
            'estado' => Ticket::ESTADO_PENDIENTE,
            'fecha_creacion' => now()->toDateString(),
        ]);

        $informe = informes::withoutEvents(fn (): informes => informes::create([
            'ticket_id' => $ticket->id,
            'user_id' => $admin->id,
            'titulo' => 'Informe con tipo flexible',
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => $nuevoTipo,
            'detalle_id' => $detalle->id,
            'observacion' => 'OK',
        ]));

        $this->assertSame($nuevoTipo, $detalle->fresh()->tipo_problema);
        $this->assertSame($nuevoTipo, $ticket->fresh()->tipo_problema);
        $this->assertSame($nuevoTipo, $informe->fresh()->tipo_problema);
    }

    public function test_dashboard_y_estado_pendientes_filtran_por_rango_de_fechas_sin_funciones_sql(): void
    {
        $admin = User::withoutEvents(fn (): User => User::factory()->create([
            'rol_id' => rol::ADMIN,
            'estado_user' => 1,
        ]));
        $this->actingAs($admin);

        $funcionario = funcionarios::where('estado_funcionario', 1)->first()
            ?? funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
                'nombre' => 'Funcionario Dashboard E2',
                'dependencia_id' => (dependencias::first() ?? dependencias::withoutEvents(
                    fn (): dependencias => dependencias::create(['nombre' => 'Dependencia E2'])
                ))->id,
                'estado_funcionario' => 1,
            ]));

        // Limpiar tickets del mes objetivo dentro de la transacción para tener conteos exactos
        Ticket::whereBetween('fecha_creacion', ['2026-02-01', '2026-02-28'])
            ->orWhereBetween('fecha_cierre', ['2026-02-01', '2026-02-28'])
            ->delete();

        Ticket::create([
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => TipoProblema::values()[0],
            'descripcion_problema' => 'Pendiente Febrero',
            'estado' => Ticket::ESTADO_PENDIENTE,
            'fecha_creacion' => '2026-02-28',
        ]);

        Ticket::create([
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => TipoProblema::values()[0],
            'descripcion_problema' => 'Asignado Febrero',
            'estado' => Ticket::ESTADO_ASIGNADO,
            'asignado_a' => $admin->id,
            'fecha_creacion' => '2026-02-01',
        ]);

        Ticket::create([
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => TipoProblema::values()[0],
            'descripcion_problema' => 'Cerrado en Febrero',
            'estado' => Ticket::ESTADO_CERRADO,
            'asignado_a' => $admin->id,
            'fecha_creacion' => '2026-01-15',
            'fecha_cierre' => '2026-02-10',
        ]);

        Ticket::create([
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => TipoProblema::values()[0],
            'descripcion_problema' => 'Pendiente Marzo (fuera de rango)',
            'estado' => Ticket::ESTADO_PENDIENTE,
            'fecha_creacion' => '2026-03-01',
        ]);

        $this->get(route('tickets.dashboard', ['mes' => '2026-02']))
            ->assertOk()
            ->assertViewHas('pendientes', 1)
            ->assertViewHas('asignados', 1)
            ->assertViewHas('cerrados', 1);

        $this->getJson(route('tickets.pendientes-status', ['mes' => '2026-02']))
            ->assertOk()
            ->assertJsonPath('pendientes', 1)
            ->assertJsonPath('asignados', 1)
            ->assertJsonPath('cerrados', 1);
    }

    public function test_ticket_guarda_imagen_webp_valida_mime_y_muestra_miniatura_sin_imprimir_en_pdf(): void
    {
        $admin = User::withoutEvents(fn (): User => User::factory()->create([
            'rol_id' => rol::ADMIN,
            'estado_user' => 1,
        ]));
        $funcionario = funcionarios::where('estado_funcionario', 1)->first()
            ?? funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
                'nombre' => 'Funcionario Foto Test',
                'dependencia_id' => (dependencias::first() ?? dependencias::withoutEvents(
                    fn (): dependencias => dependencias::create(['nombre' => 'Dependencia Foto Test'])
                ))->id,
                'estado_funcionario' => 1,
            ]));

        // Rechaza archivo falso con contenido de texto aunque tenga extensión .webp
        $archivoFalso = UploadedFile::fake()->createWithContent('falso.webp', 'no-es-una-imagen');
        $this->post(route('tickets.store'), [
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => 'Equipo/Dispositivo',
            'descripcion_problema' => 'Intento con archivo inválido',
            'imagen_problema' => $archivoFalso,
        ])->assertSessionHasErrors('imagen_problema');

        // Acepta imagen real, le asigna nombre único .webp en public/uploads/tickets/YYYY/MM/
        $imagenReal = UploadedFile::fake()->image('problema.webp', 320, 240);
        $this->post(route('tickets.store'), [
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => 'Equipo/Dispositivo',
            'descripcion_problema' => 'Monitor con raya vertical',
            'imagen_problema' => $imagenReal,
        ])->assertRedirect(route('tickets.visual'))
            ->assertSessionHas('ultimo_ticket_creado_numero');

        $ticket = Ticket::where('funcionario_id', $funcionario->id)
            ->where('descripcion_problema', 'Monitor con raya vertical')
            ->latest('id')
            ->firstOrFail();

        $prefijoEsperado = '/uploads/tickets/'.now()->format('Y/m').'/';
        $this->assertNotNull($ticket->imagen_problema);
        $this->assertStringStartsWith($prefijoEsperado, $ticket->imagen_problema);
        $this->assertStringEndsWith('.webp', $ticket->imagen_problema);

        $rutaFisica = public_path(ltrim($ticket->imagen_problema, '/'));
        $this->assertFileExists($rutaFisica);

        try {
            $ticket->update([
                'estado' => Ticket::ESTADO_ASIGNADO,
                'asignado_a' => $admin->id,
            ]);

            $this->actingAs($admin)
                ->post(route('tickets.cerrar', $ticket), [
                    'solucion_id' => 'otro',
                    'observacion' => 'Se reemplazó el monitor.',
                ])
                ->assertRedirect(route('tickets.show', $ticket));

            $informe = informes::where('ticket_id', $ticket->id)->firstOrFail();
            $this->assertSame($ticket->imagen_problema, $informe->imagen_problema);

            // Vista del ticket muestra la miniatura clickeable con zoom en nueva pestaña
            $this->actingAs($admin)
                ->get(route('tickets.show', $ticket))
                ->assertOk()
                ->assertSee('src="'.$ticket->imagen_problema.'"', false)
                ->assertSee('href="'.$ticket->imagen_problema.'"', false)
                ->assertSee('target="_blank"', false)
                ->assertSee('max-h-64 rounded-lg cursor-pointer', false);

            // Vista del informe muestra la miniatura clickeable
            $this->actingAs($admin)
                ->get(route('informes.show', $informe))
                ->assertOk()
                ->assertSee('src="'.$informe->imagen_problema.'"', false)
                ->assertSee('href="'.$informe->imagen_problema.'"', false)
                ->assertSee('target="_blank"', false);

            // El PDF del informe NO incluye la imagen del problema (solo texto)
            $datosPdf = app(InformePdfService::class)->obtenerDatos($informe);
            $htmlPdf = view('Informes.pdf', $datosPdf)->render();
            $this->assertStringNotContainsString($informe->imagen_problema, $htmlPdf);
        } finally {
            if (is_file($rutaFisica)) {
                @unlink($rutaFisica);
            }
        }
    }

    public function test_ticket_guarda_imagen_jpeg_con_su_extension_real(): void
    {
        $funcionario = funcionarios::where('estado_funcionario', 1)->first()
            ?? funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
                'nombre' => 'Funcionario Foto Jpeg Test',
                'dependencia_id' => (dependencias::first() ?? dependencias::withoutEvents(
                    fn (): dependencias => dependencias::create(['nombre' => 'Dependencia Foto Jpeg Test'])
                ))->id,
                'estado_funcionario' => 1,
            ]));

        $imagenJpeg = UploadedFile::fake()->image('problema.jpg', 320, 240);
        $this->post(route('tickets.store'), [
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => 'Equipo/Dispositivo',
            'descripcion_problema' => 'Foto desde iPhone en JPEG',
            'imagen_problema' => $imagenJpeg,
        ])->assertRedirect(route('tickets.visual'))
            ->assertSessionHas('ultimo_ticket_creado_numero');

        $ticket = Ticket::where('funcionario_id', $funcionario->id)
            ->where('descripcion_problema', 'Foto desde iPhone en JPEG')
            ->latest('id')
            ->firstOrFail();

        $this->assertNotNull($ticket->imagen_problema);
        $this->assertStringStartsWith('/uploads/tickets/'.now()->format('Y/m').'/', $ticket->imagen_problema);
        $this->assertStringEndsWith('.jpg', $ticket->imagen_problema);

        $rutaFisica = public_path(ltrim($ticket->imagen_problema, '/'));
        try {
            $this->assertFileExists($rutaFisica);
        } finally {
            if (is_file($rutaFisica)) {
                @unlink($rutaFisica);
            }
        }
    }

    public function test_visual_ticket_muestra_confirmacion_y_redirige_si_no_hay_ticket_en_sesion(): void
    {
        $this->get(route('tickets.visual'))
            ->assertRedirect(route('tickets.create'));

        $funcionario = funcionarios::where('estado_funcionario', 1)->first()
            ?? funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
                'nombre' => 'Funcionario Visual Test',
                'dependencia_id' => (dependencias::first() ?? dependencias::withoutEvents(
                    fn (): dependencias => dependencias::create(['nombre' => 'Dependencia Visual Test'])
                ))->id,
                'estado_funcionario' => 1,
            ]));

        $respuesta = $this->followingRedirects()->post(route('tickets.store'), [
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => 'Consulta',
            'descripcion_problema' => 'Consulta sobre firma digital',
        ]);

        $ticket = Ticket::where('funcionario_id', $funcionario->id)
            ->where('descripcion_problema', 'Consulta sobre firma digital')
            ->latest('id')
            ->firstOrFail();

        $respuesta->assertOk();
        $respuesta->assertSee('Estado del Ticket');
        $respuesta->assertSee('Ver mis tickets');
        $respuesta->assertSee(route('tickets.mis-tickets'), false);
        $respuesta->assertSee('#'.$ticket->numero_ticket);
        $respuesta->assertSee('data-ticket-numero="'.$ticket->numero_ticket.'"', false);
        $respuesta->assertSee('Ticket creado exitosamente. En breve un técnico atenderá tu solicitud.');
        $respuesta->assertSee('Recibido');
        $respuesta->assertSee('Asignado');
        $respuesta->assertSee('Resuelto');
        $respuesta->assertSee($funcionario->nombre);
        $respuesta->assertSee('Fecha de cierre');
        $respuesta->assertSee('Pendiente de asignación');
        $respuesta->assertSee('Actualizar estado');
        $respuesta->assertSee(route('tickets.estado-publico', $ticket->numero_ticket), false);
        $respuesta->assertSee('Crear otro ticket');
        $respuesta->assertSee(route('tickets.create'), false);
        $respuesta->assertSee('Copiar código');
        $respuesta->assertSee('Código copiado');
        $respuesta->assertSee('bg-neutral-950', false);
        $respuesta->assertSee('bg-indigo-600', false);
        $respuesta->assertDontSee('backdrop-blur', false);
    }

    public function test_crear_ticket_con_problema_comun_y_cerrar_con_solucion_comun(): void
    {
        $admin = User::withoutEvents(fn (): User => User::factory()->create([
            'rol_id' => rol::ADMIN,
            'estado_user' => 1,
        ]));

        $funcionario = funcionarios::where('estado_funcionario', 1)->first()
            ?? funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
                'nombre' => 'Funcionario Solucion Test',
                'dependencia_id' => (dependencias::first() ?? dependencias::withoutEvents(
                    fn (): dependencias => dependencias::create(['nombre' => 'Dependencia Solucion Test'])
                ))->id,
                'estado_funcionario' => 1,
            ]));

        $detalleComun = detalles_problemas::withoutEvents(fn (): detalles_problemas => detalles_problemas::create([
            'tipo_problema' => 'Internet',
            'detalle' => 'Sin conexión a internet por cable',
        ]));

        $solucionComun = detalles_soluciones::withoutEvents(fn (): detalles_soluciones => detalles_soluciones::create([
            'tipo_problema' => 'Internet',
            'solucion' => 'Se reconectó el cable de red y se renovó la IP',
        ]));

        // 1. Funcionario selecciona un problema común (sin escribir descripcion_problema)
        $this->post(route('tickets.store'), [
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => 'Internet',
            'detalle_id' => $detalleComun->id,
        ])->assertRedirect(route('tickets.visual'));

        $ticket = Ticket::where('funcionario_id', $funcionario->id)
            ->where('detalles_id', $detalleComun->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('Sin conexión a internet por cable', $ticket->descripcion_problema);

        // 2. Si elige "otro", exige descripcion_problema
        $this->post(route('tickets.store'), [
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => 'Internet',
            'detalle_id' => 'otro',
            'descripcion_problema' => '',
        ])->assertSessionHasErrors('descripcion_problema');

        // 3. Técnico asigna y cierra usando la solución común (sin observación obligatoria)
        $ticket->update([
            'estado' => Ticket::ESTADO_ASIGNADO,
            'asignado_a' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->post(route('tickets.cerrar', $ticket), [
                'solucion_id' => $solucionComun->id,
            ])
            ->assertRedirect(route('tickets.show', $ticket))
            ->assertSessionHas('success');

        $ticket->refresh();
        $this->assertSame(Ticket::ESTADO_CERRADO, $ticket->estado);
        $this->assertSame($detalleComun->id, $ticket->detalles_id);
        $this->assertSame($solucionComun->id, $ticket->solucion_id);

        $informe = informes::where('ticket_id', $ticket->id)->firstOrFail();
        $this->assertSame($detalleComun->id, $informe->detalle_id);
        $this->assertSame($solucionComun->id, $informe->solucion_id);

        // 4. No se puede eliminar una solución común en uso
        $this->actingAs($admin)
            ->delete(route('detalles-soluciones.destroy', $solucionComun))
            ->assertRedirect(route('detalles-soluciones.index'))
            ->assertSessionHas('error');
        $this->assertModelExists($solucionComun);
    }

    public function test_tipos_especiales_consulta_e_insumos_validan_y_formatean_correctamente(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $funcionario = funcionarios::where('estado_funcionario', 1)->first()
            ?? funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
                'nombre' => 'Funcionario Especiales Test',
                'dependencia_id' => (dependencias::first() ?? dependencias::withoutEvents(
                    fn (): dependencias => dependencias::create(['nombre' => 'Dependencia Especiales Test'])
                ))->id,
                'estado_funcionario' => 1,
            ]));

        $detalleConsulta = detalles_problemas::withoutEvents(fn (): detalles_problemas => detalles_problemas::create([
            'tipo_problema' => Ticket::TIPO_CONSULTA,
            'detalle' => 'Detalle que debe ignorarse en Consulta',
        ]));

        $detalleInsumo = detalles_problemas::withoutEvents(fn (): detalles_problemas => detalles_problemas::create([
            'tipo_problema' => Ticket::TIPO_INSUMOS,
            'detalle' => 'Tóner láser negro',
        ]));

        // Consulta fuerza modo "Otro" (detalle_id = null) y exige descripción
        $this->post(route('tickets.store'), [
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => Ticket::TIPO_CONSULTA,
            'detalle_id' => $detalleConsulta->id,
            'descripcion_problema' => '',
        ])->assertSessionHasErrors('descripcion_problema');

        $this->post(route('tickets.store'), [
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => Ticket::TIPO_CONSULTA,
            'detalle_id' => $detalleConsulta->id,
            'descripcion_problema' => 'Consulta sobre acceso VPN',
        ])->assertRedirect(route('tickets.visual'));

        $ticketConsulta = Ticket::where('funcionario_id', $funcionario->id)
            ->where('tipo_problema', Ticket::TIPO_CONSULTA)
            ->latest('id')
            ->firstOrFail();

        $this->assertNull($ticketConsulta->detalles_id);
        $this->assertSame('Consulta sobre acceso VPN', $ticketConsulta->descripcion_problema);

        // Insumos exige cantidad entre 1 y 12 en el formulario público
        $this->post(route('tickets.store'), [
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => Ticket::TIPO_INSUMOS,
            'detalle_id' => $detalleInsumo->id,
            'cantidad_insumo' => 0,
        ])->assertSessionHasErrors('cantidad_insumo');

        $this->post(route('tickets.store'), [
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => Ticket::TIPO_INSUMOS,
            'detalle_id' => $detalleInsumo->id,
            'cantidad_insumo' => 13,
        ])->assertSessionHasErrors('cantidad_insumo');

        $this->post(route('tickets.store'), [
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => Ticket::TIPO_INSUMOS,
            'detalle_id' => $detalleInsumo->id,
            'cantidad_insumo' => 4,
        ])->assertRedirect(route('tickets.visual'));

        $ticketInsumo = Ticket::where('funcionario_id', $funcionario->id)
            ->where('tipo_problema', Ticket::TIPO_INSUMOS)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($detalleInsumo->id, $ticketInsumo->detalles_id);
        $this->assertSame('Tóner láser negro (Cantidad: 4)', $ticketInsumo->descripcion_problema);
    }

    public function test_listado_de_tickets_filtra_por_estado_valido_e_ignora_estado_invalido(): void
    {
        $admin = User::withoutEvents(fn (): User => User::factory()->create([
            'rol_id' => rol::ADMIN,
            'estado_user' => 1,
        ]));

        $dependencia = dependencias::first() ?? dependencias::withoutEvents(
            fn (): dependencias => dependencias::create(['nombre' => 'Dependencia Filtro Estado'])
        );

        $funcionarioPendiente = funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
            'nombre' => 'FiltroEstado Pendiente Unico',
            'dependencia_id' => $dependencia->id,
            'estado_funcionario' => 1,
        ]));

        $funcionarioAsignado = funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
            'nombre' => 'FiltroEstado Asignado Unico',
            'dependencia_id' => $dependencia->id,
            'estado_funcionario' => 1,
        ]));

        $funcionarioCerrado = funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
            'nombre' => 'FiltroEstado Cerrado Unico',
            'dependencia_id' => $dependencia->id,
            'estado_funcionario' => 1,
        ]));

        Ticket::create([
            'funcionario_id' => $funcionarioPendiente->id,
            'tipo_problema' => TipoProblema::values()[0],
            'descripcion_problema' => 'Ticket pendiente filtro estado',
            'estado' => Ticket::ESTADO_PENDIENTE,
            'fecha_creacion' => now()->toDateString(),
        ]);

        Ticket::create([
            'funcionario_id' => $funcionarioAsignado->id,
            'tipo_problema' => TipoProblema::values()[0],
            'descripcion_problema' => 'Ticket asignado filtro estado',
            'estado' => Ticket::ESTADO_ASIGNADO,
            'asignado_a' => $admin->id,
            'fecha_creacion' => now()->toDateString(),
        ]);

        Ticket::create([
            'funcionario_id' => $funcionarioCerrado->id,
            'tipo_problema' => TipoProblema::values()[0],
            'descripcion_problema' => 'Ticket cerrado filtro estado',
            'estado' => Ticket::ESTADO_CERRADO,
            'asignado_a' => $admin->id,
            'fecha_creacion' => now()->toDateString(),
            'fecha_cierre' => now()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->get(route('tickets.index', ['estado' => Ticket::ESTADO_PENDIENTE, 'search' => 'FiltroEstado']))
            ->assertOk()
            ->assertSee('FiltroEstado Pendiente Unico')
            ->assertDontSee('FiltroEstado Asignado Unico')
            ->assertDontSee('FiltroEstado Cerrado Unico');

        $this->actingAs($admin)
            ->get(route('tickets.index', ['estado' => Ticket::ESTADO_ASIGNADO, 'search' => 'FiltroEstado']))
            ->assertOk()
            ->assertSee('FiltroEstado Asignado Unico')
            ->assertDontSee('FiltroEstado Pendiente Unico')
            ->assertDontSee('FiltroEstado Cerrado Unico');

        $this->actingAs($admin)
            ->get(route('tickets.index', ['estado' => 'EstadoInvalido', 'search' => 'FiltroEstado']))
            ->assertOk()
            ->assertSee('FiltroEstado Pendiente Unico')
            ->assertSee('FiltroEstado Asignado Unico')
            ->assertSee('FiltroEstado Cerrado Unico');
    }

    public function test_formulario_manual_carga_detalles_y_valida_insumos_y_consulta_igual_que_publico(): void
    {
        $admin = User::withoutEvents(fn (): User => User::factory()->create([
            'rol_id' => rol::ADMIN,
            'estado_user' => 1,
        ]));

        $funcionario = funcionarios::where('estado_funcionario', 1)->first()
            ?? funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
                'nombre' => 'Funcionario Manual Test',
                'dependencia_id' => (dependencias::first() ?? dependencias::withoutEvents(
                    fn (): dependencias => dependencias::create(['nombre' => 'Dependencia Manual Test'])
                ))->id,
                'estado_funcionario' => 1,
            ]));

        $detalleComun = detalles_problemas::withoutEvents(fn (): detalles_problemas => detalles_problemas::create([
            'tipo_problema' => 'Internet',
            'detalle' => 'Sin acceso a red interna manual',
        ]));

        $detalleInsumo = detalles_problemas::withoutEvents(fn (): detalles_problemas => detalles_problemas::create([
            'tipo_problema' => Ticket::TIPO_INSUMOS,
            'detalle' => 'Mouse USB de oficina',
        ]));

        $this->actingAs($admin)
            ->get(route('tickets.create-manual'))
            ->assertOk()
            ->assertSee('Sin acceso a red interna manual')
            ->assertSee('Mouse USB de oficina');

        $this->actingAs($admin)
            ->post(route('tickets.store-manual'), [
                'funcionario_id' => $funcionario->id,
                'tipo_problema' => 'Internet',
                'detalle_id' => $detalleComun->id,
            ])
            ->assertRedirect(route('tickets.index'));

        $ticketComun = Ticket::where('funcionario_id', $funcionario->id)
            ->where('detalles_id', $detalleComun->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('Sin acceso a red interna manual', $ticketComun->descripcion_problema);

        $this->actingAs($admin)
            ->post(route('tickets.store-manual'), [
                'funcionario_id' => $funcionario->id,
                'tipo_problema' => Ticket::TIPO_CONSULTA,
                'detalle_id' => $detalleComun->id,
                'descripcion_problema' => '',
            ])
            ->assertSessionHasErrors('descripcion_problema');

        $this->actingAs($admin)
            ->post(route('tickets.store-manual'), [
                'funcionario_id' => $funcionario->id,
                'tipo_problema' => Ticket::TIPO_INSUMOS,
                'detalle_id' => $detalleInsumo->id,
            ])
            ->assertSessionHasErrors('cantidad_insumo');

        $this->actingAs($admin)
            ->post(route('tickets.store-manual'), [
                'funcionario_id' => $funcionario->id,
                'tipo_problema' => Ticket::TIPO_INSUMOS,
                'detalle_id' => $detalleInsumo->id,
                'cantidad_insumo' => 3,
            ])
            ->assertRedirect(route('tickets.index'));

        $ticketInsumo = Ticket::where('funcionario_id', $funcionario->id)
            ->where('detalles_id', $detalleInsumo->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('Mouse USB de oficina (Cantidad: 3)', $ticketInsumo->descripcion_problema);
    }

    public function test_ticket_genera_numero_unico_con_formato_y_se_busca_y_expone_en_modulo(): void
    {
        $admin = User::withoutEvents(fn (): User => User::factory()->create([
            'rol_id' => rol::ADMIN,
            'estado_user' => 1,
        ]));

        $dependencia = dependencias::first() ?? dependencias::withoutEvents(
            fn (): dependencias => dependencias::create(['nombre' => 'Dependencia Numero Ticket'])
        );

        $funcionario = funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
            'nombre' => 'Funcionario Numero Ticket',
            'dependencia_id' => $dependencia->id,
            'estado_funcionario' => 1,
        ]));

        $this->actingAs($admin)
            ->post(route('tickets.store-manual'), [
                'funcionario_id' => $funcionario->id,
                'tipo_problema' => 'Consulta',
                'descripcion_problema' => 'Validar generación de número de ticket',
            ])
            ->assertRedirect(route('tickets.index'));

        $ticket = Ticket::where('funcionario_id', $funcionario->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertMatchesRegularExpression('/^[A-Z]{4}-\d{4}$/', $ticket->numero_ticket);
        $this->assertStringContainsString('Ticket #'.$ticket->numero_ticket, (string) session('success'));

        // Búsqueda en el listado por número exacto y con '#'
        $this->actingAs($admin)
            ->get(route('tickets.index', ['search' => $ticket->numero_ticket]))
            ->assertOk()
            ->assertSee($ticket->numero_ticket);

        $this->actingAs($admin)
            ->get(route('tickets.index', ['search' => '#'.$ticket->numero_ticket]))
            ->assertOk()
            ->assertSee($ticket->numero_ticket);

        // El endpoint de polling expone numero_ticket y el HTML actualizado de tickets recientes
        $respuestaPolling = $this->actingAs($admin)
            ->getJson(route('tickets.pendientes-status'))
            ->assertOk()
            ->assertJsonPath('ultimo_ticket.numero_ticket', $ticket->numero_ticket);

        $recientesHtml = (string) $respuestaPolling->json('recientes_html');
        $this->assertStringContainsString($ticket->numero_ticket, $recientesHtml);
        $this->assertStringContainsString(route('tickets.show', $ticket), $recientesHtml);

        // La restricción UNIQUE en base de datos impide duplicados
        $this->expectException(QueryException::class);
        Ticket::create([
            'numero_ticket' => $ticket->numero_ticket,
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => 'Consulta',
            'descripcion_problema' => 'Intento duplicado',
            'estado' => Ticket::ESTADO_PENDIENTE,
            'fecha_creacion' => now()->toDateString(),
        ]);
    }

    public function test_insumo_con_texto_tinta_limita_cantidad_a_uno_en_servidor_y_bloquea_campos_en_ambas_vistas(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $admin = User::withoutEvents(fn (): User => User::factory()->create([
            'rol_id' => rol::ADMIN,
            'estado_user' => 1,
        ]));

        $dependencia = dependencias::first() ?? dependencias::withoutEvents(
            fn (): dependencias => dependencias::create(['nombre' => 'Dependencia Tinta Test'])
        );

        $funcionario = funcionarios::where('estado_funcionario', 1)->first()
            ?? funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
                'nombre' => 'Funcionario Tinta Test',
                'dependencia_id' => $dependencia->id,
                'estado_funcionario' => 1,
            ]));

        $detalleTinta = detalles_problemas::withoutEvents(fn (): detalles_problemas => detalles_problemas::create([
            'tipo_problema' => Ticket::TIPO_INSUMOS,
            'detalle' => 'Recarga de Tinta Negra',
        ]));

        // Formulario público: rechaza cantidad > 1 para detalle con "tinta"
        $this->post(route('tickets.store'), [
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => Ticket::TIPO_INSUMOS,
            'detalle_id' => $detalleTinta->id,
            'cantidad_insumo' => 2,
        ])->assertInvalid([
            'cantidad_insumo' => 'Para solicitudes de tinta la cantidad máxima permitida es 1.',
        ]);

        // Formulario público: rechaza cantidad > 1 cuando "Otro (especificar)" contiene "tinta"
        $this->post(route('tickets.store'), [
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => Ticket::TIPO_INSUMOS,
            'detalle_id' => 'otro',
            'descripcion_problema' => 'Botella de tinta cyan',
            'cantidad_insumo' => 3,
        ])->assertInvalid([
            'cantidad_insumo' => 'Para solicitudes de tinta la cantidad máxima permitida es 1.',
        ]);

        // Formulario público: acepta cantidad 1
        $this->post(route('tickets.store'), [
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => Ticket::TIPO_INSUMOS,
            'detalle_id' => $detalleTinta->id,
            'cantidad_insumo' => 1,
        ])->assertRedirect(route('tickets.visual'));

        $ticketPublico = Ticket::where('funcionario_id', $funcionario->id)
            ->where('detalles_id', $detalleTinta->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('Recarga de Tinta Negra (Cantidad: 1)', $ticketPublico->descripcion_problema);

        // Formulario manual: rechaza cantidad > 1 y acepta cantidad 1
        $this->actingAs($admin)
            ->post(route('tickets.store-manual'), [
                'funcionario_id' => $funcionario->id,
                'tipo_problema' => Ticket::TIPO_INSUMOS,
                'detalle_id' => $detalleTinta->id,
                'cantidad_insumo' => 2,
            ])
            ->assertInvalid([
                'cantidad_insumo' => 'Para solicitudes de tinta la cantidad máxima permitida es 1.',
            ]);

        $this->actingAs($admin)
            ->post(route('tickets.store-manual'), [
                'funcionario_id' => $funcionario->id,
                'tipo_problema' => Ticket::TIPO_INSUMOS,
                'detalle_id' => $detalleTinta->id,
                'cantidad_insumo' => 1,
            ])
            ->assertRedirect(route('tickets.index'));

        $ticketManual = Ticket::where('funcionario_id', $funcionario->id)
            ->where('detalles_id', $detalleTinta->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('Recarga de Tinta Negra (Cantidad: 1)', $ticketManual->descripcion_problema);

        // Renderizado con old() en ambas vistas mantiene el input bloqueado en 1
        $this->followingRedirects()
            ->from(route('tickets.create'))
            ->post(route('tickets.store'), [
                'tipo_problema' => Ticket::TIPO_INSUMOS,
                'detalle_id' => $detalleTinta->id,
                'cantidad_insumo' => 5,
            ])
            ->assertOk()
            ->assertSee('max="1"', false)
            ->assertSee('readonly', false)
            ->assertSee('Para solicitudes de tinta la cantidad está bloqueada en 1.');

        $this->actingAs($admin)
            ->followingRedirects()
            ->from(route('tickets.create-manual'))
            ->post(route('tickets.store-manual'), [
                'tipo_problema' => Ticket::TIPO_INSUMOS,
                'detalle_id' => $detalleTinta->id,
                'cantidad_insumo' => 5,
            ])
            ->assertOk()
            ->assertSee('max="1"', false)
            ->assertSee('readonly', false)
            ->assertSee('Para solicitudes de tinta la cantidad está bloqueada en 1.');
    }

    public function test_crear_ticket_reintenta_ante_colision_de_numero_y_falla_seguro_si_agota_reintentos(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $dependencia = dependencias::first() ?? dependencias::withoutEvents(
            fn (): dependencias => dependencias::create(['nombre' => 'Dependencia Colisión Test'])
        );

        $funcionario = funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
            'nombre' => 'Funcionario Colisión Test',
            'dependencia_id' => $dependencia->id,
            'estado_funcionario' => 1,
        ]));

        $ticketExistente = Ticket::create([
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => 'Consulta',
            'descripcion_problema' => 'Ticket previo con número ocupado',
            'estado' => Ticket::ESTADO_PENDIENTE,
            'fecha_creacion' => now()->toDateString(),
        ]);

        $colisionesRestantes = 0;
        $intentosCrear = 0;
        $numeroColisionado = $ticketExistente->numero_ticket;

        Ticket::creating(function (Ticket $ticket) use (&$colisionesRestantes, &$intentosCrear, $numeroColisionado): void {
            if ($colisionesRestantes > 0) {
                $colisionesRestantes--;
                $intentosCrear++;
                $ticket->numero_ticket = $numeroColisionado;
            } elseif ($colisionesRestantes === 0 && $intentosCrear > 0) {
                $intentosCrear++;
            }
        });

        try {
            // 2 colisiones consecutivas: el 3.er intento genera un número nuevo y crea el ticket sin error
            $colisionesRestantes = 2;
            $intentosCrear = 0;

            $this->post(route('tickets.store'), [
                'funcionario_id' => $funcionario->id,
                'tipo_problema' => 'Consulta',
                'descripcion_problema' => 'Ticket recuperado tras colisión',
            ])->assertRedirect(route('tickets.visual'))
                ->assertSessionMissing('error')
                ->assertSessionHas('ultimo_ticket_creado_numero');

            $this->assertSame(3, $intentosCrear);

            $ticketCreado = Ticket::where('funcionario_id', $funcionario->id)
                ->where('descripcion_problema', 'Ticket recuperado tras colisión')
                ->firstOrFail();

            $this->assertNotSame($numeroColisionado, $ticketCreado->numero_ticket);
            $this->assertSame(1, TicketHistory::where('ticket_id', $ticketCreado->id)->count());

            // 3 colisiones consecutivas: agota retry(3) y muestra error amigable sin exponer SQL
            $colisionesRestantes = 3;
            $intentosCrear = 0;

            $respuestaError = $this->post(route('tickets.store'), [
                'funcionario_id' => $funcionario->id,
                'tipo_problema' => 'Consulta',
                'descripcion_problema' => 'Ticket que agota los 3 reintentos',
            ]);

            $respuestaError->assertRedirect(route('tickets.create'))
                ->assertSessionHas('error', 'Ya existe un registro con esos datos en el sistema.');

            $this->assertSame(3, $intentosCrear);
            $this->assertDatabaseMissing('tickets', [
                'funcionario_id' => $funcionario->id,
                'descripcion_problema' => 'Ticket que agota los 3 reintentos',
            ]);
        } finally {
            $colisionesRestantes = 0;
            $intentosCrear = 0;
        }
    }

    public function test_tickets_publicos_en_modo_cedula_ocultan_listado_validan_ci_y_mantienen_manual_por_selector(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        config(['app.tickets_usar_cedula' => true]);

        $dependencia = dependencias::withoutEvents(
            fn (): dependencias => dependencias::create(['nombre' => 'Dep Ticket Ci '.uniqid()])
        );
        $ciActiva = (string) random_int(50000000, 99999999);
        $ciInactiva = (string) random_int(50000000, 99999999);
        if ($ciInactiva === $ciActiva) {
            $ciInactiva = (string) ((int) $ciActiva + 1);
        }

        $funcActivo = funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
            'nombre' => 'Sol Citante Activo '.uniqid(),
            'cedula' => $ciActiva,
            'dependencia_id' => $dependencia->id,
            'estado_funcionario' => 1,
        ]));
        $funcOtro = funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
            'nombre' => 'Otro Funcionario '.uniqid(),
            'dependencia_id' => $dependencia->id,
            'estado_funcionario' => 1,
        ]));
        $funcInactivo = funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
            'nombre' => 'Sol Citante Inactivo '.uniqid(),
            'cedula' => $ciInactiva,
            'dependencia_id' => $dependencia->id,
            'estado_funcionario' => 0,
        ]));

        // El formulario público pide CI y no expone nombres de funcionarios
        $this->get(route('tickets.create'))
            ->assertOk()
            ->assertSee('name="cedula"', false)
            ->assertSee('id="ayuda-cedula"', false)
            ->assertDontSee('searchable-select', false)
            ->assertDontSee($funcActivo->nombre)
            ->assertDontSee($funcOtro->nombre);

        // Búsqueda de verificación por CI: devuelve nombre solo para activo y null en otros casos
        $this->getJson(route('tickets.buscar-funcionario', ['cedula' => $ciActiva]))
            ->assertOk()
            ->assertExactJson(['nombre' => $funcActivo->nombre]);

        foreach (['4.567.890', '999999999', $ciInactiva] as $ciSinResultado) {
            $this->getJson(route('tickets.buscar-funcionario', ['cedula' => $ciSinResultado]))
                ->assertOk()
                ->assertExactJson(['nombre' => null]);
        }

        // Con flag desactivado el endpoint no expone datos
        config(['app.tickets_usar_cedula' => false]);
        $this->getJson(route('tickets.buscar-funcionario', ['cedula' => $ciActiva]))
            ->assertNotFound();
        config(['app.tickets_usar_cedula' => true]);

        // Rechaza CI no numérica, inexistente o de funcionario inactivo
        foreach (['4.567.890', '999999999', $ciInactiva] as $ciInvalida) {
            $this->from(route('tickets.create'))
                ->post(route('tickets.store'), [
                    'cedula' => $ciInvalida,
                    'tipo_problema' => 'Consulta',
                    'descripcion_problema' => 'Consulta rechazada',
                ])
                ->assertRedirect(route('tickets.create'))
                ->assertSessionHasErrors('cedula');
        }

        // Crea el ticket usando la CI e ignora cualquier funcionario_id inyectado
        $descripcion = 'Consulta por CI '.uniqid();
        $this->post(route('tickets.store'), [
            'cedula' => $ciActiva,
            'funcionario_id' => $funcOtro->id,
            'tipo_problema' => 'Consulta',
            'descripcion_problema' => $descripcion,
        ])->assertRedirect(route('tickets.visual'))
            ->assertSessionHas('ultimo_ticket_creado_numero');

        $this->assertDatabaseHas('tickets', [
            'funcionario_id' => $funcActivo->id,
            'descripcion_problema' => $descripcion,
        ]);

        // El formulario manual técnico sigue usando funcionario_id aun con el flag activo
        $tecnico = User::withoutEvents(fn (): User => User::factory()->create([
            'rol_id' => rol::TECNICO_TERCERIZADO,
            'estado_user' => 1,
        ]));

        $this->actingAs($tecnico)
            ->get(route('tickets.create-manual'))
            ->assertOk()
            ->assertSee('name="funcionario_id"', false)
            ->assertSee($funcOtro->nombre);

        $descripcionManual = 'Ticket manual con flag activo '.uniqid();
        $this->actingAs($tecnico)
            ->post(route('tickets.store-manual'), [
                'funcionario_id' => $funcOtro->id,
                'tipo_problema' => 'Consulta',
                'descripcion_problema' => $descripcionManual,
            ])
            ->assertRedirect(route('tickets.index'));

        $this->assertDatabaseHas('tickets', [
            'funcionario_id' => $funcOtro->id,
            'descripcion_problema' => $descripcionManual,
        ]);
    }

    public function test_vista_estado_publico_y_polling_reflejan_cambios_del_tecnico_y_muestran_nombre_y_cierre(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $dependencia = dependencias::withoutEvents(
            fn (): dependencias => dependencias::create(['nombre' => 'Dep Estado '.uniqid()])
        );
        $ci = (string) random_int(40000000, 49999999);
        $funcionario = funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
            'nombre' => 'María López '.uniqid(),
            'cedula' => $ci,
            'dependencia_id' => $dependencia->id,
            'estado_funcionario' => 1,
        ]));
        $tecnico = User::withoutEvents(fn (): User => User::factory()->create([
            'name' => 'Juan Pérez',
            'rol_id' => rol::TECNICO_TERCERIZADO,
            'estado_user' => 1,
        ]));

        $ticket = Ticket::create([
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => 'Impresora/Escáner',
            'descripcion_problema' => 'Impresora del piso 2 con luz parpadeante',
            'estado' => Ticket::ESTADO_PENDIENTE,
            'fecha_creacion' => '2026-12-18',
        ]);

        // 1. Pendiente -> Recibido (abierto, muestra nombre y NO la CI)
        $this->get(route('tickets.seguimiento', $ticket->numero_ticket))
            ->assertOk()
            ->assertSee('#'.$ticket->numero_ticket)
            ->assertSee('Recibido')
            ->assertSee($funcionario->nombre)
            ->assertDontSee($ci)
            ->assertSee('Pendiente de asignación')
            ->assertSee('Fecha de cierre')
            ->assertSee('data-cerrado="0"', false)
            ->assertDontSee('Ticket creado exitosamente.');

        $this->getJson(route('tickets.estado-publico', $ticket->numero_ticket))
            ->assertOk()
            ->assertJson([
                'estado' => Ticket::ESTADO_PENDIENTE,
                'estado_publico' => 'Recibido',
                'paso' => 1,
                'tecnico' => 'Pendiente de asignación',
                'fecha_cierre' => 'Pendiente',
                'cerrado' => false,
            ])
            ->assertJsonMissing(['cedula' => $ci]);

        // 2. Técnico asigna -> Asignado
        $ticket->update([
            'estado' => Ticket::ESTADO_ASIGNADO,
            'asignado_a' => $tecnico->id,
        ]);

        $this->getJson(route('tickets.estado-publico', $ticket->numero_ticket))
            ->assertOk()
            ->assertJson([
                'estado' => Ticket::ESTADO_ASIGNADO,
                'estado_publico' => 'Asignado',
                'paso' => 2,
                'tecnico' => 'Juan Pérez',
                'fecha_cierre' => 'Pendiente',
                'cerrado' => false,
            ]);

        // 3. Técnico cierra -> Resuelto (con fecha de cierre y cerrado=true para detener polling)
        $ticket->update([
            'estado' => Ticket::ESTADO_CERRADO,
            'fecha_cierre' => '2026-12-18',
        ]);

        $this->getJson(route('tickets.estado-publico', $ticket->numero_ticket))
            ->assertOk()
            ->assertJson([
                'estado' => Ticket::ESTADO_CERRADO,
                'estado_publico' => 'Resuelto',
                'paso' => 3,
                'tecnico' => 'Juan Pérez',
                'cerrado' => true,
            ]);

        $this->get(route('tickets.seguimiento', $ticket->numero_ticket))
            ->assertOk()
            ->assertSee('Resuelto')
            ->assertSee('Juan Pérez')
            ->assertSee('18/12/2026')
            ->assertSee('data-cerrado="1"', false);
    }

    public function test_historial_funcionario_oculta_datos_sin_ci_lista_varios_activos_pagina_10_y_filtra_por_mes(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $dependencia = dependencias::withoutEvents(
            fn (): dependencias => dependencias::create(['nombre' => 'Dep Historial '.uniqid()])
        );
        $ci = (string) random_int(30000000, 39999999);
        $ciOtro = (string) ((int) $ci + 1);

        $funcionario = funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
            'nombre' => 'Carlos Funcionario '.uniqid(),
            'cedula' => $ci,
            'dependencia_id' => $dependencia->id,
            'estado_funcionario' => 1,
        ]));
        $otroFuncionario = funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
            'nombre' => 'Ajeno Funcionario '.uniqid(),
            'cedula' => $ciOtro,
            'dependencia_id' => $dependencia->id,
            'estado_funcionario' => 1,
        ]));
        $tecnico = User::withoutEvents(fn (): User => User::factory()->create([
            'name' => 'Ana Técnica',
            'rol_id' => rol::TECNICO_TERCERIZADO,
            'estado_user' => 1,
        ]));

        // Dos tickets activos (Pendiente + Asignado)
        $activoPendiente = Ticket::create([
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => 'Internet',
            'descripcion_problema' => 'Sin internet',
            'estado' => Ticket::ESTADO_PENDIENTE,
            'fecha_creacion' => '2026-12-18',
        ]);
        $activoAsignado = Ticket::create([
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => 'Impresora/Escáner',
            'descripcion_problema' => 'Atasco de papel',
            'estado' => Ticket::ESTADO_ASIGNADO,
            'asignado_a' => $tecnico->id,
            'fecha_creacion' => '2026-12-17',
        ]);

        // Ticket de otro funcionario (nunca debe aparecer)
        $ticketAjeno = Ticket::create([
            'funcionario_id' => $otroFuncionario->id,
            'tipo_problema' => 'Consulta',
            'descripcion_problema' => 'Ajeno',
            'estado' => Ticket::ESTADO_PENDIENTE,
            'fecha_creacion' => '2026-12-18',
        ]);

        // 11 tickets cerrados: 10 en diciembre y 1 en noviembre (para probar paginación de 10 y filtro de mes)
        $cerradoNoviembre = Ticket::create([
            'funcionario_id' => $funcionario->id,
            'tipo_problema' => 'Insumos',
            'descripcion_problema' => 'Tóner noviembre',
            'estado' => Ticket::ESTADO_CERRADO,
            'asignado_a' => $tecnico->id,
            'fecha_creacion' => '2026-11-15',
            'fecha_cierre' => '2026-11-16',
        ]);

        $cerradosDiciembre = [];
        for ($i = 1; $i <= 10; $i++) {
            $cerradosDiciembre[] = Ticket::create([
                'funcionario_id' => $funcionario->id,
                'tipo_problema' => 'Programa/Sistema',
                'descripcion_problema' => 'Cerrado diciembre '.$i,
                'estado' => Ticket::ESTADO_CERRADO,
                'asignado_a' => $tecnico->id,
                'fecha_creacion' => sprintf('2026-12-%02d', $i),
                'fecha_cierre' => sprintf('2026-12-%02d', $i),
            ]);
        }

        // Botón "Ver mis tickets" existe en create.blade.php
        $this->get(route('tickets.create'))
            ->assertOk()
            ->assertSee('Ver mis tickets')
            ->assertSee(route('tickets.mis-tickets'), false);

        // Sin CI: NO muestra datos de tickets ni del funcionario
        $this->get(route('tickets.mis-tickets'))
            ->assertOk()
            ->assertSee('Mis Tickets')
            ->assertSee('Consultar por Cédula (CI)')
            ->assertDontSee($funcionario->nombre)
            ->assertDontSee('#'.$activoPendiente->numero_ticket)
            ->assertDontSee('#'.$activoAsignado->numero_ticket)
            ->assertDontSee('#'.$cerradoNoviembre->numero_ticket)
            ->assertDontSee('Historial de Tickets');

        // Con CI inválida: muestra error y NO muestra datos
        $this->get(route('tickets.mis-tickets', ['cedula' => 'abc']))
            ->assertOk()
            ->assertSee('La cédula debe contener solo números')
            ->assertDontSee('Historial de Tickets');

        // Con CI válida: muestra ambos activos, oculta ajenos, y pagina historial de a 10 (página 1 = 10 de diciembre)
        $respuesta = $this->get(route('tickets.mis-tickets', ['cedula' => $ci]));
        $respuesta->assertOk()
            ->assertSee($funcionario->nombre)
            ->assertSee('Tickets Activos')
            ->assertSee('#'.$activoPendiente->numero_ticket)
            ->assertSee('#'.$activoAsignado->numero_ticket)
            ->assertSee('Ana Técnica')
            ->assertSee(route('tickets.seguimiento', $activoPendiente->numero_ticket), false)
            ->assertSee(route('tickets.seguimiento', $activoAsignado->numero_ticket), false)
            ->assertDontSee('#'.$ticketAjeno->numero_ticket)
            ->assertSee('Historial de Tickets')
            ->assertSee('Ver por mes')
            ->assertSee('Resuelto')
            ->assertSee('#'.$cerradosDiciembre[9]->numero_ticket)
            ->assertDontSee('#'.$cerradoNoviembre->numero_ticket);

        // Página 2 del historial contiene el 11° ticket (noviembre)
        $this->get(route('tickets.mis-tickets', ['cedula' => $ci, 'page' => 2]))
            ->assertOk()
            ->assertSee('#'.$cerradoNoviembre->numero_ticket)
            ->assertSee(route('tickets.seguimiento', $cerradoNoviembre->numero_ticket), false);

        // Filtro por mes noviembre muestra solo el de noviembre y habilita "Ver todos"
        $this->get(route('tickets.mis-tickets', ['cedula' => $ci, 'mes' => '2026-11']))
            ->assertOk()
            ->assertSee('Mes de Noviembre')
            ->assertSee('2026')
            ->assertSee('Ver todos')
            ->assertSee('#'.$cerradoNoviembre->numero_ticket)
            ->assertDontSee('#'.$cerradosDiciembre[9]->numero_ticket);
    }
}

<?php

namespace App\Http\Controllers\Tickets;

use App\Http\Controllers\Controller;
use App\Models\Tickets\MensajePredeterminado;
use App\Models\Tickets\TicketAviso;
use App\Services\LoggerService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TicketAvisoController extends Controller
{
    private const SECCIONES = ['publicar', 'plantillas', 'historial'];

    public function index(Request $request): View
    {
        $seccionSolicitada = (string) $request->query('seccion', 'publicar');
        $seccion = in_array($seccionSolicitada, self::SECCIONES, true) ? $seccionSolicitada : 'publicar';

        $datos = ['seccion' => $seccion];

        if ($seccion === 'publicar') {
            $datos['avisosVigentes'] = TicketAviso::with(['plantilla', 'publicadoPor'])
                ->vigentes()
                ->orderByDesc('created_at')
                ->get();

            $datos['plantillasActivas'] = MensajePredeterminado::query()
                ->activos()
                ->orderBy('titulo')
                ->get();
        } elseif ($seccion === 'plantillas') {
            $datos['plantillas'] = MensajePredeterminado::query()
                ->orderByDesc('activo')
                ->orderBy('titulo')
                ->get();
        } else {
            $datos['avisosHistorial'] = TicketAviso::with(['plantilla', 'publicadoPor', 'desactivadoPor'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(10)
                ->withQueryString();
        }

        return view('Tickets.avisos', $datos);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'mensaje_predeterminado_id' => [
                'required',
                Rule::exists('mensajes_predeterminados', 'id')->where('activo', true),
            ],
            'mensaje' => ['required', 'string', 'max:300'],
            'nivel' => ['required', Rule::in(TicketAviso::NIVELES)],
            'expira_at' => ['required', 'date', 'after:now'],
        ], [
            'mensaje_predeterminado_id.required' => 'Debe seleccionar una plantilla predeterminada.',
            'mensaje_predeterminado_id.exists' => 'La plantilla seleccionada no existe o está inactiva.',
            'mensaje.required' => 'El texto del aviso es obligatorio.',
            'mensaje.max' => 'El texto del aviso no puede superar los 300 caracteres.',
            'nivel.required' => 'Debe seleccionar un nivel de aviso.',
            'nivel.in' => 'El nivel seleccionado no es válido.',
            'expira_at.required' => 'Debe establecer la fecha y hora de caducidad.',
            'expira_at.date' => 'La fecha de caducidad no es válida.',
            'expira_at.after' => 'La fecha de caducidad debe ser posterior al momento actual.',
        ]);

        $lock = Cache::lock('tickets_avisos_publicar', 10);

        if (! $lock->get()) {
            return redirect()->route('tickets.avisos.index', ['seccion' => 'publicar'])
                ->withInput()
                ->with('error', 'Ya se está procesando la publicación de otro aviso. Intentá nuevamente.');
        }

        try {
            $expiraAt = Carbon::parse($datos['expira_at']);

            $resultado = DB::transaction(function () use ($datos, $expiraAt): array {
                $vigentes = TicketAviso::vigentes()
                    ->lockForUpdate()
                    ->orderBy('expira_at')
                    ->get();

                if ($vigentes->count() >= TicketAviso::MAX_VIGENTES) {
                    $activos = $vigentes
                        ->map(fn (TicketAviso $aviso): string => '"'.Str::limit($aviso->mensaje, 45).'"')
                        ->implode(' y ');

                    return [
                        'error' => 'Ya existen '.TicketAviso::MAX_VIGENTES.' avisos vigentes activos ('.$activos.'). Desactivá uno antes de publicar otro.',
                    ];
                }

                $aviso = TicketAviso::create([
                    'mensaje_predeterminado_id' => (int) $datos['mensaje_predeterminado_id'],
                    'mensaje' => trim($datos['mensaje']),
                    'nivel' => $datos['nivel'],
                    'publicado_por' => Auth::id(),
                    'expira_at' => $expiraAt,
                ]);

                return ['aviso' => $aviso];
            });

            if (isset($resultado['error'])) {
                return redirect()->route('tickets.avisos.index', ['seccion' => 'publicar'])
                    ->withInput()
                    ->with('error', $resultado['error']);
            }

            /** @var TicketAviso $aviso */
            $aviso = $resultado['aviso'];

            LoggerService::info('Aviso de ticket publicado', [
                'aviso_id' => $aviso->id,
                'plantilla_id' => $aviso->mensaje_predeterminado_id,
                'nivel' => $aviso->nivel,
                'expira_at' => $aviso->expira_at?->toDateTimeString(),
            ]);

            return redirect()->route('tickets.avisos.index', ['seccion' => 'publicar'])
                ->with('success', 'Aviso publicado correctamente hasta el '.$aviso->expira_at->format('d/m/Y H:i').'.');
        } catch (\Exception $e) {
            LoggerService::error('Error al publicar aviso de ticket', [
                'plantilla_id' => $request->input('mensaje_predeterminado_id'),
            ], $e);

            return redirect()->route('tickets.avisos.index', ['seccion' => 'publicar'])
                ->withInput()
                ->with('error', $this->mensajeError($e, 'No se pudo publicar el aviso.'));
        } finally {
            $lock->release();
        }
    }

    public function desactivar(TicketAviso $aviso): RedirectResponse
    {
        if (! $aviso->estaVigente()) {
            return redirect()->route('tickets.avisos.index', ['seccion' => 'publicar'])
                ->with('error', 'Este aviso ya se encuentra vencido o desactivado.');
        }

        return $this->ejecutarAccion(function () use ($aviso): void {
            $aviso->update([
                'desactivado_at' => now(),
                'desactivado_por' => Auth::id(),
            ]);

            LoggerService::info('Aviso de ticket desactivado', [
                'aviso_id' => $aviso->id,
            ]);
        }, ['tickets.avisos.index', ['seccion' => 'publicar']], 'Aviso desactivado correctamente.', 'No se pudo desactivar el aviso.', 'Error al desactivar aviso de ticket', [
            'aviso_id' => $aviso->id,
        ]);
    }

    public function storePlantilla(Request $request): RedirectResponse
    {
        $datos = $this->validarPlantilla($request);
        $rutaPlantillas = ['tickets.avisos.index', ['seccion' => 'plantillas']];
        $lock = Cache::lock('tickets_plantillas_crear', 10);

        if (! $lock->get()) {
            return redirect()->route(...$rutaPlantillas)
                ->withInput()
                ->with('error', 'Ya se está procesando otra plantilla. Intentá nuevamente.');
        }

        try {
            $resultado = DB::transaction(function () use ($datos): array {
                $total = MensajePredeterminado::query()->lockForUpdate()->count();

                if ($total >= MensajePredeterminado::MAX_PLANTILLAS) {
                    return [
                        'error' => 'Ya alcanzaste el límite máximo de '.MensajePredeterminado::MAX_PLANTILLAS.' plantillas predeterminadas. Editá o reutilizá una existente.',
                    ];
                }

                $plantilla = MensajePredeterminado::create([
                    'titulo' => trim($datos['titulo']),
                    'mensaje' => trim($datos['mensaje']),
                    'nivel' => $datos['nivel'],
                    'activo' => true,
                ]);

                return ['plantilla' => $plantilla];
            });

            if (isset($resultado['error'])) {
                return redirect()->route(...$rutaPlantillas)
                    ->withInput()
                    ->with('error', $resultado['error']);
            }

            /** @var MensajePredeterminado $plantilla */
            $plantilla = $resultado['plantilla'];

            LoggerService::info('Plantilla de aviso creada', [
                'plantilla_id' => $plantilla->id,
                'titulo' => $plantilla->titulo,
            ]);

            return redirect()->route(...$rutaPlantillas)
                ->with('success', 'Plantilla predeterminada creada correctamente.');
        } catch (\Exception $e) {
            LoggerService::error('Error al crear plantilla de aviso', [
                'titulo' => $request->input('titulo'),
            ], $e);

            return redirect()->route(...$rutaPlantillas)
                ->withInput()
                ->with('error', $this->mensajeError($e, 'No se pudo crear la plantilla predeterminada.'));
        } finally {
            $lock->release();
        }
    }

    public function updatePlantilla(Request $request, MensajePredeterminado $plantilla): RedirectResponse
    {
        $datos = $this->validarPlantilla($request);

        return $this->ejecutarAccion(function () use ($plantilla, $datos): void {
            $plantilla->update([
                'titulo' => trim($datos['titulo']),
                'mensaje' => trim($datos['mensaje']),
                'nivel' => $datos['nivel'],
            ]);

            LoggerService::info('Plantilla de aviso actualizada', [
                'plantilla_id' => $plantilla->id,
            ]);
        }, ['tickets.avisos.index', ['seccion' => 'plantillas']], 'Plantilla predeterminada actualizada.', 'No se pudo actualizar la plantilla.', 'Error al actualizar plantilla de aviso', [
            'plantilla_id' => $plantilla->id,
        ]);
    }

    public function togglePlantilla(MensajePredeterminado $plantilla): RedirectResponse
    {
        $nuevoEstado = ! $plantilla->activo;
        $mensaje = $nuevoEstado
            ? 'Plantilla activada correctamente.'
            : 'Plantilla desactivada correctamente.';

        return $this->ejecutarAccion(function () use ($plantilla, $nuevoEstado): void {
            $plantilla->update(['activo' => $nuevoEstado]);

            LoggerService::info('Estado de plantilla de aviso actualizado', [
                'plantilla_id' => $plantilla->id,
                'activo' => $nuevoEstado,
            ]);
        }, ['tickets.avisos.index', ['seccion' => 'plantillas']], $mensaje, 'No se pudo cambiar el estado de la plantilla.', 'Error al cambiar estado de plantilla', [
            'plantilla_id' => $plantilla->id,
        ]);
    }

    /**
     * @return array{titulo: string, mensaje: string, nivel: string}
     */
    private function validarPlantilla(Request $request): array
    {
        return $request->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'mensaje' => ['required', 'string', 'max:300'],
            'nivel' => ['required', Rule::in(TicketAviso::NIVELES)],
        ], [
            'titulo.required' => 'El título de la plantilla es obligatorio.',
            'titulo.max' => 'El título no puede superar los 255 caracteres.',
            'mensaje.required' => 'El mensaje de la plantilla es obligatorio.',
            'mensaje.max' => 'El mensaje no puede superar los 300 caracteres.',
            'nivel.required' => 'Debe seleccionar un nivel.',
            'nivel.in' => 'El nivel seleccionado no es válido.',
        ]);
    }
}

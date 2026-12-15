<?php

namespace App\Http\Controllers\Tickets;

use App\Http\Controllers\Controller;
use App\Models\Bienes\items;
use App\Models\Tickets\TicketRecordatorio;
use App\Services\LoggerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TicketRecordatorioController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json($this->datosModal());
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'item_id' => ['nullable', 'integer', 'exists:items,id'],
        ], [
            'titulo.required' => 'El título del recordatorio es obligatorio.',
            'titulo.max' => 'El título no puede superar los 150 caracteres.',
            'descripcion.max' => 'La descripción no puede superar los 1000 caracteres.',
            'item_id.exists' => 'El ítem seleccionado no existe.',
        ]);

        try {
            $recordatorio = TicketRecordatorio::create([
                'titulo' => trim($datos['titulo']),
                'descripcion' => filled($datos['descripcion'] ?? null) ? trim((string) $datos['descripcion']) : null,
                'item_id' => ! empty($datos['item_id']) ? (int) $datos['item_id'] : null,
                'creado_por' => Auth::id(),
            ]);

            Cache::forget(TicketRecordatorio::CACHE_KEY_VIGENTES);

            LoggerService::info('Recordatorio de ticket creado', [
                'recordatorio_id' => $recordatorio->id,
                'titulo' => $recordatorio->titulo,
                'item_id' => $recordatorio->item_id,
            ]);

            if ($request->expectsJson()) {
                return response()->json(array_merge([
                    'message' => 'Recordatorio creado correctamente.',
                ], $this->datosModal(false)), 201);
            }

            return back()->with('success', 'Recordatorio creado correctamente.');
        } catch (\Exception $e) {
            LoggerService::error('Error al crear recordatorio de ticket', [
                'titulo' => $request->input('titulo'),
            ], $e);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $this->mensajeError($e, 'No se pudo crear el recordatorio.'),
                ], 422);
            }

            return back()->withInput()->with('error', $this->mensajeError($e, 'No se pudo crear el recordatorio.'));
        }
    }

    public function cerrar(Request $request, TicketRecordatorio $recordatorio): JsonResponse|RedirectResponse
    {
        try {
            $yaCerrado = DB::transaction(function () use ($recordatorio): bool {
                $bloqueado = TicketRecordatorio::lockForUpdate()->findOrFail($recordatorio->id);

                if ($bloqueado->estaCerrado()) {
                    return true;
                }

                $bloqueado->update([
                    'cerrado_at' => now(),
                    'cerrado_por' => Auth::id(),
                ]);

                return false;
            });

            if ($yaCerrado) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'El recordatorio ya estaba cerrado.'], 422);
                }

                return back()->with('error', 'El recordatorio ya estaba cerrado.');
            }

            Cache::forget(TicketRecordatorio::CACHE_KEY_VIGENTES);

            LoggerService::info('Recordatorio de ticket cerrado', [
                'recordatorio_id' => $recordatorio->id,
            ]);

            if ($request->expectsJson()) {
                return response()->json(array_merge([
                    'message' => 'Recordatorio cerrado correctamente.',
                ], $this->datosModal(false)));
            }

            return back()->with('success', 'Recordatorio cerrado correctamente.');
        } catch (\Exception $e) {
            LoggerService::error('Error al cerrar recordatorio de ticket', [
                'recordatorio_id' => $recordatorio->id,
            ], $e);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $this->mensajeError($e, 'No se pudo cerrar el recordatorio.'),
                ], 422);
            }

            return back()->with('error', $this->mensajeError($e, 'No se pudo cerrar el recordatorio.'));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function datosModal(bool $incluirItems = true): array
    {
        $vigentes = TicketRecordatorio::with(['item:id,descripcion,codigo_patrimonial', 'creadoPor:id,name'])
            ->vigentes()
            ->orderByDesc('created_at')
            ->get()
            ->map(static fn (TicketRecordatorio $r): array => [
                'id' => $r->id,
                'titulo' => $r->titulo,
                'descripcion' => $r->descripcion,
                'item' => $r->item ? trim($r->item->descripcion.($r->item->codigo_patrimonial ? ' ('.$r->item->codigo_patrimonial.')' : '')) : null,
                'creado_por' => $r->creadoPor?->name ?? 'Sistema',
                'creado_at' => $r->created_at?->format('d/m/Y H:i'),
            ])
            ->values();

        $cerrados = TicketRecordatorio::with(['item:id,descripcion,codigo_patrimonial', 'cerradoPor:id,name'])
            ->cerrados()
            ->orderByDesc('cerrado_at')
            ->limit(10)
            ->get()
            ->map(static fn (TicketRecordatorio $r): array => [
                'id' => $r->id,
                'titulo' => $r->titulo,
                'descripcion' => $r->descripcion,
                'item' => $r->item ? trim($r->item->descripcion.($r->item->codigo_patrimonial ? ' ('.$r->item->codigo_patrimonial.')' : '')) : null,
                'cerrado_por' => $r->cerradoPor?->name ?? 'Sistema',
                'cerrado_at' => $r->cerrado_at?->format('d/m/Y H:i'),
            ])
            ->values();

        $vigentesCount = $vigentes->count();

        $payload = [
            'vigentes' => $vigentes,
            'cerrados' => $cerrados,
            'vigentes_count' => $vigentesCount,
            'badge' => TicketRecordatorio::conteoBadge($vigentesCount),
        ];

        if ($incluirItems) {
            $payload['items'] = items::query()
                ->orderBy('descripcion')
                ->get(['id', 'descripcion', 'codigo_patrimonial'])
                ->map(static fn (items $item): array => [
                    'id' => $item->id,
                    'label' => trim($item->descripcion.($item->codigo_patrimonial ? ' ('.$item->codigo_patrimonial.')' : '')),
                ])
                ->values();
        }

        return $payload;
    }
}

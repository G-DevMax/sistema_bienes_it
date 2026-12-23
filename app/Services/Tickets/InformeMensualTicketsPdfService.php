<?php

namespace App\Services\Tickets;

use App\Models\Tickets\Ticket;
use App\Services\Informes\InformePdfService;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfInstance;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Genera el PDF "INFORME DE ASISTENCIAS DEL MES" a partir del mes y año indicados,
 * basado en la plantilla resources/plantillas/INFORME DE ASISTENCIAS DEL MES.docx.
 */
class InformeMensualTicketsPdfService
{
    public function nombreArchivo(string $mes): string
    {
        $inicio = Carbon::createFromFormat('Y-m', $mes)->startOfMonth();
        $mesNombre = Str::ascii(ucfirst($inicio->locale('es')->monthName));

        return sprintf('Informe_Asistencias_%s_%s.pdf', $mesNombre, $inicio->format('Y'));
    }

    /**
     * Recopila los totales de tickets y estadísticas por tipo de problema para el mes indicado.
     *
     * @return array{
     *     mes: string,
     *     mesAnioTitulo: string,
     *     cerrados: int,
     *     asignados: int,
     *     totalAsistencias: int,
     *     nota: string|null,
     *     filasProblemas: list<array{label: string, total: int, color: string, porcentaje: float, anchoBarra: float}>,
     *     totalProblemas: int,
     *     logoBase64: string|null
     * }
     */
    public function obtenerDatos(string $mes, ?string $nota = null): array
    {
        $inicio = Carbon::createFromFormat('Y-m', $mes)->startOfMonth();
        $inicioMes = $inicio->toDateString();
        $finMes = $inicio->copy()->endOfMonth()->toDateString();

        $conteos = Ticket::contarPorEstado($inicioMes, $finMes);
        $cerrados = $conteos['cerrados'];
        $asignados = $conteos['asignados'];
        $totalAsistencias = $cerrados + $asignados;

        $estadisticas = Ticket::estadisticasProblemas($inicioMes, $finMes);
        $totalProblemas = $estadisticas['totalMes'];
        $totales = array_column($estadisticas['filas'], 'total');
        $maxProblemas = $totales !== [] ? max($totales) : 0;

        $filasProblemas = [];
        foreach ($estadisticas['filas'] as $indice => $fila) {
            $total = $fila['total'];
            $filasProblemas[] = [
                'label' => $fila['label'],
                'total' => $total,
                'color' => $estadisticas['colores'][$indice] ?? '#60a5fa',
                'porcentaje' => $totalProblemas > 0 ? round(($total / $totalProblemas) * 100, 1) : 0.0,
                'anchoBarra' => $maxProblemas > 0 ? round(($total / $maxProblemas) * 100, 1) : 0.0,
            ];
        }

        $notaLimpia = filled($nota) ? trim((string) $nota) : null;

        return [
            'mes' => $mes,
            'mesAnioTitulo' => mb_strtoupper($inicio->locale('es')->monthName.' '.$inicio->format('Y'), 'UTF-8'),
            'cerrados' => $cerrados,
            'asignados' => $asignados,
            'totalAsistencias' => $totalAsistencias,
            'nota' => $asignados > 0 ? $notaLimpia : null,
            'filasProblemas' => $filasProblemas,
            'totalProblemas' => $totalProblemas,
            'logoBase64' => InformePdfService::logoSndBase64(),
        ];
    }

    /**
     * @param  array{
     *     mes: string,
     *     mesAnioTitulo: string,
     *     cerrados: int,
     *     asignados: int,
     *     totalAsistencias: int,
     *     nota: string|null,
     *     filasProblemas: list<array{label: string, total: int, color: string, porcentaje: float, anchoBarra: float}>,
     *     totalProblemas: int,
     *     logoBase64: string|null
     * }  $datos
     */
    public function generarDesdeDatos(array $datos): DomPdfInstance
    {
        return Pdf::loadView('Tickets.informe_mensual_pdf', $datos)->setPaper('a4', 'portrait');
    }

    public function generar(string $mes, ?string $nota = null): DomPdfInstance
    {
        return $this->generarDesdeDatos($this->obtenerDatos($mes, $nota));
    }
}

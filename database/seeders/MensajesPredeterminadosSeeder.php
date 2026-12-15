<?php

namespace Database\Seeders;

use App\Models\Tickets\MensajePredeterminado;
use App\Models\Tickets\TicketAviso;
use Illuminate\Database\Seeder;

class MensajesPredeterminadosSeeder extends Seeder
{
    public function run(): void
    {
        $plantillas = [
            [
                'titulo' => 'Stock limitado de insumos',
                'mensaje' => 'Actualmente contamos con stock limitado de ciertos insumos (hojas, tintas o periféricos). Tu solicitud puede demorar más de lo habitual hasta reponer inventario.',
                'nivel' => TicketAviso::NIVEL_WARNING,
                'activo' => true,
            ],
            [
                'titulo' => 'Mantenimiento Programado',
                'mensaje' => 'El sistema va a entrar en mantenimiento programado el dia [FECHA] de [HORA INICIO] a [HORA FIN]. No estara disponible el sistema durante ese periodo de tiempo. Puede mandar su asistencia al Correo',
                'nivel' => TicketAviso::NIVEL_INFO,
                'activo' => true,
            ],
            [
                'titulo' => 'Demora temporal en atención',
                'mensaje' => 'El equipo técnico se encuentra atendiendo incidencias prioritarias o reuniones institucionales. Los tickets no urgentes se atenderán por orden de llegada.',
                'nivel' => TicketAviso::NIVEL_DANGER,
                'activo' => true,
            ],
        ];

        MensajePredeterminado::withoutEvents(function () use ($plantillas): void {
            foreach ($plantillas as $plantilla) {
                MensajePredeterminado::firstOrCreate(
                    ['titulo' => $plantilla['titulo']],
                    $plantilla
                );
            }
        });
    }
}

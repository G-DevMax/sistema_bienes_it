<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Informe de Asistencias del Mes - {{ $mesAnioTitulo }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 3cm 2.5cm 2.2cm 2.5cm;
        }

        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10pt;
            line-height: 1.3;
            color: #111111;
            margin: 0;
        }

        header {
            position: fixed;
            top: -2.2cm;
            left: 0;
            right: 0;
            text-align: center;
        }

        header img {
            height: 1.85cm;
            width: auto;
        }

        footer {
            position: fixed;
            bottom: -1.3cm;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 9pt;
            color: #333333;
        }

        .titulo-documento {
            text-align: center;
            font-size: 13pt;
            font-weight: bold;
            margin: 0 0 2px 0;
            letter-spacing: 0.2px;
        }

        .subtitulo-mes {
            text-align: center;
            font-size: 11.5pt;
            font-weight: bold;
            margin: 0 0 14px 0;
        }

        .intro {
            margin: 0 0 14px 0;
            text-align: justify;
        }

        .seccion-titulo {
            font-size: 10pt;
            font-weight: bold;
            margin: 14px 0 6px 0;
        }

        .tabla-informe {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .tabla-informe td {
            border: 1px solid #000000;
            padding: 6px 8px;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .col-etiqueta {
            width: 72%;
        }

        .col-valor {
            width: 28%;
            text-align: center;
        }

        .nota {
            margin: 8px 0 12px 0;
            white-space: pre-line;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .nota-cierre {
            margin: 10px 0 0 0;
            font-weight: bold;
        }

        .grafico-caja {
            border: 1px solid #000000;
            padding: 8px 10px;
            margin-bottom: 12px;
        }

        .tabla-grafico {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .tabla-grafico td {
            padding: 4px 6px;
            vertical-align: middle;
            font-size: 8.8pt;
        }

        .grafico-label {
            width: 34%;
            text-align: right;
            color: #111111;
        }

        .grafico-barra-celda {
            width: 48%;
        }

        .barra-fondo {
            width: 100%;
            height: 10px;
            background-color: #e5e7eb;
        }

        .barra-valor {
            height: 10px;
        }

        .grafico-cifra {
            width: 18%;
            text-align: right;
            white-space: nowrap;
            color: #111111;
        }

        .sin-datos {
            border: 1px solid #9ca3af;
            padding: 12px;
            text-align: center;
            color: #4b5563;
            font-size: 9.5pt;
        }
    </style>
</head>

<body>
    @if ($logoBase64)
        <header>
            <img src="{{ $logoBase64 }}" alt="Secretaría Nacional de Deportes">
        </header>
    @endif

    <footer>
        InfraDesk (SGDI) | Departamento de Informática y TICs
    </footer>

    <main>
        <h1 class="titulo-documento">INFORME DE SOPORTE TÉCNICO</h1>
        <p class="subtitulo-mes">{{ $mesAnioTitulo }}</p>

        <p class="intro">
            Este documento respalda la cantidad total de asistencias completadas durante el mes mencionado
            anteriormente, para un análisis detallado se puede consultar en la plataforma InfraDesk en informática.
        </p>

        <h2 class="seccion-titulo">TABLA DE CANTIDAD DE ASISTENCIAS</h2>
        <table class="tabla-informe">
            <tbody>
                <tr>
                    <td class="col-etiqueta">ASISTENCIAS COMPLETADAS ESTE MES</td>
                    <td class="col-valor">{{ $cerrados }}</td>
                </tr>
                <tr>
                    <td class="col-etiqueta">ASISTENCIAS ASIGNADAS SIN COMPLETAR ESTE MES</td>
                    <td class="col-valor">{{ $asignados }}</td>
                </tr>
                <tr>
                    <td class="col-etiqueta"><strong>TOTAL DE TICKETS CREADOS:</strong></td>
                    <td class="col-valor"><strong>{{ $totalAsistencias }}</strong></td>
                </tr>
            </tbody>
        </table>

        @if ($asignados > 0 && filled($nota))
            <p class="nota"><strong>Nota:</strong> {{ $nota }}</p>
        @endif

        <h2 class="seccion-titulo">ESTADÍSTICAS DE PROBLEMAS MÁS REGISTRADOS EN EL MES</h2>
        @if ($totalProblemas > 0)
            <div class="grafico-caja">
                <table class="tabla-grafico">
                    <tbody>
                        @foreach ($filasProblemas as $fila)
                            <tr>
                                <td class="grafico-label">{{ $fila['label'] }}</td>
                                <td class="grafico-barra-celda">
                                    <div class="barra-fondo">
                                        @if ($fila['anchoBarra'] > 0)
                                            <div class="barra-valor"
                                                style="width: {{ $fila['anchoBarra'] }}%; background-color: {{ $fila['color'] }};">
                                            </div>
                                        @endif
                                    </div>
                                </td>
                                <td class="grafico-cifra">{{ $fila['total'] }} ({{ $fila['porcentaje'] }}%)</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="sin-datos">No se registraron tickets en este mes.</div>
        @endif

        <h2 class="seccion-titulo">TABLA DE PROBLEMAS MÁS REGISTRADOS EN EL MES</h2>
        <table class="tabla-informe">
            <tbody>
                @foreach ($filasProblemas as $fila)
                    <tr>
                        <td class="col-etiqueta">{{ $fila['label'] }}</td>
                        <td class="col-valor">{{ $fila['total'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p class="nota-cierre">
            Nota: Mayormente los problemas de tipo insumos son por el pedido de resmas, para una información más
            detallada consultar mediante InfraDesk
        </p>
    </main>
</body>

</html>

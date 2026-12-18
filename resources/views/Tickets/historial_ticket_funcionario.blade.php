<!DOCTYPE html>
<html lang="es" class="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Tickets | InfraDesk</title>
    <meta name="description" content="Consulta tus tickets activos e historial de soporte técnico por cédula">
    <link rel="icon" type="image/png" href="{{ asset('img/logo_app.png') }}">

    @vite(['resources/css/app.css'])
</head>

<body class="bg-neutral-950 text-zinc-100 min-h-screen flex flex-col px-4 py-6 sm:py-10 font-sans antialiased">
    <main class="w-full max-w-3xl mx-auto flex-1 flex flex-col justify-center">
        <!-- Cabecera -->
        <header class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl sm:text-3xl font-bold text-white tracking-tight">
                Mis Tickets
            </h1>
            <a href="{{ route('tickets.create') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 active:bg-violet-700 text-white text-sm font-semibold transition-colors shrink-0">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                    aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
                </svg>
                <span>Nuevo ticket</span>
            </a>
        </header>

        <!-- Buscador por Cédula (CI) -->
        <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 shadow-xl mb-7">
            <form action="{{ route('tickets.mis-tickets') }}" method="GET" class="space-y-2.5">
                <label for="cedula" class="block text-sm font-medium text-zinc-300">
                    Consultar por Cédula (CI)
                </label>
                <div class="flex flex-col sm:flex-row gap-3">
                    <input type="text" id="cedula" name="cedula" inputmode="numeric" pattern="[0-9]+"
                        maxlength="15" autocomplete="off" value="{{ $cedulaBuscada }}" placeholder="Ej. 4567890"
                        class="flex-1 px-4 py-3 bg-neutral-950 border border-zinc-700 rounded-xl text-white placeholder-zinc-500 focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-600 transition-colors"
                        required>
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-zinc-800 hover:bg-zinc-700 border border-zinc-700 text-zinc-100 font-semibold text-sm transition-colors cursor-pointer shrink-0">
                        <svg class="w-4 h-4 text-zinc-300 shrink-0" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z"></path>
                        </svg>
                        <span>Buscar</span>
                    </button>
                </div>

                @if ($errorCedula)
                    <p class="text-sm text-red-400 font-medium pt-1" role="alert">
                        {{ $errorCedula }}
                    </p>
                @elseif ($funcionario)
                    <p class="text-xs text-zinc-400 pt-1">
                        Funcionario: <strong class="text-zinc-200">{{ $funcionario->nombre }}</strong>
                    </p>
                @else
                    <p class="text-xs text-zinc-500 pt-1">
                        Ingresa tu número de cédula solo con números, sin puntos ni guiones, para ver tus tickets.
                    </p>
                @endif
            </form>
        </section>

        @if ($funcionario)
            <!-- Sección: Tickets Activos -->
            <section class="mb-8 space-y-3" aria-label="Tickets activos">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-lg sm:text-xl font-bold text-white tracking-tight">
                        {{ $ticketsActivos->count() === 1 ? 'Ticket Activo' : 'Tickets Activos' }}
                    </h2>
                    @if ($ticketsActivos->isNotEmpty())
                        <span
                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-zinc-900 border border-zinc-800 text-zinc-300">
                            {{ $ticketsActivos->count() }}
                        </span>
                    @endif
                </div>

                @forelse ($ticketsActivos as $ticketActivo)
                    <article
                        class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 shadow-xl flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <span class="text-lg sm:text-xl font-bold text-white tracking-tight">
                                    #{{ $ticketActivo->numero_ticket }}
                                </span>
                                <span
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $ticketActivo->badgeEstadoPublico() }}">
                                    {{ $ticketActivo->estadoPublico() }}
                                </span>
                            </div>
                            <p class="text-sm text-zinc-300">
                                {{ $ticketActivo->tipo_problema }} • Creado el
                                {{ ($ticketActivo->created_at ?? $ticketActivo->fecha_creacion)?->format('d/m/Y') ?? '—' }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center justify-between sm:justify-end gap-4 shrink-0">
                            <div class="text-sm text-zinc-400">
                                Técnico:
                                <span class="font-semibold text-zinc-100">
                                    {{ $ticketActivo->tecnicoAsignado?->name ?? 'Pendiente de asignación' }}
                                </span>
                            </div>
                            <a href="{{ route('tickets.seguimiento', $ticketActivo->numero_ticket) }}"
                                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-neutral-950 hover:bg-zinc-800 border border-zinc-700 hover:border-indigo-500 text-zinc-100 text-sm font-medium transition-colors">
                                <svg class="w-4 h-4 text-zinc-400 shrink-0" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14">
                                    </path>
                                </svg>
                                <span>Ver estado</span>
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 text-sm text-zinc-400 text-center">
                        No tienes tickets activos en este momento.
                    </div>
                @endforelse
            </section>

            <!-- Sección: Historial de Tickets -->
            <section class="space-y-3" aria-label="Historial de tickets">
                @php
                    $mesPickerValor =
                        $mesSeleccionado ?? sprintf('%04d-%02d', max(now()->year, $anioMinimo), now()->month);
                @endphp

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg sm:text-xl font-bold text-white tracking-tight">
                        Historial de Tickets
                    </h2>

                    <div class="flex flex-wrap items-center gap-2">
                        <div class="relative inline-flex items-center">
                            <button type="button" id="btn-filtro-mes"
                                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-zinc-900 hover:bg-zinc-800 border border-zinc-700 text-zinc-100 shadow-md transition-colors cursor-pointer">
                                <svg class="w-4 h-4 text-indigo-400 shrink-0" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                                    </path>
                                </svg>
                                @if ($mesSeleccionado)
                                    <span>Mes de {{ $nombreMesSimple }}</span>
                                    <span
                                        class="text-indigo-300 text-xs font-medium bg-indigo-500/20 border border-indigo-400/30 px-2 py-0.5 rounded-md">
                                        {{ $anio }}
                                    </span>
                                @else
                                    <span>Ver por mes</span>
                                @endif
                                <svg class="w-4 h-4 text-zinc-400 shrink-0" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                            <input type="month" id="input-filtro-mes" name="mes"
                                value="{{ $mesPickerValor }}" min="{{ $anioMinimo }}-01"
                                max="{{ $anioMaximo }}-12" data-url-base="{{ route('tickets.mis-tickets') }}"
                                data-cedula="{{ $cedulaBuscada }}"
                                class="absolute inset-0 opacity-0 w-full h-full cursor-pointer z-10"
                                title="Seleccionar mes para filtrar">
                        </div>

                        @if ($mesSeleccionado)
                            <a href="{{ route('tickets.mis-tickets', ['cedula' => $cedulaBuscada]) }}"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-medium text-indigo-300 hover:text-white bg-indigo-500/10 hover:bg-indigo-500/20 border border-indigo-400/25 transition-colors">
                                <span>Ver todos</span>
                            </a>
                        @endif
                    </div>
                </div>

                <div
                    class="md:bg-zinc-900 md:border md:border-zinc-800 md:rounded-2xl md:shadow-xl md:overflow-hidden">
                    <!-- Vista tabla (escritorio) -->
                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="border-b border-zinc-800 text-zinc-400 text-xs uppercase tracking-wider">
                                    <th class="px-6 py-3.5 font-semibold">Código</th>
                                    <th class="px-6 py-3.5 font-semibold">Problema</th>
                                    <th class="px-6 py-3.5 font-semibold">Fecha</th>
                                    <th class="px-6 py-3.5 font-semibold">Estado</th>
                                    <th class="px-6 py-3.5 font-semibold text-right">Acción</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-800/80 text-zinc-200">
                                @forelse ($historialTickets as $ticketHistorial)
                                    <tr class="hover:bg-zinc-800/40 transition-colors">
                                        <td class="px-6 py-4 font-bold text-white whitespace-nowrap">
                                            #{{ $ticketHistorial->numero_ticket }}
                                        </td>
                                        <td class="px-6 py-4 text-zinc-300">
                                            {{ $ticketHistorial->tipo_problema }}
                                        </td>
                                        <td class="px-6 py-4 text-zinc-300 whitespace-nowrap">
                                            {{ ($ticketHistorial->fecha_creacion ?? $ticketHistorial->created_at)?->format('d/m/Y') ?? '—' }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $ticketHistorial->badgeEstadoPublico() }}">
                                                {{ $ticketHistorial->estadoPublico() }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-right whitespace-nowrap">
                                            <a href="{{ route('tickets.seguimiento', $ticketHistorial->numero_ticket) }}"
                                                class="inline-flex items-center px-3.5 py-1.5 rounded-lg bg-neutral-950 hover:bg-zinc-800 border border-zinc-700 hover:border-indigo-500 text-zinc-200 text-sm font-medium transition-colors">
                                                Detalles
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-10 text-center text-zinc-400">
                                            @if ($mesSeleccionado)
                                                No hay tickets resueltos en {{ $nombreMesSimple }}
                                                {{ $anio }}.
                                            @else
                                                Aún no tienes tickets resueltos en tu historial.
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Vista tarjetas (móvil) -->
                    <div class="md:hidden space-y-4">
                        @forelse ($historialTickets as $ticketHistorial)
                            <div>
                                <p class="text-xs font-medium text-zinc-400 mb-1.5 px-1">
                                    {{ ($ticketHistorial->fecha_creacion ?? $ticketHistorial->created_at)?->format('d/m/Y') ?? '—' }}
                                </p>
                                <article
                                    class="bg-zinc-900 border border-zinc-800 rounded-2xl p-4 shadow-xl flex items-center justify-between gap-4">
                                    <div class="space-y-1.5 min-w-0">
                                        <p class="text-base font-bold text-white tracking-tight">
                                            #{{ $ticketHistorial->numero_ticket }}
                                        </p>
                                        <p class="text-sm text-zinc-300 break-words">
                                            {{ $ticketHistorial->tipo_problema }}
                                        </p>
                                        <div class="pt-0.5">
                                            <span
                                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $ticketHistorial->badgeEstadoPublico() }}">
                                                {{ $ticketHistorial->estadoPublico() }}
                                            </span>
                                        </div>
                                    </div>
                                    <a href="{{ route('tickets.seguimiento', $ticketHistorial->numero_ticket) }}"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-neutral-950 hover:bg-zinc-800 border border-zinc-700 hover:border-indigo-500 text-zinc-100 text-sm font-semibold transition-colors shrink-0">
                                        <span>Detalles</span>
                                        <svg class="w-4 h-4 text-zinc-400 shrink-0" fill="none"
                                            stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 5l7 7-7 7"></path>
                                        </svg>
                                    </a>
                                </article>
                            </div>
                        @empty
                            <div
                                class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 text-center text-sm text-zinc-400">
                                @if ($mesSeleccionado)
                                    No hay tickets resueltos en {{ $nombreMesSimple }} {{ $anio }}.
                                @else
                                    Aún no tienes tickets resueltos en tu historial.
                                @endif
                            </div>
                        @endforelse
                    </div>

                    <div class="mt-2 md:mt-0 [&>div]:border-t-0 md:[&>div]:border-t">
                        @include('layouts.pagination', ['paginator' => $historialTickets])
                    </div>
                </div>
            </section>
        @endif

        <footer class="mt-8 text-center text-xs text-zinc-500">
            <p>© {{ date('Y') }} - InfraDesk (SGDI) | Departamento de Informática y TICs</p>
        </footer>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const btnFiltroMes = document.getElementById('btn-filtro-mes');
            const inputFiltroMes = document.getElementById('input-filtro-mes');

            if (!inputFiltroMes) {
                return;
            }

            const abrirSelector = () => {
                if (inputFiltroMes.showPicker) {
                    try {
                        inputFiltroMes.showPicker();
                    } catch (_) {}
                }
            };

            btnFiltroMes?.addEventListener('click', abrirSelector);
            inputFiltroMes.addEventListener('click', abrirSelector);
            inputFiltroMes.addEventListener('change', () => {
                const valor = inputFiltroMes.value;
                if (!valor) {
                    return;
                }
                if ((inputFiltroMes.min && valor < inputFiltroMes.min) || (inputFiltroMes.max && valor >
                        inputFiltroMes.max)) {
                    return;
                }
                const params = new URLSearchParams({
                    cedula: inputFiltroMes.dataset.cedula || '',
                    mes: valor,
                });
                window.location.href = `${inputFiltroMes.dataset.urlBase}?${params.toString()}`;
            });
        });
    </script>
</body>

</html>

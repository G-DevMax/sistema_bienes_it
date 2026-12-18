<!DOCTYPE html>
<html lang="es" class="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estado del Ticket #{{ $ticket->numero_ticket }} | InfraDesk</title>
    <meta name="description" content="Seguimiento del estado de ticket de soporte técnico">
    <link rel="icon" type="image/png" href="{{ asset('img/logo_app.png') }}">

    @vite(['resources/css/app.css'])
</head>

@php
    $estadoPublico = $ticket->datosEstadoPublico();
    $pasoActual = $estadoPublico['paso'];
    $fechaCreacion = $ticket->created_at ?? $ticket->fecha_creacion;
    $mostrarBannerExito = $mostrarBannerExito ?? false;
    $pasos = [
        1 => 'Recibido',
        2 => 'Asignado',
        3 => 'Resuelto',
    ];
@endphp

<body
    class="bg-neutral-950 text-zinc-100 min-h-screen flex flex-col justify-center px-4 py-6 sm:py-10 font-sans antialiased">
    <main class="w-full max-w-2xl mx-auto">
        <!-- Cabecera -->
        <header class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl sm:text-3xl font-bold text-white tracking-tight">
                Estado del Ticket
            </h1>
            <a href="{{ route('tickets.mis-tickets') }}"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-zinc-900 hover:bg-zinc-800 border border-zinc-800 hover:border-zinc-700 text-zinc-200 hover:text-white text-xs sm:text-sm font-semibold transition-colors shrink-0">
                <svg class="w-4 h-4 text-zinc-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                    aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z">
                    </path>
                </svg>
                <span>Ver mis tickets</span>
            </a>
        </header>

        @if ($mostrarBannerExito)
            <div role="status"
                class="mb-5 rounded-xl border border-emerald-800/80 bg-emerald-950/70 px-4 py-3 text-sm text-emerald-300 flex items-center gap-2.5">
                <svg class="w-5 h-5 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                    aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>Ticket creado exitosamente. En breve un técnico atenderá tu solicitud.</span>
            </div>
        @endif

        <!-- Tarjeta principal -->
        <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 sm:p-7 shadow-xl space-y-6">
            <!-- Código + Estado + Copiar -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-xl sm:text-2xl font-bold text-white tracking-tight">
                        #{{ $ticket->numero_ticket }}
                    </h2>
                    <span id="badge-estado-ticket"
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $estadoPublico['badge_clase'] }}">
                        {{ $estadoPublico['estado_publico'] }}
                    </span>
                </div>

                <button type="button" id="btn-copiar-ticket" data-ticket-numero="{{ $ticket->numero_ticket }}"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-neutral-950 hover:bg-zinc-800 border border-zinc-700 hover:border-indigo-500 text-zinc-200 text-xs sm:text-sm font-medium transition-colors cursor-pointer">
                    <svg class="w-4 h-4 text-zinc-400 shrink-0" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z">
                        </path>
                    </svg>
                    <span id="texto-copiar-ticket">Copiar código</span>
                </button>
            </div>

            <!-- Línea de progreso de 3 estados -->
            <div class="py-2" aria-label="Progreso del ticket">
                <ol class="flex items-start justify-between">
                    @foreach ($pasos as $numero => $etiqueta)
                        @php
                            $alcanzado = $pasoActual >= $numero;
                            $esResuelto = $pasoActual === 3 && $numero === 3;
                        @endphp
                        <li class="flex flex-col items-center text-center shrink-0 w-20 sm:w-24"
                            data-step="{{ $numero }}">
                            <div data-step-circle
                                class="w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold border transition-colors {{ $esResuelto ? 'bg-emerald-600 border-emerald-500 text-white' : ($alcanzado ? 'bg-indigo-600 border-indigo-500 text-white' : 'bg-zinc-800/80 border-zinc-700 text-zinc-400') }}">
                                <svg data-step-check class="w-5 h-5 {{ $alcanzado ? '' : 'hidden' }}" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M5 13l4 4L19 7"></path>
                                </svg>
                                <span data-step-number class="{{ $alcanzado ? 'hidden' : '' }}">{{ $numero }}</span>
                            </div>
                            <span data-step-label
                                class="mt-2 text-xs sm:text-sm font-semibold transition-colors {{ $esResuelto ? 'text-emerald-400' : ($alcanzado ? 'text-indigo-400' : 'text-zinc-500') }}">
                                {{ $etiqueta }}
                            </span>
                        </li>

                        @if ($numero < 3)
                            <li aria-hidden="true" class="flex-1 flex items-center pt-5 px-1 sm:px-2">
                                <div data-connector="{{ $numero }}"
                                    class="h-0.5 w-full rounded-full transition-colors {{ $pasoActual > $numero ? 'bg-indigo-500' : 'bg-zinc-800' }}">
                                </div>
                            </li>
                        @endif
                    @endforeach
                </ol>
            </div>

            <!-- Detalles del ticket -->
            <div class="border-t border-zinc-800 pt-6 grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-5 text-sm">
                <div>
                    <span class="block text-xs font-medium text-zinc-400 mb-1">Tipo de problema</span>
                    <p class="font-semibold text-zinc-100">{{ $ticket->tipo_problema }}</p>
                </div>

                <div>
                    <span class="block text-xs font-medium text-zinc-400 mb-1">Técnico asignado</span>
                    <p id="texto-tecnico-asignado" class="font-semibold text-zinc-100">{{ $estadoPublico['tecnico'] }}
                    </p>
                </div>

                <div>
                    <span class="block text-xs font-medium text-zinc-400 mb-1">Fecha de creación</span>
                    <p class="font-semibold text-zinc-100">
                        {{ $fechaCreacion?->format('d/m/Y - H:i') ?? '—' }}
                    </p>
                </div>

                <div>
                    <span class="block text-xs font-medium text-zinc-400 mb-1">Funcionario</span>
                    <p class="font-semibold text-zinc-100">{{ $ticket->funcionario?->nombre ?? '—' }}</p>
                </div>

                <div>
                    <span class="block text-xs font-medium text-zinc-400 mb-1">Fecha de cierre</span>
                    <p id="texto-fecha-cierre" class="font-semibold text-zinc-100">
                        {{ $estadoPublico['fecha_cierre'] }}
                    </p>
                </div>

                <div class="sm:col-span-2">
                    <span class="block text-xs font-medium text-zinc-400 mb-1">Descripción</span>
                    <p class="text-zinc-200 leading-relaxed whitespace-pre-line break-words">
                        {{ $ticket->descripcion_problema }}
                    </p>
                </div>
            </div>

            <!-- Acciones -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                <button type="button" id="btn-actualizar-estado"
                    data-url-estado="{{ route('tickets.estado-publico', $ticket->numero_ticket) }}"
                    data-cerrado="{{ $estadoPublico['cerrado'] ? '1' : '0' }}"
                    class="w-full py-3 px-5 rounded-xl bg-neutral-950 hover:bg-zinc-800 border border-zinc-700 hover:border-indigo-500 text-zinc-200 font-semibold text-sm sm:text-base transition-colors flex items-center justify-center gap-2 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                    <svg id="icono-actualizar-estado" class="w-4 h-4 text-zinc-400 shrink-0" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15">
                        </path>
                    </svg>
                    <span id="texto-actualizar-estado">Actualizar estado</span>
                </button>

                <a href="{{ route('tickets.create') }}"
                    class="w-full py-3 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-500 active:bg-violet-700 text-white font-bold text-sm sm:text-base transition-colors flex items-center justify-center">
                    Crear otro ticket
                </a>
            </div>
        </section>

        <footer class="mt-6 text-center text-xs text-zinc-500">
            <p>© {{ date('Y') }} - InfraDesk (SGDI) | Departamento de Informática y TICs</p>
        </footer>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const btnCopiar = document.getElementById('btn-copiar-ticket');
            btnCopiar?.addEventListener('click', async function() {
                const numero = this.dataset.ticketNumero;
                const texto = document.getElementById('texto-copiar-ticket');

                if (navigator.clipboard?.writeText) {
                    await navigator.clipboard.writeText(numero).catch(() => {});
                } else {
                    const aux = document.createElement('textarea');
                    aux.value = numero;
                    aux.style.position = 'fixed';
                    aux.style.opacity = '0';
                    document.body.appendChild(aux);
                    aux.select();
                    document.execCommand('copy');
                    aux.remove();
                }

                if (texto) {
                    texto.textContent = 'Código copiado';
                }
                this.classList.remove('border-zinc-700', 'text-zinc-200');
                this.classList.add('border-emerald-500', 'text-emerald-400');
            });

            const btnActualizar = document.getElementById('btn-actualizar-estado');
            const urlEstado = btnActualizar?.dataset.urlEstado;
            if (!btnActualizar || !urlEstado) {
                return;
            }

            const badge = document.getElementById('badge-estado-ticket');
            const textoTecnico = document.getElementById('texto-tecnico-asignado');
            const textoFechaCierre = document.getElementById('texto-fecha-cierre');
            const iconoActualizar = document.getElementById('icono-actualizar-estado');
            const textoActualizar = document.getElementById('texto-actualizar-estado');
            const pasosEls = document.querySelectorAll('[data-step]');
            const conectoresEls = document.querySelectorAll('[data-connector]');

            let pollTimer = null;
            let enCurso = false;
            let cerrado = btnActualizar.dataset.cerrado === '1';

            const aplicarEstado = (data) => {
                const paso = Number(data.paso ?? 1);

                if (badge && data.estado_publico && data.badge_clase) {
                    badge.textContent = data.estado_publico;
                    badge.className = `inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border ${data.badge_clase}`;
                }

                if (textoTecnico && typeof data.tecnico === 'string') {
                    textoTecnico.textContent = data.tecnico;
                }

                if (textoFechaCierre && typeof data.fecha_cierre === 'string') {
                    textoFechaCierre.textContent = data.fecha_cierre;
                }

                pasosEls.forEach((stepEl) => {
                    const num = Number(stepEl.dataset.step);
                    const alcanzado = paso >= num;
                    const esResuelto = paso === 3 && num === 3;
                    const circle = stepEl.querySelector('[data-step-circle]');
                    const check = stepEl.querySelector('[data-step-check]');
                    const numberEl = stepEl.querySelector('[data-step-number]');
                    const label = stepEl.querySelector('[data-step-label]');

                    if (circle) {
                        circle.className = 'w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold border transition-colors ' + (
                            esResuelto
                                ? 'bg-emerald-600 border-emerald-500 text-white'
                                : (alcanzado
                                    ? 'bg-indigo-600 border-indigo-500 text-white'
                                    : 'bg-zinc-800/80 border-zinc-700 text-zinc-400')
                        );
                    }
                    check?.classList.toggle('hidden', !alcanzado);
                    numberEl?.classList.toggle('hidden', alcanzado);
                    if (label) {
                        label.className = 'mt-2 text-xs sm:text-sm font-semibold transition-colors ' + (
                            esResuelto
                                ? 'text-emerald-400'
                                : (alcanzado ? 'text-indigo-400' : 'text-zinc-500')
                        );
                    }
                });

                conectoresEls.forEach((connEl) => {
                    const idx = Number(connEl.dataset.connector);
                    const activo = paso > idx;
                    connEl.classList.toggle('bg-indigo-500', activo);
                    connEl.classList.toggle('bg-zinc-800', !activo);
                });

                if (data.cerrado) {
                    cerrado = true;
                    btnActualizar.dataset.cerrado = '1';
                    if (pollTimer !== null) {
                        clearInterval(pollTimer);
                        pollTimer = null;
                    }
                }
            };

            const consultarEstado = async (esManual = false) => {
                if (enCurso) {
                    return;
                }
                enCurso = true;

                if (esManual) {
                    btnActualizar.disabled = true;
                    iconoActualizar?.classList.add('animate-spin');
                    if (textoActualizar) {
                        textoActualizar.textContent = 'Actualizando...';
                    }
                }

                try {
                    const res = await fetch(urlEstado, {
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        cache: 'no-store',
                    });

                    if (res.ok) {
                        const data = await res.json();
                        aplicarEstado(data);
                        if (esManual && textoActualizar) {
                            textoActualizar.textContent = 'Estado actualizado';
                            setTimeout(() => {
                                textoActualizar.textContent = 'Actualizar estado';
                            }, 1800);
                        }
                    } else if (esManual && textoActualizar) {
                        textoActualizar.textContent = 'Actualizar estado';
                    }
                } catch (_) {
                    if (esManual && textoActualizar) {
                        textoActualizar.textContent = 'Actualizar estado';
                    }
                } finally {
                    enCurso = false;
                    if (esManual) {
                        btnActualizar.disabled = false;
                        iconoActualizar?.classList.remove('animate-spin');
                    }
                }
            };

            btnActualizar.addEventListener('click', () => consultarEstado(true));

            // Polling ligero de 60s solo mientras el ticket siga abierto y la pestaña esté visible
            if (!cerrado) {
                pollTimer = setInterval(() => {
                    if (!document.hidden && !cerrado) {
                        consultarEstado(false);
                    }
                }, 60000);
            }
        });
    </script>
</body>

</html>

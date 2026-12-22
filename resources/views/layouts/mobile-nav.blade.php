@php
    $esModuloInformes = $esModuloInformes ?? false;
    $esModuloTickets = $esModuloTickets ?? false;
    $esModuloBienes = ! $esModuloInformes && ! $esModuloTickets;

    $rutaInicioModulo = match (true) {
        $esModuloInformes => route('informes.index'),
        $esModuloTickets => route('tickets.dashboard'),
        default => route('menu_bientes'),
    };

    $nombreCortoModulo = match (true) {
        $esModuloInformes => 'Informes IT',
        $esModuloTickets => 'Tickets IT',
        default => 'Bienes IT (FC11)',
    };

    $claseItemFuncion = 'flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-medium border transition-colors';
    $claseItemActiva = 'bg-white/10 border-white/15 text-white';
    $claseItemInactiva = 'border-transparent text-slate-300 hover:text-white hover:bg-white/5';
@endphp

<!-- Fondo oscurecido para bottom sheets (móvil) -->
<div id="mobile-sheet-backdrop" class="fixed inset-0 z-40 bg-slate-950/75 backdrop-blur-sm hidden md:hidden"
    aria-hidden="true"></div>

<!-- Bottom Sheet: Cambiar de Módulo -->
<section id="sheet-modulos" role="dialog" aria-modal="true" aria-label="Cambiar de Módulo"
    class="fixed inset-x-0 bottom-16 z-50 hidden md:hidden rounded-t-3xl bg-slate-900/95 backdrop-blur-xl border-t border-white/15 shadow-2xl px-4 pt-3 pb-5 max-h-[75vh] overflow-y-auto">
    <div class="w-10 h-1 rounded-full bg-white/20 mx-auto mb-3" aria-hidden="true"></div>
    <div class="flex items-center justify-between gap-3 mb-4 px-1">
        <h2 class="text-lg font-bold text-white tracking-tight">Cambiar de Módulo</h2>
        <button type="button" data-close-sheet aria-label="Cerrar panel de módulos"
            class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-white/10 hover:bg-white/15 text-slate-300 hover:text-white transition-colors cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>
    </div>

    <div class="space-y-2.5">
        @can('tickets.ver')
            <a href="{{ route('tickets.dashboard') }}"
                class="relative flex items-center justify-between gap-3 px-4 py-3.5 rounded-2xl border transition-colors overflow-hidden {{ $esModuloTickets ? 'bg-blue-500/15 border-blue-400/35 text-white' : 'bg-white/5 border-white/10 text-slate-200 hover:bg-white/10' }}">
                @if ($esModuloTickets)
                    <span class="absolute left-0 top-0 bottom-0 w-1 bg-blue-400" aria-hidden="true"></span>
                @endif
                <div class="flex items-center gap-3.5 min-w-0">
                    <svg class="w-5 h-5 shrink-0 {{ $esModuloTickets ? 'text-blue-400' : 'text-slate-400' }}"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z">
                        </path>
                    </svg>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold truncate">Tickets IT</p>
                        @if ($esModuloTickets)
                            <p class="text-xs text-slate-400">Módulo actual</p>
                        @endif
                    </div>
                </div>
                @if ($esModuloTickets)
                    <svg class="w-5 h-5 text-blue-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                    </svg>
                @else
                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                @endif
            </a>
        @endcan

        @can('bienes.ver')
            <a href="{{ route('menu_bientes') }}"
                class="relative flex items-center justify-between gap-3 px-4 py-3.5 rounded-2xl border transition-colors overflow-hidden {{ $esModuloBienes ? 'bg-blue-500/15 border-blue-400/35 text-white' : 'bg-white/5 border-white/10 text-slate-200 hover:bg-white/10' }}">
                @if ($esModuloBienes)
                    <span class="absolute left-0 top-0 bottom-0 w-1 bg-indigo-400" aria-hidden="true"></span>
                @endif
                <div class="flex items-center gap-3.5 min-w-0">
                    <svg class="w-5 h-5 shrink-0 {{ $esModuloBienes ? 'text-indigo-300' : 'text-slate-400' }}"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4">
                        </path>
                    </svg>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold truncate">Bienes IT (FC11)</p>
                        @if ($esModuloBienes)
                            <p class="text-xs text-slate-400">Módulo actual</p>
                        @endif
                    </div>
                </div>
                @if ($esModuloBienes)
                    <svg class="w-5 h-5 text-indigo-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                    </svg>
                @else
                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                @endif
            </a>
        @endcan

        @can('informes.ver')
            <a href="{{ route('informes.index') }}"
                class="relative flex items-center justify-between gap-3 px-4 py-3.5 rounded-2xl border transition-colors overflow-hidden {{ $esModuloInformes ? 'bg-blue-500/15 border-blue-400/35 text-white' : 'bg-white/5 border-white/10 text-slate-200 hover:bg-white/10' }}">
                @if ($esModuloInformes)
                    <span class="absolute left-0 top-0 bottom-0 w-1 bg-indigo-400" aria-hidden="true"></span>
                @endif
                <div class="flex items-center gap-3.5 min-w-0">
                    <svg class="w-5 h-5 shrink-0 {{ $esModuloInformes ? 'text-indigo-300' : 'text-slate-400' }}"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01">
                        </path>
                    </svg>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold truncate">Informes IT</p>
                        @if ($esModuloInformes)
                            <p class="text-xs text-slate-400">Módulo actual</p>
                        @endif
                    </div>
                </div>
                @if ($esModuloInformes)
                    <svg class="w-5 h-5 text-indigo-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                    </svg>
                @else
                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                @endif
            </a>
        @endcan
    </div>
</section>

<!-- Bottom Sheet: Funciones del módulo activo -->
<section id="sheet-funciones" role="dialog" aria-modal="true" aria-label="Funciones — {{ $nombreCortoModulo }}"
    class="fixed inset-x-0 bottom-16 z-50 hidden md:hidden rounded-t-3xl bg-slate-900/95 backdrop-blur-xl border-t border-white/15 shadow-2xl px-4 pt-3 pb-5 max-h-[75vh] overflow-y-auto">
    <div class="w-10 h-1 rounded-full bg-white/20 mx-auto mb-3" aria-hidden="true"></div>
    <div class="flex items-center justify-between gap-3 mb-3 px-1">
        <h2 class="text-lg font-bold text-white tracking-tight truncate">
            Funciones — {{ $nombreCortoModulo }}
        </h2>
        <button type="button" data-close-sheet aria-label="Cerrar panel de funciones"
            class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-white/10 hover:bg-white/15 text-slate-300 hover:text-white transition-colors cursor-pointer shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>
    </div>

    <div class="space-y-1">
        @if ($esModuloInformes)
            @can('informes.ver')
                @php $activo = request()->routeIs('informes.*'); @endphp
                <a href="{{ route('informes.index') }}"
                    class="{{ $claseItemFuncion }} {{ $activo ? $claseItemActiva : $claseItemInactiva }}">
                    <svg class="w-5 h-5 shrink-0 {{ $activo ? 'text-blue-400' : 'text-slate-400' }}" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                        </path>
                    </svg>
                    <span>Informes</span>
                </a>
            @endcan
            @can('detalles.ver')
                @php $activoProb = request()->routeIs('detalles-problemas.*'); @endphp
                <a href="{{ route('detalles-problemas.index') }}"
                    class="{{ $claseItemFuncion }} {{ $activoProb ? 'bg-blue-500/20 border-blue-400/35 text-white' : 'border-transparent text-blue-300 hover:bg-blue-500/15' }}">
                    <svg class="w-5 h-5 shrink-0 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z">
                        </path>
                    </svg>
                    <span>Registrar Problema Común</span>
                </a>
                @php $activoSol = request()->routeIs('detalles-soluciones.*'); @endphp
                <a href="{{ route('detalles-soluciones.index') }}"
                    class="{{ $claseItemFuncion }} {{ $activoSol ? 'bg-emerald-500/20 border-emerald-400/35 text-white' : 'border-transparent text-emerald-300 hover:bg-emerald-500/15' }}">
                    <svg class="w-5 h-5 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z">
                        </path>
                    </svg>
                    <span>Registrar Solución Común</span>
                </a>
            @endcan
        @elseif ($esModuloTickets)
            @can('tickets.ver')
                @php $activo = request()->routeIs('tickets.dashboard'); @endphp
                <a href="{{ route('tickets.dashboard') }}"
                    class="{{ $claseItemFuncion }} {{ $activo ? $claseItemActiva : $claseItemInactiva }}">
                    <svg class="w-5 h-5 shrink-0 {{ $activo ? 'text-blue-400' : 'text-slate-400' }}" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6">
                        </path>
                    </svg>
                    <span>Inicio</span>
                </a>
                @php $activo = request()->routeIs('tickets.index', 'tickets.show'); @endphp
                <a href="{{ route('tickets.index') }}"
                    class="{{ $claseItemFuncion }} {{ $activo ? $claseItemActiva : $claseItemInactiva }}">
                    <svg class="w-5 h-5 shrink-0 {{ $activo ? 'text-blue-400' : 'text-slate-400' }}" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 10h16M4 14h16M4 18h16">
                        </path>
                    </svg>
                    <span>Listado de Tickets</span>
                </a>
                @php $activo = request()->routeIs('tickets.estadisticas*'); @endphp
                <a href="{{ route('tickets.estadisticas') }}"
                    class="{{ $claseItemFuncion }} {{ $activo ? $claseItemActiva : $claseItemInactiva }}">
                    <svg class="w-5 h-5 shrink-0 {{ $activo ? 'text-blue-400' : 'text-slate-400' }}" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z">
                        </path>
                    </svg>
                    <span>Estadísticas</span>
                </a>
            @endcan
            @can('tickets.crear')
                @php $activo = request()->routeIs('tickets.create-manual'); @endphp
                <a href="{{ route('tickets.create-manual') }}"
                    class="{{ $claseItemFuncion }} {{ $activo ? $claseItemActiva : $claseItemInactiva }}">
                    <svg class="w-5 h-5 shrink-0 {{ $activo ? 'text-blue-400' : 'text-slate-400' }}" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z">
                        </path>
                    </svg>
                    <span>Crear Ticket</span>
                </a>
            @endcan
            @can('tickets.gestionar')
                @php $activo = request()->routeIs('tickets.avisos.*'); @endphp
                <a href="{{ route('tickets.avisos.index') }}"
                    class="{{ $claseItemFuncion }} {{ $activo ? $claseItemActiva : $claseItemInactiva }}">
                    <svg class="w-5 h-5 shrink-0 {{ $activo ? 'text-blue-400' : 'text-slate-400' }}" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z">
                        </path>
                    </svg>
                    <span>Avisos</span>
                </a>
                <button type="button" data-abrir-recordatorios
                    class="{{ $claseItemFuncion }} {{ $claseItemInactiva }} w-full text-left cursor-pointer">
                    <svg class="w-5 h-5 shrink-0 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9">
                        </path>
                    </svg>
                    <span>Recordatorios</span>
                    @if (($recordatoriosBadge ?? null) !== null)
                        <span data-recordatorios-badge
                            class="ml-auto inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 rounded-full bg-amber-500 text-slate-950 text-xs font-bold leading-none">
                            {{ $recordatoriosBadge }}
                        </span>
                    @endif
                </button>
            @endcan
        @else
            @can('bienes.ver')
                @php $activo = request()->routeIs('menu_bientes'); @endphp
                <a href="{{ route('menu_bientes') }}"
                    class="{{ $claseItemFuncion }} {{ $activo ? $claseItemActiva : $claseItemInactiva }}">
                    <svg class="w-5 h-5 shrink-0 {{ $activo ? 'text-blue-400' : 'text-slate-400' }}" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6">
                        </path>
                    </svg>
                    <span>Inicio</span>
                </a>
                @php $activo = request()->routeIs('items.*', 'categorias.*'); @endphp
                <a href="{{ route('items.index') }}"
                    class="{{ $claseItemFuncion }} {{ $activo ? $claseItemActiva : $claseItemInactiva }}">
                    <svg class="w-5 h-5 shrink-0 {{ $activo ? 'text-blue-400' : 'text-slate-400' }}" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4">
                        </path>
                    </svg>
                    <span>Items</span>
                </a>
                @php $activo = request()->routeIs('movimientos.*'); @endphp
                <a href="{{ route('movimientos.index') }}"
                    class="{{ $claseItemFuncion }} {{ $activo ? $claseItemActiva : $claseItemInactiva }}">
                    <svg class="w-5 h-5 shrink-0 {{ $activo ? 'text-blue-400' : 'text-slate-400' }}" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4">
                        </path>
                    </svg>
                    <span>Movimientos</span>
                </a>
            @endcan
            @can('funcionarios.ver')
                @php $activo = request()->routeIs('funcionarios.*', 'dependencias.*'); @endphp
                <a href="{{ route('funcionarios.index') }}"
                    class="{{ $claseItemFuncion }} {{ $activo ? $claseItemActiva : $claseItemInactiva }}">
                    <svg class="w-5 h-5 shrink-0 {{ $activo ? 'text-blue-400' : 'text-slate-400' }}" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z">
                        </path>
                    </svg>
                    <span>Funcionarios</span>
                </a>
            @endcan
            @can('usuarios.gestionar')
                @php $activo = request()->routeIs('usuarios.*'); @endphp
                <a href="{{ route('usuarios.index') }}"
                    class="{{ $claseItemFuncion }} {{ $activo ? $claseItemActiva : $claseItemInactiva }}">
                    <svg class="w-5 h-5 shrink-0 {{ $activo ? 'text-blue-400' : 'text-slate-400' }}" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z">
                        </path>
                    </svg>
                    <span>Usuarios</span>
                </a>
            @endcan
        @endif
    </div>
</section>

<!-- Barra inferior fija de navegación (solo móvil) -->
<nav id="mobile-bottom-nav" aria-label="Navegación móvil"
    class="md:hidden fixed bottom-0 inset-x-0 z-50 backdrop-blur-xl bg-slate-900/95 border-t border-white/10 shadow-2xl pb-[env(safe-area-inset-bottom)]">
    <div class="grid grid-cols-3 items-end h-16 px-2">
        <!-- Botón 1: Módulos -->
        <button type="button" data-open-sheet="modulos" aria-controls="sheet-modulos" aria-expanded="false"
            class="flex flex-col items-center justify-center gap-1 py-2 text-slate-400 hover:text-white transition-colors cursor-pointer">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z">
                </path>
            </svg>
            <span class="text-[11px] font-medium leading-none">Módulos</span>
        </button>

        <!-- Botón 2: Inicio del módulo (elevado al centro) -->
        <a href="{{ $rutaInicioModulo }}" data-mobile-home
            class="flex flex-col items-center justify-center gap-1 pb-2 text-blue-400 transition-colors">
            <span data-mobile-home-circle
                class="-mt-5 w-12 h-12 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 border-4 border-slate-950 shadow-lg flex items-center justify-center text-white transition-transform active:scale-95">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6">
                    </path>
                </svg>
            </span>
            <span class="text-[11px] font-semibold leading-none">Inicio</span>
        </a>

        <!-- Botón 3: Funciones del módulo -->
        <button type="button" data-open-sheet="funciones" aria-controls="sheet-funciones" aria-expanded="false"
            class="flex flex-col items-center justify-center gap-1 py-2 text-slate-400 hover:text-white transition-colors cursor-pointer">
            <span class="relative inline-flex">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M4 6h16M4 12h16M4 18h16">
                    </path>
                </svg>
                @if ($esModuloTickets && ($recordatoriosBadge ?? null) !== null)
                    <span data-mobile-funciones-badge
                        class="absolute -top-1.5 -right-2.5 inline-flex items-center justify-center min-w-[1.1rem] h-[1.1rem] px-1 rounded-full bg-amber-500 text-slate-950 text-[10px] font-bold leading-none">
                        {{ $recordatoriosBadge }}
                    </span>
                @endif
            </span>
            <span class="text-[11px] font-medium leading-none">Funciones</span>
        </button>
    </div>
</nav>

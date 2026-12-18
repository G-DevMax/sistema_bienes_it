@php
    $esModuloInformes = $esModuloInformes ?? false;
    $esModuloTickets = $esModuloTickets ?? false;
    $esModuloBienes = ! $esModuloInformes && ! $esModuloTickets;
    $usuario = auth()->user();

    $claseTooltip = 'sidebar-tooltip rounded-lg bg-slate-900 border border-white/15 px-3 py-1.5 text-xs font-medium text-white shadow-2xl';
    $claseModuloBase = 'sidebar-item group relative flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium border transition-all';
    $claseModuloActivo = 'bg-blue-500/15 border-blue-400/25 text-white shadow-sm';
    $claseModuloInactivo = 'border-transparent text-slate-300/80 hover:text-white hover:bg-white/5';

    $claseFuncionBase = 'sidebar-item group relative flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium border transition-all';
    $claseFuncionActiva = 'bg-white/10 border-white/15 text-white shadow-sm';
    $claseFuncionInactiva = 'border-transparent text-slate-300/75 hover:text-white hover:bg-white/5';
@endphp

<!-- Contenido desplazable: Módulos + Funciones -->
<div class="sidebar-scroll flex-1 overflow-y-auto px-3 py-4 space-y-4">
    <!-- Parte 1: Acceso rápido a módulos -->
    <div aria-label="Módulos del sistema">
        <p class="sidebar-section-title px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400/80">
            Módulos
        </p>
        <div class="space-y-1">
            @can('tickets.ver')
                <a href="{{ route('tickets.dashboard') }}"
                    class="{{ $claseModuloBase }} {{ $esModuloTickets ? $claseModuloActivo : $claseModuloInactivo }}"
                    @if ($esModuloTickets) aria-current="true" @endif
                    aria-label="Tickets IT">
                    @if ($esModuloTickets)
                        <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-blue-400" aria-hidden="true"></span>
                    @endif
                    <svg class="w-5 h-5 shrink-0 {{ $esModuloTickets ? 'text-blue-400' : 'text-slate-400 group-hover:text-blue-300' }}"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z">
                        </path>
                    </svg>
                    <span class="sidebar-label truncate">Tickets IT</span>
                    <span class="{{ $claseTooltip }}" role="tooltip">Tickets IT</span>
                </a>
            @endcan

            @can('bienes.ver')
                <a href="{{ route('menu_bientes') }}"
                    class="{{ $claseModuloBase }} {{ $esModuloBienes ? $claseModuloActivo : $claseModuloInactivo }}"
                    @if ($esModuloBienes) aria-current="true" @endif
                    aria-label="Bienes IT (FC11)">
                    @if ($esModuloBienes)
                        <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-indigo-400" aria-hidden="true"></span>
                    @endif
                    <svg class="w-5 h-5 shrink-0 {{ $esModuloBienes ? 'text-indigo-300' : 'text-slate-400 group-hover:text-indigo-300' }}"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4">
                        </path>
                    </svg>
                    <span class="sidebar-label truncate">Bienes IT (FC11)</span>
                    <span class="{{ $claseTooltip }}" role="tooltip">Bienes IT (FC11)</span>
                </a>
            @endcan

            @can('informes.ver')
                <a href="{{ route('informes.index') }}"
                    class="{{ $claseModuloBase }} {{ $esModuloInformes ? $claseModuloActivo : $claseModuloInactivo }}"
                    @if ($esModuloInformes) aria-current="true" @endif
                    aria-label="Informes IT">
                    @if ($esModuloInformes)
                        <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-indigo-400" aria-hidden="true"></span>
                    @endif
                    <svg class="w-5 h-5 shrink-0 {{ $esModuloInformes ? 'text-indigo-300' : 'text-slate-400 group-hover:text-indigo-300' }}"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01">
                        </path>
                    </svg>
                    <span class="sidebar-label truncate">Informes IT</span>
                    <span class="{{ $claseTooltip }}" role="tooltip">Informes IT</span>
                </a>
            @endcan
        </div>
    </div>

    <div class="border-t border-white/10" aria-hidden="true"></div>

    <!-- Parte 2: Funciones del módulo activo -->
    <div aria-label="Funciones del módulo">
        <p class="sidebar-section-title px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400/80">
            Funciones
        </p>
        <div class="space-y-1">
            @if ($esModuloInformes)
                @can('informes.ver')
                    @php $activo = request()->routeIs('informes.*'); @endphp
                    <a href="{{ route('informes.index') }}"
                        class="{{ $claseFuncionBase }} {{ $activo ? $claseFuncionActiva : $claseFuncionInactiva }}"
                        @if ($activo) aria-current="page" @endif aria-label="Informes">
                        <svg class="w-5 h-5 shrink-0 {{ $activo ? 'text-blue-400' : 'text-slate-400 group-hover:text-white' }}"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                            </path>
                        </svg>
                        <span class="sidebar-label truncate">Informes</span>
                        <span class="{{ $claseTooltip }}" role="tooltip">Informes</span>
                    </a>
                @endcan
                @can('detalles.ver')
                    @php $activoProb = request()->routeIs('detalles-problemas.*'); @endphp
                    <a href="{{ route('detalles-problemas.index') }}"
                        class="{{ $claseFuncionBase }} {{ $activoProb ? 'bg-blue-500/20 border-blue-400/35 text-white' : 'border-transparent text-blue-300/85 hover:text-white hover:bg-blue-500/15' }}"
                        @if ($activoProb) aria-current="page" @endif aria-label="Registrar Problema Común">
                        <svg class="w-5 h-5 shrink-0 {{ $activoProb ? 'text-blue-300' : 'text-blue-400/80 group-hover:text-blue-300' }}"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z">
                            </path>
                        </svg>
                        <span class="sidebar-label truncate">Registrar Problema Común</span>
                        <span class="{{ $claseTooltip }}" role="tooltip">Registrar Problema Común</span>
                    </a>

                    @php $activoSol = request()->routeIs('detalles-soluciones.*'); @endphp
                    <a href="{{ route('detalles-soluciones.index') }}"
                        class="{{ $claseFuncionBase }} {{ $activoSol ? 'bg-emerald-500/20 border-emerald-400/35 text-white' : 'border-transparent text-emerald-300/85 hover:text-white hover:bg-emerald-500/15' }}"
                        @if ($activoSol) aria-current="page" @endif aria-label="Registrar Solución Común">
                        <svg class="w-5 h-5 shrink-0 {{ $activoSol ? 'text-emerald-300' : 'text-emerald-400/80 group-hover:text-emerald-300' }}"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z">
                            </path>
                        </svg>
                        <span class="sidebar-label truncate">Registrar Solución Común</span>
                        <span class="{{ $claseTooltip }}" role="tooltip">Registrar Solución Común</span>
                    </a>
                @endcan
            @elseif ($esModuloTickets)
                @can('tickets.ver')
                    @php $activo = request()->routeIs('tickets.dashboard'); @endphp
                    <a href="{{ route('tickets.dashboard') }}"
                        class="{{ $claseFuncionBase }} {{ $activo ? $claseFuncionActiva : $claseFuncionInactiva }}"
                        @if ($activo) aria-current="page" @endif aria-label="Inicio">
                        <svg class="w-5 h-5 shrink-0 {{ $activo ? 'text-blue-400' : 'text-slate-400 group-hover:text-white' }}"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6">
                            </path>
                        </svg>
                        <span class="sidebar-label truncate">Inicio</span>
                        <span class="{{ $claseTooltip }}" role="tooltip">Inicio</span>
                    </a>

                    @php $activo = request()->routeIs('tickets.index', 'tickets.show'); @endphp
                    <a href="{{ route('tickets.index') }}"
                        class="{{ $claseFuncionBase }} {{ $activo ? $claseFuncionActiva : $claseFuncionInactiva }}"
                        @if ($activo) aria-current="page" @endif aria-label="Listado de Tickets">
                        <svg class="w-5 h-5 shrink-0 {{ $activo ? 'text-blue-400' : 'text-slate-400 group-hover:text-white' }}"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 6h16M4 10h16M4 14h16M4 18h16">
                            </path>
                        </svg>
                        <span class="sidebar-label truncate">Listado de Tickets</span>
                        <span class="{{ $claseTooltip }}" role="tooltip">Listado de Tickets</span>
                    </a>

                    @php $activo = request()->routeIs('tickets.estadisticas*'); @endphp
                    <a href="{{ route('tickets.estadisticas') }}"
                        class="{{ $claseFuncionBase }} {{ $activo ? $claseFuncionActiva : $claseFuncionInactiva }}"
                        @if ($activo) aria-current="page" @endif aria-label="Estadísticas">
                        <svg class="w-5 h-5 shrink-0 {{ $activo ? 'text-blue-400' : 'text-slate-400 group-hover:text-white' }}"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z">
                            </path>
                        </svg>
                        <span class="sidebar-label truncate">Estadísticas</span>
                        <span class="{{ $claseTooltip }}" role="tooltip">Estadísticas</span>
                    </a>
                @endcan

                @can('tickets.crear')
                    @php $activo = request()->routeIs('tickets.create-manual'); @endphp
                    <a href="{{ route('tickets.create-manual') }}"
                        class="{{ $claseFuncionBase }} {{ $activo ? $claseFuncionActiva : $claseFuncionInactiva }}"
                        @if ($activo) aria-current="page" @endif aria-label="Crear Ticket">
                        <svg class="w-5 h-5 shrink-0 {{ $activo ? 'text-blue-400' : 'text-slate-400 group-hover:text-white' }}"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z">
                            </path>
                        </svg>
                        <span class="sidebar-label truncate">Crear Ticket</span>
                        <span class="{{ $claseTooltip }}" role="tooltip">Crear Ticket</span>
                    </a>
                @endcan

                @can('tickets.gestionar')
                    @php $activo = request()->routeIs('tickets.avisos.*'); @endphp
                    <a href="{{ route('tickets.avisos.index') }}"
                        class="{{ $claseFuncionBase }} {{ $activo ? $claseFuncionActiva : $claseFuncionInactiva }}"
                        @if ($activo) aria-current="page" @endif aria-label="Avisos">
                        <svg class="w-5 h-5 shrink-0 {{ $activo ? 'text-blue-400' : 'text-slate-400 group-hover:text-white' }}"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z">
                            </path>
                        </svg>
                        <span class="sidebar-label truncate">Avisos</span>
                        <span class="{{ $claseTooltip }}" role="tooltip">Avisos</span>
                    </a>

                    <button type="button" data-abrir-recordatorios
                        class="{{ $claseFuncionBase }} {{ $claseFuncionInactiva }} w-full text-left cursor-pointer"
                        aria-label="Recordatorios">
                        <svg class="w-5 h-5 shrink-0 text-amber-300" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9">
                            </path>
                        </svg>
                        <span class="sidebar-label truncate">Recordatorios</span>
                        @if (($recordatoriosBadge ?? null) !== null)
                            <span data-recordatorios-badge
                                class="ml-auto inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 rounded-full bg-amber-500 text-slate-950 text-xs font-bold leading-none">
                                {{ $recordatoriosBadge }}
                            </span>
                        @endif
                        <span class="{{ $claseTooltip }}" role="tooltip">Recordatorios</span>
                    </button>
                @endcan
            @else
                @can('bienes.ver')
                    @php $activo = request()->routeIs('menu_bientes'); @endphp
                    <a href="{{ route('menu_bientes') }}"
                        class="{{ $claseFuncionBase }} {{ $activo ? $claseFuncionActiva : $claseFuncionInactiva }}"
                        @if ($activo) aria-current="page" @endif aria-label="Inicio">
                        <svg class="w-5 h-5 shrink-0 {{ $activo ? 'text-blue-400' : 'text-slate-400 group-hover:text-white' }}"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6">
                            </path>
                        </svg>
                        <span class="sidebar-label truncate">Inicio</span>
                        <span class="{{ $claseTooltip }}" role="tooltip">Inicio</span>
                    </a>

                    @php $activo = request()->routeIs('items.*', 'categorias.*'); @endphp
                    <a href="{{ route('items.index') }}"
                        class="{{ $claseFuncionBase }} {{ $activo ? $claseFuncionActiva : $claseFuncionInactiva }}"
                        @if ($activo) aria-current="page" @endif aria-label="Items">
                        <svg class="w-5 h-5 shrink-0 {{ $activo ? 'text-blue-400' : 'text-slate-400 group-hover:text-white' }}"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4">
                            </path>
                        </svg>
                        <span class="sidebar-label truncate">Items</span>
                        <span class="{{ $claseTooltip }}" role="tooltip">Items</span>
                    </a>

                    @php $activo = request()->routeIs('movimientos.*'); @endphp
                    <a href="{{ route('movimientos.index') }}"
                        class="{{ $claseFuncionBase }} {{ $activo ? $claseFuncionActiva : $claseFuncionInactiva }}"
                        @if ($activo) aria-current="page" @endif aria-label="Movimientos">
                        <svg class="w-5 h-5 shrink-0 {{ $activo ? 'text-blue-400' : 'text-slate-400 group-hover:text-white' }}"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4">
                            </path>
                        </svg>
                        <span class="sidebar-label truncate">Movimientos</span>
                        <span class="{{ $claseTooltip }}" role="tooltip">Movimientos</span>
                    </a>
                @endcan

                @can('funcionarios.ver')
                    @php $activo = request()->routeIs('funcionarios.*', 'dependencias.*'); @endphp
                    <a href="{{ route('funcionarios.index') }}"
                        class="{{ $claseFuncionBase }} {{ $activo ? $claseFuncionActiva : $claseFuncionInactiva }}"
                        @if ($activo) aria-current="page" @endif aria-label="Funcionarios">
                        <svg class="w-5 h-5 shrink-0 {{ $activo ? 'text-blue-400' : 'text-slate-400 group-hover:text-white' }}"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z">
                            </path>
                        </svg>
                        <span class="sidebar-label truncate">Funcionarios</span>
                        <span class="{{ $claseTooltip }}" role="tooltip">Funcionarios</span>
                    </a>
                @endcan

                @can('usuarios.gestionar')
                    @php $activo = request()->routeIs('usuarios.*'); @endphp
                    <a href="{{ route('usuarios.index') }}"
                        class="{{ $claseFuncionBase }} {{ $activo ? $claseFuncionActiva : $claseFuncionInactiva }}"
                        @if ($activo) aria-current="page" @endif aria-label="Usuarios">
                        <svg class="w-5 h-5 shrink-0 {{ $activo ? 'text-blue-400' : 'text-slate-400 group-hover:text-white' }}"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z">
                            </path>
                        </svg>
                        <span class="sidebar-label truncate">Usuarios</span>
                        <span class="{{ $claseTooltip }}" role="tooltip">Usuarios</span>
                    </a>
                @endcan
            @endif
        </div>
    </div>
</div>

<!-- Parte 3: Perfil de usuario y Cerrar Sesión -->
<div class="mt-auto border-t border-white/10 p-3 space-y-2.5">
    @if ($usuario)
        <div class="sidebar-profile group relative flex items-center gap-3 px-2 py-1.5 rounded-xl" tabindex="0">
            <div class="w-9 h-9 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 border border-blue-400/35 text-white text-xs font-bold flex items-center justify-center shrink-0 shadow-md"
                aria-hidden="true">
                {{ $usuario->iniciales() }}
            </div>
            <div class="sidebar-profile-text min-w-0 flex-1">
                <p class="text-sm font-semibold text-white truncate leading-tight">
                    {{ $usuario->nombreParaMostrar() }}
                </p>
                <p class="text-xs text-slate-400 truncate mt-0.5 leading-tight">
                    {{ $usuario->nombreRol() }}
                </p>
            </div>
            <span class="{{ $claseTooltip }}" role="tooltip">
                {{ $usuario->nombreParaMostrar() }} · {{ $usuario->nombreRol() }}
            </span>
        </div>
    @endif

    <form action="{{ route('logout') }}" method="POST" class="w-full">
        @csrf
        <button type="submit" aria-label="Cerrar Sesión"
            class="sidebar-item group relative w-full flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl text-sm font-medium text-red-400 hover:text-red-300 bg-red-500/10 hover:bg-red-500/15 border border-red-500/20 hover:border-red-500/35 transition-all cursor-pointer">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1">
                </path>
            </svg>
            <span class="sidebar-label truncate">Cerrar Sesión</span>
            <span class="{{ $claseTooltip }}" role="tooltip">Cerrar Sesión</span>
        </button>
    </form>
</div>

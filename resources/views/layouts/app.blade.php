<!DOCTYPE html>
<html lang="es" class="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        {{ request()->routeIs('tickets.dashboard') && isset($pendientes) ? "({$pendientes}) " : '' }}@yield('title', 'Sistema de Bienes IT')
    </title>
    <meta name="description" content="Dashboard del Sistema de Bienes IT">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('../img/logo_app.png') }}">

    <script>
        try {
            if (localStorage.getItem('infradesk_sidebar_collapsed') === '1') {
                document.documentElement.dataset.sidebarCollapsed = 'true';
            }
        } catch (_) {}
    </script>

    <!-- Vite / Tailwind CSS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body
    class="bg-slate-950 text-white min-h-screen flex flex-col font-sans antialiased selection:bg-blue-600/30 selection:text-white">
    <!-- Fondo decorativo con degradados estáticos -->
    <div class="fixed inset-0 z-[-1] pointer-events-none transform-gpu"
        style="background: radial-gradient(circle at 25% 0%, rgba(37, 99, 235, 0.2), transparent 55%), radial-gradient(circle at 80% 50%, rgba(79, 70, 229, 0.2), transparent 50%);">
    </div>

    @if (auth()->check())
        @php
            $esModuloInformes = request()->routeIs('informes.*', 'detalles-problemas.*', 'detalles-soluciones.*');
            $esModuloTickets = request()->routeIs('tickets.*');
            $tituloModulo = match (true) {
                $esModuloInformes => 'InfraDesk - Informes IT',
                $esModuloTickets => 'InfraDesk - Tickets IT',
                default => 'InfraDesk - Bienes IT (FC11)',
            };
        @endphp

        <div class="min-h-screen flex flex-col md:flex-row">
            <!-- Barra superior compacta solo para móvil -->
            <header
                class="md:hidden sticky top-0 z-40 backdrop-blur-xl bg-slate-950/85 border-b border-white/10 px-4 py-3 flex items-center justify-between gap-3 shadow-lg">
                <a href="/"
                    class="min-w-0 truncate text-base font-bold bg-gradient-to-r from-blue-400 to-indigo-300 bg-clip-text text-transparent hover:opacity-80 transition-opacity">
                    {{ $tituloModulo }}
                </a>

                <!-- Perfil móvil con cierre de sesión -->
                <details class="relative shrink-0">
                    <summary
                        class="list-none [&::-webkit-details-marker]:hidden w-9 h-9 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 border border-blue-400/35 text-white text-xs font-bold flex items-center justify-center cursor-pointer shadow-md select-none"
                        aria-label="Menú de perfil de usuario">
                        {{ auth()->user()->iniciales() }}
                    </summary>
                    <div
                        class="absolute right-0 mt-2 w-60 rounded-2xl bg-slate-900/95 backdrop-blur-xl border border-white/15 shadow-2xl p-3 space-y-3 z-50">
                        <div class="px-1">
                            <p class="text-sm font-semibold text-white truncate">
                                {{ auth()->user()->nombreParaMostrar() }}
                            </p>
                            <p class="text-xs text-slate-400 truncate mt-0.5">
                                {{ auth()->user()->nombreRol() }}
                            </p>
                        </div>
                        <div class="border-t border-white/10 pt-2">
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit"
                                    class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-sm font-medium text-red-400 hover:text-red-300 bg-red-500/10 hover:bg-red-500/15 border border-red-500/20 transition-colors cursor-pointer">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1">
                                        </path>
                                    </svg>
                                    <span>Cerrar Sesión</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </details>
            </header>

            <!-- Sidebar vertical compacto / desplegable (solo escritorio) -->
            <aside id="app-sidebar" aria-label="Navegación principal"
                class="hidden md:flex md:sticky md:top-0 md:h-screen md:w-64 md:shrink-0 backdrop-blur-xl bg-slate-900/80 border-r border-white/10 shadow-2xl flex-col transition-[width] duration-200 ease-out">
                <!-- Cabecera de marca + botón contraer -->
                <div
                    class="sidebar-header h-16 px-4 border-b border-white/10 flex items-center justify-between gap-2 shrink-0">
                    <a href="/" aria-label="Ir a la pantalla de inicio de InfraDesk"
                        class="min-w-0 flex items-center gap-2 hover:opacity-85 transition-opacity">
                        <span
                            class="sidebar-brand-full text-xl font-bold bg-gradient-to-r from-blue-400 to-indigo-300 bg-clip-text text-transparent tracking-tight truncate">
                            InfraDesk
                        </span>
                        <span
                            class="sidebar-brand-compact hidden text-lg font-bold bg-gradient-to-r from-blue-400 to-indigo-300 bg-clip-text text-transparent tracking-tight">

                        </span>
                    </a>

                    <button type="button" id="btn-toggle-sidebar" aria-controls="app-sidebar"
                        aria-label="Contraer o expandir menú lateral"
                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-slate-300 hover:text-white transition-colors cursor-pointer shrink-0">
                        <svg class="sidebar-toggle-icon w-4 h-4 transition-transform duration-200" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 19l-7-7 7-7m8 14l-7-7 7-7"></path>
                        </svg>
                    </button>
                </div>

                @include('layouts.nav-links')
            </aside>

            <!-- Contenido Principal -->
            <div class="flex-1 min-w-0 flex flex-col">
                <main
                    class="flex-1 flex flex-col items-center justify-center p-4 pb-24 sm:p-6 sm:pb-24 md:p-8 lg:p-10 w-full max-w-7xl mx-auto">
                    @yield('content')
                </main>
            </div>
        </div>

        @include('layouts.mobile-nav')
    @else
        <!-- Contenido Principal (sin sesión) -->
        <main class="flex-1 flex flex-col items-center justify-center p-4 md:p-10 w-full max-w-7xl mx-auto">
            @yield('content')
        </main>
    @endif

    @if (auth()->check() && $esModuloTickets)
        @can('tickets.gestionar')
            @include('Tickets._modal_recordatorios')
        @endcan
    @endif
</body>

</html>

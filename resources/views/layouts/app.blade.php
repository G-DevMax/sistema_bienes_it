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
                class="md:hidden sticky top-0 z-40 backdrop-blur-xl bg-slate-950/80 border-b border-white/10 px-4 py-3 flex items-center justify-between gap-3 shadow-lg">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" id="btn-abrir-sidebar" aria-controls="app-sidebar" aria-expanded="false"
                        aria-label="Abrir menú de navegación"
                        class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-white/85 hover:text-white transition-colors cursor-pointer shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                    <a href="/"
                        class="min-w-0 truncate text-base font-bold bg-gradient-to-r from-blue-400 to-indigo-300 bg-clip-text text-transparent hover:opacity-80 transition-opacity">
                        {{ $tituloModulo }}
                    </a>
                </div>
                <div class="w-8 h-8 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 border border-blue-400/35 text-white text-[11px] font-bold flex items-center justify-center shrink-0"
                    aria-hidden="true">
                    {{ auth()->user()->iniciales() }}
                </div>
            </header>

            <!-- Fondo oscurecido al abrir menú en móvil -->
            <div id="sidebar-backdrop" class="fixed inset-0 z-40 bg-slate-950/70 backdrop-blur-sm hidden md:hidden"
                aria-hidden="true"></div>

            <!-- Sidebar vertical compacto / desplegable -->
            <aside id="app-sidebar" aria-label="Navegación principal"
                class="fixed inset-y-0 left-0 z-50 w-72 -translate-x-full md:translate-x-0 md:sticky md:top-0 md:h-screen md:w-64 md:shrink-0 backdrop-blur-xl bg-slate-900/90 md:bg-slate-900/80 border-r border-white/10 shadow-2xl flex flex-col transition-[translate,transform,width] duration-200 ease-out">
                <!-- Cabecera de marca + botón contraer/cerrar -->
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
                        class="hidden md:inline-flex items-center justify-center w-8 h-8 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-slate-300 hover:text-white transition-colors cursor-pointer shrink-0">
                        <svg class="sidebar-toggle-icon w-4 h-4 transition-transform duration-200" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 19l-7-7 7-7m8 14l-7-7 7-7"></path>
                        </svg>
                    </button>

                    <button type="button" id="btn-cerrar-sidebar" aria-label="Cerrar menú de navegación"
                        class="md:hidden inline-flex items-center justify-center w-8 h-8 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-slate-300 hover:text-white transition-colors cursor-pointer shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                @include('layouts.nav-links')
            </aside>

            <!-- Contenido Principal -->
            <div class="flex-1 min-w-0 flex flex-col">
                <main
                    class="flex-1 flex flex-col items-center justify-center p-4 sm:p-6 md:p-8 lg:p-10 w-full max-w-7xl mx-auto">
                    @yield('content')
                </main>
            </div>
        </div>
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

@extends('layouts.app')

@section('title', 'Gestión de Usuarios')

@section('content')
    <div class="w-full max-w-6xl animate-fade-in-up">
        <!-- Encabezado y Acción Principal -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6 sm:mb-8">
            <div>
                <h1
                    class="text-2xl sm:text-3xl font-bold bg-gradient-to-r from-blue-400 to-indigo-300 bg-clip-text text-transparent">
                    Usuarios del Sistema
                </h1>
                <p class="text-sm sm:text-base text-white/70 mt-1">Administra los accesos y roles de los usuarios</p>
            </div>
            <a href="{{ route('usuarios.create') }}"
                class="w-full md:w-auto inline-flex items-center justify-center px-6 py-3 bg-gradient-to-r from-blue-500 to-indigo-500 hover:opacity-90 text-white font-bold rounded-xl shadow-[0_0_15px_rgba(59,130,246,0.3)] hover:shadow-[0_0_25px_rgba(59,130,246,0.5)] transition-all gap-2 group">
                <svg class="w-5 h-5 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Nuevo Usuario
            </a>
        </div>

        <!-- Mensaje de alerta dinamico -->
        <div>
            @include('layouts.alerts')
        </div>

        <!-- Contenedor responsive: Tabla (escritorio) + Tarjetas (móvil) -->
        <div
            class="md:bg-white/5 md:backdrop-blur-xl md:border md:border-white/10 md:rounded-2xl md:shadow-[0_0_40px_rgba(0,0,0,0.3)] md:overflow-hidden">
            <!-- Vista tabla (escritorio) -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-center border-collapse">
                    <thead>
                        <tr class="bg-blue-600/10 border-b border-white/10 text-white">
                            <th class="px-6 py-4 font-semibold text-sm">ID</th>
                            <th class="px-6 py-4 font-semibold text-sm">Nombre</th>
                            <th class="px-6 py-4 font-semibold text-sm">Correo Electrónico</th>
                            <th class="px-6 py-4 font-semibold text-sm">Rol</th>
                            <th class="px-6 py-4 font-semibold text-sm">Estado</th>
                            <th class="px-6 py-4 font-semibold text-sm text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5 text-white/90">
                        @forelse ($usuarios as $usuario)
                            <tr class="hover:bg-white/5 transition-colors group">
                                <td class="px-6 py-4 font-medium text-white/50">#{{ $usuario->id }}</td>
                                <td class="px-6 py-4">{{ $usuario->name }}</td>
                                <td class="px-6 py-4">{{ $usuario->email }}</td>
                                <td class="px-6 py-4">
                                    <span
                                        class="px-3 py-1 rounded-full text-xs font-medium bg-[#FEDB39]/20 text-[#FEDB39] border border-[#FEDB39]/30">
                                        {{ $usuario->rol->nombre ?? 'Desconocido' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="px-3 py-1 rounded-full text-xs font-medium border {{ $usuario->estado_user == 1 ? 'bg-green-500/20 text-green-400 border-green-500/30' : 'bg-red-500/20 text-red-400 border-red-500/30' }}">
                                        {{ $usuario->estado_user == 1 ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('usuarios.edit', $usuario->id) }}"
                                            class="inline-flex p-2 text-white/70 hover:text-blue-400 hover:bg-blue-400/10 rounded-lg transition-colors"
                                            title="Editar">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                                                </path>
                                            </svg>
                                        </a>

                                        @if (auth()->id() !== $usuario->id)
                                            @if ($usuario->tickets_asignados_count > 0)
                                                <button type="button" data-user-id="{{ $usuario->id }}"
                                                    data-user-name="{{ $usuario->name }}"
                                                    onclick="abrirModalReasignar(this.dataset.userId, this.dataset.userName)"
                                                    class="inline-flex p-2 text-white/70 hover:text-amber-400 hover:bg-amber-400/10 rounded-lg transition-colors cursor-pointer"
                                                    title="Reasignar tickets y desactivar">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                                        </path>
                                                    </svg>
                                                </button>
                                            @else
                                                <form action="{{ route('usuarios.destroy', $usuario->id) }}" method="POST"
                                                    class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                        class="inline-flex p-2 text-white/70 hover:text-[#D61C4E] hover:bg-[#D61C4E]/10 rounded-lg transition-colors cursor-pointer"
                                                        title="Eliminar"
                                                        onclick="return confirm('¿Estás seguro de desactivar este usuario?')">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                                            </path>
                                                        </svg>
                                                    </button>
                                                </form>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-white/50">
                                    No hay usuarios registrados en el sistema.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Vista tarjetas independientes (móvil) -->
            <div class="md:hidden space-y-3">
                @forelse ($usuarios as $usuario)
                    <article class="bg-slate-900/70 border border-white/10 rounded-2xl p-4 shadow-xl space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <span class="text-xs font-mono text-white/45">#{{ $usuario->id }}</span>
                                    <span
                                        class="px-2.5 py-0.5 rounded-full text-[11px] font-medium border {{ $usuario->estado_user == 1 ? 'bg-green-500/20 text-green-400 border-green-500/30' : 'bg-red-500/20 text-red-400 border-red-500/30' }}">
                                        {{ $usuario->estado_user == 1 ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </div>
                                <h2 class="text-base font-bold text-white break-words">{{ $usuario->name }}</h2>
                                <p class="text-xs text-white/60 break-all mt-0.5">{{ $usuario->email }}</p>
                            </div>
                        </div>

                        <div>
                            <span
                                class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-[#FEDB39]/20 text-[#FEDB39] border border-[#FEDB39]/30">
                                {{ $usuario->rol->nombre ?? 'Desconocido' }}
                            </span>
                        </div>

                        <div class="pt-3 border-t border-white/10 flex items-center justify-end gap-2">
                            <a href="{{ route('usuarios.edit', $usuario->id) }}"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold bg-white/5 text-blue-300 border border-white/15 hover:bg-blue-400/10 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                                    </path>
                                </svg>
                                Editar
                            </a>

                            @if (auth()->id() !== $usuario->id)
                                @if ($usuario->tickets_asignados_count > 0)
                                    <button type="button" data-user-id="{{ $usuario->id }}"
                                        data-user-name="{{ $usuario->name }}"
                                        onclick="abrirModalReasignar(this.dataset.userId, this.dataset.userName)"
                                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold bg-amber-500/15 text-amber-300 border border-amber-400/30 hover:bg-amber-500/25 transition-colors cursor-pointer">
                                        Reasignar y desactivar
                                    </button>
                                @else
                                    <form action="{{ route('usuarios.destroy', $usuario->id) }}" method="POST"
                                        class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold bg-[#D61C4E]/15 text-[#ff5c86] border border-[#D61C4E]/30 hover:bg-[#D61C4E]/25 transition-colors cursor-pointer"
                                            onclick="return confirm('¿Estás seguro de desactivar este usuario?')">
                                            Desactivar
                                        </button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </article>
                @empty
                    <div
                        class="bg-slate-900/70 border border-white/10 rounded-2xl p-8 text-center text-white/50 text-sm">
                        No hay usuarios registrados en el sistema.
                    </div>
                @endforelse
            </div>

            @if ($usuarios->hasPages())
                <div class="mt-2 md:mt-0 [&>div]:border-t-0 md:[&>div]:border-t">
                    @include('layouts.pagination', ['paginator' => $usuarios])
                </div>
            @endif
        </div>

        @can('historial.descargar')
            <!-- Botón para descargar registro de cambios -->
            <div class="mt-6 sm:mt-8 flex justify-end">
                <button type="button" onclick="document.getElementById('modalHistorial').classList.remove('hidden')"
                    class="w-full sm:w-auto justify-center px-5 py-2.5 bg-white/5 hover:bg-white/10 border border-white/20 rounded-xl text-white/85 hover:text-white transition-all flex items-center gap-2 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                    </svg>
                    Descargar registro de cambios en el SGDI
                </button>
            </div>

            <!-- Modal de Historial -->
            <div id="modalHistorial"
                class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
                <div
                    class="bg-[#0b1329] border border-white/10 rounded-2xl p-5 sm:p-6 w-full max-w-md max-h-[90vh] overflow-y-auto shadow-2xl animate-fade-in-up">
                    <h3 class="text-xl font-bold text-white mb-3">Descargar Historial de Cambios del SGDI</h3>
                    <p class="text-sm text-white/60 mb-5">Seleccione un rango de fechas (máximo 3 meses) para descargar los
                        registros en formato JSON.</p>

                    <form action="{{ route('historial.descargar') }}" method="GET">
                        <div class="space-y-4 mb-6">
                            <div>
                                <label class="block text-sm font-medium text-white/90 mb-1">Fecha de Inicio</label>
                                <input type="date" name="fecha_inicio" required min="2026-01-01"
                                    class="w-full px-4 py-2.5 bg-white/5 border border-white/20 rounded-xl text-white focus:border-blue-400 focus:ring-1 focus:ring-blue-400 outline-none">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-white/90 mb-1">Fecha de Fin</label>
                                <input type="date" name="fecha_fin" required min="2026-01-01"
                                    value="{{ date('Y-m-d') }}"
                                    class="w-full px-4 py-2.5 bg-white/5 border border-white/20 rounded-xl text-white focus:border-blue-400 focus:ring-1 focus:ring-blue-400 outline-none">
                            </div>
                        </div>

                        <div class="flex flex-col-reverse sm:flex-row justify-end gap-2.5">
                            <button type="button"
                                onclick="document.getElementById('modalHistorial').classList.add('hidden')"
                                class="w-full sm:w-auto px-4 py-2.5 rounded-xl text-white/75 border border-white/15 hover:bg-white/10 transition-colors cursor-pointer">
                                Cancelar
                            </button>
                            <button type="submit"
                                onclick="setTimeout(() => document.getElementById('modalHistorial').classList.add('hidden'), 500)"
                                class="w-full sm:w-auto px-4 py-2.5 bg-blue-600 hover:bg-blue-500 rounded-xl text-white font-semibold shadow-lg shadow-blue-500/20 transition-all cursor-pointer">
                                Descargar JSON
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endcan

        <!-- Modal para reasignar tickets asignados antes de desactivar al técnico -->
        <div id="modalReasignarTickets"
            class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div
                class="bg-[#0b1329] border border-amber-500/40 rounded-2xl p-5 sm:p-6 w-full max-w-md max-h-[90vh] overflow-y-auto shadow-2xl animate-fade-in-up">
                <h3 class="text-xl font-bold text-white mb-2">Reasignar tickets pendientes</h3>
                <p class="text-sm text-white/70 mb-5">
                    El técnico <span id="reasignarNombreTecnico" class="font-semibold text-white"></span> tiene tickets en
                    estado Asignado.
                    Selecciona a qué técnico activo reasignarlos antes de desactivar su cuenta.
                </p>

                <form id="formReasignarDesactivar" method="POST"
                    data-action-template="{{ route('usuarios.destroy', '__ID__') }}">
                    @csrf
                    @method('DELETE')
                    <div class="mb-6">
                        <label for="selectReasignarTecnico" class="block text-sm font-medium text-white/90 mb-2">
                            Técnico receptor
                        </label>
                        <select id="selectReasignarTecnico" name="reasignar_a" required
                            class="w-full px-4 py-2.5 bg-white/5 border border-white/20 rounded-xl text-white focus:border-blue-400 focus:ring-1 focus:ring-blue-400 outline-none">
                            <option value="" class="bg-[#0b1329] text-white/70">-- Seleccione un técnico --</option>
                            @foreach ($tecnicosActivos ?? [] as $tecnico)
                                <option value="{{ $tecnico->id }}" class="bg-[#0b1329] text-white">
                                    {{ $tecnico->name }}
                                </option>
                            @endforeach
                        </select>
                        <p id="sinTecnicosDisponibles" class="hidden mt-2 text-xs text-red-400">
                            No hay otro técnico activo disponible para recibir los tickets.
                        </p>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row justify-end gap-2.5">
                        <button type="button"
                            onclick="document.getElementById('modalReasignarTickets').classList.add('hidden')"
                            class="w-full sm:w-auto px-4 py-2.5 rounded-xl text-white/75 border border-white/15 hover:bg-white/10 transition-colors cursor-pointer">
                            Cancelar
                        </button>
                        <button id="btnConfirmarReasignar" type="submit"
                            class="w-full sm:w-auto px-4 py-2.5 bg-amber-600 hover:bg-amber-500 disabled:opacity-50 disabled:cursor-not-allowed rounded-xl text-white font-semibold shadow-lg shadow-amber-500/20 transition-all cursor-pointer">
                            Reasignar y Desactivar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function abrirModalReasignar(userId, userName) {
            const modal = document.getElementById('modalReasignarTickets');
            const form = document.getElementById('formReasignarDesactivar');
            const select = document.getElementById('selectReasignarTecnico');
            const nombreSpan = document.getElementById('reasignarNombreTecnico');
            const msgSinTecnicos = document.getElementById('sinTecnicosDisponibles');
            const btnConfirmar = document.getElementById('btnConfirmarReasignar');

            form.action = form.dataset.actionTemplate.replace('__ID__', userId);
            nombreSpan.textContent = userName || 'seleccionado';
            select.value = '';

            let hayDisponibles = false;
            for (const option of select.options) {
                if (!option.value) {
                    continue;
                }
                const esMismoUsuario = option.value === String(userId);
                option.hidden = esMismoUsuario;
                option.disabled = esMismoUsuario;
                if (!esMismoUsuario) {
                    hayDisponibles = true;
                }
            }

            msgSinTecnicos.classList.toggle('hidden', hayDisponibles);
            btnConfirmar.disabled = !hayDisponibles;
            modal.classList.remove('hidden');
        }

        @if (session()->has('reasignar_usuario_id'))
            document.addEventListener('DOMContentLoaded', () => {
                abrirModalReasignar(
                    @json((string) session('reasignar_usuario_id')),
                    @json((string) session('reasignar_usuario_nombre', ''))
                );
            });
        @endif
    </script>
@endsection

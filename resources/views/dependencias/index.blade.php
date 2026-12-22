@extends('layouts.app')

@section('title', 'Gestión de Dependencias')

@section('content')
    <div class="w-full max-w-6xl animate-fade-in-up">
        <!-- Encabezado y Acción Principal -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6 sm:mb-8">
            <div>
                <h1
                    class="text-2xl sm:text-3xl font-bold bg-gradient-to-r from-blue-400 to-indigo-300 bg-clip-text text-transparent">
                    Dependencias
                </h1>
                <p class="text-sm sm:text-base text-white/70 mt-1">
                    Dependencias de la SND registradas | Nota: Las áreas son consideradas como
                    dependencias en el sistema
                </p>
            </div>
            @can('bienes.crear')
                <a href="{{ route('dependencias.create') }}"
                    class="w-full md:w-auto inline-flex items-center justify-center px-6 py-3 bg-gradient-to-r from-blue-500 to-indigo-500 hover:opacity-90 text-white font-bold rounded-xl shadow-[0_0_15px_rgba(59,130,246,0.3)] hover:shadow-[0_0_25px_rgba(59,130,246,0.5)] transition-all gap-2 group">
                    <svg class="w-5 h-5 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Nueva Dependencia
                </a>
            @endcan
        </div>

        <!-- mensaje dinamico -->
        <div>
            @include('layouts.alerts')
        </div>

        <div class="w-full flex items-center mb-2">
            <x-barra_de_busqueda placeholder="Buscar una dependencia..." />
        </div>

        <!-- Contenedor responsive: Tabla (escritorio) + Tarjetas (móvil) -->
        <div
            class="md:bg-white/5 md:backdrop-blur-xl md:border md:border-white/10 md:rounded-2xl md:shadow-[0_0_40px_rgba(0,0,0,0.3)] md:overflow-hidden">
            <!-- Vista tabla (escritorio) -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-blue-600/10 border-b border-white/10 text-white">
                            <th class="px-6 py-4 font-semibold text-sm">ID</th>
                            <th class="px-6 py-4 font-semibold text-sm">Nombre de la Dependencia</th>
                            <th class="px-6 py-4 font-semibold text-sm">Funcionarios Vinculados</th>
                            <th class="px-6 py-4 font-semibold text-sm text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5 text-white/90">
                        @forelse ($dependencias as $dependencia)
                            <tr class="hover:bg-white/5 transition-colors group">
                                <td class="px-6 py-4 font-medium text-white/50">#{{ $dependencia->id }}</td>
                                <td class="px-6 py-4 font-medium">{{ $dependencia->nombre }}</td>
                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium {{ ($dependencia->funcionarios_count ?? 0) > 0 ? 'bg-cyan-500/10 text-cyan-300 border border-cyan-500/20' : 'bg-white/5 text-white/40 border border-white/10' }}">
                                        {{ $dependencia->funcionarios_count ?? 0 }}
                                        {{ ($dependencia->funcionarios_count ?? 0) === 1 ? 'funcionario' : 'funcionarios' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        @can('bienes.editar')
                                            <a href="{{ route('dependencias.edit', $dependencia->id) }}"
                                                class="inline-flex p-2 text-white/70 hover:text-blue-400 hover:bg-blue-400/10 rounded-lg transition-colors"
                                                title="Editar">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                                                    </path>
                                                </svg>
                                            </a>
                                        @endcan
                                        @can('bienes.eliminar')
                                            <form action="{{ route('dependencias.destroy', $dependencia->id) }}" method="POST"
                                                class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="inline-flex p-2 text-white/70 hover:text-[#D61C4E] hover:bg-[#D61C4E]/10 rounded-lg transition-colors cursor-pointer"
                                                    title="Eliminar"
                                                    onclick="return confirm('¿Estás seguro de eliminar esta dependencia?')">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                                        </path>
                                                    </svg>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center text-white/50">
                                    No hay dependencias registradas en el sistema.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Vista tarjetas independientes (móvil) -->
            <div class="md:hidden space-y-3">
                @forelse ($dependencias as $dependencia)
                    <article
                        class="bg-slate-900/70 border border-white/10 rounded-2xl p-4 shadow-xl flex items-center justify-between gap-3">
                        <div class="min-w-0 space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-mono text-white/45">#{{ $dependencia->id }}</span>
                                <span
                                    class="inline-flex items-center px-2 py-0.5 rounded-lg text-[11px] font-medium {{ ($dependencia->funcionarios_count ?? 0) > 0 ? 'bg-cyan-500/10 text-cyan-300 border border-cyan-500/20' : 'bg-white/5 text-white/45 border border-white/10' }}">
                                    {{ $dependencia->funcionarios_count ?? 0 }}
                                    {{ ($dependencia->funcionarios_count ?? 0) === 1 ? 'funcionario' : 'funcionarios' }}
                                </span>
                            </div>
                            <h2 class="text-base font-bold text-white break-words">{{ $dependencia->nombre }}</h2>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            @can('bienes.editar')
                                <a href="{{ route('dependencias.edit', $dependencia->id) }}"
                                    class="inline-flex p-2.5 text-white/80 hover:text-blue-400 bg-white/5 hover:bg-blue-400/10 border border-white/10 rounded-xl transition-colors"
                                    title="Editar" aria-label="Editar {{ $dependencia->nombre }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                                        </path>
                                    </svg>
                                </a>
                            @endcan
                            @can('bienes.eliminar')
                                <form action="{{ route('dependencias.destroy', $dependencia->id) }}" method="POST"
                                    class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="inline-flex p-2.5 text-white/80 hover:text-[#D61C4E] bg-white/5 hover:bg-[#D61C4E]/10 border border-white/10 rounded-xl transition-colors cursor-pointer"
                                        title="Eliminar" aria-label="Eliminar {{ $dependencia->nombre }}"
                                        onclick="return confirm('¿Estás seguro de eliminar esta dependencia?')">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                            </path>
                                        </svg>
                                    </button>
                                </form>
                            @endcan
                        </div>
                    </article>
                @empty
                    <div
                        class="bg-slate-900/70 border border-white/10 rounded-2xl p-8 text-center text-white/50 text-sm">
                        No hay dependencias registradas en el sistema.
                    </div>
                @endforelse
            </div>

            <!-- Paginación -->
            @if ($dependencias->hasPages())
                <div class="mt-2 md:mt-0 [&>div]:border-t-0 md:[&>div]:border-t">
                    @include('layouts.pagination', ['paginator' => $dependencias])
                </div>
            @endif
        </div>

        <div class="w-full flex justify-center items-center">
            <x-botones_secundarios href="{{ route('funcionarios.index') }}">
                Ir a Funcionarios
            </x-botones_secundarios>
        </div>
    </div>
@endsection

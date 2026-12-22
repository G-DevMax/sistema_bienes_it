@extends('layouts.app')

@section('title', 'Crear Categoría')

@section('content')
    <div class="w-full max-w-3xl animate-fade-in-up">
        <!-- Encabezado -->
        <div class="flex items-start sm:items-center gap-3 sm:gap-4 mb-6 sm:mb-8">
            <a href="{{ route('categorias.index') }}"
                class="p-2 text-white/50 hover:text-blue-400 hover:bg-blue-400/10 rounded-xl transition-all shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
            </a>
            <div class="min-w-0">
                <h1 class="text-2xl sm:text-3xl font-bold bg-gradient-to-r from-blue-400 to-indigo-300 bg-clip-text text-transparent">
                    Registrar Categoría
                </h1>
                <p class="text-sm sm:text-base text-white/70 mt-1">Completa el nombre para agregar una nueva categoría de items</p>
            </div>
        </div>

        <!-- Mensajes dinámicos / Alertas -->
        <div class="mb-4">
            @include('layouts.alerts')
        </div>

        <!-- Formulario -->
        <div class="bg-white/5 backdrop-blur-xl border border-white/10 rounded-2xl p-5 sm:p-8 shadow-[0_0_40px_rgba(0,0,0,0.3)]">
            <form action="{{ route('categorias.store') }}" method="POST">
                @csrf
                <div class="mb-6">
                    <label for="nombre" class="block mb-2 text-sm font-medium text-white/90">Nombre de la Categoría</label>
                    <input type="text" id="nombre" name="nombre" value="{{ old('nombre') }}"
                        class="w-full px-4 py-3 bg-white/5 border border-white/20 rounded-xl text-white placeholder-white/40 focus:outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-400/30 transition-all"
                        placeholder="Ej. Computadoras Portátiles / Periféricos" required>
                </div>

                <!-- Botones -->
                <div class="w-full flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 sm:gap-4 mt-8 pt-6 border-t border-white/10">
                    <a href="{{ route('categorias.index') }}"
                        class="w-full sm:w-auto justify-center px-6 sm:px-8 py-3 bg-white/10 hover:bg-white/15 border border-white/15 text-white font-bold rounded-xl transition-all flex items-center gap-2">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                        Cancelar
                    </a>
                    <button type="submit"
                        class="w-full sm:w-auto justify-center px-6 sm:px-8 py-3 bg-gradient-to-r from-blue-500 to-indigo-500 hover:opacity-90 text-white font-bold rounded-xl shadow-[0_0_15px_rgba(59,130,246,0.3)] hover:shadow-[0_0_25px_rgba(59,130,246,0.5)] transition-all flex items-center gap-2 cursor-pointer">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        Guardar Categoría
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@props([
    // propiedades dinamicas de acuerdo al index en que se integra la barra de busqueda
    'placeholder' => 'Buscar registros...',
    'action' => url()->current(), // se toma la ruta actual donde se encuentra la barra de busqueda
    'name' => 'search', // nombre del campo de busqueda que se enviara por GET
])

<form action="{{ $action }}" method="GET" class="w-full sm:max-w-md mb-4">
    <div class="relative flex items-center">
        <!-- Ícono de lupa -->
        <div class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none">
            <svg class="w-4 h-4 text-white/60" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                viewBox="0 0 20 20">
                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="m19 19-4-4m0-7A7 7 0 1 1 1 8a7 7 0 0 1 14 0Z" />
            </svg>
        </div>

        <!-- Input de búsqueda -->
        <input type="text" name="{{ $name }}" value="{{ request($name) }}" placeholder="{{ $placeholder }}"
            class="w-full pl-10 {{ request()->filled($name) ? 'pr-28' : 'pr-20' }} py-2.5 text-sm text-white placeholder-white/45 bg-white/5 border border-white/20 rounded-xl focus:ring-2 focus:ring-blue-500/40 focus:border-blue-400 outline-none transition-colors">

        <!-- Acciones derechas (limpiar + buscar) -->
        <div class="absolute inset-y-0 right-1.5 flex items-center gap-1">
            @if (request()->filled($name))
                <a href="{{ $action }}"
                    class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-white/60 hover:text-white hover:bg-white/10 transition-colors"
                    title="Limpiar búsqueda" aria-label="Limpiar búsqueda">
                    &#10005;
                </a>
            @endif

            <button type="submit"
                class="text-white bg-blue-600 hover:bg-blue-500 focus:ring-2 focus:outline-none focus:ring-blue-400/50 font-semibold rounded-lg text-xs px-3 py-1.5 transition-colors cursor-pointer">
                Buscar
            </button>
        </div>
    </div>
</form>

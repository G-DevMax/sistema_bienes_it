@extends('layouts.app')

@section('title', 'Avisos de Tickets')

@section('content')
    @php
        $input =
            'w-full px-4 py-3 bg-white/5 border border-white/20 rounded-xl text-white placeholder-white/40 focus:outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-400/30 transition-all';
        $select =
            'w-full px-4 py-3 bg-slate-900 border border-white/20 rounded-xl text-white focus:outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-400/30 transition-all';

        $encabezados = [
            'publicar' => [
                'titulo' => 'Publicar Avisos',
                'descripcion' =>
                    'Publicá hasta ' .
                    \App\Models\Tickets\TicketAviso::MAX_VIGENTES .
                    ' avisos vigentes que verán los funcionarios arriba del formulario público.',
            ],
            'plantillas' => [
                'titulo' => 'Plantillas predeterminadas',
                'descripcion' => 'Crea, edita y activa/desactiva plantillas de mensajes',
            ],
            'historial' => [
                'titulo' => 'Historial de avisos',
                'descripcion' => 'Consultá los últimos avisos establecidos y su estado.',
            ],
        ];
        $encabezadoActual = $encabezados[$seccion] ?? $encabezados['publicar'];

        $claseTab = static fn(bool $activa): string => $activa
            ? 'inline-flex items-center justify-center px-4 py-2.5 rounded-xl text-sm font-semibold bg-blue-600 text-white border border-blue-500 shadow-sm transition-all'
            : 'inline-flex items-center justify-center px-4 py-2.5 rounded-xl text-sm font-semibold bg-white/5 hover:bg-white/15 border border-white/15 text-white/80 hover:text-white transition-all';
    @endphp

    <div class="w-full max-w-6xl space-y-8">
        <!-- Encabezado y navegación de secciones -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold bg-gradient-to-r from-blue-400 to-indigo-300 bg-clip-text text-transparent">
                    {{ $encabezadoActual['titulo'] }}
                </h1>
                <p class="text-white/70 mt-1">
                    {{ $encabezadoActual['descripcion'] }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('tickets.avisos.index', ['seccion' => 'publicar']) }}"
                    class="{{ $claseTab($seccion === 'publicar') }}">
                    Publicar
                </a>
                <a href="{{ route('tickets.avisos.index', ['seccion' => 'plantillas']) }}"
                    class="{{ $claseTab($seccion === 'plantillas') }}">
                    Plantillas
                </a>
                <a href="{{ route('tickets.avisos.index', ['seccion' => 'historial']) }}"
                    class="{{ $claseTab($seccion === 'historial') }}">
                    Historial
                </a>
                <a href="{{ route('tickets.create') }}" target="_blank" rel="noopener"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold bg-white/10 hover:bg-white/15 border border-white/20 text-white transition-all">
                    Ver formulario público
                </a>
            </div>
        </div>

        <div>
            @include('layouts.alerts')
        </div>

        @if ($seccion === 'publicar')
            @php
                $plantillasJson = $plantillasActivas
                    ->map(
                        fn($p) => [
                            'id' => $p->id,
                            'titulo' => $p->titulo,
                            'mensaje' => $p->mensaje,
                            'nivel' => $p->nivel,
                        ],
                    )
                    ->values();
                $cupoLleno = $avisosVigentes->count() >= \App\Models\Tickets\TicketAviso::MAX_VIGENTES;
            @endphp

            <!-- Avisos vigentes -->
            <section class="bg-slate-900/60 border border-white/10 rounded-2xl p-6 shadow-xl">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <h2 class="text-lg font-bold text-white">
                        Avisos vigentes ({{ $avisosVigentes->count() }} /
                        {{ \App\Models\Tickets\TicketAviso::MAX_VIGENTES }})
                    </h2>
                    <span
                        class="text-xs px-2.5 py-1 rounded-full border {{ $cupoLleno ? 'bg-amber-500/20 text-amber-300 border-amber-400/40' : 'bg-emerald-500/20 text-emerald-300 border-emerald-400/40' }}">
                        {{ $cupoLleno ? 'Cupo completo (desactivá uno para publicar otro)' : 'Cupo disponible' }}
                    </span>
                </div>

                @if ($avisosVigentes->isEmpty())
                    <p class="text-sm text-white/60 bg-white/5 border border-white/10 rounded-xl p-4">
                        No hay avisos publicados actualmente en el formulario de tickets.
                    </p>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach ($avisosVigentes as $aviso)
                            @php
                                $estilo = \App\Models\Tickets\TicketAviso::estiloNivel($aviso->nivel);
                            @endphp
                            <article
                                class="rounded-xl border p-4 flex flex-col justify-between gap-4 {{ $estilo['contenedor'] }}">
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span
                                            class="px-2 py-0.5 rounded-md text-xs font-bold uppercase border {{ $estilo['badge'] }}">
                                            {{ $estilo['etiqueta'] }}
                                        </span>
                                        <span class="text-xs opacity-80">
                                            Expira: {{ $aviso->expira_at->format('d/m/Y H:i') }}
                                        </span>
                                    </div>
                                    <p class="text-sm font-medium leading-relaxed break-words">
                                        {{ $aviso->mensaje }}
                                    </p>
                                    <p class="text-xs opacity-75">
                                        Plantilla: {{ $aviso->plantilla?->titulo ?? 'Sin plantilla' }} · Publicado por
                                        {{ $aviso->publicadoPor?->name ?? 'Sistema' }}
                                    </p>
                                </div>
                                <form action="{{ route('tickets.avisos.desactivar', $aviso) }}" method="POST"
                                    class="flex justify-end">
                                    @csrf
                                    <button type="submit"
                                        class="px-3.5 py-2 rounded-lg text-xs font-semibold bg-red-600/80 hover:bg-red-600 text-white transition-colors cursor-pointer">
                                        Desactivar ahora
                                    </button>
                                </form>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            <!-- Publicar nuevo aviso -->
            <section class="bg-slate-900/60 border border-white/10 rounded-2xl p-6 shadow-xl">
                <h2 class="text-lg font-bold text-white mb-4">Publicar nuevo aviso</h2>

                @if ($plantillasActivas->isEmpty())
                    <p class="text-sm text-amber-300 bg-amber-500/10 border border-amber-400/30 rounded-xl p-4">
                        No hay plantillas activas disponibles. Creá o activá una en la pestaña
                        <a href="{{ route('tickets.avisos.index', ['seccion' => 'plantillas']) }}"
                            class="underline font-semibold">Plantillas</a>
                        para poder publicar un aviso.
                    </p>
                @else
                    <form id="form-publicar-aviso" action="{{ route('tickets.avisos.store') }}" method="POST"
                        class="space-y-5">
                        @csrf

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="mensaje_predeterminado_id" class="block mb-2 text-sm font-medium text-white/90">
                                    Plantilla predeterminada
                                </label>
                                <select id="mensaje_predeterminado_id" name="mensaje_predeterminado_id"
                                    data-plantillas='@json($plantillasJson)' class="{{ $select }}" required>
                                    <option value="" disabled @selected(!old('mensaje_predeterminado_id'))>Selecciona una plantilla...
                                    </option>
                                    @foreach ($plantillasActivas as $plantilla)
                                        <option value="{{ $plantilla->id }}" @selected((string) old('mensaje_predeterminado_id') === (string) $plantilla->id)>
                                            {{ $plantilla->titulo }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="aviso_nivel" class="block mb-2 text-sm font-medium text-white/90">
                                    Nivel de alerta
                                </label>
                                <select id="aviso_nivel" name="nivel" class="{{ $select }}" required>
                                    @foreach (\App\Models\Tickets\TicketAviso::NIVELES as $nivel)
                                        <option value="{{ $nivel }}" @selected(old('nivel', \App\Models\Tickets\TicketAviso::NIVEL_WARNING) === $nivel)>
                                            {{ \App\Models\Tickets\TicketAviso::estiloNivel($nivel)['etiqueta'] }}
                                            ({{ $nivel }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="aviso_mensaje" class="block mb-2 text-sm font-medium text-white/90">
                                Mensaje a mostrar al funcionario
                            </label>
                            <textarea id="aviso_mensaje" name="mensaje" rows="3" maxlength="300" required
                                placeholder="Seleccioná una plantilla o ajustá el texto del aviso (máximo 300 caracteres)..."
                                class="{{ $input }}">{{ old('mensaje') }}</textarea>
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                <label for="aviso_expira_at" class="text-sm font-medium text-white/90">
                                    Fecha y hora de caducidad
                                </label>
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" data-atajo-expira="24h"
                                        class="px-3 py-1 rounded-lg text-xs font-semibold bg-white/10 hover:bg-white/20 border border-white/15 text-white/90 transition-colors cursor-pointer">
                                        +24 horas
                                    </button>
                                    <button type="button" data-atajo-expira="48h"
                                        class="px-3 py-1 rounded-lg text-xs font-semibold bg-white/10 hover:bg-white/20 border border-white/15 text-white/90 transition-colors cursor-pointer">
                                        +48 horas
                                    </button>
                                    <button type="button" data-atajo-expira="finde"
                                        class="px-3 py-1 rounded-lg text-xs font-semibold bg-white/10 hover:bg-white/20 border border-white/15 text-white/90 transition-colors cursor-pointer">
                                        Fin de semana
                                    </button>
                                </div>
                            </div>
                            <input type="datetime-local" id="aviso_expira_at" name="expira_at"
                                value="{{ old('expira_at', now()->addDay()->format('Y-m-d\TH:i')) }}"
                                class="{{ $input }} [color-scheme:dark]" required>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit"
                                class="px-6 py-3 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-bold transition-colors cursor-pointer">
                                Publicar aviso
                            </button>
                        </div>
                    </form>
                @endif
            </section>
        @elseif ($seccion === 'plantillas')
            @php
                $limitePlantillasAlcanzado =
                    $plantillas->count() >= \App\Models\Tickets\MensajePredeterminado::MAX_PLANTILLAS;
            @endphp

            <section class="bg-slate-900/60 border border-white/10 rounded-2xl p-6 shadow-xl space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-bold text-white">
                        Plantillas registradas ({{ $plantillas->count() }} /
                        {{ \App\Models\Tickets\MensajePredeterminado::MAX_PLANTILLAS }})
                    </h2>
                    <span
                        class="text-xs px-2.5 py-1 rounded-full border {{ $limitePlantillasAlcanzado ? 'bg-amber-500/20 text-amber-300 border-amber-400/40' : 'bg-emerald-500/20 text-emerald-300 border-emerald-400/40' }}">
                        {{ $limitePlantillasAlcanzado ? 'Límite alcanzado' : 'Espacio disponible' }}
                    </span>
                </div>

                @if ($limitePlantillasAlcanzado)
                    <div class="p-4 rounded-xl bg-amber-500/10 border border-amber-400/30 text-sm text-amber-200">
                        Alcanzaste el máximo de {{ \App\Models\Tickets\MensajePredeterminado::MAX_PLANTILLAS }} plantillas
                        guardadas. Podés editar o activar/desactivar las existentes.
                    </div>
                @else
                    <form action="{{ route('tickets.mensajes-predeterminados.store') }}" method="POST"
                        class="p-4 rounded-xl bg-white/5 border border-white/10 space-y-4">
                        @csrf
                        <h3 class="text-sm font-bold text-white">Nueva plantilla</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="md:col-span-2">
                                <label for="plantilla_titulo"
                                    class="block mb-1.5 text-xs font-medium text-white/80">Título</label>
                                <input type="text" id="plantilla_titulo" name="titulo" maxlength="255" required
                                    value="{{ old('titulo') }}" placeholder="Ej. Stock bajo de hojas A4"
                                    class="{{ $input }} !py-2.5 text-sm">
                            </div>
                            <div>
                                <label for="plantilla_nivel" class="block mb-1.5 text-xs font-medium text-white/80">Nivel
                                    de importancia</label>
                                <select id="plantilla_nivel" name="nivel" class="{{ $select }} !py-2.5 text-sm"
                                    required>
                                    @foreach (\App\Models\Tickets\TicketAviso::NIVELES as $nivel)
                                        <option value="{{ $nivel }}" @selected(old('nivel', \App\Models\Tickets\TicketAviso::NIVEL_WARNING) === $nivel)>
                                            {{ \App\Models\Tickets\TicketAviso::estiloNivel($nivel)['etiqueta'] }}
                                            ({{ $nivel }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label for="plantilla_mensaje" class="block mb-1.5 text-xs font-medium text-white/80">Mensaje
                                base</label>
                            <input type="text" id="plantilla_mensaje" name="mensaje" maxlength="300" required
                                value="{{ old('mensaje') }}" placeholder="Texto predeterminado (máx. 300 caracteres)"
                                class="{{ $input }} !py-2.5 text-sm">
                        </div>
                        <div class="flex justify-end">
                            <button type="submit"
                                class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold transition-colors cursor-pointer">
                                Guardar plantilla
                            </button>
                        </div>
                    </form>
                @endif

                <div class="space-y-3">
                    @forelse ($plantillas as $plantilla)
                        @php
                            $estilo = \App\Models\Tickets\TicketAviso::estiloNivel($plantilla->nivel);
                        @endphp
                        <div
                            class="rounded-xl bg-white/5 border border-white/10 p-4 space-y-3 {{ $plantilla->activo ? '' : 'opacity-65' }}">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="space-y-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-bold text-white">{{ $plantilla->titulo }}</span>
                                        <span
                                            class="px-2 py-0.5 rounded-md text-[11px] font-bold uppercase border {{ $estilo['badge'] }}">
                                            {{ $estilo['etiqueta'] }}
                                        </span>
                                        <span
                                            class="px-2 py-0.5 rounded-md text-[11px] font-semibold border {{ $plantilla->activo ? 'bg-emerald-500/20 text-emerald-300 border-emerald-400/30' : 'bg-white/10 text-white/60 border-white/20' }}">
                                            {{ $plantilla->activo ? 'Activa' : 'Inactiva' }}
                                        </span>
                                    </div>
                                    <p class="text-sm text-white/75 break-words">{{ $plantilla->mensaje }}</p>
                                </div>

                                <form action="{{ route('tickets.mensajes-predeterminados.toggle', $plantilla) }}"
                                    method="POST" class="shrink-0">
                                    @csrf
                                    <button type="submit"
                                        class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-white/20 bg-white/5 hover:bg-white/15 text-white transition-colors cursor-pointer">
                                        {{ $plantilla->activo ? 'Desactivar' : 'Activar' }}
                                    </button>
                                </form>
                            </div>

                            <details class="pt-2 border-t border-white/10">
                                <summary
                                    class="text-xs font-semibold text-blue-300 hover:text-blue-200 cursor-pointer select-none">
                                    Editar plantilla
                                </summary>
                                <form action="{{ route('tickets.mensajes-predeterminados.update', $plantilla) }}"
                                    method="POST" class="mt-3 space-y-3">
                                    @csrf
                                    @method('PATCH')
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                        <input type="text" name="titulo" value="{{ $plantilla->titulo }}"
                                            maxlength="255" required
                                            class="{{ $input }} !py-2 text-sm md:col-span-2">
                                        <select name="nivel" class="{{ $select }} !py-2 text-sm" required>
                                            @foreach (\App\Models\Tickets\TicketAviso::NIVELES as $nivel)
                                                <option value="{{ $nivel }}" @selected($plantilla->nivel === $nivel)>
                                                    {{ \App\Models\Tickets\TicketAviso::estiloNivel($nivel)['etiqueta'] }}
                                                    ({{ $nivel }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <input type="text" name="mensaje" value="{{ $plantilla->mensaje }}"
                                        maxlength="300" required class="{{ $input }} !py-2 text-sm">
                                    <div class="flex justify-end">
                                        <button type="submit"
                                            class="px-3.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold transition-colors cursor-pointer">
                                            Guardar cambios
                                        </button>
                                    </div>
                                </form>
                            </details>
                        </div>
                    @empty
                        <p class="text-sm text-white/60">No hay plantillas registradas.</p>
                    @endforelse
                </div>
            </section>
        @else
            <!-- Historial reciente de avisos (paginado de 10 en 10) -->
            <section class="bg-slate-900/60 border border-white/10 rounded-2xl shadow-xl overflow-hidden">
                <div class="p-6 pb-4">
                    <h2 class="text-lg font-bold text-white">Últimos avisos establecidos</h2>
                </div>

                @if ($avisosHistorial->isEmpty())
                    <div class="px-6 pb-6">
                        <p class="text-sm text-white/60 bg-white/5 border border-white/10 rounded-xl p-4">
                            Aún no se han publicado avisos en el sistema.
                        </p>
                    </div>
                @else
                    <div class="px-6 pb-6 space-y-3">
                        @foreach ($avisosHistorial as $aviso)
                            @php
                                $estilo = \App\Models\Tickets\TicketAviso::estiloNivel($aviso->nivel);
                            @endphp
                            <div
                                class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-xl bg-white/5 border border-white/10 text-sm">
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span
                                            class="px-2 py-0.5 rounded-md text-[11px] font-bold uppercase border {{ $estilo['badge'] }}">
                                            {{ $estilo['etiqueta'] }}
                                        </span>
                                        <span class="text-xs text-white/60">
                                            Plantilla: {{ $aviso->plantilla?->titulo ?? 'Sin plantilla' }}
                                        </span>
                                    </div>
                                    <p class="text-white/90 break-words">{{ $aviso->mensaje }}</p>
                                    <p class="text-xs text-white/50">
                                        Publicado por {{ $aviso->publicadoPor?->name ?? 'Sistema' }} el
                                        {{ $aviso->created_at?->format('d/m/Y H:i') }}
                                        · Expiraba {{ $aviso->expira_at->format('d/m/Y H:i') }}
                                    </p>
                                </div>
                                <div class="shrink-0">
                                    @if ($aviso->estaVigente())
                                        <span
                                            class="inline-block text-xs px-2.5 py-1 rounded-md bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 font-semibold">
                                            Vigente
                                        </span>
                                    @elseif ($aviso->desactivado_at)
                                        <span
                                            class="inline-block text-xs px-2.5 py-1 rounded-md bg-white/10 text-white/70 border border-white/15">
                                            Desactivado {{ $aviso->desactivado_at->format('d/m/Y H:i') }}
                                            @if ($aviso->desactivadoPor)
                                                ({{ $aviso->desactivadoPor->name }})
                                            @endif
                                        </span>
                                    @else
                                        <span
                                            class="inline-block text-xs px-2.5 py-1 rounded-md bg-amber-500/15 text-amber-200 border border-amber-400/30">
                                            Expirado
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @include('layouts.pagination', ['paginator' => $avisosHistorial])
                @endif
            </section>
        @endif
    </div>
@endsection

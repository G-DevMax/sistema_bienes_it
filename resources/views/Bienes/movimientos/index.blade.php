@extends('layouts.app')

@section('title', 'Gestión de Movimientos')

@section('content')
    @php
        $badgesTipo = [
            'ingreso' => 'bg-green-500/20 text-green-400 border-green-500/30',
            'prestamo' => 'bg-[#FEDB39]/20 text-[#FEDB39] border-[#FEDB39]/30',
            'transferencia' => 'bg-purple-500/20 text-purple-300 border-purple-500/30',
            'devolucion' => 'bg-blue-600/20 text-[#1CD6CE] border-[#1CD6CE]/30',
            'baja' => 'bg-[#D61C4E]/20 text-[#ff5c86] border-[#D61C4E]/30',
        ];
        $filtroTipo = request('tipo');
        $soloPendientes = request()->boolean('pendientes');
    @endphp
    <div class="w-full max-w-7xl animate-fade-in-up">
        <!-- Encabezado y Acción Principal -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6 sm:mb-8">
            <div>
                <h1
                    class="text-2xl sm:text-3xl font-bold bg-gradient-to-r from-blue-400 to-indigo-300 bg-clip-text text-transparent">
                    Movimientos
                </h1>
                <p class="text-sm sm:text-base text-white/70 mt-1">Controla los préstamos, transferencias, devoluciones y
                    bajas de bienes</p>
            </div>
            @can('bienes.crear')
                <a href="{{ route('movimientos.create') }}"
                    class="w-full md:w-auto inline-flex items-center justify-center px-6 py-3 bg-gradient-to-r from-blue-500 to-indigo-500 hover:opacity-90 text-white font-bold rounded-xl shadow-[0_0_15px_rgba(59,130,246,0.3)] hover:shadow-[0_0_25px_rgba(59,130,246,0.5)] transition-all gap-2 group">
                    <svg class="w-5 h-5 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Nuevo Movimiento
                </a>
            @endcan
        </div>

        <div>
            @include('layouts.alerts')
        </div>
        <div class="mb-2">
            <x-barra_de_busqueda placeholder="Buscar por item o funcionario"></x-barra_de_busqueda>
        </div>

        <!-- Filtros -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-2.5 mb-4">
            <div class="flex flex-nowrap md:flex-wrap overflow-x-auto items-center gap-2 pb-1 md:pb-0">
                <a href="{{ route('movimientos.index', array_filter(['pendientes' => $soloPendientes ? 1 : null])) }}"
                    class="shrink-0 whitespace-nowrap px-4 py-1.5 rounded-full text-sm border transition-all {{ !$filtroTipo ? 'bg-white/15 border-white/30 text-white font-medium' : 'border-white/10 text-white/60 hover:text-white hover:bg-white/5' }}">Todos</a>
                @foreach (\App\Models\Bienes\movimientos::ETIQUETAS as $valor => $etiqueta)
                    <a href="{{ route('movimientos.index', array_filter(['tipo' => $valor, 'pendientes' => $soloPendientes ? 1 : null])) }}"
                        class="shrink-0 whitespace-nowrap px-4 py-1.5 rounded-full text-sm border transition-all {{ $filtroTipo === $valor ? 'bg-white/15 border-white/30 text-white font-medium' : 'border-white/10 text-white/60 hover:text-white hover:bg-white/5' }}">{{ $etiqueta }}</a>
                @endforeach
            </div>
            <a href="{{ route('movimientos.index', array_filter(['tipo' => $filtroTipo, 'pendientes' => $soloPendientes ? null : 1])) }}"
                class="w-full md:w-auto shrink-0 justify-center px-4 py-2 md:py-1.5 rounded-xl md:rounded-full text-sm border transition-all inline-flex items-center gap-2 {{ $soloPendientes ? 'bg-[#FEDB39]/20 border-[#FEDB39]/40 text-[#FEDB39]' : 'border-white/10 text-white/70 hover:text-white hover:bg-white/5' }}">
                <span class="w-2 h-2 rounded-full {{ $soloPendientes ? 'bg-[#FEDB39]' : 'bg-white/30' }}"></span>
                Solo pendientes de devolución
            </a>
        </div>

        <!-- Contenedor responsive: Tabla (escritorio) + Tarjetas (móvil) -->
        <div
            class="md:bg-white/5 md:backdrop-blur-xl md:border md:border-white/10 md:rounded-2xl md:shadow-[0_0_40px_rgba(0,0,0,0.3)] md:overflow-hidden">
            <!-- Vista tabla (escritorio) -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-blue-600/10 border-b border-white/10 text-[#1CD6CE]">
                            <th class="px-6 py-4 font-semibold">ID</th>
                            <th class="px-6 py-4 font-semibold">Item</th>
                            <th class="px-6 py-4 font-semibold">Funcionario</th>
                            <th class="px-6 py-4 font-semibold">Tipo</th>
                            <th class="px-6 py-4 font-semibold">Cantidad</th>
                            <th class="px-6 py-4 font-semibold">Fecha</th>
                            <th class="px-6 py-4 font-semibold">Situación</th>
                            <th class="px-6 py-4 font-semibold text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5 text-white/90">
                        @forelse ($movimientos as $movimiento)
                            @php
                                $esLote = $movimiento->esLote();
                                $itemsLote = $movimiento->movimientosLote();
                                $anulado = $movimiento->estaAnuladoLote();
                                $pendiente = $movimiento->cantidadPendienteLote();
                                $cantidadTotal = $movimiento->cantidadTotalLote();
                                $vencido = $movimiento->estaVencidoLote();
                            @endphp
                            <tr class="hover:bg-white/5 transition-colors group {{ $anulado ? 'opacity-50' : '' }}">
                                <td class="px-6 py-4 font-medium text-white/50 whitespace-nowrap">
                                    #{{ $movimiento->id }}
                                    @if ($esLote)
                                        <span
                                            class="mt-1 inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-indigo-500/20 text-indigo-300 border border-indigo-400/30">
                                            Lote · {{ $itemsLote->count() }} ítems
                                        </span>
                                    @endif
                                    @if ($movimiento->movimiento_origen_id)
                                        <span class="block text-xs text-white/40 mt-0.5">
                                            {{ $esLote ? 'de lote' : 'de' }} #{{ $movimiento->movimiento_origen_id }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @if ($esLote)
                                        <ul class="space-y-1">
                                            @foreach ($itemsLote as $itemMov)
                                                <li class="leading-snug">
                                                    <span class="{{ $itemMov->estaAnulado() ? 'line-through' : '' }}">
                                                        <span class="text-white/55 font-mono text-xs mr-1">{{ $itemMov->cantidad }}×</span>{{ $itemMov->item->descripcion ?? 'Desconocido' }}
                                                    </span>
                                                    <span class="block text-xs text-white/45 font-mono">{{ $itemMov->item?->codigoMostrar() }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <span
                                            class="{{ $anulado ? 'line-through' : '' }}">{{ $movimiento->item->descripcion ?? 'Desconocido' }}</span>
                                        <span
                                            class="block text-xs text-white/50 font-mono">{{ $movimiento->item?->codigoMostrar() }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">{{ $movimiento->funcionario->nombre ?? '— Informática —' }}</td>
                                <td class="px-6 py-4">
                                    <span
                                        class="px-3 py-1 rounded-full text-xs font-medium border {{ $badgesTipo[$movimiento->tipo_movimiento] ?? 'bg-white/10 border-white/20' }}">
                                        {{ $movimiento->etiquetaTipo() }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 font-semibold">{{ $cantidadTotal }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    {{ $movimiento->fecha_movimiento->format('d/m/Y H:i') }}
                                    @if ($movimiento->fecha_devolucion_prevista)
                                        <span class="block text-xs text-white/50">Devolver:
                                            {{ $movimiento->fecha_devolucion_prevista->format('d/m/Y') }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if ($anulado)
                                        <span
                                            class="px-2 py-0.5 rounded-md text-xs bg-white/10 text-white/60 border border-white/20">Anulado</span>
                                    @elseif ($movimiento->esEntrega())
                                        @if ($pendiente === 0)
                                            <span
                                                class="px-2 py-0.5 rounded-md text-xs bg-green-500/15 text-green-400 border border-green-500/30">Cerrado</span>
                                        @elseif ($movimiento->tipo_movimiento === \App\Models\Bienes\movimientos::TRANSFERENCIA)
                                            <span
                                                class="px-2 py-0.5 rounded-md text-xs bg-purple-500/20 text-purple-300 border border-purple-500/30">Transferido</span>
                                        @elseif ($vencido)
                                            <span
                                                class="px-2 py-0.5 rounded-md text-xs bg-[#D61C4E]/20 text-[#ff5c86] border border-[#D61C4E]/40 animate-pulse">Vencido
                                                · {{ $pendiente }} pend.</span>
                                        @else
                                            <span
                                                class="px-2 py-0.5 rounded-md text-xs bg-[#FEDB39]/15 text-[#FEDB39] border border-[#FEDB39]/30">{{ $pendiente }}
                                                pendiente(s)</span>
                                        @endif
                                    @else
                                        <span class="text-white/40 text-xs">Registrado</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        @can('bienes.crear')
                                            @if (!$anulado && $pendiente > 0)
                                                <a href="{{ route('movimientos.show', $movimiento->id) }}#devolucion"
                                                    class="whitespace-nowrap px-3 py-1.5 text-xs font-semibold rounded-lg bg-blue-600/20 text-[#1CD6CE] border border-[#1CD6CE]/30 hover:bg-blue-600/25 transition-colors">
                                                    {{ $esLote ? 'Devolver lote' : 'Devolver' }}
                                                </a>
                                            @endif
                                        @endcan
                                        <a href="{{ route('movimientos.show', $movimiento->id) }}"
                                            class="p-2 text-white/60 hover:text-white hover:bg-white/10 rounded-lg transition-colors"
                                            title="Ver detalle">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z">
                                                </path>
                                            </svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-white/50">
                                    No hay movimientos registrados con estos filtros.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Vista tarjetas independientes (móvil) -->
            <div class="md:hidden space-y-3">
                @forelse ($movimientos as $movimiento)
                    @php
                        $esLote = $movimiento->esLote();
                        $itemsLote = $movimiento->movimientosLote();
                        $anulado = $movimiento->estaAnuladoLote();
                        $pendiente = $movimiento->cantidadPendienteLote();
                        $cantidadTotal = $movimiento->cantidadTotalLote();
                        $vencido = $movimiento->estaVencidoLote();
                    @endphp
                    <article
                        class="bg-slate-900/70 border border-white/10 rounded-2xl p-4 shadow-xl space-y-3 {{ $anulado ? 'opacity-60' : '' }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-mono text-white/50">
                                    #{{ $movimiento->id }}
                                    @if ($movimiento->movimiento_origen_id)
                                        · {{ $esLote ? 'de lote' : 'de' }} #{{ $movimiento->movimiento_origen_id }}
                                    @endif
                                </span>
                                @if ($esLote)
                                    <span
                                        class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-indigo-500/20 text-indigo-300 border border-indigo-400/30">
                                        Lote · {{ $itemsLote->count() }} ítems
                                    </span>
                                @endif
                                <span
                                    class="px-2.5 py-0.5 rounded-full text-[11px] font-medium border {{ $badgesTipo[$movimiento->tipo_movimiento] ?? 'bg-white/10 border-white/20' }}">
                                    {{ $movimiento->etiquetaTipo() }}
                                </span>
                            </div>

                            @if ($anulado)
                                <span
                                    class="px-2 py-0.5 rounded-md text-[11px] bg-white/10 text-white/60 border border-white/20">Anulado</span>
                            @elseif ($movimiento->esEntrega())
                                @if ($pendiente === 0)
                                    <span
                                        class="px-2 py-0.5 rounded-md text-[11px] bg-green-500/15 text-green-400 border border-green-500/30">Cerrado</span>
                                @elseif ($movimiento->tipo_movimiento === \App\Models\Bienes\movimientos::TRANSFERENCIA)
                                    <span
                                        class="px-2 py-0.5 rounded-md text-[11px] bg-purple-500/20 text-purple-300 border border-purple-500/30">Transferido</span>
                                @elseif ($vencido)
                                    <span
                                        class="px-2 py-0.5 rounded-md text-[11px] bg-[#D61C4E]/20 text-[#ff5c86] border border-[#D61C4E]/40">Vencido
                                        · {{ $pendiente }} pend.</span>
                                @else
                                    <span
                                        class="px-2 py-0.5 rounded-md text-[11px] bg-[#FEDB39]/15 text-[#FEDB39] border border-[#FEDB39]/30">{{ $pendiente }}
                                        pend.</span>
                                @endif
                            @else
                                <span class="text-white/45 text-[11px]">Registrado</span>
                            @endif
                        </div>

                        <div>
                            @if ($esLote)
                                <ul class="space-y-1.5">
                                    @foreach ($itemsLote as $itemMov)
                                        <li>
                                            <p class="text-sm font-bold text-white break-words {{ $itemMov->estaAnulado() ? 'line-through' : '' }}">
                                                <span class="text-white/55 font-mono text-xs mr-1">{{ $itemMov->cantidad }}×</span>{{ $itemMov->item->descripcion ?? 'Desconocido' }}
                                            </p>
                                            @if ($itemMov->item?->codigoMostrar())
                                                <p class="text-xs font-mono text-white/50">{{ $itemMov->item->codigoMostrar() }}</p>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <h2 class="text-base font-bold text-white break-words {{ $anulado ? 'line-through' : '' }}">
                                    {{ $movimiento->item->descripcion ?? 'Desconocido' }}
                                </h2>
                                @if ($movimiento->item?->codigoMostrar())
                                    <p class="text-xs font-mono text-white/50 mt-0.5">{{ $movimiento->item->codigoMostrar() }}
                                    </p>
                                @endif
                            @endif
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-xs text-white/75 pt-1">
                            <div class="col-span-2">
                                <span class="text-white/45">Funcionario:</span>
                                <span class="text-white font-medium">{{ $movimiento->funcionario->nombre ?? '— Informática —' }}</span>
                            </div>
                            <div>
                                <span class="text-white/45">Cantidad:</span>
                                <span class="text-white font-semibold">{{ $cantidadTotal }}</span>
                            </div>
                            <div class="text-right">
                                <span class="text-white/75">{{ $movimiento->fecha_movimiento->format('d/m/Y H:i') }}</span>
                            </div>
                            @if ($movimiento->fecha_devolucion_prevista)
                                <div class="col-span-2 text-white/55">
                                    Devolución prevista: {{ $movimiento->fecha_devolucion_prevista->format('d/m/Y') }}
                                </div>
                            @endif
                        </div>

                        <div class="pt-3 border-t border-white/10 flex items-center justify-end gap-2">
                            @can('bienes.crear')
                                @if (!$anulado && $pendiente > 0)
                                    <a href="{{ route('movimientos.show', $movimiento->id) }}#devolucion"
                                        class="px-3.5 py-2 text-xs font-semibold rounded-xl bg-blue-600/20 text-[#1CD6CE] border border-[#1CD6CE]/30 hover:bg-blue-600/30 transition-colors">
                                        {{ $esLote ? 'Devolver lote' : 'Devolver' }}
                                    </a>
                                @endif
                            @endcan
                            <a href="{{ route('movimientos.show', $movimiento->id) }}"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-white/5 text-white border border-white/15 hover:bg-white/10 transition-colors">
                                <span>Ver detalle</span>
                                <svg class="w-3.5 h-3.5 text-white/60" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 5l7 7-7 7"></path>
                                </svg>
                            </a>
                        </div>
                    </article>
                @empty
                    <div
                        class="bg-slate-900/70 border border-white/10 rounded-2xl p-8 text-center text-white/50 text-sm">
                        No hay movimientos registrados con estos filtros.
                    </div>
                @endforelse
            </div>

            <div class="mt-2 md:mt-0 [&>div]:border-t-0 md:[&>div]:border-t">
                @include('layouts.pagination', ['paginator' => $movimientos])
            </div>
        </div>

        <!-- Botón para descargar registro de cambios -->
        <div class="mt-6 sm:mt-8 flex justify-end">
            <button type="button" onclick="document.getElementById('modalInforme').classList.remove('hidden')"
                class="w-full sm:w-auto justify-center px-5 py-2.5 bg-white/5 hover:bg-white/10 border border-white/20 rounded-xl text-white/85 hover:text-white transition-all flex items-center gap-2 cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                </svg>
                Descargar Informe de Movimientos
            </button>
        </div>

        <!-- Modal de informe de movimientos -->
        <div id="modalInforme"
            class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div
                class="bg-[#0b1329] border border-white/10 rounded-2xl p-5 sm:p-6 w-full max-w-md max-h-[90vh] overflow-y-auto shadow-2xl animate-fade-in-up">
                <h3 class="text-xl font-bold text-white mb-3">Descargar Informe de Movimientos</h3>
                <p class="text-sm text-white/60 mb-5">Seleccione el rango de fechas para descargar los registros en
                    formato Excel (.xlsx).</p>

                <form action="{{ route('movimientos.informe') }}" method="GET">
                    <div class="space-y-4 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-white/90 mb-1">Fecha de Inicio</label>
                            <input type="date" name="fecha_desde" required min="2026-01-01"
                                class="w-full px-4 py-2.5 bg-white/5 border border-white/20 rounded-xl text-white focus:border-blue-400 focus:ring-1 focus:ring-blue-400 outline-none">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-white/90 mb-1">Fecha de Fin</label>
                            <input type="date" name="fecha_hasta" required min="2026-01-01"
                                value="{{ date('Y-m-d') }}"
                                class="w-full px-4 py-2.5 bg-white/5 border border-white/20 rounded-xl text-white focus:border-blue-400 focus:ring-1 focus:ring-blue-400 outline-none">
                        </div>
                        <div>
                            <label for="tipo_movimiento" class="block text-sm font-medium text-white/90 mb-1">Tipo de
                                Movimiento</label>
                            <select name="tipo_movimiento" id="tipo_movimiento" required
                                class="w-full px-4 py-2.5 bg-white/5 border border-white/20 rounded-xl text-white focus:border-blue-400 focus:ring-1 focus:ring-blue-400 outline-none">
                                <option value="" selected disabled>Seleccione el tipo de movimiento</option>
                                <option value="Transferencia">Transferencia</option>
                                <option value="Prestamo">Prestamo</option>
                            </select>
                        </div>
                        <div>
                            <label for="funcionario"
                                class="block text-sm font-medium text-white/90 mb-1">Funcionario</label>
                            <select name="funcionario" id="funcionario" required data-sort="none"
                                class="searchable-select w-full px-4 py-2.5 bg-white/5 border border-white/20 rounded-xl text-white focus:border-blue-400 focus:ring-1 focus:ring-blue-400 outline-none appearance-none">
                                <option value="todos" selected>Todos los funcionarios</option>
                                @foreach ($funcionarios as $funcionario)
                                    <option value="{{ $funcionario->id }}">{{ $funcionario->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row justify-end gap-2.5">
                        <button type="button" onclick="document.getElementById('modalInforme').classList.add('hidden')"
                            class="w-full sm:w-auto px-4 py-2.5 rounded-xl text-white/75 border border-white/15 hover:bg-white/10 transition-colors cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit"
                            onclick="setTimeout(() => {
                                document.getElementById('modalInforme').classList.add('hidden');
                                const f = this.closest('form');
                                if (f) {
                                    f.dataset.submitting = 'false';
                                    const btn = this;
                                    btn.disabled = false;
                                    btn.classList.remove('opacity-50', 'cursor-not-allowed');
                                    btn.innerText = 'Descargar Informe';
                                }
                            }, 1000)"
                            class="w-full sm:w-auto px-4 py-2.5 bg-blue-600 hover:bg-blue-500 rounded-xl text-white font-semibold shadow-lg shadow-blue-500/20 transition-all cursor-pointer">
                            Descargar Informe
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

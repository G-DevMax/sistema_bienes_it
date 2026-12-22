@extends('layouts.app')

@section('title', 'Gestión de Items')

@section('content')
    <div class="w-full animate-fade-in-up">
        <!-- Encabezado de la página -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 sm:mb-8 gap-4 w-full">
            <div>
                <h1
                    class="text-2xl sm:text-3xl font-bold bg-gradient-to-r from-blue-400 to-indigo-300 bg-clip-text text-transparent">
                    Inventario de Items
                </h1>
                <p class="text-sm sm:text-base text-white/70 mt-1">Gestiona el inventario de bienes del Departamento de IT
                </p>
            </div>
            @can('bienes.crear')
                <a href="{{ route('items.create') }}"
                    class="w-full sm:w-auto justify-center bg-gradient-to-r from-blue-500 to-indigo-500 hover:opacity-90 text-white px-5 py-2.5 rounded-xl font-bold shadow-[0_0_15px_rgba(59,130,246,0.3)] hover:shadow-[0_0_25px_rgba(59,130,246,0.5)] transition-all inline-flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 6v6m0 0v6m0-6h6m-6 0H6">
                        </path>
                    </svg>
                    Nuevo Item
                </a>
            @endcan
        </div>

        <!-- Mensaje de alertas -->
        <div>
            @include('layouts.alerts')
        </div>

        <div class="w-full flex items-center mb-2">
            <x-barra_de_busqueda placeholder="Buscar un item por descripción o código patrimonial..." />
        </div>

        <!-- Contenedor responsive: Tabla (escritorio) + Tarjetas (móvil) -->
        <div
            class="md:bg-white/5 md:backdrop-blur-xl md:border md:border-white/10 md:rounded-2xl md:overflow-hidden md:shadow-[0_0_40px_rgba(0,0,0,0.3)]">
            <!-- Vista tabla (escritorio) -->
            <div class="hidden md:block overflow-x-auto min-h-[380px]">
                <table class="w-full text-left text-sm text-white/80 whitespace-nowrap">
                    <thead class="bg-white/5 text-white uppercase text-xs font-semibold border-b border-white/10">
                        <tr>
                            <th scope="col" class="px-6 py-5 text-center">ID</th>
                            <th scope="col" class="px-6 py-5 text-center">Descripción</th>
                            <th scope="col" class="px-6 py-5 text-center">Categoría</th>
                            <th scope="col" class="px-6 py-5 text-center">Codigo Patrimonial</th>
                            <th scope="col" class="px-6 py-5 text-center" title="Disponible en Informática / Total">Stock
                            </th>
                            <th scope="col" class="px-6 py-5 text-center">Estado</th>
                            <th scope="col" class="px-6 py-5 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5 text-center">
                        @forelse ($items as $item)
                            @php
                                $r = $resumen[$item->id] ?? ['prestados' => 0, 'transferidos' => 0, 'inservibles' => 0];
                                $badge = match ($item->estado_id) {
                                    1 => 'bg-green-500/20 text-green-400 border-green-500/40',
                                    2 => 'bg-purple-500/20 text-purple-300 border-purple-500/40',
                                    3 => 'bg-yellow-500/20 text-yellow-300 border-yellow-500/40',
                                    4 => 'bg-red-500/20 text-red-400 border-red-500/40',
                                    default => 'bg-gray-500/20 text-gray-300 border-gray-500/40',
                                };
                            @endphp
                            <tr class="hover:bg-white/5 transition-colors group">
                                <td class="px-6 py-4 font-medium text-white/50">#{{ $item->id }}</td>
                                <td class="px-6 py-4 text-white font-medium">{{ $item->descripcion }}</td>
                                <td class="px-6 py-4">
                                    <span
                                        class="px-3 py-1 rounded-full text-xs font-medium bg-white/10 text-white border border-white/20">
                                        {{ $item->categoria->nombre ?? '—' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-white">
                                    @if ($item->esSerializado())
                                        <span class="font-mono">{{ $item->codigo_patrimonial }}</span>
                                    @else
                                        <span
                                            class="px-2 py-0.5 rounded-md text-xs bg-white/5 text-white/50 border border-white/10">No
                                            aplica</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-white">
                                    <span
                                        class="font-bold text-lg {{ $item->stock_disponible > 0 ? 'text-[#1CD6CE]' : 'text-[#D61C4E]' }}">{{ $item->stock_disponible }}</span>
                                    <span class="text-white/40">/ {{ $item->stock_total }}</span>
                                </td>
                                <td class="px-6 py-4 text-white">
                                    @if ($item->esSerializado())
                                        <span class="px-3 py-1 rounded-full text-xs font-medium border {{ $badge }}">
                                            {{ $item->estado->estado ?? 'Estado Desconocido' }}
                                        </span>
                                    @else
                                        <div class="flex flex-wrap justify-center gap-1 text-xs">
                                            <span
                                                class="px-2 py-0.5 rounded-full bg-green-500/20 text-green-400 border border-green-500/30"
                                                title="Disponibles">{{ $item->stock_disponible }} disp.</span>
                                            @if ($r['prestados'] > 0)
                                                <span
                                                    class="px-2 py-0.5 rounded-full bg-yellow-500/20 text-yellow-300 border border-yellow-500/30"
                                                    title="Prestados">{{ $r['prestados'] }} prest.</span>
                                            @endif
                                            @if ($r['transferidos'] > 0)
                                                <span
                                                    class="px-2 py-0.5 rounded-full bg-purple-500/20 text-purple-300 border border-purple-500/30"
                                                    title="Transferidos">{{ $r['transferidos'] }} transf.</span>
                                            @endif
                                            @if ($r['inservibles'] > 0)
                                                <span
                                                    class="px-2 py-0.5 rounded-full bg-red-500/20 text-red-400 border border-red-500/30"
                                                    title="Dados de baja">{{ $r['inservibles'] }} baja</span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        @can('bienes.crear')
                                            @if ($item->stock_disponible > 0)
                                                <a href="{{ route('movimientos.create', ['item_id' => $item->id]) }}"
                                                    class="p-2 text-white/70 hover:text-blue-400 hover:bg-blue-400/10 rounded-lg transition-colors"
                                                    title="Prestar / Transferir">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
                                                    </svg>
                                                </a>
                                            @endif

                                            @unless ($item->esSerializado())
                                                <button type="button"
                                                    data-abrir-stock
                                                    data-stock-url="{{ route('items.ingresar-stock', $item->id) }}"
                                                    data-item-nombre="{{ $item->descripcion }}"
                                                    class="p-2 text-white/70 hover:text-green-400 hover:bg-green-500/10 rounded-lg transition-colors cursor-pointer"
                                                    title="Ingresar stock">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M12 4v16m8-8H4"></path>
                                                    </svg>
                                                </button>
                                            @endunless
                                        @endcan

                                        @can('bienes.editar')
                                            <a href="{{ route('items.edit', $item->id) }}"
                                                class="p-2 text-white/70 hover:text-blue-400 hover:bg-blue-400/10 rounded-lg transition-colors"
                                                title="Editar">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                                                    </path>
                                                </svg>
                                            </a>
                                        @endcan

                                        @can('bienes.eliminar')
                                            @if ($item->stock_disponible > 0)
                                                <a href="{{ route('movimientos.create', ['tipo' => 'baja', 'item_id' => $item->id]) }}"
                                                    class="p-2 text-white/70 hover:text-[#D61C4E] hover:bg-[#D61C4E]/10 rounded-lg transition-colors"
                                                    title="Dar de baja">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                                        </path>
                                                    </svg>
                                                </a>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-white/50">
                                    <div class="flex flex-col items-center justify-center">
                                        <svg class="w-12 h-12 mb-4 text-white/30" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4">
                                            </path>
                                        </svg>
                                        <p class="text-lg">No hay items registrados</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Vista tarjetas independientes (móvil) -->
            <div class="md:hidden space-y-3">
                @forelse ($items as $item)
                    @php
                        $r = $resumen[$item->id] ?? ['prestados' => 0, 'transferidos' => 0, 'inservibles' => 0];
                        $badge = match ($item->estado_id) {
                            1 => 'bg-green-500/20 text-green-400 border-green-500/40',
                            2 => 'bg-purple-500/20 text-purple-300 border-purple-500/40',
                            3 => 'bg-yellow-500/20 text-yellow-300 border-yellow-500/40',
                            4 => 'bg-red-500/20 text-red-400 border-red-500/40',
                            default => 'bg-gray-500/20 text-gray-300 border-gray-500/40',
                        };
                    @endphp
                    <article
                        class="bg-slate-900/70 border border-white/10 rounded-2xl p-4 shadow-xl space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <span class="text-xs font-mono text-white/45">#{{ $item->id }}</span>
                                    <span
                                        class="px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-white/10 text-white border border-white/15">
                                        {{ $item->categoria->nombre ?? '—' }}
                                    </span>
                                </div>
                                <h2 class="text-base font-bold text-white break-words">{{ $item->descripcion }}</h2>
                                <p class="text-xs text-white/55 mt-0.5 font-mono">
                                    {{ $item->esSerializado() ? 'Cód. ' . $item->codigo_patrimonial : 'Código: No aplica' }}
                                </p>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="block text-[10px] uppercase tracking-wider text-white/45">Stock</span>
                                <span
                                    class="font-bold text-lg {{ $item->stock_disponible > 0 ? 'text-[#1CD6CE]' : 'text-[#D61C4E]' }}">{{ $item->stock_disponible }}</span>
                                <span class="text-xs text-white/45">/ {{ $item->stock_total }}</span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 text-xs">
                            @if ($item->esSerializado())
                                <span class="px-2.5 py-0.5 rounded-full font-medium border {{ $badge }}">
                                    {{ $item->estado->estado ?? 'Estado Desconocido' }}
                                </span>
                            @else
                                <span
                                    class="px-2 py-0.5 rounded-full bg-green-500/20 text-green-400 border border-green-500/30">
                                    {{ $item->stock_disponible }} disp.
                                </span>
                                @if ($r['prestados'] > 0)
                                    <span
                                        class="px-2 py-0.5 rounded-full bg-yellow-500/20 text-yellow-300 border border-yellow-500/30">
                                        {{ $r['prestados'] }} prest.
                                    </span>
                                @endif
                                @if ($r['transferidos'] > 0)
                                    <span
                                        class="px-2 py-0.5 rounded-full bg-purple-500/20 text-purple-300 border border-purple-500/30">
                                        {{ $r['transferidos'] }} transf.
                                    </span>
                                @endif
                                @if ($r['inservibles'] > 0)
                                    <span
                                        class="px-2 py-0.5 rounded-full bg-red-500/20 text-red-400 border border-red-500/30">
                                        {{ $r['inservibles'] }} baja
                                    </span>
                                @endif
                            @endif
                        </div>

                        @if (auth()->user()?->can('bienes.crear') || auth()->user()?->can('bienes.editar') || auth()->user()?->can('bienes.eliminar'))
                            <div class="pt-3 border-t border-white/10 flex flex-wrap items-center justify-end gap-2">
                                @can('bienes.crear')
                                    @if ($item->stock_disponible > 0)
                                        <a href="{{ route('movimientos.create', ['item_id' => $item->id]) }}"
                                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold bg-blue-500/15 text-blue-300 border border-blue-400/25 hover:bg-blue-500/25 transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
                                            </svg>
                                            Mover
                                        </a>
                                    @endif

                                    @unless ($item->esSerializado())
                                        <button type="button" data-abrir-stock
                                            data-stock-url="{{ route('items.ingresar-stock', $item->id) }}"
                                            data-item-nombre="{{ $item->descripcion }}"
                                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold bg-green-500/15 text-green-300 border border-green-400/25 hover:bg-green-500/25 transition-colors cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M12 4v16m8-8H4"></path>
                                            </svg>
                                            + Stock
                                        </button>
                                    @endunless
                                @endcan

                                @can('bienes.editar')
                                    <a href="{{ route('items.edit', $item->id) }}"
                                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold bg-white/5 text-white/85 border border-white/15 hover:bg-white/10 transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                                            </path>
                                        </svg>
                                        Editar
                                    </a>
                                @endcan

                                @can('bienes.eliminar')
                                    @if ($item->stock_disponible > 0)
                                        <a href="{{ route('movimientos.create', ['tipo' => 'baja', 'item_id' => $item->id]) }}"
                                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold bg-[#D61C4E]/15 text-[#ff5c86] border border-[#D61C4E]/30 hover:bg-[#D61C4E]/25 transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                                </path>
                                            </svg>
                                            Baja
                                        </a>
                                    @endif
                                @endcan
                            </div>
                        @endif
                    </article>
                @empty
                    <div
                        class="bg-slate-900/70 border border-white/10 rounded-2xl p-8 text-center text-white/50 text-sm">
                        No hay items registrados
                    </div>
                @endforelse
            </div>

            <!-- Paginación -->
            <div class="mt-2 md:mt-0 [&>div]:border-t-0 md:[&>div]:border-t">
                @include('layouts.pagination', ['paginator' => $items])
            </div>
        </div>

        <div class="w-full flex justify-center items-center">
            <x-botones_secundarios href="{{ route('categorias.index') }}">
                Ir a Categorias
            </x-botones_secundarios>
        </div>
    </div>

    @can('bienes.crear')
        <!-- Modal único reutilizable para ingresar stock de ítems genéricos -->
        <dialog id="modal-ingresar-stock"
            class="bg-transparent backdrop:bg-slate-950/75 backdrop:backdrop-blur-sm p-0 m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl shadow-2xl border border-white/15">
            <div class="bg-slate-900 p-5 sm:p-6 text-white w-full space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="text-lg font-bold text-white">Ingresar stock</h3>
                    <button type="button" id="btn-cerrar-modal-stock" aria-label="Cerrar"
                        class="p-1.5 text-white/60 hover:text-white hover:bg-white/10 rounded-lg cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <p class="text-sm text-white/70">
                    Ingresar unidades de <strong id="modal-stock-item-nombre" class="text-white"></strong>
                </p>

                <form id="form-ingresar-stock" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="modal-stock-cantidad"
                            class="block text-xs font-medium text-white/75 mb-1.5">Cantidad</label>
                        <input type="number" id="modal-stock-cantidad" name="cantidad" min="1" value="1" required
                            class="w-full px-3.5 py-2.5 text-sm bg-white/5 border border-white/20 rounded-xl text-white focus:outline-none focus:border-blue-400">
                    </div>
                    <div>
                        <label for="modal-stock-obs"
                            class="block text-xs font-medium text-white/75 mb-1.5">Observaciones</label>
                        <input type="text" id="modal-stock-obs" name="observaciones"
                            placeholder="Observación (opcional)"
                            class="w-full px-3.5 py-2.5 text-sm bg-white/5 border border-white/20 rounded-xl text-white placeholder-white/40 focus:outline-none focus:border-blue-400">
                    </div>
                    <div class="flex flex-col-reverse sm:flex-row justify-end gap-2.5 pt-2">
                        <button type="button" id="btn-cancelar-modal-stock"
                            class="w-full sm:w-auto px-4 py-2.5 rounded-xl border border-white/15 text-white/80 hover:bg-white/10 text-sm font-semibold cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-sm font-bold shadow-md shadow-blue-600/30 cursor-pointer">
                            Ingresar
                        </button>
                    </div>
                </form>
            </div>
        </dialog>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const modal = document.getElementById('modal-ingresar-stock');
                const form = document.getElementById('form-ingresar-stock');
                const nombreEl = document.getElementById('modal-stock-item-nombre');
                const cantidadEl = document.getElementById('modal-stock-cantidad');
                const obsEl = document.getElementById('modal-stock-obs');
                if (!modal || !form) {
                    return;
                }

                document.querySelectorAll('[data-abrir-stock]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        form.action = btn.dataset.stockUrl || '';
                        if (nombreEl) {
                            nombreEl.textContent = btn.dataset.itemNombre || '';
                        }
                        if (cantidadEl) {
                            cantidadEl.value = '1';
                        }
                        if (obsEl) {
                            obsEl.value = '';
                        }
                        modal.showModal();
                    });
                });

                document.getElementById('btn-cerrar-modal-stock')?.addEventListener('click', () => modal.close());
                document.getElementById('btn-cancelar-modal-stock')?.addEventListener('click', () => modal.close());
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) {
                        modal.close();
                    }
                });
            });
        </script>
    @endcan
@endsection

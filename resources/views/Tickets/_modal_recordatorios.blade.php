<dialog id="modal-recordatorios"
    data-url-index="{{ route('tickets.recordatorios.index') }}"
    data-url-store="{{ route('tickets.recordatorios.store') }}"
    data-url-cerrar-base="{{ url('tickets/recordatorios') }}"
    class="bg-transparent backdrop:bg-black/60 backdrop:backdrop-blur-sm p-0 m-auto w-[95%] max-w-2xl rounded-2xl shadow-2xl border border-white/20">
    <div class="bg-slate-900 p-5 sm:p-6 text-white w-full max-h-[88vh] overflow-y-auto space-y-5">
        <div class="flex items-center justify-between gap-3 border-b border-white/10 pb-3">
            <div>
                <h3 class="text-xl font-bold text-amber-300">Recordatorios IT</h3>
                <p class="text-xs text-white/60">Pendientes de reposición de insumos o tareas importantes</p>
            </div>
            <button type="button" id="btn-cerrar-modal-recordatorios"
                class="p-1.5 text-white/60 hover:text-white hover:bg-white/10 rounded-lg transition-colors cursor-pointer"
                aria-label="Cerrar modal">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <div id="recordatorios-feedback" class="hidden rounded-xl border p-3 text-sm font-medium" role="alert"></div>

        <!-- Formulario rápido de creación -->
        <form id="form-recordatorio-rapido" data-ajax-form
            class="p-4 rounded-xl bg-white/5 border border-white/10 space-y-3">
            <h4 class="text-sm font-bold text-white">Nuevo recordatorio</h4>
            <div>
                <label for="rec-titulo" class="block mb-1 text-xs font-medium text-white/80">Título</label>
                <input type="text" id="rec-titulo" name="titulo" maxlength="150" required
                    placeholder="Ej. Reponer resmas de hojas A4 o pedir teclados USB"
                    class="w-full px-3.5 py-2.5 bg-white/5 border border-white/20 rounded-xl text-sm text-white placeholder-white/40 focus:outline-none focus:border-amber-400">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="rec-item" class="block mb-1 text-xs font-medium text-white/80">Ítem relacionado (opcional)</label>
                    <select id="rec-item" name="item_id"
                        class="w-full px-3.5 py-2.5 bg-slate-950 border border-white/20 rounded-xl text-sm text-white focus:outline-none focus:border-amber-400">
                        <option value="">Sin ítem específico</option>
                    </select>
                </div>
                <div>
                    <label for="rec-descripcion" class="block mb-1 text-xs font-medium text-white/80">Detalle (opcional)</label>
                    <input type="text" id="rec-descripcion" name="descripcion" maxlength="1000"
                        placeholder="Cantidad o nota rápida..."
                        class="w-full px-3.5 py-2.5 bg-white/5 border border-white/20 rounded-xl text-sm text-white placeholder-white/40 focus:outline-none focus:border-amber-400">
                </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" id="btn-guardar-recordatorio"
                    class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-sm font-bold transition-colors cursor-pointer">
                    Agregar recordatorio
                </button>
            </div>
        </form>

        <!-- Recordatorios vigentes -->
        <div class="space-y-2.5">
            <h4 class="text-sm font-bold text-white/90">Vigentes</h4>
            <div id="lista-recordatorios-vigentes" class="space-y-2.5">
                <p class="text-sm text-white/60">Cargando recordatorios...</p>
            </div>
        </div>

        <!-- Últimos cerrados -->
        <details class="pt-2 border-t border-white/10">
            <summary class="text-xs font-semibold text-white/65 hover:text-white cursor-pointer select-none">
                Últimos recordatorios completados
            </summary>
            <div id="lista-recordatorios-cerrados" class="mt-3 space-y-2">
                <p class="text-xs text-white/50">Sin historial cargado.</p>
            </div>
        </details>
    </div>
</dialog>

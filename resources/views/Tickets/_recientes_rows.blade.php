@forelse ($ticketsRecientes as $ticket)
    <tr class="hover:bg-white/5 transition-colors">
        <td class="px-3 md:px-6 py-4 font-medium text-white">
            <div>{{ $ticket->funcionario->nombre ?? '—' }}</div>
            <div class="md:hidden mt-1.5 flex flex-wrap items-center gap-1.5 text-xs text-white/60">
                <span>#{{ $ticket->numero_ticket }}</span>
                <span
                    class="px-2 py-0.5 rounded-full text-xs font-medium border {{ \App\Models\Tickets\Ticket::badgeTipo($ticket->tipo_problema) }}">
                    {{ $ticket->tipo_problema }}
                </span>
            </div>
        </td>
        <td class="hidden md:table-cell px-3 md:px-6 py-4 whitespace-nowrap">
            <span
                class="inline-block px-3 py-1 rounded-full text-xs font-medium border {{ \App\Models\Tickets\Ticket::badgeTipo($ticket->tipo_problema) }}">
                {{ $ticket->tipo_problema }}
            </span>
            <div class="mt-1 pl-1 font-mono text-[11px] text-white">
                #{{ $ticket->numero_ticket }}
            </div>
        </td>
        <td class="hidden md:table-cell px-3 md:px-6 py-4 text-white/80 max-w-md truncate">
            {{ $ticket->descripcion_problema }}
        </td>
        <td class="px-3 md:px-6 py-4 whitespace-nowrap">
            <span
                class="inline-block px-3 py-1 rounded-full text-xs font-medium border {{ \App\Models\Tickets\Ticket::badgeEstado($ticket->estado) }}">
                {{ $ticket->estado }}
            </span>
            @if ($tecnico = $ticket->nombreTecnicoAbreviado())
                <div class="mt-1 pl-1 text-[11px] text-white">
                    Por {{ $tecnico }}
                </div>
            @endif
        </td>
        <td class="px-3 md:px-6 py-4 text-right">
            <a href="{{ route('tickets.show', $ticket) }}"
                class="inline-flex p-3 text-white/60 hover:text-white hover:bg-white/10 rounded-lg transition-colors"
                title="Ver detalle">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z">
                    </path>
                </svg>
            </a>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="5" class="px-3 md:px-6 py-12 text-center text-white/50">
            Aún no hay tickets registrados.
        </td>
    </tr>
@endforelse

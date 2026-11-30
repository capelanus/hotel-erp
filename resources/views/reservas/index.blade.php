<x-app-layout>
<x-slot name="header">Reservas</x-slot>

@php
    $ayudaTab = [
        'activas'      => 'Reservas de hoy en adelante que siguen esperando al huésped.',
        'hoy'          => 'Todas las que llegan hoy, incluidas las que ya hicieron check-in.',
        'sin_adelanto' => 'Activas sin un sol cobrado. En rojo, las que ya pasaron su plazo.',
        'por_cerrar'   => 'Pasó su hora de llegada y siguen sin check-in: vincular, marcar no-show o cancelar.',
        'historial'    => 'Check-ins hechos, no-shows y canceladas.',
    ];
    $contadorTab = [
        'activas'      => $contadores['activas'] ?? 0,
        'hoy'          => $contadores['llegadas_hoy'] ?? 0,
        'sin_adelanto' => $contadores['sin_adelanto'] ?? 0,
        'por_cerrar'   => $contadores['por_cerrar'] ?? 0,
        'historial'    => null,
    ];
    $colorTab = [
        'activas'      => ['#2D5F8A', '#93B4D4'],
        'hoy'          => ['#1e5c38', '#b0ddc4'],
        'sin_adelanto' => ['#7a5800', '#D4AA6E'],
        'por_cerrar'   => ['#8c2240', '#f0b3c7'],
        'historial'    => ['#4A3728', '#DDD0C0'],
    ];
@endphp

<style>
.rv-tab {
    display:inline-flex;align-items:center;gap:6px;padding:9px 14px;font-size:0.82rem;font-weight:600;
    color:#6B7280;text-decoration:none;border-bottom:2px solid transparent;white-space:nowrap
}
.rv-tab:hover { color:#1E1407 }
.rv-tab.active { color:#1E1407;font-weight:700;border-bottom-color:#1E1407 }
.rv-count { font-size:0.68rem;font-weight:700;padding:1px 7px;border-radius:999px;background:#E5E7EB;color:#6B7280;min-width:18px;text-align:center }
.rv-tab.active .rv-count { background:#1E1407;color:#fff }
.rv-filtro { padding:8px 12px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-family:'DM Sans',sans-serif;font-size:0.85rem;color:#1E1407 }
.rv-lbl { font-size:0.68rem;font-weight:700;letter-spacing:0.04em;text-transform:uppercase;color:#9B8C7A }
.rv-pag { display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border:1.5px solid #DDD0C0;border-radius:8px;background:#fff;color:#4A3728;font-size:0.82rem;font-weight:700;text-decoration:none }
.rv-pag:hover { background:#F5EFE6 }
.rv-pag.off { opacity:0.4;pointer-events:none }
</style>

<div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.25rem;flex-wrap:wrap;gap:0.75rem">
    <div>
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Reservas</h1>
        <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">{{ $ayudaTab[$tab] }}</p>
    </div>
    <a href="{{ route('reservas.create') }}"
       style="display:inline-flex;align-items:center;gap:8px;background:#3E7155;color:#fff;font-size:0.875rem;font-weight:700;padding:10px 20px;border-radius:8px;text-decoration:none;font-family:'DM Sans',sans-serif"
       onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
        </svg>
        Nueva reserva
    </a>
</div>

@if(session('success'))
    <div class="flash-success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div style="background:#fce4ec;border:1px solid #f0b3c7;color:#8c2240;padding:0.75rem 1rem;border-radius:8px;margin-bottom:1rem;font-size:0.875rem">{{ session('error') }}</div>
@endif

{{-- Pestañas --}}
<div style="display:flex;gap:2px;border-bottom:1.5px solid #EDE3D4;margin-bottom:1rem;overflow-x:auto">
    @foreach($tabs as $clave => $label)
        @php $n = $contadorTab[$clave]; @endphp
        <a href="{{ route('reservas.index', array_filter(['tab' => $clave, 'q' => $busca, 'origen' => $origen !== 'todas' ? $origen : null])) }}"
           class="rv-tab {{ $tab === $clave ? 'active' : '' }}">
            {{ $label }}
            @if($n !== null)
                <span class="rv-count" style="{{ $n > 0 && $tab !== $clave ? 'background:' . $colorTab[$clave][1] . ';color:' . $colorTab[$clave][0] : '' }}">{{ $n }}</span>
            @endif
        </a>
    @endforeach
</div>

{{-- Filtros --}}
<form method="GET" action="{{ route('reservas.index') }}"
      style="display:flex;flex-wrap:wrap;align-items:flex-end;gap:0.75rem;background:#FDFAF5;border:1px solid #EDE3D4;border-radius:10px;padding:0.9rem 1.1rem;margin-bottom:1.25rem">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <div style="display:flex;flex-direction:column;gap:4px;flex:1;min-width:220px">
        <label class="rv-lbl">Buscar</label>
        <input type="search" name="q" value="{{ $busca }}" class="rv-filtro" placeholder="Nombre, DNI o teléfono">
    </div>
    <div style="display:flex;flex-direction:column;gap:4px">
        <label class="rv-lbl">Origen</label>
        <select name="origen" class="rv-filtro" style="min-width:160px">
            <option value="todas"     {{ $origen === 'todas' ? 'selected' : '' }}>Todos los orígenes</option>
            <option value="web"       {{ $origen === 'web' ? 'selected' : '' }}>Solo web</option>
            <option value="recepcion" {{ $origen === 'recepcion' ? 'selected' : '' }}>Solo recepción (todos)</option>
            @foreach($origenes as $val => $lbl)
                @if($val !== 'web')
                <option value="{{ $val }}" {{ $origen === $val ? 'selected' : '' }}>&nbsp;&nbsp;{{ $lbl }}</option>
                @endif
            @endforeach
        </select>
    </div>
    <div style="display:flex;flex-direction:column;gap:4px">
        <label class="rv-lbl">Llegada desde</label>
        <input type="date" name="desde" value="{{ $desde }}" class="rv-filtro">
    </div>
    <div style="display:flex;flex-direction:column;gap:4px">
        <label class="rv-lbl">Llegada hasta</label>
        <input type="date" name="hasta" value="{{ $hasta }}" class="rv-filtro">
    </div>
    <div style="display:flex;flex-direction:column;gap:4px">
        <label class="rv-lbl">Ordenar por</label>
        <select name="orden" class="rv-filtro" style="min-width:170px">
            <option value="llegada"        {{ $orden === 'llegada' ? 'selected' : '' }}>Llegada más próxima</option>
            <option value="llegada_lejana" {{ $orden === 'llegada_lejana' ? 'selected' : '' }}>Llegada más lejana</option>
            <option value="recientes"      {{ $orden === 'recientes' ? 'selected' : '' }}>Creada más reciente</option>
        </select>
    </div>
    <button type="submit"
            style="background:#3E7155;color:#fff;font-size:0.82rem;font-weight:700;padding:9px 18px;border:none;border-radius:7px;cursor:pointer;font-family:'DM Sans',sans-serif">
        Filtrar
    </button>
    @if($hayFiltros)
    <a href="{{ route('reservas.index', ['tab' => $tab]) }}" style="font-size:0.8rem;font-weight:600;color:#9B8C7A;padding:9px 8px;text-decoration:none">Limpiar</a>
    @endif
</form>

@if($reservas->isEmpty())
    <div style="text-align:center;padding:3.5rem 1rem;background:#FDFAF5;border:1px dashed #DDD0C0;border-radius:0.875rem">
        <p style="font-size:1rem;font-weight:600;color:#9B8C7A;font-family:'Cormorant Garamond',Georgia,serif">
            @if($hayFiltros)
                Sin reservas para ese filtro
            @else
                {{ $tab === 'por_cerrar' ? 'Ninguna reserva quedó sin cerrar ✓' : ($tab === 'sin_adelanto' ? 'Todas las reservas activas tienen adelanto ✓' : 'No hay reservas en esta pestaña') }}
            @endif
        </p>
        @if($hayFiltros)
        <p style="font-size:0.82rem;color:#9B8C7A;margin-top:4px">
            <a href="{{ route('reservas.index', ['tab' => $tab]) }}" style="color:#3E7155;font-weight:600">Limpiar filtro</a>
        </p>
        @endif
    </div>
@else

<div class="g-card" style="overflow:hidden">
    <div style="padding:0.75rem 1.25rem;border-bottom:1px solid #EDE3D4;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.5rem">
        <span style="font-size:0.8rem;font-weight:700;color:#1E1407">{{ $tabs[$tab] }}</span>
        <span style="font-size:0.72rem;color:#9B8C7A">
            {{ $reservas->total() }} reserva{{ $reservas->total() == 1 ? '' : 's' }}
            @if($reservas->hasPages()) · página {{ $reservas->currentPage() }} de {{ $reservas->lastPage() }} @endif
        </span>
    </div>
    <div style="overflow-x:auto">
    <table class="g-table">
        <thead>
            <tr>
                <th>Huésped</th>
                <th>Tipo hab.</th>
                <th>Llegada</th>
                <th style="text-align:center">Noches</th>
                <th>Total</th>
                <th>Abonado</th>
                <th>Por pagar</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reservas as $r)
            @php
                $porPagar  = $r->por_pagar;
                $abonado   = $r->total_abonado;
                $ee        = $r->estadoEnum();
                $ec        = $ee->color();
                $hoy       = today();
                $dias      = $hoy->diffInDays($r->fecha_llegada, false);
                $paso      = $ee->esActiva() && $r->llegada_at->isPast() && ! $r->estancia_id;
                $limiteVenc= $r->fecha_limite_adelanto && $r->fecha_limite_adelanto->isPast() && $abonado <= 0;
            @endphp
            <tr onclick="window.location='{{ route('reservas.show', $r) }}'"
                style="cursor:pointer"
                onmouseover="this.style.background='#F5EFE6'" onmouseout="this.style.background=''">
                <td>
                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap">
                        <span style="font-weight:600;color:#1E1407">{{ $r->nombre_huesped }}</span>
                        @if($r->origen === 'web')
                            <span title="Reservada por el huésped desde la web"
                                  style="font-size:0.58rem;font-weight:800;letter-spacing:0.03em;padding:2px 6px;border-radius:999px;background:#FEF4CC;color:#8a5a10;border:1px solid #D4AA6E;white-space:nowrap">WEB</span>
                        @else
                            <span title="Origen: {{ $r->origenLabel() }}"
                                  style="font-size:0.58rem;font-weight:800;letter-spacing:0.03em;padding:2px 6px;border-radius:999px;background:#EAF1E4;color:#4A6B3A;border:1px solid #b7d1a8;white-space:nowrap">{{ mb_strtoupper($r->origenLabel()) }}</span>
                        @endif
                    </div>
                    <div style="font-size:0.68rem;color:#9B8C7A">
                        {{ $r->num_pax }} pax
                        @if($r->documento_huesped) · {{ $r->documento_huesped }} @endif
                        @if($r->telefono_huesped) · {{ $r->telefono_huesped }} @endif
                    </div>
                </td>
                <td>
                    @if($r->tipo_habitacion)
                        <span style="font-size:0.78rem;font-weight:600;color:#4A3728;text-transform:capitalize">{{ str_replace('_', ' ', $r->tipo_habitacion) }}</span>
                    @else
                        <span style="color:#DDD0C0;font-size:0.75rem">—</span>
                    @endif
                    <div style="font-size:0.66rem;color:#9B8C7A">
                        {{ $r->habitacion ? 'Hab. ' . $r->habitacion->numero : 'sin asignar' }}
                    </div>
                </td>
                <td>
                    <div style="font-weight:600">{{ $r->fecha_llegada->format('d/m/Y') }}</div>
                    <div style="font-size:0.68rem;color:#9B8C7A">
                        {{ substr((string) $r->hora_llegada, 0, 5) }}
                        @if($ee->esActiva())
                            @if($dias === 0)
                                · <span style="color:#1e5c38;font-weight:700">hoy</span>
                            @elseif($dias > 0 && $dias <= 2)
                                · <span style="color:#7a5800;font-weight:700">en {{ $dias }}d</span>
                            @endif
                        @endif
                    </div>
                </td>
                <td style="font-size:0.85rem;text-align:center">{{ $r->noches }}</td>
                <td style="font-weight:600">S/ {{ number_format($r->total, 2) }}</td>
                <td style="color:{{ $abonado > 0 ? '#3E7155' : '#9B8C7A' }};font-weight:600">S/ {{ number_format($abonado, 2) }}</td>
                <td>
                    @if($porPagar > 0)
                        <span style="font-weight:700;color:#8c2240">S/ {{ number_format($porPagar, 2) }}</span>
                        @if($ee->esActiva())
                            <a href="{{ route('reservas.show', $r) }}#abonos" onclick="event.stopPropagation()"
                               style="display:inline-block;margin-left:6px;font-size:0.65rem;font-weight:700;color:#1e5c38;background:#d6f0e2;border:1px solid #b0ddc4;border-radius:999px;padding:2px 8px;text-decoration:none;white-space:nowrap">+ Abonar</a>
                        @endif
                    @else
                        <span style="font-weight:700;color:#1e5c38">Pagado</span>
                    @endif
                </td>
                <td>
                    <span style="font-size:0.65rem;font-weight:700;color:{{ $ec['c'] }};background:{{ $ec['bg'] }};border:1px solid {{ $ec['b'] }};padding:3px 8px;border-radius:999px;white-space:nowrap">{{ $ee->labelCorto() }}</span>
                    @if($paso)
                        <div style="font-size:0.62rem;color:#8c2240;font-weight:700;margin-top:3px">pasó la hora</div>
                    @endif
                    @if($limiteVenc)
                        <div style="font-size:0.62rem;color:#7a5800;font-weight:700;margin-top:2px">plazo venció {{ $r->fecha_limite_adelanto->format('d/m H:i') }}</div>
                    @endif
                    @if($r->proximo_seguimiento_at)
                        <div style="font-size:0.62rem;color:{{ $r->proximo_seguimiento_at->isPast() ? '#8c2240' : '#9B8C7A' }};margin-top:2px">seguir {{ $r->proximo_seguimiento_at->format('d/m H:i') }}</div>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    </div>
</div>

@if($reservas->hasPages())
<div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-top:1rem;flex-wrap:wrap">
    <a href="{{ $reservas->previousPageUrl() ?? '#' }}" class="rv-pag {{ $reservas->onFirstPage() ? 'off' : '' }}">← Anteriores</a>
    <span style="font-size:0.78rem;color:#9B8C7A">
        {{ $reservas->firstItem() }}–{{ $reservas->lastItem() }} de {{ $reservas->total() }}
    </span>
    <a href="{{ $reservas->nextPageUrl() ?? '#' }}" class="rv-pag {{ $reservas->hasMorePages() ? '' : 'off' }}">Siguientes →</a>
</div>
@endif

@endif

</x-app-layout>

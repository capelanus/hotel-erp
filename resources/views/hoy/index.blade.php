<x-app-layout>

@php
    $tab = request('tab', 'llegadas');
    $cntLlegadas  = $llegadas->count();
    $cntSalidas   = $salidas->count();
    $cntEstancias = $estancias->count();
    $cntSolicitudes = $solicitudesHuesped->count();
    $cntTaxis = $taxisPendientes->count();

    $diasSem = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
    $meses   = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
    $fechaLabel = $diasSem[$hoy->dayOfWeek] . ', ' . $hoy->day . ' de ' . $meses[$hoy->month - 1];

    $tipoLabels = [
        'estandar'             => 'Estándar',
        'doble_2_1'            => 'Doble 2+1',
        'doble_2_2'            => 'Doble 2+2',
        // Denominaciones anteriores: solo para estancias/reservas históricas
        'matrimonial_estandar' => 'Matrimonial Estándar',
        'matrimonial_superior' => 'Matrimonial Superior',
        'queen'                => 'Queen',
        'king'                 => 'King',
    ];

    $tiposSolicitud = [
        'limpieza'     => ['label'=>'Limpieza',           'color'=>'#E8F5EE','color_icon'=>'#3E7155'],
        'toallas'      => ['label'=>'Más toallas',        'color'=>'#EEF3FD','color_icon'=>'#2c5bb5'],
        'almohadas'    => ['label'=>'Más almohadas',      'color'=>'#F3EEFF','color_icon'=>'#6b33c9'],
        'room_service' => ['label'=>'Serv. al cuarto',    'color'=>'#FEF9E7','color_icon'=>'#b97b00'],
        'taxi'         => ['label'=>'Pedir taxi',         'color'=>'#FDF0F4','color_icon'=>'#A6375A'],
        'despertador'  => ['label'=>'Despertador',        'color'=>'#FFF3EC','color_icon'=>'#c25e00'],
        'recepcion'    => ['label'=>'Recepción',          'color'=>'#F5EFE6','color_icon'=>'#4A3728'],
        'otro'         => ['label'=>'Otro',               'color'=>'#F5F5F5','color_icon'=>'#6B7280'],
    ];
@endphp

<style>
.hoy-tab { display:none }
.hoy-tab.active { display:block }
.tab-btn {
    padding:10px 16px;font-size:0.82rem;font-weight:500;color:#6B7280;
    border:none;border-bottom:2px solid transparent;background:none;cursor:pointer;
    display:flex;align-items:center;gap:6px;white-space:nowrap;
    transition:color .15s,border-color .15s
}
.tab-btn:hover { color:#1E1407 }
.tab-btn.active { color:#1E1407;border-bottom-color:#1E1407;font-weight:700 }
.tab-badge {
    font-size:0.68rem;font-weight:700;padding:1px 7px;border-radius:999px;
    background:#E5E7EB;color:#6B7280;min-width:18px;text-align:center
}
.tab-btn.active .tab-badge { background:#1E1407;color:#fff }
.reserva-row {
    display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;
    padding:0.875rem 0;border-bottom:1px solid #EDE8E0
}
.reserva-row:last-child { border-bottom:none }
.chip {
    display:inline-flex;align-items:center;gap:3px;
    font-size:0.68rem;font-weight:700;padding:2px 8px;border-radius:999px;border:1px solid
}
.stat-card {
    background:#fff;border:1.5px solid #E5E7EB;border-radius:10px;
    padding:0.75rem 1rem;display:flex;flex-direction:column;gap:2px;min-width:100px;flex:1
}
.hab-box {
    border-radius:7px;padding:6px 7px 5px;cursor:default;
    transition:transform 0.1s,box-shadow 0.1s;position:relative;
}
.hab-box:hover { transform:translateY(-1px);box-shadow:0 4px 10px rgba(30,20,7,0.12) }
.sol-row {
    display:flex;align-items:center;gap:0.75rem;padding:0.75rem 1.25rem;
    border-bottom:1px solid #F5EFE6
}
.sol-row:last-child { border-bottom:none }
.urgente-banner {
    background:linear-gradient(135deg,#FFF0F5,#FDF4F0);
    border:1.5px solid #f0b3c7;border-radius:10px;margin-bottom:1rem;overflow:hidden
}
</style>

{{-- Header --}}
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;flex-wrap:wrap;gap:0.5rem">
    <div>
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.1;margin:0">Hoy</h1>
        <p style="font-size:0.8rem;color:#9B8C7A;margin:2px 0 0">{{ $fechaLabel }} &middot; {{ $ahoraLima->format('H:i') }}</p>
    </div>
    <div style="display:flex;gap:0.5rem;flex-wrap:wrap">
        <a href="{{ route('clientes.index') }}"
           style="display:inline-flex;align-items:center;gap:5px;font-size:0.78rem;font-weight:700;color:#fff;text-decoration:none;padding:8px 14px;border-radius:8px;background:#3E7155">
            <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            Nuevo check-in
        </a>
        <a href="{{ route('habitaciones.checkout') }}"
           style="display:inline-flex;align-items:center;gap:5px;font-size:0.78rem;font-weight:700;color:#4A3728;text-decoration:none;padding:8px 14px;border-radius:8px;border:1.5px solid #DDD0C0;background:#F5EFE6">
            Check-out →
        </a>
    </div>
</div>

{{-- ═══ Métricas rápidas ═══ --}}
<div style="display:flex;gap:0.625rem;margin-bottom:1.25rem;overflow-x:auto;padding-bottom:2px">

    <div class="stat-card" style="border-color:#b8ddc9">
        <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2rem;font-weight:700;color:#3E7155;line-height:1">{{ $cntDisponibles }}</div>
        <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#3E7155">Disponibles</div>
    </div>

    <div class="stat-card" style="border-color:#f0b3c7">
        <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2rem;font-weight:700;color:#A6375A;line-height:1">{{ $cntOcupadas }}</div>
        <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#A6375A">Ocupadas</div>
    </div>

    @if($cntMantenimiento > 0)
    <div class="stat-card" style="border-color:#DDD0C0">
        <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2rem;font-weight:700;color:#9B8C7A;line-height:1">{{ $cntMantenimiento }}</div>
        <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#9B8C7A">Manten.</div>
    </div>
    @endif

    <div class="stat-card" style="border-color:#93B4D4">
        <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2rem;font-weight:700;color:#2D5F8A;line-height:1">{{ $cntLlegadas }}</div>
        <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#2D5F8A">Llegadas</div>
    </div>

    <div class="stat-card" style="border-color:#D4AA6E">
        <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2rem;font-weight:700;color:#7a5800;line-height:1">{{ $cntSalidas }}</div>
        <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#7a5800">Salidas</div>
    </div>

    <a href="{{ route('huesped.solicitudes') }}" class="stat-card" style="border-color:{{ $cntSolicitudes > 0 ? '#f0b3c7' : '#E5E7EB' }};text-decoration:none;background:{{ $cntSolicitudes > 0 ? '#FFF0F5' : '#fff' }};position:relative">
        <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2rem;font-weight:700;color:{{ $cntSolicitudes > 0 ? '#A6375A' : '#9B8C7A' }};line-height:1">{{ $cntSolicitudes }}</div>
        <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:{{ $cntSolicitudes > 0 ? '#A6375A' : '#9B8C7A' }}">Solicitudes</div>
        @if($cntSolicitudes > 0)
            <div style="position:absolute;top:6px;right:6px;width:8px;height:8px;border-radius:50%;background:#A6375A;animation:pulse-dot 1.4s ease-in-out infinite"></div>
        @endif
    </a>

    @if($cntTaxis > 0)
    <a href="{{ route('taxistas.solicitudes') }}" class="stat-card" style="border-color:#D4AA6E;text-decoration:none;background:#FEF9EC">
        <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2rem;font-weight:700;color:#7a5800;line-height:1">{{ $cntTaxis }}</div>
        <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#7a5800">Taxis</div>
    </a>
    @endif

</div>

<style>
@keyframes pulse-dot {
    0%,100% { opacity:1; transform:scale(1); }
    50% { opacity:0.5; transform:scale(1.4); }
}
</style>

{{-- ═══ Solicitudes huéspedes urgentes ═══ --}}
@if($solicitudesHuesped->isNotEmpty())
<div class="urgente-banner" style="margin-bottom:1.25rem">
    <div style="padding:0.75rem 1.25rem;border-bottom:1px solid #f0b3c7;display:flex;align-items:center;justify-content:space-between">
        <div style="display:flex;align-items:center;gap:0.5rem">
            <div style="width:8px;height:8px;border-radius:50%;background:#A6375A;animation:pulse-dot 1.4s ease-in-out infinite;flex-shrink:0"></div>
            <span style="font-weight:700;font-size:0.88rem;color:#A6375A">{{ $cntSolicitudes }} solicitud{{ $cntSolicitudes!=1?'es':'' }} pendiente{{ $cntSolicitudes!=1?'s':'' }}</span>
        </div>
        <a href="{{ route('huesped.solicitudes') }}"
           style="font-size:0.72rem;font-weight:700;color:#A6375A;text-decoration:none;padding:4px 10px;border:1px solid #f0b3c7;border-radius:6px;background:#fff">
            Ver todas →
        </a>
    </div>
    @foreach($solicitudesHuesped->take(5) as $s)
    @php
        $ts = $tiposSolicitud[$s->tipo] ?? ['label'=>$s->tipo,'color'=>'#F5F5F5','color_icon'=>'#6B7280'];
        $minutos = $s->created_at->diffInMinutes(now());
        $urgente = $minutos >= 10;
    @endphp
    <div class="sol-row">
        <span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.2rem;font-weight:700;color:#1E1407;min-width:42px">{{ $s->habitacion->numero ?? '—' }}</span>
        <span style="font-size:0.7rem;font-weight:700;padding:2px 9px;border-radius:999px;background:{{ $ts['color'] }};color:{{ $ts['color_icon'] }};white-space:nowrap">{{ $ts['label'] }}</span>
        @if($s->descripcion)
            <span style="font-size:0.75rem;color:#4A3728;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $s->descripcion }}</span>
        @else
            <span style="flex:1"></span>
        @endif
        <span style="font-size:0.7rem;font-weight:700;color:{{ $urgente ? '#A6375A' : '#9B8C7A' }};white-space:nowrap">
            {{ $urgente ? '⚠ ' : '' }}hace {{ $minutos }}min
        </span>
        <form action="{{ route('huesped.atender', $s) }}" method="POST" style="flex-shrink:0">
            @csrf
            <button type="submit" style="padding:4px 10px;background:#3E7155;color:white;border:none;border-radius:6px;font-size:0.7rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;white-space:nowrap">
                Atendido
            </button>
        </form>
    </div>
    @endforeach
    @if($cntSolicitudes > 5)
    <div style="padding:0.5rem 1.25rem;font-size:0.72rem;color:#A6375A;text-align:center;border-top:1px solid #f0b3c7">
        + {{ $cntSolicitudes - 5 }} más — <a href="{{ route('huesped.solicitudes') }}" style="color:#A6375A;font-weight:700">ver todas</a>
    </div>
    @endif
</div>
@endif

{{-- ═══ Taxis pendientes ═══ --}}
@if($taxisPendientes->isNotEmpty())
<div style="background:#FEF9EC;border:1.5px solid #D4AA6E;border-radius:10px;margin-bottom:1.25rem;overflow:hidden">
    <div style="padding:0.75rem 1.25rem;border-bottom:1px solid #D4AA6E;display:flex;align-items:center;justify-content:space-between">
        <span style="font-weight:700;font-size:0.88rem;color:#7a5800">🚕 {{ $cntTaxis }} solicitud{{ $cntTaxis!=1?'es':'' }} de taxi</span>
        <a href="{{ route('taxistas.solicitudes') }}" style="font-size:0.72rem;font-weight:700;color:#7a5800;text-decoration:none;padding:4px 10px;border:1px solid #D4AA6E;border-radius:6px;background:#fff">Ver →</a>
    </div>
    @foreach($taxisPendientes->take(3) as $t)
    <div style="display:flex;align-items:center;gap:0.75rem;padding:0.625rem 1.25rem;border-bottom:1px solid #F5EFE6">
        <span style="font-size:0.82rem;font-weight:700;color:#1E1407;flex:1">{{ $t->taxista->nombre ?? '—' }}</span>
        <span style="font-size:0.72rem;color:#7a5800">{{ $t->habitacion_tipo ?? '—' }} &middot; {{ $t->num_huespedes }} pax</span>
        <span style="font-size:0.68rem;color:#9B8C7A">{{ $t->created_at->format('H:i') }}</span>
    </div>
    @endforeach
</div>
@endif

{{-- ═══ Noches guardadas por caducar ═══ --}}
@if($nochesPorVencer->isNotEmpty())
<div style="background:#FEF4CC;border:1.5px solid #D4AA6E;border-radius:0.875rem;margin-bottom:1.25rem;overflow:hidden">
    <div style="padding:1rem 1.25rem;border-bottom:1px solid #E8D5A0;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.5rem">
        <div>
            <h2 style="font-size:0.95rem;font-weight:700;color:#7a5800;margin:0">🌙 Noches guardadas por caducar</h2>
            <p style="font-size:0.78rem;color:#7a5800;margin:2px 0 0">
                Si no las usan antes de la fecha, el huésped pierde la noche que pagó. Conviene llamarlo.
            </p>
        </div>
        <a href="{{ route('noches-guardadas.index', ['tab' => 'por_vencer']) }}"
           style="font-size:0.78rem;font-weight:700;color:#7a5800;text-decoration:none;border:1.5px solid #D4AA6E;background:#fff;border-radius:7px;padding:7px 13px">
            Ver todas
        </a>
    </div>
    <div style="padding:0.5rem 1.25rem 1rem">
        @foreach($nochesPorVencer as $ng)
            @php $d = $ng->diasRestantes(); @endphp
            <div style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;padding:0.55rem 0;border-bottom:1px solid #F0E3BE;flex-wrap:wrap">
                <div>
                    <span style="font-size:0.85rem;font-weight:700;color:#1E1407">{{ $ng->nombre_huesped }}</span>
                    <span style="font-size:0.78rem;color:#7a5800"> · {{ $ng->noches }} noche{{ $ng->noches > 1 ? 's' : '' }} · S/ {{ number_format((float) $ng->monto, 2) }}</span>
                    <div style="font-size:0.74rem;color:#9B8C7A">{{ $ng->motivo }}</div>
                </div>
                <div style="text-align:right">
                    <div style="font-size:0.8rem;font-weight:700;color:{{ $d <= 2 ? '#8c2240' : '#7a5800' }}">
                        {{ $d < 0 ? 'venció hace ' . abs($d) . ' d' : ($d === 0 ? 'vence HOY' : 'quedan ' . $d . ' días') }}
                    </div>
                    @if($ng->telefono_huesped)
                        <a href="https://wa.me/{{ ltrim($ng->telefono_huesped, '+') }}" target="_blank" rel="noopener"
                           style="font-size:0.74rem;font-weight:700;color:#1e5c38;text-decoration:none">WhatsApp ↗</a>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif

{{-- ═══ Seguimiento de reservas ═══ --}}
@php
    // Reservas distintas por atender (una reserva en dos listas cuenta una vez).
    $segPendiente = $pendientesDistintos ?? (($contadores['por_cerrar'] ?? 0) + ($contadores['sin_adelanto_vencido'] ?? 0)
                  + ($contadores['manana_sin_recordar'] ?? 0) + ($contadores['seguimientos_hoy'] ?? 0));
    $chips = [
        ['label' => 'Llegan hoy',        'valor' => $contadores['llegadas_hoy'] ?? 0,         'tab' => 'hoy',          'color' => '#2D5F8A', 'borde' => '#93B4D4', 'fondo' => '#EEF2FF'],
        ['label' => 'Pasó la hora',      'valor' => $contadores['por_cerrar'] ?? 0,           'tab' => 'por_cerrar',   'color' => '#8c2240', 'borde' => '#f0b3c7', 'fondo' => '#FDF0F4'],
        ['label' => 'Sin adelanto',      'valor' => $contadores['sin_adelanto'] ?? 0,         'tab' => 'sin_adelanto', 'color' => '#7a5800', 'borde' => '#D4AA6E', 'fondo' => '#FEF9EC'],
        ['label' => 'Web por abonar',    'valor' => $contadores['web_por_abonar'] ?? 0,       'tab' => 'sin_adelanto', 'color' => '#6B4FA0', 'borde' => '#C9B8E8', 'fondo' => '#F4F0FB'],
        ['label' => 'Mañana sin avisar', 'valor' => $contadores['manana_sin_recordar'] ?? 0,  'tab' => 'activas',      'color' => '#1a3d6e', 'borde' => '#93B4D4', 'fondo' => '#EEF2FF'],
        ['label' => 'Seguimientos hoy',  'valor' => $contadores['seguimientos_hoy'] ?? 0,     'tab' => 'activas',      'color' => '#4A3728', 'borde' => '#DDD0C0', 'fondo' => '#F5EFE6'],
    ];
@endphp
<div style="background:#fff;border:1.5px solid {{ $segPendiente > 0 ? '#D4AA6E' : '#E5E7EB' }};border-radius:0.875rem;margin-bottom:1.25rem;overflow:hidden">
    <div style="padding:1rem 1.25rem;border-bottom:1px solid #EDE8E0;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.5rem">
        <div style="display:flex;align-items:center;gap:0.5rem">
            <h2 style="font-size:0.95rem;font-weight:700;color:#1E1407;margin:0">Seguimiento de reservas</h2>
            @if($segPendiente > 0)
                <span style="font-size:0.68rem;font-weight:700;padding:2px 9px;border-radius:999px;background:#FEF4CC;color:#7a5800;border:1px solid #D4AA6E">{{ $segPendiente }} por atender</span>
            @else
                <span style="font-size:0.68rem;font-weight:700;padding:2px 9px;border-radius:999px;background:#E8F5EE;color:#3E7155;border:1px solid #b8ddc9">Todo al día ✓</span>
            @endif
        </div>
        <a href="{{ route('reservas.index') }}"
           style="font-size:0.72rem;font-weight:600;color:#2D5F8A;text-decoration:none;padding:5px 12px;border:1.5px solid #93B4D4;border-radius:7px">
            Ver todas →
        </a>
    </div>

    {{-- Contadores clicables --}}
    <div style="display:flex;gap:0.5rem;padding:0.875rem 1.25rem;overflow-x:auto;border-bottom:1px solid #EDE8E0">
        @foreach($chips as $c)
        <a href="{{ route('reservas.index', ['tab' => $c['tab']]) }}"
           style="text-decoration:none;flex:1;min-width:104px;border:1.5px solid {{ $c['valor'] > 0 ? $c['borde'] : '#E5E7EB' }};background:{{ $c['valor'] > 0 ? $c['fondo'] : '#fff' }};border-radius:10px;padding:0.625rem 0.75rem;display:flex;flex-direction:column;gap:1px">
            <span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.65rem;font-weight:700;line-height:1;color:{{ $c['valor'] > 0 ? $c['color'] : '#9B8C7A' }}">{{ $c['valor'] }}</span>
            <span style="font-size:0.63rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:{{ $c['valor'] > 0 ? $c['color'] : '#9B8C7A' }}">{{ $c['label'] }}</span>
        </a>
        @endforeach
    </div>

    {{-- Listas accionables --}}
    @forelse($bandeja as $bloque)
    <div style="border-bottom:1px solid #F5EFE6">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;padding:0.625rem 1.25rem;background:#FDFAF5">
            <div style="display:flex;align-items:baseline;gap:8px;flex-wrap:wrap">
                <span style="font-size:0.82rem;font-weight:700;color:{{ $bloque['color'] }}">{{ $bloque['titulo'] }}</span>
                <span style="font-size:0.68rem;font-weight:700;color:{{ $bloque['color'] }}">({{ $bloque['total'] }})</span>
                <span style="font-size:0.7rem;color:#9B8C7A">{{ $bloque['ayuda'] }}</span>
            </div>
            @if($bloque['total'] > $bloque['reservas']->count())
                <a href="{{ route('reservas.index', ['tab' => $bloque['tab']]) }}" style="font-size:0.7rem;font-weight:700;color:{{ $bloque['color'] }};text-decoration:none;white-space:nowrap">ver {{ $bloque['total'] }} →</a>
            @endif
        </div>
        @foreach($bloque['reservas'] as $r)
        @php
            $porPagar = $r->por_pagar;
            $ec = $r->estadoEnum()->color();
        @endphp
        <a href="{{ route('reservas.show', $r) }}" style="display:flex;align-items:center;gap:0.75rem;padding:0.625rem 1.25rem;border-top:1px solid #F5EFE6;text-decoration:none;flex-wrap:wrap"
           onmouseover="this.style.background='#FDFAF5'" onmouseout="this.style.background=''">
            <span style="font-size:0.82rem;font-weight:700;color:#1E1407;flex:1;min-width:130px">{{ strtoupper($r->nombre_huesped) }}</span>
            <span class="chip" style="background:{{ $ec['bg'] }};color:{{ $ec['c'] }};border-color:{{ $ec['b'] }}">{{ $r->estadoEnum()->labelCorto() }}</span>
            <span style="font-size:0.72rem;color:#4A3728;white-space:nowrap">
                {{ $r->fecha_llegada->format('d/m') }} · {{ substr((string) $r->hora_llegada, 0, 5) }}
                @if($r->noches > 1) · {{ $r->noches }}n @endif
            </span>
            @if($r->proximo_seguimiento_at && $r->proximo_seguimiento_at->lte(now()))
                <span style="font-size:0.68rem;font-weight:700;color:#8c2240;white-space:nowrap">seguir {{ $r->proximo_seguimiento_at->format('d/m H:i') }}</span>
            @endif
            @if(isset($r->pedir))
                <span style="font-size:0.68rem;font-weight:700;color:#6B4FA0;background:#F4F0FB;border:1px solid #C9B8E8;border-radius:999px;padding:1px 8px;white-space:nowrap">pedir S/ {{ number_format($r->pedir, 2) }} · 1.ª noche</span>
            @endif
            @foreach($r->tambien ?? [] as $tarea)
                <span style="font-size:0.64rem;font-weight:700;color:#1a3d6e;background:#e3f0fb;border:1px solid #93B4D4;border-radius:999px;padding:1px 7px;white-space:nowrap">también: {{ $tarea }}</span>
            @endforeach
            <span style="font-size:0.75rem;font-weight:700;color:{{ $porPagar > 0 ? '#A6375A' : '#3E7155' }};white-space:nowrap;min-width:78px;text-align:right">
                {{ $porPagar > 0 ? 'Debe S/. ' . number_format($porPagar, 2) : 'Pagado' }}
            </span>
        </a>
        @endforeach
    </div>
    @empty
    <div style="padding:1.5rem 1.25rem;text-align:center;color:#9B8C7A;font-size:0.85rem">
        Sin reservas por atender: nadie con el plazo vencido, todos los de mañana avisados y sin llegadas sin check-in.
    </div>
    @endforelse
</div>

{{-- ═══ Mapa de habitaciones ═══ --}}
<div style="background:#fff;border:1.5px solid #E5E7EB;border-radius:0.875rem;margin-bottom:1.25rem;overflow:hidden">
    <div style="padding:1rem 1.25rem;border-bottom:1px solid #EDE8E0;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.5rem">
        <h2 style="font-size:0.95rem;font-weight:700;color:#1E1407;margin:0">Habitaciones</h2>
        <div style="display:flex;gap:1rem;font-size:0.68rem;font-weight:600;color:#9B8C7A;align-items:center;flex-wrap:wrap">
            <span style="display:flex;align-items:center;gap:4px"><span style="width:10px;height:10px;border-radius:3px;background:#E8F5EE;border:1px solid #b8ddc9;display:inline-block"></span> Disponible</span>
            <span style="display:flex;align-items:center;gap:4px"><span style="width:10px;height:10px;border-radius:3px;background:#FDF0F4;border:1px solid #f0b3c7;display:inline-block"></span> Ocupada</span>
            <span style="display:flex;align-items:center;gap:4px"><span style="width:10px;height:10px;border-radius:3px;background:#F5F5F5;border:1px solid #DDD0C0;display:inline-block"></span> Mantenimiento</span>
            <a href="{{ route('habitaciones.index') }}" style="font-weight:700;color:#2D5F8A;text-decoration:none;font-size:0.72rem">Ver todas →</a>
        </div>
    </div>
    <div style="padding:1rem 1.25rem">
        <div style="display:flex;flex-wrap:wrap;gap:0.5rem">
            @forelse($habitacionesMapa as $hab)
            @php
                $estanciaActiva = $hab->estancias->first();
                $colorBg     = $hab->estado === 'disponible' ? '#E8F5EE' : ($hab->estado === 'mantenimiento' ? '#F5F5F5' : '#FDF0F4');
                $colorBorder = $hab->estado === 'disponible' ? '#b8ddc9' : ($hab->estado === 'mantenimiento' ? '#DDD0C0' : '#f0b3c7');
                $colorTxt    = $hab->estado === 'disponible' ? '#3E7155' : ($hab->estado === 'mantenimiento' ? '#9B8C7A' : '#A6375A');
                $guest = $estanciaActiva?->cliente?->nombre ?? null;
                $checkout = $estanciaActiva?->checkout_fecha ?? null;
                $checkoutParsed = $checkout ? \Carbon\Carbon::parse($checkout) : null;
                $saleHoy = $checkoutParsed && $checkoutParsed->isToday();
                $vencida  = $checkoutParsed && $checkoutParsed->lt(\Carbon\Carbon::today('America/Lima'));
            @endphp
            <div class="hab-box" title="{{ $guest ? $guest . ($checkoutParsed ? ' · Sale ' . $checkoutParsed->format('d/m') : '') : ucfirst($hab->estado) }}"
                 style="background:{{ $colorBg }};border:1.5px solid {{ ($saleHoy || $vencida) ? '#D4AA6E' : $colorBorder }};min-width:68px">
                <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.05rem;font-weight:800;color:{{ $colorTxt }};line-height:1">{{ $hab->numero }}</div>
                @if($guest)
                    <div style="font-size:0.58rem;color:#4A3728;margin-top:2px;max-width:70px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:600">
                        {{ explode(' ', $guest)[0] }}
                    </div>
                    @if($saleHoy)
                        <div style="font-size:0.55rem;color:#7a5800;font-weight:700;margin-top:1px">Sale hoy</div>
                    @elseif($vencida)
                        <div style="font-size:0.55rem;color:#A6375A;font-weight:700;margin-top:1px">Vencida</div>
                    @elseif($checkoutParsed)
                        <div style="font-size:0.55rem;color:#9B8C7A;margin-top:1px">{{ $checkoutParsed->format('d/m') }}</div>
                    @endif
                @elseif($hab->estado === 'mantenimiento')
                    <div style="font-size:0.58rem;color:#9B8C7A;margin-top:2px;font-weight:600">Mant.</div>
                @else
                    <div style="font-size:0.58rem;color:#3E7155;margin-top:2px;font-weight:600">Libre</div>
                @endif
            </div>
            @empty
            <p style="font-size:0.82rem;color:#9B8C7A">Sin habitaciones registradas.</p>
            @endforelse
        </div>
    </div>
</div>

{{-- ═══ Llegadas / Salidas / Estancias (tabs) ═══ --}}
<div style="background:#fff;border:1.5px solid #E5E7EB;border-radius:0.875rem;margin-bottom:1.25rem;overflow:hidden">

    <div style="padding:1rem 1.25rem;border-bottom:1px solid #EDE8E0;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.5rem">
        <h2 style="font-size:0.95rem;font-weight:700;color:#1E1407;margin:0">Reservas del día</h2>
        <a href="{{ route('reservas.index') }}"
           style="font-size:0.72rem;font-weight:600;color:#2D5F8A;text-decoration:none;padding:5px 12px;border:1.5px solid #93B4D4;border-radius:7px"
           onmouseover="this.style.background='#EEF2FF'" onmouseout="this.style.background=''">
            Todas las reservas →
        </a>
    </div>

    <div style="display:flex;border-bottom:1px solid #EDE8E0;padding:0 1.25rem;overflow-x:auto">
        <button id="btn-llegadas" class="tab-btn {{ $tab === 'llegadas' ? 'active' : '' }}" onclick="switchTab('llegadas')">
            Llegadas <span class="tab-badge">{{ $cntLlegadas }}</span>
        </button>
        <button id="btn-salidas" class="tab-btn {{ $tab === 'salidas' ? 'active' : '' }}" onclick="switchTab('salidas')">
            Salidas <span class="tab-badge" style="{{ $cntSalidas > 0 ? 'background:#FEF4CC;color:#7a5800' : '' }}">{{ $cntSalidas }}</span>
        </button>
        <button id="btn-estancias" class="tab-btn {{ $tab === 'estancias' ? 'active' : '' }}" onclick="switchTab('estancias')">
            Huéspedes <span class="tab-badge">{{ $cntEstancias }}</span>
        </button>
    </div>

    {{-- Tab: Llegadas --}}
    <div id="tab-llegadas" class="hoy-tab {{ $tab === 'llegadas' ? 'active' : '' }}" style="padding:0 1.25rem">
        @if($llegadas->isEmpty())
            <div style="text-align:center;padding:2.5rem 1rem;color:#9B8C7A">
                <svg style="width:36px;height:36px;margin:0 auto 0.625rem;opacity:0.3;display:block" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z"/></svg>
                <p style="font-size:0.875rem;margin:0">Sin llegadas para hoy</p>
            </div>
        @else
            @foreach($llegadas as $r)
            @php
                $pendiente  = $r->por_pagar;
                $hora = $r->hora_llegada ? \Carbon\Carbon::parse($r->hora_llegada)->format('H:i') : null;
                $esConvertida = $r->estado === 'llego';
                $estadoEnum = $r->estadoEnum();
                $ec = $estadoEnum->color();
                $tipoHab = $tipoLabels[$r->tipo_habitacion] ?? ucfirst(str_replace('_',' ',$r->tipo_habitacion ?? ''));
                $llegada = $r->fecha_llegada ? \Carbon\Carbon::parse($r->fecha_llegada) : null;
                $salida  = ($llegada && $r->noches) ? $llegada->copy()->addDays($r->noches) : null;
            @endphp
            <div class="reserva-row">
                <div style="flex:1;min-width:0">
                    <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;margin-bottom:4px">
                        <span style="font-weight:700;font-size:0.9rem;color:#1E1407">{{ strtoupper($r->nombre_huesped) }}</span>
                        @if($esConvertida)
                            <span class="chip" style="background:#D6F0EB;color:#1E5C50;border-color:#7DCCC0">✓ Check-in hecho</span>
                        @else
                            <span class="chip" style="background:{{ $ec['bg'] }};color:{{ $ec['c'] }};border-color:{{ $ec['b'] }}">{{ $estadoEnum->label() }}</span>
                        @endif
                    </div>
                    @if($r->telefono_huesped)
                        <div style="font-size:0.75rem;color:#2D5F8A;margin-bottom:3px">{{ $r->telefono_huesped }}</div>
                    @endif
                    <div style="font-size:0.75rem;color:#9B8C7A">{{ $tipoHab }}
                        @if($r->num_pax > 1) &mdash; {{ $r->num_pax }} adultos @endif
                        @if($hora) &mdash; Llega {{ $hora }} @endif
                    </div>
                </div>
                <div style="text-align:right;flex-shrink:0;min-width:90px">
                    <div style="font-weight:700;font-size:0.88rem;color:#1E1407;margin-bottom:3px">S/. {{ number_format($r->total, 2) }}</div>
                    <div style="font-size:0.7rem;color:#9B8C7A">{{ $r->noches }}n &middot; {{ $r->created_at->format('d M') }}</div>
                    @if($pendiente > 0 && !$esConvertida)
                        <div style="font-size:0.7rem;color:#A6375A;font-weight:600;margin-top:2px">Debe S/. {{ number_format($pendiente, 2) }}</div>
                    @endif
                </div>
            </div>
            @endforeach
        @endif
    </div>

    {{-- Tab: Salidas --}}
    <div id="tab-salidas" class="hoy-tab {{ $tab === 'salidas' ? 'active' : '' }}" style="padding:0 1.25rem">
        @if($salidas->isEmpty())
            <div style="text-align:center;padding:2.5rem 1rem;color:#9B8C7A">
                <svg style="width:36px;height:36px;margin:0 auto 0.625rem;opacity:0.3;display:block" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 9V5.25A2.25 2.25 0 0 1 10.5 3h6a2.25 2.25 0 0 1 2.25 2.25v13.5A2.25 2.25 0 0 1 16.5 21h-6a2.25 2.25 0 0 1-2.25-2.25V15M12 9l3 3m0 0-3 3m3-3H2.25"/></svg>
                <p style="font-size:0.875rem;margin:0">Sin salidas pendientes</p>
            </div>
        @else
            @foreach($salidas as $e)
            @php
                $esVencida = \Carbon\Carbon::parse($e->checkout_fecha)->lt(\Carbon\Carbon::today('America/Lima'));
                $diasVencida = $esVencida ? \Carbon\Carbon::parse($e->checkout_fecha)->diffInDays(\Carbon\Carbon::today('America/Lima')) : 0;
                $hora = $e->checkout_hora ? \Carbon\Carbon::parse($e->checkout_hora)->format('H:i') : '12:00';
                $deuda = ($e->tipo_deuda === 'cliente_debe' && ($e->monto_deuda ?? 0) > 0) ? (float)$e->monto_deuda : 0;
            @endphp
            <div class="reserva-row">
                <div style="flex:1;min-width:0">
                    <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;margin-bottom:4px">
                        <span style="font-weight:700;font-size:0.9rem;color:#1E1407">{{ strtoupper($e->cliente->nombre ?? '—') }}</span>
                        <span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1rem;font-weight:700;color:#4A3728">Hab. {{ $e->habitacion->numero ?? '—' }}</span>
                        @if($esVencida)
                            <span class="chip" style="background:#FFF0F5;color:#A6375A;border-color:#f0b3c7">⚠ Vencido {{ $diasVencida }}d</span>
                        @endif
                    </div>
                    @if($deuda > 0)
                        <div style="font-size:0.75rem;color:#A6375A;font-weight:600">Debe S/. {{ number_format($deuda, 2) }}</div>
                    @endif
                    <div style="font-size:0.72rem;color:#9B8C7A;margin-top:2px">Checkout: {{ $hora }}</div>
                </div>
                <a href="{{ route('habitaciones.checkout') }}"
                   style="font-size:0.75rem;font-weight:700;color:#3E7155;text-decoration:none;padding:6px 12px;border:1.5px solid #3E7155;border-radius:7px;flex-shrink:0"
                   onmouseover="this.style.background='#E8F4EE'" onmouseout="this.style.background=''">
                    Checkout →
                </a>
            </div>
            @endforeach
        @endif
    </div>

    {{-- Tab: Estancias --}}
    <div id="tab-estancias" class="hoy-tab {{ $tab === 'estancias' ? 'active' : '' }}" style="padding:0 1.25rem">
        @if($estancias->isEmpty())
            <div style="text-align:center;padding:2.5rem 1rem;color:#9B8C7A">
                <svg style="width:36px;height:36px;margin:0 auto 0.625rem;opacity:0.3;display:block" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/></svg>
                <p style="font-size:0.875rem;margin:0">Sin huéspedes alojados</p>
            </div>
        @else
            @foreach($estancias as $e)
            @php
                $checkout = $e->checkout_fecha ? \Carbon\Carbon::parse($e->checkout_fecha) : null;
                $diasRestantes = $checkout ? \Carbon\Carbon::today('America/Lima')->diffInDays($checkout, false) : null;
                $esVenceHoy = $checkout && $checkout->isToday();
                $esVencida  = $checkout && $checkout->lt(\Carbon\Carbon::today('America/Lima'));
            @endphp
            <div class="reserva-row">
                <div style="flex:1;min-width:0">
                    <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;margin-bottom:3px">
                        <span style="font-weight:700;font-size:0.9rem;color:#1E1407">{{ $e->cliente->nombre ?? '—' }}</span>
                        <span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1rem;font-weight:700;color:#4A3728">Hab. {{ $e->habitacion->numero ?? '—' }}</span>
                        @if($esVencida)
                            <span class="chip" style="background:#FFF0F5;color:#A6375A;border-color:#f0b3c7">Vencida</span>
                        @elseif($esVenceHoy)
                            <span class="chip" style="background:#FEF4CC;color:#7a5800;border-color:#D4AA6E">Sale hoy</span>
                        @endif
                    </div>
                    @if($checkout)
                    <div style="font-size:0.72rem;color:#9B8C7A">
                        Sale {{ $checkout->format('d M') }}
                        @if($diasRestantes !== null && $diasRestantes > 0) &middot; {{ $diasRestantes }} día{{ $diasRestantes!=1?'s':'' }} más @endif
                    </div>
                    @endif
                </div>
            </div>
            @endforeach
        @endif
    </div>

</div>

{{-- ═══ Tareas del turno ═══ --}}
@php
    $seccionCfg = [
        'al_llegar'     => ['label' => 'Al llegar',        'color' => '#3E7155', 'bg' => '#e8f5ee', 'border' => '#b8ddc9'],
        'durante_turno' => ['label' => 'Durante el turno', 'color' => '#7a5800', 'bg' => '#fef4cc', 'border' => '#D4AA6E'],
        'al_cerrar'     => ['label' => 'Antes de entregar el turno', 'color' => '#8c2240', 'bg' => '#fce4ec', 'border' => '#f0b3c7'],
    ];
    $hayTareas = $tareasPorTipo->isNotEmpty();
@endphp

{{-- Nota del turno en curso: se actualiza al marcar tareas --}}
@if($calificacion)
    @include('turno.partials.calificacion', ['calificacion' => $calificacion])
@endif

@if($hayTareas)
<div style="background:#fff;border:1.5px solid #E5E7EB;border-radius:0.875rem;margin-bottom:1.25rem;overflow:hidden">
    <div style="padding:1rem 1.25rem;border-bottom:1px solid #EDE8E0;display:flex;align-items:center;justify-content:space-between">
        <h2 style="font-size:0.95rem;font-weight:700;color:#1E1407;margin:0">Tareas del turno</h2>
        @php
            $totalT  = $tareasPorTipo->flatten()->count();
            $hechasT = $tareasPorTipo->flatten()->filter(fn($t) => isset($tareasCompletadas[$t->id]))->count();
        @endphp
        <span id="contador-tareas" style="font-size:0.78rem;font-weight:600;color:{{ $hechasT === $totalT ? '#3E7155' : '#9B8C7A' }}">
            {{ $hechasT }}/{{ $totalT }} completadas
        </span>
    </div>

    @foreach($seccionCfg as $tipo => $cfg)
        @php $lista = $tareasPorTipo->get($tipo, collect()); @endphp
        @if($lista->isEmpty()) @continue @endif

        <div style="border-bottom:1px solid #EDE8E0">
            <div style="padding:0.4rem 1.25rem;background:{{ $cfg['bg'] }};border-bottom:1px solid {{ $cfg['border'] }}">
                <span style="font-size:0.65rem;font-weight:700;color:{{ $cfg['color'] }};text-transform:uppercase;letter-spacing:0.07em">{{ $cfg['label'] }}</span>
            </div>
            @foreach($lista as $tarea)
            @php $hecha = isset($tareasCompletadas[$tarea->id]); @endphp
            <div class="tarea-hoy-item" id="tarea-hoy-{{ $tarea->id }}"
                 style="display:flex;align-items:center;gap:0.875rem;padding:0.75rem 1.25rem;border-bottom:1px solid #F5F0E8;cursor:pointer;transition:background 0.1s"
                 onclick="toggleTareaHoy({{ $tarea->id }}, this)"
                 onmouseover="this.style.background='#faf7f2'" onmouseout="this.style.background=''">
                <div class="th-check" style="flex-shrink:0;width:20px;height:20px;border-radius:50%;
                     border:2px solid {{ $hecha ? '#3E7155' : '#DDD0C0' }};
                     background:{{ $hecha ? '#3E7155' : '#fff' }};
                     display:flex;align-items:center;justify-content:center;transition:all 0.15s">
                    @if($hecha)
                    <svg width="10" height="10" viewBox="0 0 10 10" fill="none">
                        <path d="M1.5 5l2.5 2.5 4.5-5" stroke="#fff" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    @endif
                </div>
                <div style="flex:1;min-width:0">
                    <div class="th-titulo" style="font-size:0.88rem;font-weight:600;
                         color:{{ $hecha ? '#9B8C7A' : '#1E1407' }};
                         text-decoration:{{ $hecha ? 'line-through' : 'none' }};transition:all 0.15s">
                        {{ $tarea->titulo }}
                    </div>
                    @if($tarea->descripcion)
                    <div style="font-size:0.72rem;color:#9B8C7A;margin-top:2px">{{ $tarea->descripcion }}</div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    @endforeach
</div>
@endif

{{-- ═══ Últimas reservas ═══ --}}
<div style="background:#fff;border:1.5px solid #E5E7EB;border-radius:0.875rem;overflow:hidden">
    <div style="padding:1rem 1.25rem;border-bottom:1px solid #EDE8E0;display:flex;align-items:center;justify-content:space-between">
        <h2 style="font-size:0.95rem;font-weight:700;color:#1E1407;margin:0">Últimas reservas</h2>
        <a href="{{ route('reservas.index') }}" style="font-size:0.72rem;font-weight:600;color:#2D5F8A;text-decoration:none">Ver todas →</a>
    </div>
    <div style="padding:0 1.25rem">
        @forelse($ultimasReservas as $r)
        @php
            $tipoHab = $tipoLabels[$r->tipo_habitacion] ?? ucfirst(str_replace('_',' ',$r->tipo_habitacion ?? ''));
            $llegada = $r->fecha_llegada ? \Carbon\Carbon::parse($r->fecha_llegada) : null;
            $salida  = ($llegada && $r->noches) ? $llegada->copy()->addDays($r->noches) : null;
        @endphp
        <div class="reserva-row">
            <div style="flex:1;min-width:0">
                <div style="font-weight:700;font-size:0.88rem;color:#1E1407;margin-bottom:3px">{{ strtoupper($r->nombre_huesped) }}</div>
                @if($r->telefono_huesped)
                    <div style="font-size:0.72rem;color:#2D5F8A;margin-bottom:2px">{{ $r->telefono_huesped }}</div>
                @endif
                <div style="font-size:0.72rem;color:#9B8C7A">{{ $tipoHab }} &middot; {{ $r->noches }}n</div>
            </div>
            <div style="text-align:right;flex-shrink:0">
                @if($llegada && $salida)
                    <div style="font-size:0.72rem;color:#6B7280;margin-bottom:2px">{{ $llegada->format('d M') }} → {{ $salida->format('d M') }}</div>
                @endif
                <div style="font-weight:700;font-size:0.88rem;color:#1E1407">S/. {{ number_format($r->total, 2) }}</div>
                <div style="font-size:0.65rem;color:#9B8C7A">{{ $r->created_at->format('d M H:i') }}</div>
            </div>
        </div>
        @empty
            <p style="text-align:center;padding:1.5rem;color:#9B8C7A;font-size:0.85rem">Sin reservas recientes</p>
        @endforelse
    </div>
</div>

<script>
function switchTab(name) {
    document.querySelectorAll('.hoy-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + name).classList.add('active');
    document.getElementById('btn-' + name).classList.add('active');
}
function toggleTareaHoy(id, el) {
    fetch('/tareas/' + id + '/completar', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
        }
    })
    .then(r => r.json())
    .then(data => {
        const check  = el.querySelector('.th-check');
        const titulo = el.querySelector('.th-titulo');
        const hecha  = data.completada;
        if (data.calificacion_html) {
            const cal = document.getElementById('calificacion-turno');
            if (cal) cal.outerHTML = data.calificacion_html;
        }
        const checkmark = '<svg width="10" height="10" viewBox="0 0 10 10" fill="none"><path d="M1.5 5l2.5 2.5 4.5-5" stroke="#fff" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
        check.style.background  = hecha ? '#3E7155' : '#fff';
        check.style.borderColor = hecha ? '#3E7155' : '#DDD0C0';
        check.innerHTML         = hecha ? checkmark : '';
        titulo.style.color          = hecha ? '#9B8C7A' : '#1E1407';
        titulo.style.textDecoration = hecha ? 'line-through' : 'none';
        const items  = document.querySelectorAll('.tarea-hoy-item');
        const hechas = [...items].filter(i => i.querySelector('.th-check').style.background === 'rgb(62, 113, 85)').length;
        const counter = document.querySelector('#contador-tareas');
        if (counter) counter.textContent = hechas + '/' + items.length + ' completadas';
    });
}
</script>

</x-app-layout>

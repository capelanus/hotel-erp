{{-- Nota del turno: anillo con la nota, desglose por parte y lo que falta.
     Recibe $calificacion (CalificacionTurno::calcular). Estilos en línea
     para que sirva igual en Hoy, Mi turno, Mis tareas y el reporte. --}}
@php
    $c     = $calificacion;
    $nota  = (float) $c['total'];
    $color = \App\Services\CalificacionTurno::color($nota);
    $circ  = 2 * M_PI * 42;
    $arc   = $nota / 100 * $circ;
    $llenas = (int) floor($c['estrellas'] + 0.25);
@endphp
<div id="calificacion-turno" style="background:#fff;border:1.5px solid #E3DACB;border-radius:0.875rem;padding:1rem 1.1rem;margin-bottom:1.25rem">
    <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap">
        <svg viewBox="0 0 100 100" width="92" height="92" style="flex-shrink:0" role="img" aria-label="Nota del turno: {{ round($nota) }} de 100">
            <circle cx="50" cy="50" r="42" fill="none" stroke="#F1EADF" stroke-width="10"/>
            <circle cx="50" cy="50" r="42" fill="none" stroke="{{ $color }}" stroke-width="10" stroke-linecap="round"
                    stroke-dasharray="{{ round($arc, 1) }} {{ round($circ, 1) }}" transform="rotate(-90 50 50)"/>
            <text x="50" y="52" text-anchor="middle" font-size="26" font-weight="700" fill="#1E1407">{{ round($nota) }}</text>
            <text x="50" y="66" text-anchor="middle" font-size="8" fill="#9B8C7A">de 100</text>
        </svg>
        <div style="flex:1;min-width:180px">
            <div style="font-size:0.62rem;font-weight:700;letter-spacing:0.07em;text-transform:uppercase;color:#9B8C7A">
                {{ $c['provisional'] ? 'Tu turno hasta ahora' : 'Calificación del turno' }} · {{ \App\Services\CalificacionTurno::turnoLabel($c['turno']) }}
            </div>
            <div style="font-size:1.15rem;letter-spacing:2px;color:#D4AA6E;line-height:1.3" aria-hidden="true">{{ str_repeat('★', $llenas) }}<span style="color:#E3DACB">{{ str_repeat('★', 5 - $llenas) }}</span>
                <span style="font-size:0.8rem;letter-spacing:0;color:#4A3728;font-weight:700">{{ number_format($c['estrellas'], 1) }}</span></div>
            <div style="font-size:0.74rem;color:#9B8C7A;line-height:1.4">
                {{ $c['provisional'] ? 'Sube mientras completas lo pendiente. La caja y el cierre se suman al cerrar el turno.' : 'Calculada con lo que quedó registrado en el turno.' }}
            </div>
        </div>
    </div>

    <div style="margin-top:0.85rem;display:grid;gap:7px">
        @foreach($c['partes'] as $p)
        @php $pts = $p['puntos']; $pc = $pts === null ? '#C9BDA9' : \App\Services\CalificacionTurno::color((float) $pts); @endphp
        <div>
            <div style="display:flex;justify-content:space-between;gap:0.75rem;font-size:0.78rem">
                <span style="font-weight:600;color:#1E1407">{{ $p['label'] }} <span style="font-weight:400;color:#9B8C7A">· {{ $p['detalle'] }}</span></span>
                <span style="font-weight:700;color:{{ $pc }};white-space:nowrap">{{ $pts === null ? '—' : round($pts) }}<span style="font-weight:400;color:#9B8C7A;font-size:0.68rem"> · vale {{ $p['peso'] }}%</span></span>
            </div>
            <div style="height:6px;background:#F1EADF;border-radius:999px;overflow:hidden;margin-top:3px">
                <div style="height:100%;width:{{ $pts ?? 0 }}%;background:{{ $pc }};border-radius:999px;transition:width .3s"></div>
            </div>
        </div>
        @endforeach
    </div>

    @if(!empty($c['faltan']))
    <div style="margin-top:0.85rem;background:#FDFAF5;border:1px solid #EDE3D4;border-radius:10px;padding:8px 12px">
        <div style="font-size:0.62rem;font-weight:700;letter-spacing:0.07em;text-transform:uppercase;color:#B8862F;margin-bottom:3px">{{ $c['provisional'] ? 'Te falta' : 'Quedó sin hacer' }}</div>
        @foreach($c['faltan'] as $f)
            <div style="font-size:0.78rem;color:#4A3728;line-height:1.5">○ {{ $f }}</div>
        @endforeach
    </div>
    @elseif($c['provisional'])
    <div style="margin-top:0.85rem;font-size:0.78rem;color:#2F7D52;font-weight:600">✓ Todo al día. Solo queda cerrar el turno.</div>
    @endif
</div>

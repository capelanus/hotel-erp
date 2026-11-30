{{-- Habitaciones por horas ocupadas: cuándo salen, para que limpieza
     organice su turno. Recibe $horas (App\Support\HorasLimpieza::hoy()). --}}
@if($horas['porHoras']->isNotEmpty())
@php $limite = $horas['limite']; $ahora = $horas['ahora']; @endphp
<div style="background:#fef9ec;border:1.5px solid #D4AA6E;border-radius:0.875rem;padding:1rem 1.25rem;margin-bottom:1.5rem">
    <div style="display:flex;align-items:baseline;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:0.6rem">
        <h2 style="font-size:0.78rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#7a5800">Por horas · cuándo salen</h2>
        <span style="font-size:0.72rem;color:#7a5800">
            Limpieza hasta las <strong>{{ $horas['fin']->format('H:i') }}</strong> · deberían salir antes de las <strong>{{ $limite->format('H:i') }}</strong>
        </span>
    </div>
    <div style="display:flex;flex-direction:column;gap:6px">
        @foreach($horas['porHoras'] as $hab)
        @php
            $e = $hab->estanciaActiva;
            $sale = \App\Support\HorasLimpieza::salida($e);
            $vencida = $sale && $sale->lt($ahora);
            $tarde = $sale && ! $vencida && $sale->gt($limite);
        @endphp
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;background:#fff;border:1px solid {{ $tarde || $vencida ? '#f0b3c7' : '#EDE3D4' }};border-radius:8px;padding:8px 12px">
            <span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.35rem;font-weight:700;color:#1E1407;min-width:44px">{{ $hab->numero }}</span>
            <span style="font-size:0.82rem;font-weight:600;color:#1E1407;flex:1;min-width:120px">{{ $e->cliente?->nombre ?? '—' }}</span>
            <span style="font-size:0.78rem;color:#4A3728;white-space:nowrap">
                Entró {{ $e->checkin_hora ? \Carbon\Carbon::parse($e->checkin_hora)->format('H:i') : '—' }}
                · sale <strong>{{ $sale ? $sale->format($sale->isSameDay($ahora) ? 'H:i' : 'd/m H:i') : '—' }}</strong>
            </span>
            @if($vencida)
                <span style="font-size:0.68rem;font-weight:700;color:#8c2240;background:#fce4ec;border-radius:999px;padding:2px 9px">Ya debió salir</span>
            @elseif($tarde)
                <span style="font-size:0.68rem;font-weight:700;color:#8c2240;background:#fce4ec;border-radius:999px;padding:2px 9px">Sale después de las {{ $limite->format('H:i') }}</span>
            @endif
        </div>
        @endforeach
    </div>
</div>
@endif

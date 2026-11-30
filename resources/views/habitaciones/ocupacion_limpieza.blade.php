<x-app-layout>
<x-slot name="header">Ocupación</x-slot>

@php
    // Tipo de ingreso, con los colores de siempre del check-in.
    $tiposIngreso = [
        'walkin'         => ['Walk-in',        '#1e5c38', '#d6f0e2'],
        'noche_completa' => ['Walk-in',        '#1e5c38', '#d6f0e2'],
        'booking'        => ['Booking',        '#1a3d6e', '#d4e6f7'],
        'taxi'           => ['Taxi',           '#8c2240', '#fce4ec'],
        'horas'          => ['Por horas',      '#7a5800', '#fef4cc'],
        'cambio_hab'     => ['Cambio de hab.', '#4A3728', '#EDE3D4'],
    ];
    $limiteHoras = $horas['limite'];
    $ahora       = $horas['ahora'];
@endphp

<style>
@media (max-width: 768px) {
    body > div > div > main { padding: 1rem !important; }
}
.hab-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 1rem;
}
@media (max-width: 768px) {
    .hab-grid { grid-template-columns: 1fr; }
}
</style>

<div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.75rem">
    <div>
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Ocupación</h1>
        <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Estado actual de todas las habitaciones</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end">
        <span style="font-size:0.72rem;font-weight:700;background:#fde8ec;color:#8c2240;padding:4px 12px;border-radius:999px;border:1px solid #f5bfcc">
            {{ $ocupadas->count() }} ocupada{{ $ocupadas->count() !== 1 ? 's' : '' }}
        </span>
        <span style="font-size:0.72rem;font-weight:700;background:#d6f0e2;color:#1e5c38;padding:4px 12px;border-radius:999px;border:1px solid #b0ddc4">
            {{ $disponibles->count() }} libre{{ $disponibles->count() !== 1 ? 's' : '' }}
        </span>
        @if($mantenimiento->count())
        <span style="font-size:0.72rem;font-weight:700;background:#fef4cc;color:#7a5800;padding:4px 12px;border-radius:999px;border:1px solid #D4AA6E">
            {{ $mantenimiento->count() }} mantenimiento
        </span>
        @endif
    </div>
</div>

@include('habitaciones.partials.por-horas', ['horas' => $horas])

{{-- OCUPADAS --}}
@if($ocupadas->isNotEmpty())
<div style="margin-bottom:2rem">
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:1rem">
        <div style="width:10px;height:10px;background:#d9485e;border-radius:50%"></div>
        <h2 style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;color:#9B8C7A">Habitaciones ocupadas</h2>
    </div>
    <div class="hab-grid">
        @foreach($ocupadas as $hab)
        @php $est = $hab->estanciaActiva; $cliente = $est?->cliente; @endphp
        <div style="background:#FDFAF5;border:1.5px solid #f5bfcc;border-top:4px solid #d9485e;border-radius:0.875rem;padding:1.1rem 1.25rem;box-shadow:0 2px 8px rgba(0,0,0,0.05)">
            <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:0.875rem">
                <div>
                    <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2rem;font-weight:700;color:#1E1407;line-height:1">
                        Hab. {{ $hab->numero }}
                    </div>
                    <div style="font-size:0.75rem;color:#9B8C7A;text-transform:capitalize;margin-top:2px">{{ str_replace('_', ' ', $hab->tipo) }}</div>
                </div>
                @php [$tLabel, $tColor, $tBg] = $tiposIngreso[$est?->tipo_llegada] ?? ['Ocupada', '#8c2240', '#fde8ec']; @endphp
                <span style="font-size:0.7rem;font-weight:700;background:{{ $tBg }};color:{{ $tColor }};border-radius:999px;padding:3px 10px;flex-shrink:0">
                    {{ $tLabel }}
                </span>
            </div>

            @if($cliente)
            <div style="border-top:1px solid #EDE3D4;padding-top:0.75rem">
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px">
                    <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="#9B8C7A" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/>
                    </svg>
                    <a href="{{ route('estancias.detalle', $est->id) }}" style="font-size:0.88rem;font-weight:600;color:#1E1407;text-decoration:none" onmouseover="this.style.color='#B8935A'" onmouseout="this.style.color='#1E1407'">{{ $cliente->nombre }}</a>
                </div>

                @if($est)
                <div style="display:flex;flex-direction:column;gap:4px">
                    <div style="display:flex;align-items:center;gap:6px">
                        <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="#B8935A" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/>
                        </svg>
                        <span style="font-size:0.75rem;color:#4A3728">
                            Check-in:
                            <strong>{{ $est->checkin_fecha?->format('d/m/Y') }}
                            @if($est->checkin_hora) a las {{ \Carbon\Carbon::parse($est->checkin_hora)->format('H:i') }}@endif</strong>
                        </span>
                    </div>
                    @if($est->checkout_fecha)
                    <div style="display:flex;align-items:center;gap:6px">
                        <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="#3E7155" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 9V5.25A2.25 2.25 0 0 1 10.5 3h6a2.25 2.25 0 0 1 2.25 2.25v13.5A2.25 2.25 0 0 1 16.5 21h-6a2.25 2.25 0 0 1-2.25-2.25V15M12 9l3 3m0 0-3 3m3-3H2.25"/>
                        </svg>
                        <span style="font-size:0.75rem;color:#4A3728">
                            Sale:
                            <strong>{{ $est->checkout_fecha->format('d/m/Y') }}
                            @if($est->checkout_hora) a las {{ \Carbon\Carbon::parse($est->checkout_hora)->format('H:i') }}@endif</strong>
                        </span>
                    </div>
                    @php
                        $diasRestantes = (int) now()->startOfDay()->diffInDays($est->checkout_fecha->startOfDay(), false);
                        $saleAt = \App\Support\HorasLimpieza::salida($est);
                    @endphp
                    @if($est->tipo_llegada === 'horas' && $saleAt && $saleAt->gt($limiteHoras) && $saleAt->isSameDay($ahora))
                        <div style="margin-top:4px;font-size:0.7rem;font-weight:700;color:#8c2240;background:#fde8ec;border-radius:4px;padding:3px 8px;display:inline-block">
                            Sale después de las {{ $limiteHoras->format('H:i') }}: no se alcanza a limpiar en tu turno
                        </div>
                    @elseif($diasRestantes === 0)
                        <div style="margin-top:4px;font-size:0.7rem;font-weight:700;color:#8c2240;background:#fde8ec;border-radius:4px;padding:3px 8px;display:inline-block">
                            Sale hoy
                        </div>
                    @elseif($diasRestantes === 1)
                        <div style="margin-top:4px;font-size:0.7rem;font-weight:700;color:#7a5800;background:#fef4cc;border-radius:4px;padding:3px 8px;display:inline-block">
                            Sale mañana
                        </div>
                    @elseif($diasRestantes > 1)
                        <div style="margin-top:4px;font-size:0.7rem;color:#9B8C7A;padding:3px 0;display:inline-block">
                            Quedan {{ $diasRestantes }} días
                        </div>
                    @endif
                    @endif
                </div>
                @endif
            </div>
            @endif
        </div>
        @endforeach
    </div>
</div>
@endif

{{-- DISPONIBLES --}}
@if($disponibles->isNotEmpty())
<div style="margin-bottom:2rem">
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:1rem">
        <div style="width:10px;height:10px;background:#3E7155;border-radius:50%"></div>
        <h2 style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;color:#9B8C7A">Habitaciones libres</h2>
    </div>
    <div class="hab-grid">
        @foreach($disponibles as $hab)
        <div style="background:#FDFAF5;border:1.5px solid #b0ddc4;border-top:4px solid #3E7155;border-radius:0.875rem;padding:1.1rem 1.25rem;box-shadow:0 2px 8px rgba(0,0,0,0.04)">
            <div style="display:flex;align-items:center;justify-content:space-between">
                <div>
                    <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2rem;font-weight:700;color:#1E1407;line-height:1">
                        Hab. {{ $hab->numero }}
                    </div>
                    <div style="font-size:0.75rem;color:#9B8C7A;text-transform:capitalize;margin-top:2px">{{ str_replace('_', ' ', $hab->tipo) }}</div>
                </div>
                <span style="font-size:0.65rem;font-weight:700;background:#d6f0e2;color:#1e5c38;border:1px solid #b0ddc4;border-radius:999px;padding:3px 10px">
                    Libre
                </span>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endif

{{-- MANTENIMIENTO --}}
@if($mantenimiento->isNotEmpty())
<div>
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:1rem">
        <div style="width:10px;height:10px;background:#B8935A;border-radius:50%"></div>
        <h2 style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;color:#9B8C7A">En mantenimiento / limpieza pendiente</h2>
    </div>
    <div class="hab-grid">
        @foreach($mantenimiento as $hab)
        <div style="background:#FDFAF5;border:1.5px solid #E8D5A0;border-top:4px solid #B8935A;border-radius:0.875rem;padding:1.1rem 1.25rem;box-shadow:0 2px 8px rgba(0,0,0,0.04)">
            <div style="display:flex;align-items:center;justify-content:space-between">
                <div>
                    <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2rem;font-weight:700;color:#1E1407;line-height:1">
                        Hab. {{ $hab->numero }}
                    </div>
                    <div style="font-size:0.75rem;color:#9B8C7A;text-transform:capitalize;margin-top:2px">{{ str_replace('_', ' ', $hab->tipo) }}</div>
                </div>
                <span style="font-size:0.65rem;font-weight:700;background:#fef4cc;color:#7a5800;border:1px solid #D4AA6E;border-radius:999px;padding:3px 10px">
                    Pendiente
                </span>
            </div>
            <div style="margin-top:0.75rem">
                <a href="{{ route('habitaciones.mantenimiento') }}"
                   style="font-size:0.75rem;color:#B8935A;font-weight:600;text-decoration:none">
                    → Ir a limpieza
                </a>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endif

@if($ocupadas->isEmpty() && $disponibles->isEmpty() && $mantenimiento->isEmpty())
    <div style="text-align:center;padding:4rem 1rem;background:#FDFAF5;border:1px dashed #DDD0C0;border-radius:0.875rem">
        <p style="font-size:0.9rem;color:#9B8C7A">No hay habitaciones registradas</p>
    </div>
@endif

</x-app-layout>

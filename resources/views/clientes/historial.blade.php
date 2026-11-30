<x-app-layout>

@php
    $llegadaLabel = ['walkin'=>'Calle','taxi'=>'Taxi','booking'=>'Booking','horas'=>'Horas','cambio_hab'=>'Cambio de hab.'];
    $llegadaColor = [
        'walkin'     => ['bg'=>'#E8F4EE','color'=>'#1e5c38','border'=>'#3E7155'],
        'taxi'       => ['bg'=>'#FDF0F4','color'=>'#7a1a35','border'=>'#A6375A'],
        'booking'    => ['bg'=>'#EEF2FF','color'=>'#1a3d6e','border'=>'#2D5F8A'],
        'horas'      => ['bg'=>'#FEF4CC','color'=>'#7a5800','border'=>'#D4AA6E'],
        'cambio_hab' => ['bg'=>'#EDE3D4','color'=>'#4A3728','border'=>'#C5B8A4'],
    ];
    $medioLabel = ['efectivo'=>'Efectivo','yape_plin'=>'Yape/Plin','pos'=>'POS'];
    $medioColor = [
        'efectivo'  => ['bg'=>'#E8F4EE','color'=>'#1e5c38'],
        'yape_plin' => ['bg'=>'#EEF2FF','color'=>'#1a3d6e'],
        'pos'       => ['bg'=>'#F5F0FF','color'=>'#5B2D8A'],
    ];
@endphp

{{-- Volver --}}
<div style="margin-bottom:1rem">
    <a href="{{ route('clientes.registro') }}"
       style="display:inline-flex;align-items:center;gap:5px;font-size:0.72rem;color:#9B8C7A;text-decoration:none"
       onmouseover="this.style.color='#1E1407'" onmouseout="this.style.color='#9B8C7A'">
        <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/>
        </svg>
        Registro de huéspedes
    </a>
</div>

{{-- HEADER DEL CLIENTE --}}
<div style="background:white;border:1.5px solid #DDD0C0;border-radius:0.875rem;padding:1.25rem 1.5rem;margin-bottom:1.5rem">
    <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:0.75rem">
        <div>
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.8rem;font-weight:600;color:#1E1407;line-height:1.1;margin:0">
                {{ $cliente->nombre }}
            </h1>
            <div style="display:flex;flex-wrap:wrap;gap:1.25rem;margin-top:0.5rem">
                @if($cliente->tipo_documento && $cliente->numero_documento)
                <div style="font-size:0.78rem;color:#9B8C7A">
                    {{ strtoupper($cliente->tipo_documento) }}: <span style="color:#4A3728;font-weight:600">{{ $cliente->numero_documento }}</span>
                </div>
                @endif
                @if($cliente->nacionalidad)
                <div style="font-size:0.78rem;color:#9B8C7A">
                    Nac.: <span style="color:#4A3728;font-weight:600">{{ $cliente->nacionalidad }}</span>
                </div>
                @endif
                @if($cliente->telefono)
                <div style="font-size:0.78rem;color:#9B8C7A">
                    Tel.: <span style="color:#4A3728;font-weight:600">{{ $cliente->telefono }}</span>
                </div>
                @endif
                @if($cliente->whatsapp)
                <div style="font-size:0.78rem;color:#9B8C7A">
                    WA: <span style="color:#4A3728;font-weight:600">{{ $cliente->whatsapp }}</span>
                </div>
                @endif
            </div>
        </div>
        <div style="display:flex;gap:0.875rem;flex-wrap:wrap">
            <div style="text-align:center;background:#F5EFE6;border-radius:8px;padding:0.6rem 1rem">
                <div style="font-size:0.62rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#9B8C7A">Visitas</div>
                <div style="font-size:1.5rem;font-weight:700;color:#1E1407;line-height:1.1">{{ $totalVisitas }}</div>
            </div>
            <div style="text-align:center;background:#F5EFE6;border-radius:8px;padding:0.6rem 1rem">
                <div style="font-size:0.62rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#9B8C7A">Total cobrado</div>
                <div style="font-size:1.5rem;font-weight:700;color:#3E7155;line-height:1.1">S/. {{ number_format($totalCobrado, 2) }}</div>
            </div>
        </div>
    </div>
</div>

{{-- ESTANCIAS --}}
@forelse($estanciasConFilas as $item)
@php
    $est  = $item['estancia'];
    $hab  = $est->habitacion;
    $lc   = $llegadaColor[$est->tipo_llegada] ?? ['bg'=>'#F0EDE8','color'=>'#666','border'=>'#CCC'];
    $finalizada = $est->estado === 'finalizada';
    $totalEst   = $est->pagos->sum('monto');
@endphp

<div style="margin-bottom:1.5rem;border:1.5px solid #DDD0C0;border-radius:0.875rem;overflow:hidden">

    {{-- Mini-header de la estancia --}}
    <div style="background:#F5EFE6;padding:0.75rem 1.25rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.5rem;border-bottom:1px solid #DDD0C0">
        <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap">
            <span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.4rem;font-weight:700;color:#1E1407">
                Hab. {{ $hab?->numero ?? '—' }}
            </span>
            <span style="background:{{ $lc['bg'] }};color:{{ $lc['color'] }};border:1px solid {{ $lc['border'] }};padding:2px 10px;border-radius:999px;font-size:0.72rem;font-weight:700">
                {{ $llegadaLabel[$est->tipo_llegada] ?? ucfirst($est->tipo_llegada) }}
            </span>
            <span style="font-size:0.82rem;color:#6B5E52">
                {{ \Carbon\Carbon::parse($est->checkin_fecha)->format('d/m/Y') }}
                @if($est->checkin_hora) <span style="color:#9B8C7A">{{ substr($est->checkin_hora,0,5) }}</span>@endif
                →
                {{ $est->checkout_fecha ? \Carbon\Carbon::parse($est->checkout_fecha)->format('d/m/Y') : '—' }}
                @if($est->checkout_hora) <span style="color:#9B8C7A">{{ substr($est->checkout_hora,0,5) }}</span>@endif
            </span>
            @if($est->tipo_llegada === 'taxi' && $est->comision_taxi)
            <span style="font-size:0.72rem;color:#A6375A;font-weight:600">Com. taxi: S/. {{ number_format($est->comision_taxi,2) }}</span>
            @endif
        </div>
        <div style="display:flex;align-items:center;gap:0.75rem">
            <span style="font-size:0.82rem;font-weight:700;color:#3E7155">S/. {{ number_format($totalEst, 2) }}</span>
            @if($finalizada)
                <span style="font-size:0.68rem;font-weight:700;padding:2px 8px;border-radius:999px;background:#EDE3D4;color:#4A3728;border:1px solid #DDD0C0">Finalizada</span>
            @else
                <span style="font-size:0.68rem;font-weight:700;padding:2px 8px;border-radius:999px;background:#d6f0e2;color:#1e5c38;border:1px solid #3E7155">Activa</span>
            @endif
            <a href="{{ route('estancias.detalle', $est->id) }}"
               style="font-size:0.72rem;color:#9B8C7A;text-decoration:none;padding:3px 10px;border:1px solid #DDD0C0;border-radius:6px;background:white"
               onmouseover="this.style.borderColor='#B8935A';this.style.color='#B8935A'"
               onmouseout="this.style.borderColor='#DDD0C0';this.style.color='#9B8C7A'">Ver ficha</a>
        </div>
    </div>

    {{-- Tabla de abonos --}}
    @if($item['filas']->isEmpty())
    <div style="padding:1rem 1.25rem;font-size:0.82rem;color:#C5B8A4;font-style:italic;background:white">Sin pagos registrados.</div>
    @else
    <div style="overflow-x:auto;background:white">
    <table style="width:100%;border-collapse:collapse;font-size:0.8rem;font-family:'DM Sans',sans-serif">
        <thead>
            <tr style="background:#6F7D5C;color:white">
                <th style="padding:7px 12px;text-align:left;font-weight:600;white-space:nowrap">Fecha</th>
                <th style="padding:7px 12px;text-align:left;font-weight:600;white-space:nowrap">Hora</th>
                <th style="padding:7px 12px;text-align:center;font-weight:600;white-space:nowrap">#Noches</th>
                <th style="padding:7px 12px;text-align:center;font-weight:600;white-space:nowrap">Hab.</th>
                <th style="padding:7px 12px;text-align:right;font-weight:600;white-space:nowrap">Monto</th>
                <th style="padding:7px 12px;text-align:center;font-weight:600;white-space:nowrap">Medio</th>
                <th style="padding:7px 12px;text-align:left;font-weight:600;white-space:nowrap">Encargado</th>
                <th style="padding:7px 12px;text-align:center;font-weight:600;white-space:nowrap">Check out</th>
            </tr>
        </thead>
        <tbody>
            @foreach($item['filas'] as $i => $f)
            @php
                if ($f['es_primero'])                          { $rowBg = $i%2===0?'#F9F6F0':'#FDFAF5'; $mark=''; }
                elseif ($f['es_renov'])                        { $rowBg = '#EEF5FF'; $mark='🔄 '; }
                elseif ($f['tipo']==='noche_completa')         { $rowBg = '#EDFBF1'; $mark='🌙 '; }
                elseif ($f['tipo']==='horas_adicionales')      { $rowBg = '#FFFBEA'; $mark='⏱ '; }
                elseif ($f['tipo']==='tiempo_adicional')       { $rowBg = '#FFF8E8'; $mark='⏰ '; }
                elseif ($f['tipo']==='cobro_deuda')            { $rowBg = '#FEF9E7'; $mark='💰 '; }
                elseif ($f['tipo']==='pago_taxista')           { $rowBg = '#FDF0F4'; $mark='🚕 '; }
                else                                           { $rowBg = $i%2===0?'#F9F6F0':'#FDFAF5'; $mark=''; }
                $mc = $medioColor[$f['metodo_pago']] ?? ['bg'=>'#F0EDE8','color'=>'#666'];
            @endphp
            <tr style="background:{{ $rowBg }};border-bottom:1px solid #EDE3D4">
                <td style="padding:7px 12px;color:#4A3F35;font-weight:500">{{ $f['fecha'] }}</td>
                <td style="padding:7px 12px;color:#6B5E52;font-family:monospace;font-size:0.82rem">{{ $f['hora'] }}</td>
                <td style="padding:7px 12px;text-align:center;font-weight:700;color:#1E1407">{{ $mark }}{{ $f['noches'] }}</td>
                <td style="padding:7px 12px;text-align:center;font-size:0.95rem;font-weight:700;color:#1E1407">{{ $f['habitacion'] }}</td>
                <td style="padding:7px 12px;text-align:right;font-weight:700;color:#1E1407">S/. {{ $f['monto'] }}</td>
                <td style="padding:7px 12px;text-align:center">
                    <span style="background:{{ $mc['bg'] }};color:{{ $mc['color'] }};padding:2px 8px;border-radius:999px;font-size:0.7rem;font-weight:600;white-space:nowrap">
                        {{ $medioLabel[$f['metodo_pago']] ?? $f['metodo_pago'] }}
                    </span>
                </td>
                <td style="padding:7px 12px;color:#4A3F35;white-space:nowrap">{{ $f['encargado'] }}</td>
                <td style="padding:7px 12px;text-align:center;font-weight:600;color:#1E1407;font-size:0.85rem;white-space:nowrap">{{ $f['checkout'] ?: '—' }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background:#F0EDE8;border-top:1.5px solid #DDD0C0">
                <td colspan="4" style="padding:6px 12px;font-size:0.7rem;color:#9B8C7A;font-weight:600;text-transform:uppercase">Total estancia</td>
                <td style="padding:6px 12px;text-align:right;font-weight:700;color:#3E7155">S/. {{ number_format($totalEst, 2) }}</td>
                <td colspan="3"></td>
            </tr>
        </tfoot>
    </table>
    </div>
    @endif
</div>
@empty
<div style="text-align:center;padding:3rem;color:#9B8C7A;font-style:italic">
    Este huésped no tiene estancias registradas.
</div>
@endforelse

</x-app-layout>

<x-app-layout>

@php
    $finalizada   = $estancia->estado === 'finalizada';
    $totalPagado  = $estancia->pagos->sum('monto');
    $deudaCliente = ($estancia->tipo_deuda === 'cliente_debe' && ($estancia->monto_deuda ?? 0) > 0) ? (float)$estancia->monto_deuda : 0;
    $deudaHotel   = ($estancia->tipo_deuda === 'hotel_debe'   && ($estancia->monto_deuda ?? 0) > 0) ? (float)$estancia->monto_deuda : 0;
    $hab          = $estancia->habitacion;
    $cliente      = $estancia->cliente;

    $llegadaLabel = ['walkin'=>'Calle / Walk-in','taxi'=>'Taxi','booking'=>'Booking','horas'=>'Horas','cambio_hab'=>'Cambio de hab.'];
    $llegadaColor = [
        'walkin'     => ['bg'=>'#E8F4EE','color'=>'#1e5c38','border'=>'#3E7155'],
        'taxi'       => ['bg'=>'#FDF0F4','color'=>'#7a1a35','border'=>'#A6375A'],
        'booking'    => ['bg'=>'#EEF2FF','color'=>'#1a3d6e','border'=>'#2D5F8A'],
        'horas'      => ['bg'=>'#FEF4CC','color'=>'#7a5800','border'=>'#D4AA6E'],
        'cambio_hab' => ['bg'=>'#EDE3D4','color'=>'#4A3728','border'=>'#C5B8A4'],
    ];
    $lc = $llegadaColor[$estancia->tipo_llegada] ?? ['bg'=>'#F0EDE8','color'=>'#666','border'=>'#CCC'];

    $medioLabel = ['efectivo'=>'Efectivo','yape_plin'=>'Yape / Plin','pos'=>'POS'];
    $medioColor = [
        'efectivo'  => ['bg'=>'#E8F4EE','color'=>'#1e5c38'],
        'yape_plin' => ['bg'=>'#EEF2FF','color'=>'#1a3d6e'],
        'pos'       => ['bg'=>'#F5F0FF','color'=>'#5B2D8A'],
    ];
@endphp

<style>
@media print {
    .no-print { display: none !important; }
    body { background: white !important; }
}
</style>

{{-- Botón volver --}}
<div style="margin-bottom:1rem" class="no-print">
    <a href="javascript:history.back()"
       style="display:inline-flex;align-items:center;gap:5px;font-size:0.72rem;color:#9B8C7A;text-decoration:none"
       onmouseover="this.style.color='#1E1407'" onmouseout="this.style.color='#9B8C7A'">
        <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/>
        </svg>
        Volver
    </a>
</div>

{{-- ═══════════════════════════════════════════════
     FICHA HEADER
═══════════════════════════════════════════════ --}}
<div style="background:white;border:1.5px solid #DDD0C0;border-radius:0.875rem;padding:1.25rem 1.5rem;margin-bottom:1.25rem">

    {{-- Fila 1: Nombre + estado + acciones --}}
    <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:0.75rem;margin-bottom:1rem">
        <div>
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.8rem;font-weight:600;color:#1E1407;line-height:1.1;margin:0">
                {{ $cliente?->nombre ?? 'Huésped' }}
            </h1>
            @if($cliente?->numero_documento)
            <div style="font-size:0.75rem;color:#9B8C7A;margin-top:3px">
                {{ strtoupper($cliente->tipo_documento ?? 'DNI') }}: {{ $cliente->numero_documento }}
                @if($cliente->nacionalidad) · {{ $cliente->nacionalidad }}@endif
                @if($cliente->telefono) · {{ $cliente->telefono }}@endif
            </div>
            @endif
        </div>
        <div style="display:flex;gap:0.5rem;align-items:center;flex-wrap:wrap">
            @if($finalizada)
                <span style="font-size:0.72rem;font-weight:700;padding:4px 12px;border-radius:999px;background:#EDE3D4;color:#4A3728;border:1px solid #DDD0C0">Finalizada</span>
            @else
                <span style="font-size:0.72rem;font-weight:700;padding:4px 12px;border-radius:999px;background:#d6f0e2;color:#1e5c38;border:1px solid #3E7155">Activa</span>
            @endif
            <button onclick="window.print()" class="no-print"
                    style="font-size:0.75rem;font-weight:600;color:#9B8C7A;padding:5px 12px;border:1.5px solid #DDD0C0;border-radius:6px;background:white;cursor:pointer">
                🖨 Imprimir
            </button>
            @if(Auth::user()->rol === 'admin')
            <a href="{{ route('estancias.edit', $estancia->id) }}" class="no-print"
               style="font-size:0.75rem;font-weight:600;color:#9B8C7A;text-decoration:none;padding:5px 12px;border:1.5px solid #DDD0C0;border-radius:6px">
                Editar
            </a>
            @endif
        </div>
    </div>

    {{-- Fila 2: datos fijos de la estancia (como en la ficha física) --}}
    <div style="display:flex;flex-wrap:wrap;gap:1.5rem;align-items:center;padding-top:0.875rem;border-top:1px solid #EDE3D4">

        {{-- Habitación --}}
        <div>
            <div style="font-size:0.62rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#9B8C7A">Habitación</div>
            <div style="font-size:1.5rem;font-weight:700;color:#1E1407;line-height:1">{{ $hab?->numero ?? '—' }}</div>
        </div>

        {{-- Check-in --}}
        <div>
            <div style="font-size:0.62rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#9B8C7A">Check-in</div>
            <div style="font-size:0.9rem;font-weight:600;color:#1E1407">
                {{ \Carbon\Carbon::parse($estancia->checkin_fecha)->format('d/m/Y') }}
                @if($estancia->checkin_hora)
                <span style="color:#9B8C7A;font-weight:400;font-size:0.8rem">{{ substr($estancia->checkin_hora,0,5) }}</span>
                @endif
            </div>
        </div>

        {{-- Check-out --}}
        <div>
            <div style="font-size:0.62rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#9B8C7A">
                {{ $finalizada ? 'Check-out' : 'Salida prev.' }}
            </div>
            <div style="font-size:0.9rem;font-weight:600;color:#1E1407">
                {{ $estancia->checkout_fecha ? \Carbon\Carbon::parse($estancia->checkout_fecha)->format('d/m/Y') : '—' }}
                @if($estancia->checkout_hora)
                <span style="color:#9B8C7A;font-weight:400;font-size:0.8rem">{{ substr($estancia->checkout_hora,0,5) }}</span>
                @endif
            </div>
        </div>

        {{-- Tipo llegada --}}
        <div>
            <div style="font-size:0.62rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#9B8C7A">Tipo llegada</div>
            <span style="display:inline-block;margin-top:3px;background:{{ $lc['bg'] }};color:{{ $lc['color'] }};border:1px solid {{ $lc['border'] }};padding:3px 12px;border-radius:999px;font-size:0.78rem;font-weight:700">
                {{ $llegadaLabel[$estancia->tipo_llegada] ?? ucfirst($estancia->tipo_llegada) }}
            </span>
        </div>

        {{-- Precio/noche --}}
        @if($hab)
        <div>
            <div style="font-size:0.62rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#9B8C7A">Precio / noche</div>
            <div style="font-size:0.9rem;font-weight:600;color:#1E1407">S/. {{ number_format($hab->precio_noche, 2) }}</div>
        </div>
        @endif

        {{-- Taxi info --}}
        @if($estancia->tipo_llegada === 'taxi')
        <div>
            <div style="font-size:0.62rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#9B8C7A">Comisión taxi</div>
            <div style="font-size:0.9rem;font-weight:600;color:#A6375A">
                {{ $estancia->comision_taxi ? 'S/. ' . number_format($estancia->comision_taxi, 2) : '—' }}
            </div>
        </div>
        @if($estancia->taxista)
        <div>
            <div style="font-size:0.62rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#9B8C7A">Taxista</div>
            <div style="font-size:0.85rem;font-weight:600;color:#1E1407">{{ $estancia->taxista->nombre }}</div>
        </div>
        @endif
        @endif

        {{-- Huéspedes --}}
        @if($estancia->num_huespedes)
        <div>
            <div style="font-size:0.62rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#9B8C7A">Huéspedes</div>
            <div style="font-size:0.9rem;font-weight:600;color:#1E1407">{{ $estancia->num_huespedes }}</div>
        </div>
        @endif

        {{-- Recibió (recepcionista check-in) --}}
        <div>
            <div style="font-size:0.62rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#9B8C7A">Recibió</div>
            <div style="font-size:0.85rem;font-weight:600;color:#1E1407">{{ $estancia->recepcionista?->nombre ?? '—' }}</div>
        </div>

        {{-- Total cobrado --}}
        <div style="margin-left:auto;text-align:right">
            <div style="font-size:0.62rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#9B8C7A">Total cobrado</div>
            <div style="font-size:1.4rem;font-weight:700;color:#3E7155">S/. {{ number_format($totalPagado, 2) }}</div>
            @if($deudaCliente > 0)
            <div style="font-size:0.75rem;font-weight:600;color:#7a5800;margin-top:2px">⚠ Debe S/. {{ number_format($deudaCliente, 2) }}</div>
            @elseif($deudaHotel > 0)
            <div style="font-size:0.75rem;font-weight:600;color:#1a3d6e;margin-top:2px">↩ Cambio S/. {{ number_format($deudaHotel, 2) }}</div>
            @endif
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════
     TABLA DE ABONOS (una fila por pago)
═══════════════════════════════════════════════ --}}
@if($filas->isEmpty())
<div style="text-align:center;padding:2.5rem;color:#9B8C7A;font-style:italic;background:white;border:1px solid #DDD0C0;border-radius:0.75rem">
    Sin pagos registrados.
</div>
@else
<div style="overflow-x:auto;border-radius:0.75rem;border:1px solid #DDD0C0;background:white">
<table style="width:100%;border-collapse:collapse;font-size:0.82rem;font-family:'DM Sans',sans-serif">
    <thead>
        <tr style="background:#6F7D5C;color:white">
            <th style="padding:9px 12px;text-align:left;font-weight:600;white-space:nowrap">Fecha</th>
            <th style="padding:9px 12px;text-align:left;font-weight:600;white-space:nowrap">Hora</th>
            <th style="padding:9px 12px;text-align:center;font-weight:600;white-space:nowrap">#Noches</th>
            <th style="padding:9px 12px;text-align:center;font-weight:600;white-space:nowrap">Hab.</th>
            <th style="padding:9px 12px;text-align:right;font-weight:600;white-space:nowrap">Monto cancelado</th>
            <th style="padding:9px 12px;text-align:center;font-weight:600;white-space:nowrap">Medio de pago</th>
            <th style="padding:9px 12px;text-align:left;font-weight:600;white-space:nowrap">Nombre encargado</th>
            <th style="padding:9px 12px;text-align:center;font-weight:600;white-space:nowrap">Check out</th>
        </tr>
    </thead>
    <tbody>
        @foreach($filas as $i => $f)
        @php
            if ($f['es_primero']) {
                $rowBg   = $i % 2 === 0 ? '#F9F6F0' : '#FDFAF5';
                $rowMark = '';
            } elseif ($f['es_renov']) {
                $rowBg   = '#EEF5FF';
                $rowMark = '🔄';
            } elseif ($f['tipo'] === 'noche_completa')    { $rowBg = '#EDFBF1'; $rowMark = '🌙'; }
            elseif ($f['tipo'] === 'horas_adicionales')   { $rowBg = '#FFFBEA'; $rowMark = '⏱'; }
            elseif ($f['tipo'] === 'tiempo_adicional')    { $rowBg = '#FFF8E8'; $rowMark = '⏰'; }
            elseif ($f['tipo'] === 'cobro_deuda')         { $rowBg = '#FEF9E7'; $rowMark = '💰'; }
            elseif ($f['tipo'] === 'pago_taxista')        { $rowBg = '#FDF0F4'; $rowMark = '🚕'; }
            else { $rowBg = $i % 2 === 0 ? '#F9F6F0' : '#FDFAF5'; $rowMark = ''; }

            $mc = $medioColor[$f['metodo_pago']] ?? ['bg'=>'#F0EDE8','color'=>'#666'];
        @endphp
        <tr style="background:{{ $rowBg }};border-bottom:1px solid #EDE3D4">
            <td style="padding:9px 12px;color:#4A3F35;font-weight:500">{{ $f['fecha'] }}</td>
            <td style="padding:9px 12px;color:#6B5E52;font-family:monospace;font-size:0.85rem">{{ $f['hora'] }}</td>
            <td style="padding:9px 12px;text-align:center;font-weight:700;color:#1E1407;font-size:0.9rem">
                @if($rowMark) <span style="font-size:0.8rem">{{ $rowMark }}</span> @endif
                {{ $f['noches'] }}
            </td>
            <td style="padding:9px 12px;text-align:center;font-size:1rem;font-weight:700;color:#1E1407">
                {{ $f['habitacion'] }}
            </td>
            <td style="padding:9px 12px;text-align:right;font-weight:700;color:#1E1407;font-size:0.92rem">
                S/. {{ $f['monto'] }}
            </td>
            <td style="padding:9px 12px;text-align:center">
                <span style="background:{{ $mc['bg'] }};color:{{ $mc['color'] }};padding:2px 10px;border-radius:999px;font-size:0.72rem;font-weight:600;white-space:nowrap">
                    {{ $medioLabel[$f['metodo_pago']] ?? $f['metodo_pago'] }}
                </span>
            </td>
            <td style="padding:9px 12px;color:#4A3F35;white-space:nowrap">{{ $f['encargado'] }}</td>
            <td style="padding:9px 12px;text-align:center;font-weight:600;color:#1E1407;font-size:0.88rem;white-space:nowrap">
                {{ $f['checkout'] ?: '—' }}
            </td>
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr style="background:#F0EDE8;border-top:2px solid #DDD0C0">
            <td colspan="4" style="padding:8px 12px;font-size:0.72rem;color:#9B8C7A;font-weight:600;text-transform:uppercase;letter-spacing:0.04em">Total</td>
            <td style="padding:8px 12px;text-align:right;font-weight:700;font-size:0.95rem;color:#3E7155">
                S/. {{ number_format($totalPagado, 2) }}
            </td>
            <td colspan="3"></td>
        </tr>
    </tfoot>
</table>
</div>
@endif

{{-- ═══════════════════════════════════════════════
     CUENTA: lo que vale la estancia frente a lo pagado
═══════════════════════════════════════════════ --}}
@php
    $cargos       = $estancia->cargos()->with('usuario')->get();
    $totalCargos  = (float) $cargos->sum('monto');
    $saldoCuenta  = round($totalCargos - (float) $totalPagado, 2);
    $pagadoHasta  = $saldoCuenta > 0 ? $estancia->pagadoHasta() : null;
@endphp
@if($cargos->isNotEmpty())
<div style="margin-top:1rem;border-radius:0.75rem;border:1px solid #DDD0C0;background:white;padding:1rem 1.25rem">
    <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#9B8C7A;margin-bottom:0.6rem">Cuenta</div>
    <table style="width:100%;border-collapse:collapse;font-size:0.8rem;font-family:'DM Sans',sans-serif">
        @foreach($cargos as $cg)
        <tr style="border-bottom:1px solid #F0EDE8">
            <td style="padding:5px 0;color:#9B8C7A;white-space:nowrap;width:1%">{{ $cg->created_at->format('d/m H:i') }}</td>
            <td style="padding:5px 10px;color:#1E1407;font-weight:600;white-space:nowrap;width:1%">{{ $cg->etiqueta() }}</td>
            <td style="padding:5px 10px;color:#6B5E52">{{ $cg->descripcion }}{{ $cg->usuario ? ' · ' . $cg->usuario->nombre : '' }}</td>
            <td style="padding:5px 0;text-align:right;font-weight:700;color:{{ $cg->monto < 0 ? '#1a3d6e' : '#1E1407' }};white-space:nowrap">S/. {{ number_format($cg->monto, 2) }}</td>
        </tr>
        @endforeach
        <tr>
            <td colspan="3" style="padding:7px 0 2px;color:#4A3728;font-weight:700">Vale la estancia</td>
            <td style="padding:7px 0 2px;text-align:right;font-weight:700;color:#1E1407">S/. {{ number_format($totalCargos, 2) }}</td>
        </tr>
        <tr>
            <td colspan="3" style="padding:2px 0;color:#4A3728">− Pagado</td>
            <td style="padding:2px 0;text-align:right;color:#3E7155;font-weight:700">S/. {{ number_format($totalPagado, 2) }}</td>
        </tr>
        <tr style="border-top:2px solid #DDD0C0">
            <td colspan="3" style="padding:7px 0;font-weight:800;color:{{ $saldoCuenta > 0 ? '#7a5800' : ($saldoCuenta < 0 ? '#1a3d6e' : '#3E7155') }}">
                @if($saldoCuenta > 0) Debe el huésped{{ $pagadoHasta ? ' · pagado hasta el ' . $pagadoHasta->format('d/m') : '' }}
                @elseif($saldoCuenta < 0) Debe el hotel (cobrado de más)
                @else Cuenta saldada
                @endif
            </td>
            <td style="padding:7px 0;text-align:right;font-weight:800;color:{{ $saldoCuenta > 0 ? '#7a5800' : ($saldoCuenta < 0 ? '#1a3d6e' : '#3E7155') }}">S/. {{ number_format(abs($saldoCuenta), 2) }}</td>
        </tr>
    </table>
</div>
@endif

{{-- Historial de cambios (colapsable, solo admin) --}}
@if(Auth::user()->rol === 'admin' && $historial->count() > 0)
<details style="margin-top:1.25rem" class="no-print">
    <summary style="font-size:0.75rem;font-weight:600;color:#9B8C7A;cursor:pointer;padding:6px 0;user-select:none">
        Ver historial de cambios ({{ $historial->count() }} eventos)
    </summary>
    <div style="margin-top:0.75rem;background:white;border:1px solid #DDD0C0;border-radius:0.625rem;padding:1rem">
        @foreach($historial as $h)
        <div style="display:flex;gap:0.75rem;margin-bottom:0.625rem;padding-bottom:0.625rem;border-bottom:1px solid #F0EDE8;font-size:0.75rem">
            <span style="color:#9B8C7A;white-space:nowrap;flex-shrink:0">{{ $h->created_at->format('d/m H:i') }}</span>
            <span style="font-weight:600;color:#4A3728;flex-shrink:0">{{ $h->accion }}</span>
            <span style="color:#6B5E52;flex:1">{{ $h->detalle }}</span>
            <span style="color:#9B8C7A;flex-shrink:0">{{ $h->usuario?->nombre ?? '—' }}</span>
        </div>
        @endforeach
    </div>
</details>
@endif

</x-app-layout>

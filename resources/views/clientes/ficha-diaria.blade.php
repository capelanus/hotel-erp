<x-app-layout>

<style>
@media print {
    .no-print { display: none !important; }
    body { background: white !important; }
    .print-full { margin: 0 !important; padding: 0 !important; }
    table { font-size: 10px !important; }
}
</style>

{{-- Encabezado --}}
<div class="no-print" style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem">
    <div style="display:flex;align-items:center;gap:0.75rem">
        <a href="{{ route('clientes.index', ['fecha' => $fecha->toDateString()]) }}"
           style="font-size:0.78rem;color:#9B8C7A;text-decoration:none;padding:4px 10px;border:1px solid #DDD0C0;border-radius:6px;background:#FDFAF5">
            ← Volver
        </a>
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.6rem;font-weight:600;color:#1E1407;margin:0">
            Ficha del día
        </h1>
    </div>
    <button onclick="window.print()"
            style="display:flex;align-items:center;gap:0.4rem;padding:7px 16px;background:#3E7155;color:white;border:none;border-radius:7px;font-size:0.82rem;font-weight:600;cursor:pointer">
        🖨 Imprimir
    </button>
</div>

{{-- Navegación de fecha --}}
<div style="display:flex;align-items:center;justify-content:space-between;background:#FDFAF5;border:1px solid #DDD0C0;border-radius:0.75rem;padding:0.55rem 1rem;margin-bottom:1.25rem" class="no-print">
    <a href="{{ route('clientes.fichaDiaria', ['fecha' => $ayer]) }}"
       style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;border-radius:50%;color:#9B8C7A;text-decoration:none;font-size:1.2rem;font-weight:bold"
       onmouseover="this.style.background='#EDE3D4'" onmouseout="this.style.background=''">‹</a>

    <div style="display:flex;align-items:center;gap:0.75rem">
        <input type="date" id="fecha-picker" style="position:absolute;opacity:0;pointer-events:none"
               value="{{ $fecha->toDateString() }}" max="{{ \Carbon\Carbon::today()->toDateString() }}"
               onchange="window.location='{{ route('clientes.fichaDiaria') }}?fecha='+this.value">
        <button onclick="document.getElementById('fecha-picker').showPicker()"
                style="font-size:0.9rem;font-weight:600;color:#1E1407;background:none;border:none;cursor:pointer;font-family:'DM Sans',sans-serif">
            {{ $fechaLabel }}
        </button>
        @if(!$esHoy)
            <a href="{{ route('clientes.fichaDiaria') }}"
               style="font-size:0.72rem;font-weight:600;background:#FEF4CC;color:#7a5800;padding:3px 10px;border-radius:999px;text-decoration:none;border:1px solid #D4AA6E">
                → Hoy
            </a>
        @endif
    </div>

    @if(!$esHoy)
        <a href="{{ route('clientes.fichaDiaria', ['fecha' => $manana]) }}"
           style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;border-radius:50%;color:#9B8C7A;text-decoration:none;font-size:1.2rem;font-weight:bold"
           onmouseover="this.style.background='#EDE3D4'" onmouseout="this.style.background=''">›</a>
    @else
        <div style="width:32px"></div>
    @endif
</div>

{{-- Encabezado de impresión (solo en print) --}}
<div style="display:none" class="print-header">
    <h2 style="font-family:serif;font-size:1.1rem;margin:0 0 4px">Ficha del día — {{ $fechaLabel }}</h2>
    <p style="font-size:0.75rem;color:#555;margin:0">Mi Hostal Hostel · Generado {{ now()->format('d/m/Y H:i') }}</p>
    <hr style="margin:6px 0 10px">
</div>
<style>@media print { .print-header { display:block !important; } }</style>

@if($filas->isEmpty())
    <div style="text-align:center;padding:3rem;color:#9B8C7A;font-style:italic">
        Sin registros de pagos para este día.
    </div>
@else

{{-- TABLA PRINCIPAL --}}
<div style="overflow-x:auto;border-radius:0.75rem;border:1px solid #DDD0C0;background:white">
<table style="width:100%;border-collapse:collapse;font-size:0.8rem;font-family:'DM Sans',sans-serif">
    <thead>
        <tr style="background:#6F7D5C;color:white">
            <th style="padding:9px 10px;text-align:left;font-weight:600;white-space:nowrap">Fecha</th>
            <th style="padding:9px 10px;text-align:left;font-weight:600;white-space:nowrap">Hora</th>
            <th style="padding:9px 10px;text-align:center;font-weight:600;white-space:nowrap">#Noches</th>
            <th style="padding:9px 10px;text-align:center;font-weight:600;white-space:nowrap">Hab.</th>
            <th style="padding:9px 10px;text-align:left;font-weight:600;white-space:nowrap">Huésped</th>
            <th style="padding:9px 10px;text-align:right;font-weight:600;white-space:nowrap">Monto</th>
            <th style="padding:9px 10px;text-align:center;font-weight:600;white-space:nowrap">Medio</th>
            <th style="padding:9px 10px;text-align:left;font-weight:600;white-space:nowrap">Encargado</th>
            <th style="padding:9px 10px;text-align:center;font-weight:600;white-space:nowrap">Check out</th>
            <th style="padding:9px 10px;text-align:center;font-weight:600;white-space:nowrap">Llegada</th>
            <th style="padding:9px 10px;text-align:right;font-weight:600;white-space:nowrap">S/./noche</th>
            <th style="padding:9px 10px;text-align:right;font-weight:600;white-space:nowrap">Com. taxi</th>
        </tr>
    </thead>
    <tbody>
        @foreach($filas as $i => $f)
        @php
            // Row color by type
            if ($f['es_primero'] && is_null($f['tipo'])) {
                $rowBg    = $i % 2 === 0 ? '#F9F6F0' : '#FDFAF5';
                $tipoIcon = '';
            } elseif ($f['es_renov']) {
                $rowBg    = '#EEF5FF';
                $tipoIcon = '🔄 ';
            } elseif ($f['tipo'] === 'noche_completa') {
                $rowBg    = '#EDFBF1';
                $tipoIcon = '🌙 ';
            } elseif ($f['tipo'] === 'horas_adicionales') {
                $rowBg    = '#FFFBEA';
                $tipoIcon = '⏱ ';
            } elseif ($f['tipo'] === 'tiempo_adicional') {
                $rowBg    = '#FFF8E8';
                $tipoIcon = '⏰ ';
            } elseif ($f['tipo'] === 'cobro_deuda') {
                $rowBg    = '#FEF9E7';
                $tipoIcon = '💰 ';
            } elseif ($f['tipo'] === 'pago_taxista') {
                $rowBg    = '#FDF0F4';
                $tipoIcon = '🚕 ';
            } else {
                $rowBg    = $i % 2 === 0 ? '#F9F6F0' : '#FDFAF5';
                $tipoIcon = '';
            }

            $llegadaLabels = [
                'walkin'  => 'Calle',
                'taxi'    => 'Taxi',
                'booking' => 'Booking',
                'horas'   => 'Horas',
            ];
            $llegadaColors = [
                'walkin'  => ['bg'=>'#E8F4EE','color'=>'#1e5c38'],
                'taxi'    => ['bg'=>'#FDF0F4','color'=>'#7a1a35'],
                'booking' => ['bg'=>'#EEF2FF','color'=>'#1a3d6e'],
                'horas'   => ['bg'=>'#FEF9E7','color'=>'#7a5800'],
            ];
            $medioLabels = [
                'efectivo'  => 'Efectivo',
                'yape_plin' => 'Yape/Plin',
                'pos'       => 'POS',
            ];
            $medioColors = [
                'efectivo'  => ['bg'=>'#E8F4EE','color'=>'#1e5c38'],
                'yape_plin' => ['bg'=>'#EEF2FF','color'=>'#1a3d6e'],
                'pos'       => ['bg'=>'#F5F0FF','color'=>'#5B2D8A'],
            ];
            $llegadaC = $llegadaColors[$f['tipo_llegada']] ?? ['bg'=>'#F0EDE8','color'=>'#666'];
            $medioC   = $medioColors[$f['metodo_pago']]    ?? ['bg'=>'#F0EDE8','color'=>'#666'];
        @endphp
        <tr style="background:{{ $rowBg }};border-bottom:1px solid #EDE3D4">
            {{-- Fecha --}}
            <td style="padding:8px 10px;color:#4A3F35;font-weight:500">{{ $f['fecha'] }}</td>
            {{-- Hora --}}
            <td style="padding:8px 10px;color:#6B5E52;font-family:monospace">{{ $f['hora'] }}</td>
            {{-- #Noches --}}
            <td style="padding:8px 10px;text-align:center;font-weight:700;color:#1E1407">
                {{ $tipoIcon }}{{ $f['noches'] }}
            </td>
            {{-- Habitación --}}
            <td style="padding:8px 10px;text-align:center;font-size:1rem;font-weight:700;color:#1E1407">
                {{ $f['habitacion'] }}
            </td>
            {{-- Huésped --}}
            <td style="padding:8px 10px;color:#4A3F35;max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                <a href="{{ route('estancias.detalle', $f['estancia_id']) }}"
                   style="color:#3E7155;text-decoration:none;font-weight:500">
                    {{ $f['cliente'] }}
                </a>
            </td>
            {{-- Monto --}}
            <td style="padding:8px 10px;text-align:right;font-weight:700;color:#1E1407;font-size:0.88rem">
                S/. {{ $f['monto'] }}
            </td>
            {{-- Medio de pago --}}
            <td style="padding:8px 10px;text-align:center">
                <span style="background:{{ $medioC['bg'] }};color:{{ $medioC['color'] }};padding:2px 8px;border-radius:999px;font-size:0.72rem;font-weight:600;white-space:nowrap">
                    {{ $medioLabels[$f['metodo_pago']] ?? $f['metodo_pago'] }}
                </span>
            </td>
            {{-- Encargado --}}
            <td style="padding:8px 10px;color:#6B5E52;white-space:nowrap">{{ $f['encargado'] }}</td>
            {{-- Check out actualizado --}}
            <td style="padding:8px 10px;text-align:center;font-weight:600;color:#1E1407;font-size:0.85rem;white-space:nowrap">
                {{ $f['checkout'] ?: '—' }}
            </td>
            {{-- Tipo llegada --}}
            <td style="padding:8px 10px;text-align:center">
                @if($f['tipo_llegada'])
                <span style="background:{{ $llegadaC['bg'] }};color:{{ $llegadaC['color'] }};padding:2px 8px;border-radius:999px;font-size:0.72rem;font-weight:600">
                    {{ $llegadaLabels[$f['tipo_llegada']] ?? $f['tipo_llegada'] }}
                </span>
                @else
                —
                @endif
            </td>
            {{-- Precio/noche --}}
            <td style="padding:8px 10px;text-align:right;color:#4A3F35">
                @if($f['precio_noche'] !== '—')
                    S/. {{ $f['precio_noche'] }}
                @else
                    —
                @endif
            </td>
            {{-- Comisión taxi --}}
            <td style="padding:8px 10px;text-align:right;color:#A6375A;font-weight:{{ $f['comision_taxi'] ? '600' : '400' }}">
                {{ $f['comision_taxi'] ? 'S/. ' . $f['comision_taxi'] : '—' }}
            </td>
        </tr>
        @endforeach
    </tbody>
</table>
</div>

{{-- TOTALES --}}
<div style="margin-top:1.25rem;display:flex;gap:1rem;flex-wrap:wrap" class="no-print">
    <div style="flex:1;min-width:150px;background:#FDFAF5;border:1px solid #DDD0C0;border-left:3px solid #3E7155;border-radius:8px;padding:0.75rem 1rem">
        <div style="font-size:0.72rem;color:#9B8C7A;font-weight:600;text-transform:uppercase;letter-spacing:0.5px">Efectivo</div>
        <div style="font-size:1.2rem;font-weight:700;color:#1e5c38">S/. {{ number_format($totalEfectivo, 2) }}</div>
    </div>
    <div style="flex:1;min-width:150px;background:#FDFAF5;border:1px solid #DDD0C0;border-left:3px solid #2D5F8A;border-radius:8px;padding:0.75rem 1rem">
        <div style="font-size:0.72rem;color:#9B8C7A;font-weight:600;text-transform:uppercase;letter-spacing:0.5px">Yape / Plin</div>
        <div style="font-size:1.2rem;font-weight:700;color:#1a3d6e">S/. {{ number_format($totalYape, 2) }}</div>
    </div>
    <div style="flex:1;min-width:150px;background:#FDFAF5;border:1px solid #DDD0C0;border-left:3px solid #5B2D8A;border-radius:8px;padding:0.75rem 1rem">
        <div style="font-size:0.72rem;color:#9B8C7A;font-weight:600;text-transform:uppercase;letter-spacing:0.5px">POS</div>
        <div style="font-size:1.2rem;font-weight:700;color:#5B2D8A">S/. {{ number_format($totalPos, 2) }}</div>
    </div>
    <div style="flex:1;min-width:150px;background:#1E1407;border-radius:8px;padding:0.75rem 1rem">
        <div style="font-size:0.72rem;color:#C5B8A4;font-weight:600;text-transform:uppercase;letter-spacing:0.5px">Total</div>
        <div style="font-size:1.2rem;font-weight:700;color:white">S/. {{ number_format($totalGeneral, 2) }}</div>
    </div>
</div>

{{-- Totales para impresión --}}
<div style="display:none;margin-top:12px;border-top:1px solid #999;padding-top:8px">
    <table style="width:100%;font-size:10px">
        <tr>
            <td style="padding:2px 0">Efectivo:</td>
            <td style="text-align:right;font-weight:bold">S/. {{ number_format($totalEfectivo, 2) }}</td>
            <td style="padding:2px 12px">Yape/Plin:</td>
            <td style="text-align:right;font-weight:bold">S/. {{ number_format($totalYape, 2) }}</td>
            <td style="padding:2px 12px">POS:</td>
            <td style="text-align:right;font-weight:bold">S/. {{ number_format($totalPos, 2) }}</td>
            <td style="padding:2px 12px">TOTAL:</td>
            <td style="text-align:right;font-weight:bold;font-size:11px">S/. {{ number_format($totalGeneral, 2) }}</td>
        </tr>
    </table>
</div>
<style>@media print { .print-totales { display:block !important; } }</style>
<div class="print-totales" style="display:none;margin-top:12px;border-top:1px solid #999;padding-top:8px">
    <table style="width:100%;font-size:10px">
        <tr>
            <td style="padding:2px 0">Efectivo:</td>
            <td style="text-align:right;font-weight:bold">S/. {{ number_format($totalEfectivo, 2) }}</td>
            <td style="padding:2px 12px">Yape/Plin:</td>
            <td style="text-align:right;font-weight:bold">S/. {{ number_format($totalYape, 2) }}</td>
            <td style="padding:2px 12px">POS:</td>
            <td style="text-align:right;font-weight:bold">S/. {{ number_format($totalPos, 2) }}</td>
            <td style="padding:2px 12px;font-weight:bold">TOTAL:</td>
            <td style="text-align:right;font-weight:bold;font-size:12px">S/. {{ number_format($totalGeneral, 2) }}</td>
        </tr>
    </table>
</div>

@endif

</x-app-layout>

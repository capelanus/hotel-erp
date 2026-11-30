{{-- Movimientos de dinero en orden de hora: entradas y salidas, método,
     y el efectivo que debería haber en el cajón después de cada uno.
     Recibe: $bloque (MovimientosDinero::conSaldo), $titulo, opcionales
     $contado (lo contado al cerrar), $conUsuario (mostrar quién registró). --}}
@php
    $movs       = $bloque['movimientos'];
    $tot        = $bloque['totales'];
    $conUsuario = $conUsuario ?? false;
    $contado    = $contado ?? null;
    $conCaja    = $conCaja ?? true;
@endphp
<style>
    .mvd { width:100%; border-collapse:collapse; font-size:11.5px; margin-bottom:6px }
    .mvd th { background:#333; color:#fff; font-weight:700; text-align:left; padding:5px 7px; font-size:10.5px; white-space:nowrap }
    .mvd td { padding:4px 7px; border-bottom:1px solid #e3ddd3; vertical-align:top }
    .mvd .r { text-align:right; white-space:nowrap }
    .mvd .in  { color:#1e5c38; font-weight:700 }
    .mvd .out { color:#8c2240; font-weight:700 }
    .mvd .chip { display:inline-block; font-size:10px; font-weight:700; padding:1px 7px; border-radius:999px; white-space:nowrap }
    .mvd .chip.in  { background:#d6f0e2; color:#1e5c38 }
    .mvd .chip.out { background:#fce4ec; color:#8c2240 }
    .mvd .met { font-size:10.5px; white-space:nowrap }
    .mvd .muted { color:#8a7f72 }
    .mvd tfoot td { background:#FFF2CC; font-weight:700; border-top:2px solid #333 }
    .mvd-tit { font-size:12.5px; font-weight:700; margin:14px 0 6px; display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap }
    .mvd-res { display:flex; flex-wrap:wrap; gap:6px 18px; font-size:11px; margin:2px 0 4px }
    .mvd-wrap { overflow-x:auto; -webkit-overflow-scrolling:touch }
    @media print { .mvd-wrap { overflow:visible } }
</style>

<div class="mvd-tit">
    <span>{{ $titulo }}</span>
    <span class="muted" style="font-weight:400">
        {{ $movs->where('tipo', 'entrada')->count() }} entradas · {{ $movs->where('tipo', 'salida')->count() }} salidas
    </span>
</div>

@if($movs->isEmpty())
    <p class="muted" style="font-size:11px;font-style:italic;margin-bottom:8px">Sin movimientos de dinero.</p>
@else
<div class="mvd-wrap">
<table class="mvd">
    <thead>
        <tr>
            <th>Hora</th>
            <th>Mov.</th>
            <th>Concepto</th>
            <th>Detalle</th>
            <th>Método</th>
            <th class="r">Monto</th>
            @if($conCaja)<th class="r">Efectivo en caja</th>@endif
            @if($conUsuario)<th>Registró</th>@endif
        </tr>
    </thead>
    <tbody>
        @if($conCaja)
        <tr>
            <td class="muted">—</td>
            @if(($bloque['guardado'] ?? 0) > 0)
            <td colspan="4" class="muted">Primer turno del día: la cuenta empieza de 0. S/ {{ number_format($bloque['guardado'], 2) }} de los turnos anteriores quedan guardados para administración (no entran en la cuenta)</td>
            @else
            <td colspan="4" class="muted">Efectivo recibido al empezar el turno</td>
            @endif
            <td></td>
            <td class="r bold">S/ {{ number_format($bloque['recibido'], 2) }}</td>
            @if($conUsuario)<td></td>@endif
        </tr>
        @endif
        @foreach($movs as $m)
        @php $entra = $m['tipo'] === 'entrada'; @endphp
        <tr>
            <td style="white-space:nowrap">{{ $m['at']->format('H:i') }}</td>
            <td><span class="chip {{ $entra ? 'in' : 'out' }}">{{ $entra ? '↓ Entrada' : '↑ Salida' }}</span></td>
            <td>{{ $m['concepto'] }}</td>
            <td class="muted">{{ $m['detalle'] ?: '—' }}@if(($m['de_guardado'] ?? 0) > 0) <em>(S/ {{ number_format($m['de_guardado'], 2) }} de lo guardado{{ $m['de_guardado'] < $m['monto'] ? ', el resto de la cuenta del turno' : '' }})</em>@endif</td>
            <td class="met">{{ \App\Services\MovimientosDinero::metodoLabel($m['metodo']) }}</td>
            <td class="r {{ $entra ? 'in' : 'out' }}">{{ $entra ? '+' : '−' }} {{ number_format($m['monto'], 2) }}</td>
            @if($conCaja)
            <td class="r {{ $m['metodo'] === 'efectivo' ? 'bold' : 'muted' }}">{{ number_format($m['efectivo_en_caja'], 2) }}</td>
            @endif
            @if($conUsuario)<td>{{ $m['usuario'] }}</td>@endif
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="5">Total · entró S/ {{ number_format($tot['total']['entrada'], 2) }} · salió S/ {{ number_format($tot['total']['salida'], 2) }}</td>
            <td class="r">{{ number_format($tot['total']['entrada'] - $tot['total']['salida'], 2) }}</td>
            @if($conCaja)<td class="r">{{ number_format($bloque['efectivo_final'], 2) }}</td>@endif
            @if($conUsuario)<td></td>@endif
        </tr>
    </tfoot>
</table>
</div>

<div class="mvd-res">
    @foreach(\App\Services\MovimientosDinero::METODOS as $clave => $label)
        @php $e = $tot[$clave]['entrada']; $s = $tot[$clave]['salida']; @endphp
        @if($e > 0 || $s > 0)
        <span><strong>{{ $label }}:</strong>
            <span class="in">+{{ number_format($e, 2) }}</span>
            @if($s > 0) <span class="out">−{{ number_format($s, 2) }}</span>@endif
            = {{ number_format($e - $s, 2) }}
        </span>
        @endif
    @endforeach
</div>
@endif

@if($conCaja)
<div class="mvd-res" style="margin-bottom:10px">
    @php $gEnt = $bloque['guardado_entregado'] ?? 0; @endphp
    <span>Efectivo: recibido S/ {{ number_format($bloque['recibido'], 2) }}
        + entró {{ number_format($tot['efectivo']['entrada'], 2) }}
        − salió {{ number_format($tot['efectivo']['salida'] - $gEnt, 2) }}
        = <strong>debería haber S/ {{ number_format($bloque['efectivo_final'], 2) }}</strong></span>
    @if(($bloque['guardado'] ?? 0) > 0)
        <span style="color:#1a3d6e">Guardado para administración: S/ {{ number_format($bloque['guardado'], 2) }}
            · entregado {{ number_format($gEnt, 2) }}
            · <strong>{{ ($bloque['guardado_pendiente'] ?? 0) > 0 ? 'falta entregar S/ ' . number_format($bloque['guardado_pendiente'], 2) : 'todo entregado' }}</strong></span>
    @endif
    @if($contado !== null)
        @php $dif = round($contado - $bloque['efectivo_final'], 2); @endphp
        <span>Contado al cerrar: <strong>S/ {{ number_format($contado, 2) }}</strong>
            · <strong style="color:{{ $dif == 0 ? '#1e5c38' : ($dif < 0 ? '#8c2240' : '#7a5800') }}">{{ $dif == 0 ? 'Cuadra' : ($dif < 0 ? 'Falta S/ ' . number_format(-$dif, 2) : 'Sobra S/ ' . number_format($dif, 2)) }}</strong></span>
    @endif
</div>
@endif

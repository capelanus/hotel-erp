{{-- Resumen financiero del turno: cuánto ingresó en efectivo, Yape/Plin y
     POS desde que empezó (cada turno arranca de 0). En el turno de la noche
     se añade el del día completo: los turnos de las 24 horas y su total.
     Recibe: $finanzas (MovimientosDinero::ingresosPorMetodo), $desde, $hasta,
     $enCurso (turno abierto), $turnoTipo y, opcional, $finanzasDia
     (MovimientosDinero::resumenDia). --}}
@php
    $rfMedios = [
        'efectivo'  => ['Efectivo', '#3E7155'],
        'yape_plin' => ['Yape / Plin', '#6B4FA0'],
        'pos'       => ['POS', '#2D5F8A'],
    ];
    $rfTurno = \App\Services\CalificacionTurno::turnoLabel($turnoTipo ?? null);
    $rfS = fn ($n) => 'S/ ' . number_format((float) $n, 2);
@endphp
<style>
    .rf { background:#FDFAF5; border:1.5px solid #DDD0C0; border-radius:12px; padding:14px 16px; margin-bottom:18px; font-family:inherit }
    .rf-head { display:flex; justify-content:space-between; align-items:baseline; gap:8px; flex-wrap:wrap; margin-bottom:10px }
    .rf-tit { font-size:13px; font-weight:700; color:#1E1407; letter-spacing:.02em; text-transform:uppercase }
    .rf-sub { font-size:11.5px; color:#8a7f72 }
    .rf-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:8px }
    .rf-card { background:#fff; border:1px solid #E3D9C9; border-left:4px solid var(--rf-c,#333); border-radius:8px; padding:8px 12px }
    .rf-card .l { font-size:10.5px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#8a7f72 }
    .rf-card .v { font-size:19px; font-weight:700; color:var(--rf-c,#1E1407); font-variant-numeric:tabular-nums; line-height:1.25; white-space:nowrap }
    .rf-card.tot { background:#1E1407; border-color:#1E1407 }
    .rf-card.tot .l { color:#d9cfc0 } .rf-card.tot .v { color:#fff }
    .rf-dia { margin-top:14px; padding-top:12px; border-top:2px solid #DDD0C0 }
    .rf-wrap { overflow-x:auto; -webkit-overflow-scrolling:touch }
    .rf-tab { width:100%; border-collapse:collapse; font-size:12.5px; margin-top:8px }
    .rf-tab th { text-align:right; font-size:10.5px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#8a7f72; padding:5px 8px; border-bottom:1.5px solid #DDD0C0; white-space:nowrap }
    .rf-tab th:first-child, .rf-tab td:first-child { text-align:left }
    .rf-tab td { text-align:right; padding:6px 8px; border-bottom:1px solid #EDE3D4; font-variant-numeric:tabular-nums; white-space:nowrap }
    .rf-tab td small { color:#8a7f72; font-weight:400 }
    .rf-tab tfoot td { background:#1E1407; color:#fff; font-weight:700; font-size:13.5px; border-bottom:none }
    .rf-tab tfoot td:first-child { border-radius:8px 0 0 8px } .rf-tab tfoot td:last-child { border-radius:0 8px 8px 0 }
    @media (max-width:640px) { .rf-grid { grid-template-columns:1fr 1fr } }
    @media print { .rf { page-break-inside:avoid } .rf-wrap { overflow:visible } }
</style>

<div class="rf">
    <div class="rf-head">
        <span class="rf-tit">Resumen financiero del turno{{ $rfTurno !== '—' ? ' · ' . $rfTurno : '' }}</span>
        <span class="rf-sub">
            Empieza de 0 a las {{ $desde->format('H:i') }} ·
            {{ $enCurso ? 'acumulado hasta ahora (' . $hasta->format('H:i') . ')' : 'acumulado hasta el cierre (' . $hasta->format('H:i') . ')' }}
        </span>
    </div>
    <div class="rf-grid">
        @foreach($rfMedios as $k => [$label, $color])
        <div class="rf-card" style="--rf-c:{{ $color }}">
            <div class="l">{{ $label }}</div>
            <div class="v">{{ $rfS($finanzas[$k]) }}</div>
        </div>
        @endforeach
        <div class="rf-card tot">
            <div class="l">Total del turno</div>
            <div class="v">{{ $rfS($finanzas['total']) }}</div>
        </div>
    </div>

    @if(!empty($finanzasDia))
    <div class="rf-dia">
        <div class="rf-head" style="margin-bottom:0">
            <span class="rf-tit">Resumen financiero del día · 24 horas</span>
            <span class="rf-sub">{{ $finanzasDia['desde']->format('d/m H:i') }} → {{ $finanzasDia['hasta']->format('d/m H:i') }} · todos los turnos</span>
        </div>
        <div class="rf-wrap">
        <table class="rf-tab">
            <thead>
                <tr><th>Turno</th><th>Efectivo</th><th>Yape / Plin</th><th>POS</th><th>Total</th></tr>
            </thead>
            <tbody>
                @foreach($finanzasDia['turnos'] as $f)
                @php $fl = \App\Services\CalificacionTurno::turnoLabel($f['tipo']); @endphp
                <tr>
                    <td>
                        <strong>{{ $fl !== '—' ? $fl : 'Turno' }}</strong> · {{ $f['nombre'] }}
                        <small>{{ $f['desde']->format('H:i') }}–{{ $f['abierto'] ? 'en curso' : $f['hasta']->format('H:i') }}</small>
                    </td>
                    <td>{{ $rfS($f['efectivo']) }}</td>
                    <td>{{ $rfS($f['yape_plin']) }}</td>
                    <td>{{ $rfS($f['pos']) }}</td>
                    <td><strong>{{ $rfS($f['total']) }}</strong></td>
                </tr>
                @endforeach
                @if($finanzasDia['fuera'])
                <tr>
                    <td><strong>Fuera de turno</strong> <small>cobrado por administración</small></td>
                    <td>{{ $rfS($finanzasDia['fuera']['efectivo']) }}</td>
                    <td>{{ $rfS($finanzasDia['fuera']['yape_plin']) }}</td>
                    <td>{{ $rfS($finanzasDia['fuera']['pos']) }}</td>
                    <td><strong>{{ $rfS($finanzasDia['fuera']['total']) }}</strong></td>
                </tr>
                @endif
            </tbody>
            <tfoot>
                <tr>
                    <td>TOTAL DEL DÍA</td>
                    <td>{{ $rfS($finanzasDia['total']['efectivo']) }}</td>
                    <td>{{ $rfS($finanzasDia['total']['yape_plin']) }}</td>
                    <td>{{ $rfS($finanzasDia['total']['pos']) }}</td>
                    <td>{{ $rfS($finanzasDia['total']['total']) }}</td>
                </tr>
            </tfoot>
        </table>
        </div>
    </div>
    @endif
</div>

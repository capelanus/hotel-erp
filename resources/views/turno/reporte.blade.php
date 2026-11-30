<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reporte de Turno — {{ $usuario->nombre }}</title>
    <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0 }
        :root {
            --green:   #6F7D5C;
            --green-d: #59694A;
            --cream:   #F5EFE6;
            --gold:    #C79A5B;
            --ink:     #2C2C2C;
            --muted:   #7A7060;
            --line:    #E3DACB;
            --efect:   #2F8F5B;
            --efect-bg:#E6F4EC;
            --yape:    #6B4FBB;
            --yape-bg: #EEE9FA;
            --pos:     #2E6FB0;
            --pos-bg:  #E6F0F9;
            --red:     #B5473C;
            --red-bg:  #FBEDEB;
        }
        body { font-family: 'DM Sans', Arial, sans-serif; background: #ECE6DB; color: var(--ink); font-size: 13px; line-height: 1.4 }
        .page { background: #fff; max-width: 840px; margin: 0 auto; padding: 26px 30px 34px; box-shadow: 0 2px 20px rgba(0,0,0,0.06) }

        /* Print bar */
        .print-bar { display: flex; gap: 10px; align-items: center; justify-content: flex-end; max-width: 840px; margin: 16px auto; padding: 12px 18px; background: var(--green); border-radius: 10px }
        .print-bar a { color: rgba(255,255,255,0.85); text-decoration: none; font-size: 13px; font-weight: 600 }
        .print-bar .note { color: rgba(255,255,255,0.85); font-size: 13px; font-weight: 500; margin-right: auto }
        .btn-print { background: #fff; color: var(--green-d); border: none; border-radius: 7px; padding: 9px 20px; font-size: 13px; font-weight: 700; cursor: pointer; font-family: inherit }
        .btn-logout { background: rgba(255,255,255,0.15); color: #fff; border: 1px solid rgba(255,255,255,0.45); border-radius: 7px; padding: 9px 16px; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit }

        /* Header */
        .rep-head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid var(--green); padding-bottom: 16px; margin-bottom: 22px }
        .brand { font-size: 20px; font-weight: 700; color: var(--green-d); letter-spacing: -0.01em }
        .brand small { display: block; font-size: 11px; font-weight: 600; letter-spacing: 0.16em; text-transform: uppercase; color: var(--gold); margin-top: 2px }
        .rep-meta { text-align: right; font-size: 12px; color: var(--muted) }
        .rep-meta .who { font-size: 15px; font-weight: 700; color: var(--ink); margin-bottom: 2px }
        .rep-meta .when { font-weight: 600; color: var(--green-d) }

        /* KPI band */
        .kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 24px }
        .kpi { border: 1px solid var(--line); border-radius: 12px; padding: 13px 15px; background: var(--cream) }
        .kpi.dark { background: var(--green); border-color: var(--green) }
        .kpi .k-label { font-size: 10.5px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: var(--muted) }
        .kpi.dark .k-label { color: rgba(255,255,255,0.7) }
        .kpi .k-value { font-size: 22px; font-weight: 700; color: var(--ink); margin-top: 5px; letter-spacing: -0.02em }
        .kpi.dark .k-value { color: #fff }
        .kpi .k-sub { font-size: 11px; color: var(--muted); margin-top: 2px }
        .kpi.dark .k-sub { color: rgba(255,255,255,0.7) }

        /* Section */
        .section { margin-bottom: 24px }
        .sec-title { display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; color: var(--green-d); margin-bottom: 10px }
        .sec-title::before { content: ''; width: 4px; height: 15px; background: var(--gold); border-radius: 2px }
        .sec-title .count { margin-left: auto; font-size: 11px; font-weight: 600; color: var(--muted); text-transform: none; letter-spacing: 0 }

        /* Rooms table */
        .rooms { width: 100%; border-collapse: separate; border-spacing: 0; border: 1px solid var(--line); border-radius: 12px; overflow: hidden }
        .rooms thead th { background: var(--green); color: #fff; font-size: 10.5px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; padding: 9px 12px; text-align: left }
        .rooms thead th.c { text-align: center }
        .rooms thead th.r { text-align: right }
        .rooms tbody td { padding: 10px 12px; font-size: 13px; border-top: 1px solid var(--line) }
        .rooms tbody tr:nth-child(even) td { background: #FAF7F1 }
        .rooms td.c { text-align: center }
        .rooms td.r { text-align: right }
        .rooms .hab { font-weight: 700; color: var(--green-d); font-size: 14px }
        .rooms .guest { font-weight: 600 }
        .rooms .hora { color: var(--muted); font-variant-numeric: tabular-nums }
        .rooms .monto { font-weight: 700; font-variant-numeric: tabular-nums }
        .rooms tfoot td { padding: 11px 12px; font-weight: 700; border-top: 2px solid var(--green); background: var(--cream) }
        .rooms tfoot .r { text-align: right }

        /* Badges */
        .pill { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 10.5px; font-weight: 700; letter-spacing: 0.03em }
        .pm-efect { background: var(--efect-bg); color: var(--efect) }
        .pm-yape  { background: var(--yape-bg);  color: var(--yape) }
        .pm-pos   { background: var(--pos-bg);   color: var(--pos) }
        .pm-mix   { background: #F3ECDD; color: var(--gold) }
        .pm-pend  { background: var(--red-bg); color: var(--red) }
        .tipo-tag { display:inline-block; font-size: 10px; font-weight: 700; letter-spacing: 0.04em; color: var(--muted); text-transform: uppercase; white-space: nowrap }

        /* Two column */
        .cols { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: start }

        /* Money list */
        .money { border: 1px solid var(--line); border-radius: 12px; overflow: hidden }
        .money .row { display: flex; justify-content: space-between; align-items: center; padding: 9px 14px; font-size: 13px; border-top: 1px solid var(--line) }
        .money .row:first-child { border-top: none }
        .money .row .lbl { display: flex; align-items: center; gap: 8px; color: var(--ink) }
        .money .row .val { font-weight: 600; font-variant-numeric: tabular-nums }
        .money .row.head { background: var(--cream); font-weight: 700; color: var(--green-d); font-size: 11px; letter-spacing: 0.05em; text-transform: uppercase }
        .money .row.sub .lbl { color: var(--muted); padding-left: 6px }
        .money .row.total { background: var(--green); color: #fff }
        .money .row.total .val, .money .row.total .lbl { color: #fff; font-weight: 700 }
        .money .row.neg .val { color: var(--red) }
        .money .row.strong { font-weight: 700 }
        .money .detail { padding: 4px 14px 8px 26px; font-size: 11px; color: var(--muted) }
        .money .detail div { padding: 1px 0 }
        .dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block }
        .dot-efect { background: var(--efect) } .dot-yape { background: var(--yape) } .dot-pos { background: var(--pos) }

        /* Cash box highlight */
        .cash-final { background: var(--cream); border: 2px solid var(--green); border-radius: 12px; margin-top: 12px; overflow: hidden }
        .cash-final .row { display: flex; justify-content: space-between; padding: 9px 14px; font-size: 13px; border-top: 1px dashed var(--line) }
        .cash-final .row:first-child { border-top: none }
        .cash-final .row.big { background: var(--green); color: #fff; font-size: 15px; font-weight: 700 }
        .cash-final .row .val { font-weight: 700; font-variant-numeric: tabular-nums }

        .empty { text-align: center; color: var(--muted); padding: 18px; font-size: 12px; font-style: italic; border: 1px dashed var(--line); border-radius: 10px }
        .notas { margin-top: 14px; padding: 10px 14px; background: #FFFBEF; border: 1px solid #EFE2BE; border-radius: 10px; font-size: 12px; color: #7A6A2E; font-style: italic }

        /* Day summary */
        .daily-sep { border: none; border-top: 3px double var(--green); margin: 34px 0 24px }
        .day-title { font-size: 17px; font-weight: 700; color: var(--green-d); text-align: center }
        .day-sub { font-size: 12px; color: var(--muted); text-align: center; margin: 3px 0 20px }
        .turnos-strip { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px }
        .turno-chip { background: var(--cream); border: 1px solid var(--line); border-radius: 999px; padding: 5px 12px; font-size: 11px; color: var(--green-d); font-weight: 600 }

        @media print {
            body { background: #fff }
            .print-bar { display: none }
            .page { padding: 0; max-width: 100%; box-shadow: none }
            @page { margin: 12mm }
            .section, .cols, .rooms tr { page-break-inside: avoid }
            .kpi.dark { background: var(--green) !important; -webkit-print-color-adjust: exact; print-color-adjust: exact }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact }
        }
    </style>
</head>
<body>

@php
    // Helper: método de pago -> [label, css class]
    $pmMap = function ($m) {
        return match ($m) {
            'efectivo'  => ['EFECTIVO', 'pm-efect'],
            'yape_plin' => ['YAPE', 'pm-yape'],
            'pos'       => ['POS', 'pm-pos'],
            default     => [strtoupper($m ?? '—'), 'pm-mix'],
        };
    };
    $tipoLabel = fn($t) => match ($t) {
        'walkin'  => 'Walk-in',
        'booking' => 'Reserva',
        'taxi'    => 'Taxi',
        'horas'   => 'Horas',
        default   => ucfirst($t ?? '—'),
    };
    $totalHab = $habHoras + $habNoches;
@endphp

<div class="print-bar">
    @if(session('fin_turno'))
        <span class="note">Turno cerrado — imprime o guarda el PDF y se cerrará la sesión</span>
    @else
        <a href="{{ route('turno.mi') }}">← Volver a Mi Turno</a>
    @endif
    <button class="btn-print" onclick="window.print()">🖨️ Imprimir / Guardar PDF</button>
    @if(session('fin_turno'))
        <form id="logout-form" method="POST" action="{{ route('logout') }}" style="display:none">@csrf</form>
        <button type="button" class="btn-logout"
                onclick="document.getElementById('logout-form').submit()">
            Cerrar sesión →
        </button>
    @endif
</div>

@if(session('fin_turno'))
<script>
    window.addEventListener('load', function() {
        setTimeout(function() { window.print(); }, 400);
    });
    window.onafterprint = function() {
        document.getElementById('logout-form').submit();
    };
</script>
@endif

<div class="page">

    {{-- HEADER --}}
    <div class="rep-head">
        <div class="brand">
            Mi Hostal Hostel
            <small>Reporte de cierre de turno</small>
        </div>
        <div class="rep-meta">
            <div class="who">{{ $usuario->nombre }}</div>
            <div class="when">{{ $desde->format('d/m/Y') }} · {{ $desde->format('H:i') }} – {{ $hasta->format('H:i') }}</div>
        </div>
    </div>

    @if($calificacion)
        @include('turno.partials.calificacion', ['calificacion' => $calificacion])
    @endif

    {{-- KPIs --}}
    <div class="kpis">
        <div class="kpi">
            <div class="k-label">Habitaciones</div>
            <div class="k-value">{{ $totalHab }}</div>
            <div class="k-sub">{{ $habNoches }} {{ \Illuminate\Support\Str::plural('noche', $habNoches) }} · {{ $habHoras }} {{ \Illuminate\Support\Str::plural('hora', $habHoras) }}</div>
        </div>
        <div class="kpi">
            <div class="k-label">Ingreso bruto</div>
            <div class="k-value">S/ {{ number_format($ingresoBruto, 2) }}</div>
            <div class="k-sub">hotel + tienda</div>
        </div>
        <div class="kpi">
            <div class="k-label">Ingreso neto</div>
            <div class="k-value">S/ {{ number_format($ingresoNeto, 2) }}</div>
            <div class="k-sub">− gastos y comisiones</div>
        </div>
        <div class="kpi dark">
            <div class="k-label">Efectivo en caja</div>
            <div class="k-value">S/ {{ number_format($efectivoContado, 2) }}</div>
            <div class="k-sub">
                contado · debería haber S/ {{ number_format($efectivoEsperado, 2) }}
                @if($diferenciaCaja != 0)
                    · {{ $diferenciaCaja < 0 ? 'falta' : 'sobra' }} S/ {{ number_format(abs($diferenciaCaja), 2) }}
                @endif
            </div>
        </div>
    </div>

    {{-- RESUMEN FINANCIERO: acumulado por medio de pago (y del día, en el turno noche) --}}
    @include('turno.partials.resumen-financiero', [
        'finanzas' => $finanzas, 'finanzasDia' => $finanzasDia,
        'desde' => $desde, 'hasta' => $hasta,
        'enCurso' => $turno->estado !== 'cerrado', 'turnoTipo' => $turno->turno_tipo,
    ])

    {{-- HABITACIONES ALQUILADAS — protagonista --}}
    <div class="section">
        <div class="sec-title">Habitaciones alquiladas en el turno <span class="count">{{ $checkins->count() }} check-in{{ $checkins->count() === 1 ? '' : 's' }}</span></div>

        @if($checkins->count() > 0)
        <table class="rooms">
            <thead>
                <tr>
                    <th style="width:52px">Hora</th>
                    <th class="c" style="width:46px">Hab</th>
                    <th>Huésped</th>
                    <th style="width:70px">Tipo</th>
                    <th class="r" style="width:90px">Monto</th>
                    <th style="width:96px">Método</th>
                </tr>
            </thead>
            <tbody>
                @foreach($checkins as $e)
                @php
                    $montoPagado = $e->pagos->sum('monto');
                    $metodosUnicos = $e->pagos->pluck('metodo_pago')->unique()->filter()->values();
                    if ($metodosUnicos->count() === 1) {
                        [$pmLabel, $pmClass] = $pmMap($metodosUnicos->first());
                    } elseif ($metodosUnicos->count() > 1) {
                        [$pmLabel, $pmClass] = ['MIXTO', 'pm-mix'];
                    } else {
                        [$pmLabel, $pmClass] = $montoPagado > 0 ? ['—', 'pm-mix'] : ['PENDIENTE', 'pm-pend'];
                    }
                @endphp
                <tr>
                    <td class="hora">{{ \Carbon\Carbon::parse($e->created_at)->format('H:i') }}</td>
                    <td class="c hab">{{ $e->habitacion?->numero ?? '—' }}</td>
                    <td class="guest">{{ $e->cliente?->nombre ?? '—' }}</td>
                    <td><span class="tipo-tag">{{ $tipoLabel($e->tipo_llegada) }}</span></td>
                    <td class="r monto">S/ {{ number_format($montoPagado, 2) }}</td>
                    <td><span class="pill {{ $pmClass }}">{{ $pmLabel }}</span></td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4">Total cobrado en habitaciones</td>
                    <td class="r">S/ {{ number_format($checkins->sum(fn($e) => $e->pagos->sum('monto')), 2) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
        @else
        <div class="empty">No se alquilaron habitaciones en este turno.</div>
        @endif
    </div>

    {{-- VENTAS TIENDA --}}
    @if($ventas->count() > 0)
    <div class="section">
        <div class="sec-title">Ventas de tienda <span class="count">{{ $ventas->count() }} venta{{ $ventas->count() === 1 ? '' : 's' }}</span></div>
        <table class="rooms">
            <thead>
                <tr>
                    <th style="width:52px">Hora</th>
                    <th>Productos</th>
                    <th class="r" style="width:90px">Total</th>
                    <th style="width:96px">Método</th>
                </tr>
            </thead>
            <tbody>
                @foreach($ventas as $v)
                @php [$pmLabel, $pmClass] = $pmMap($v->metodo_pago); @endphp
                <tr>
                    <td class="hora">{{ \Carbon\Carbon::parse($v->created_at)->format('H:i') }}</td>
                    <td style="font-size:12px">
                        @foreach($v->detalles as $d)
                            <div>{{ $d->cantidad }}× {{ $d->descripcion }}</div>
                        @endforeach
                    </td>
                    <td class="r monto">S/ {{ number_format($v->total, 2) }}</td>
                    <td><span class="pill {{ $pmClass }}">{{ $pmLabel }}</span></td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2">Total tienda</td>
                    <td class="r">S/ {{ number_format($tiendaTotal, 2) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif

    {{-- DESGLOSE DINERO + CIERRE DE CAJA --}}
    <div class="cols">

        {{-- Dinero por método --}}
        <div class="section" style="margin-bottom:0">
            <div class="sec-title">Dinero por método</div>
            <div class="money">
                <div class="row head"><span class="lbl">Concepto</span><span class="val">Hotel · Tienda</span></div>

                <div class="row">
                    <span class="lbl"><span class="dot dot-efect"></span> Efectivo</span>
                    <span class="val">S/ {{ number_format($hotelEfectivo + $tiendaEfectivo, 2) }}</span>
                </div>
                <div class="row">
                    <span class="lbl"><span class="dot dot-pos"></span> POS / Tarjeta</span>
                    <span class="val">S/ {{ number_format(($turno->pos_turno ?? $hotelPos) + $tiendaPos, 2) }}</span>
                </div>
                <div class="row">
                    <span class="lbl"><span class="dot dot-yape"></span> Yape / Plin</span>
                    <span class="val">S/ {{ number_format(($turno->yape_turno ?? $hotelYape) + $tiendaYape, 2) }}</span>
                </div>

                @if($ingresosCajaTotal > 0)
                <div class="row">
                    <span class="lbl">＋ Ingresos a caja</span>
                    <span class="val">S/ {{ number_format($ingresosCajaTotal, 2) }}</span>
                </div>
                @endif

                <div class="row total"><span class="lbl">Ingreso bruto</span><span class="val">S/ {{ number_format($ingresoBruto, 2) }}</span></div>

                @if($adelantosTotal > 0)
                <div class="row" style="color:var(--muted)">
                    <span class="lbl">Incluye adelantos de reservas cobrados en este turno</span>
                    <span class="val">S/ {{ number_format($adelantosTotal, 2) }}</span>
                </div>
                @endif

                @if($gastosTotal > 0)
                <div class="row neg"><span class="lbl">− Gastos del turno <span style="font-weight:400">(comisiones de taxi incluidas)</span></span><span class="val">S/ {{ number_format($gastosTotal, 2) }}</span></div>
                @if($gastosYape > 0)
                <div class="row" style="color:var(--muted)"><span class="lbl">De esos gastos, pagados por Yape (no salen del cajón)</span><span class="val">S/ {{ number_format($gastosYape, 2) }}</span></div>
                @endif
                @endif
                @if($comisionesTotal > 0)
                <div class="row" style="color:var(--muted)"><span class="lbl">Comisiones de taxi del turno (referencia, ya van en los gastos)</span><span class="val">S/ {{ number_format($comisionesTotal, 2) }}</span></div>
                @endif

                <div class="row total"><span class="lbl">Ingreso neto</span><span class="val">S/ {{ number_format($ingresoNeto, 2) }}</span></div>
            </div>

            @if($ingresosCajaTotal > 0)
            <div style="font-size:11px;color:var(--muted);margin-top:8px">
                @foreach($ingresosCaja as $inc)
                <div style="padding:1px 0">＋ {{ $inc->descripcion }} · S/ {{ number_format($inc->monto, 2) }}</div>
                @endforeach
            </div>
            @endif
            @if($adelantosTotal > 0)
            <div style="font-size:11px;color:var(--muted);margin-top:8px">
                @foreach($adelantos as $a)
                <div style="padding:1px 0">
                    ＋ Adelanto {{ $a->reserva?->codigo ?? '#' . $a->reserva_id }}
                    {{ $a->reserva?->nombre_huesped ? '— ' . $a->reserva->nombre_huesped : '' }}
                    · {{ ['efectivo' => 'Efectivo', 'yape_plin' => 'Yape', 'pos' => 'POS', 'transferencia' => 'Transferencia'][$a->metodo_pago] ?? $a->metodo_pago }}
                    · S/ {{ number_format($a->monto, 2) }}
                </div>
                @endforeach
            </div>
            @endif
        </div>

        {{-- Cierre de caja --}}
        <div class="section" style="margin-bottom:0">
            <div class="sec-title">Cierre de caja</div>
            <div class="cash-final">
                @if($guardado > 0)
                <div class="row"><span>Primer turno del día: empieza de 0</span><span class="val">S/ 0.00</span></div>
                <div class="row" style="font-size:11px;color:var(--muted)"><span>&nbsp;&nbsp;S/ {{ number_format($guardado, 2) }} de los turnos de ayer guardados para administración · entregado S/ {{ number_format($movimientos['guardado_entregado'], 2) }}{{ $movimientos['guardado_pendiente'] > 0 ? ' · falta entregar S/ ' . number_format($movimientos['guardado_pendiente'], 2) : '' }}</span><span class="val"></span></div>
                @else
                <div class="row"><span>Recibido del turno anterior</span><span class="val">S/ {{ number_format($efectivoRecibido, 2) }}</span></div>
                @endif
                <div class="row"><span>+ Efectivo del turno</span><span class="val">S/ {{ number_format($efectivoTurno + $entregasPropias, 2) }}</span></div>
                @if($entregasTotal > 0)
                {{-- Se lo llevó administración: sale del cajón, pero no es un gasto --}}
                <div class="row" style="color:#1a3d6e"><span>− Entregado a administración{{ $guardado > 0 ? ' (de la cuenta del turno)' : '' }}</span><span class="val">S/ {{ number_format($entregasPropias, 2) }}</span></div>
                @foreach($entregas as $en)
                <div class="row" style="font-size:11px;color:var(--muted)"><span>&nbsp;&nbsp;{{ $en->created_at->format('H:i') }} · {{ $en->descripcion }}</span><span class="val">S/ {{ number_format($en->monto, 2) }}</span></div>
                @endforeach
                @endif
                <div class="row big"><span>Debería haber en caja</span><span class="val">S/ {{ number_format($efectivoEsperado, 2) }}</span></div>
                <div class="row"><span>Contado al cerrar</span><span class="val">S/ {{ number_format($efectivoContado, 2) }}</span></div>
                <div class="row" style="font-weight:700;color:{{ $diferenciaCaja == 0 ? '#1e5c38' : ($diferenciaCaja < 0 ? '#8c2240' : '#7a5800') }}">
                    <span>{{ $diferenciaCaja == 0 ? 'Cuadra' : ($diferenciaCaja < 0 ? 'Falta' : 'Sobra') }}</span>
                    <span class="val">{{ $diferenciaCaja == 0 ? '✓' : 'S/ ' . number_format(abs($diferenciaCaja), 2) }}</span>
                </div>
                <div class="row"><span>Depositado en caja tienda</span><span class="val">S/ {{ number_format($turno->efectivo_caja_tienda, 2) }}</span></div>
                @if($turno->motivo_diferencia)
                <div class="row" style="font-size:11px;color:#7a5800"><span>Motivo de la diferencia</span><span class="val" style="text-align:right;max-width:60%">{{ $turno->motivo_diferencia }}</span></div>
                @endif
                @if($turno->cerrado_manual)
                {{-- Lo que el recepcionista vio en el celular y en el POS, frente a lo que el sistema registró --}}
                @php
                    $difYape = $turno->yape_turno === null ? null : round((float) $turno->yape_turno - (float) ($turno->yape_esperado_cierre ?? 0), 2);
                    $difPos  = $turno->pos_turno === null ? null : round((float) $turno->pos_turno - (float) ($turno->pos_esperado_cierre ?? 0), 2);
                @endphp
                <div class="row" style="margin-top:6px"><span>Yape/Plin según el celular</span><span class="val">{{ $turno->yape_turno === null ? 'no declarado' : 'S/ ' . number_format($turno->yape_turno, 2) }} <span style="color:var(--muted);font-size:11px">· sistema S/ {{ number_format($turno->yape_esperado_cierre ?? 0, 2) }}{{ $difYape === null ? '' : (abs($difYape) >= 0.01 ? ' · ' . ($difYape < 0 ? 'faltan' : 'sobran') . ' S/ ' . number_format(abs($difYape), 2) : ' · cuadra') }}</span></span></div>
                <div class="row"><span>POS según los vouchers</span><span class="val">{{ $turno->pos_turno === null ? 'no declarado' : 'S/ ' . number_format($turno->pos_turno, 2) }} <span style="color:var(--muted);font-size:11px">· sistema S/ {{ number_format($turno->pos_esperado_cierre ?? 0, 2) }}{{ $difPos === null ? '' : (abs($difPos) >= 0.01 ? ' · ' . ($difPos < 0 ? 'faltan' : 'sobran') . ' S/ ' . number_format(abs($difPos), 2) : ' · cuadra') }}</span></span></div>
                @endif
            </div>
            @if($turno->cerradoSinConteo())
            <div class="notas" style="background:#fce4ec;border-color:#f0b3c7;color:#8c2240;margin-top:10px">
                ⚠️ Este turno lo cerró el sistema (entró el siguiente recepcionista o un nuevo inicio de sesión): <strong>nadie contó la caja</strong>. El «contado» de arriba no es real.
            </div>
            @elseif($turno->cerrado_manual && $turno->cierre_checks)
            <div style="margin-top:8px;font-size:11px;color:var(--muted)">
                Comprobado al cerrar:
                @foreach(\App\Models\Turno::CHECKS as $k => $txt) @if(!empty($turno->cierre_checks[$k])) ✓ {{ $txt }}. @endif @endforeach
            </div>
            @endif

            {{-- Gastos detalle --}}
            @if($gastos->count() > 0)
            <div style="margin-top:14px">
                <div class="sec-title" style="font-size:11px">Gastos de este turno ({{ $desde->format('d/m H:i') }} → {{ $hasta->format('d/m H:i') }})</div>
                <div class="money">
                    @foreach($gastos as $g)
                    <div class="row">
                        <span class="lbl" style="font-size:12px">{{ \App\Models\Gasto::$categorias[$g->categoria] ?? $g->categoria }}{{ $g->descripcion ? ' · '.$g->descripcion : '' }}</span>
                        <span class="val">S/ {{ number_format($g->monto, 2) }}@unless($g->esEfectivo())<span style="display:block;font-size:10px;color:#2D5F8A">{{ $g->metodoLabel() }}</span>@endunless</span>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

    </div>

    @php
        // El día hotelero corta a las 07:00: si ese instante cae dentro del
        // turno, los totales del turno y los del día miran ventanas distintas.
        $horasTurno = $desde->diffInMinutes($hasta) / 60;
        $corte      = $desde->copy()->startOfDay()->setTime(7, 0);
        if ($corte->lte($desde)) { $corte->addDay(); }
        $cruzaCorte = $corte->lt($hasta);
    @endphp
    @if($horasTurno > 14 || $cruzaCorte)
    <div class="notas" style="background:#FEF9EC;border-color:#E8D5A0;color:#7a5800">
        ⚠️ Este turno duró {{ number_format($horasTurno, 1) }} h
        @if($cruzaCorte) y cruza el corte del día hotelero (07:00) @endif.
        Los totales de arriba son de la <strong>ventana del turno</strong>; los de abajo, del <strong>día hotelero</strong>:
        por eso pueden no coincidir aunque los dos estén bien.
    </div>
    @endif

    @if($turno->notas)
    <div class="notas">📝 {{ $turno->notas }}</div>
    @endif

    {{-- Cada entrada y salida de dinero del turno, en orden de hora --}}
    <div class="section" style="margin-top:14px">
        @include('turno.partials.movimientos', [
            'bloque'  => $movimientos,
            'titulo'  => 'Movimientos de dinero del turno',
            'contado' => $turno->estado === 'cerrado' ? $efectivoContado : null,
        ])
    </div>

    {{-- ═══════════ RESUMEN DEL DÍA (solo turno noche) ═══════════ --}}
    @if($esUltimoTurno && $resumenDia)
    <hr class="daily-sep">
    <div class="day-title">Resumen del día hotelero — {{ $resumenDia['fecha'] }}</div>
    <div class="day-sub">Cierre de caja 7:00 AM · Consolidado de todos los turnos</div>

    {{-- KPIs del día --}}
    <div class="kpis" style="margin-bottom:20px">
        <div class="kpi">
            <div class="k-label">Habitaciones</div>
            <div class="k-value">{{ $resumenDia['hab_horas'] + $resumenDia['hab_noches'] }}</div>
            <div class="k-sub">{{ $resumenDia['hab_noches'] }} {{ \Illuminate\Support\Str::plural('noche', $resumenDia['hab_noches']) }} · {{ $resumenDia['hab_horas'] }} {{ \Illuminate\Support\Str::plural('hora', $resumenDia['hab_horas']) }}</div>
        </div>
        <div class="kpi">
            <div class="k-label">Ingreso bruto</div>
            <div class="k-value">S/ {{ number_format($resumenDia['ingreso_bruto'], 2) }}</div>
            <div class="k-sub">hotel + tienda</div>
        </div>
        <div class="kpi">
            <div class="k-label">Gastos</div>
            <div class="k-value">S/ {{ number_format($resumenDia['gastos'], 2) }}</div>
            <div class="k-sub">día hotelero 07:00→07:00</div>
        </div>
        <div class="kpi dark">
            <div class="k-label">Ingreso neto</div>
            <div class="k-value">S/ {{ number_format($resumenDia['ingreso_neto'], 2) }}</div>
            <div class="k-sub">del día hotelero</div>
        </div>
    </div>

    {{-- Dinero del día por método --}}
    <div class="cols" style="margin-bottom:24px">
        <div class="section" style="margin-bottom:0">
            <div class="sec-title">Dinero del día por método</div>
            <div class="money">
                <div class="row head"><span class="lbl">Concepto</span><span class="val">Total</span></div>
                <div class="row">
                    <span class="lbl"><span class="dot dot-efect"></span> Efectivo</span>
                    <span class="val">S/ {{ number_format($resumenDia['hotel_efectivo'] + $resumenDia['tienda_efectivo'], 2) }}</span>
                </div>
                <div class="row">
                    <span class="lbl"><span class="dot dot-pos"></span> POS / Tarjeta</span>
                    <span class="val">S/ {{ number_format($resumenDia['hotel_pos'] + $resumenDia['tienda_pos'], 2) }}</span>
                </div>
                <div class="row">
                    <span class="lbl"><span class="dot dot-yape"></span> Yape / Plin</span>
                    <span class="val">S/ {{ number_format($resumenDia['hotel_yape'] + $resumenDia['tienda_yape'], 2) }}</span>
                </div>
                <div class="row total"><span class="lbl">Ingreso bruto</span><span class="val">S/ {{ number_format($resumenDia['ingreso_bruto'], 2) }}</span></div>
                @if($resumenDia['comisiones'] > 0)
                <div class="row neg"><span class="lbl">Comisiones taxi (ref.)</span><span class="val">S/ {{ number_format($resumenDia['comisiones'], 2) }}</span></div>
                @endif
            </div>
        </div>

        <div class="section" style="margin-bottom:0">
            <div class="sec-title">Turnos del día</div>
            <div class="turnos-strip">
                @foreach($resumenDia['turnos'] as $t)
                <span class="turno-chip">
                    {{ \Carbon\Carbon::parse($t->inicio_turno)->format('H:i') }}–{{ $t->fin_turno ? \Carbon\Carbon::parse($t->fin_turno)->format('H:i') : 'activo' }}
                    · {{ $t->usuario?->nombre ?? '—' }}
                </span>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Habitaciones del día --}}
    @if($resumenDia['checkins_dia']->count() > 0)
    <div class="section">
        <div class="sec-title">Habitaciones alquiladas en el día <span class="count">{{ $resumenDia['checkins_dia']->count() }} check-ins</span></div>
        <table class="rooms">
            <thead>
                <tr>
                    <th style="width:52px">Hora</th>
                    <th class="c" style="width:46px">Hab</th>
                    <th>Huésped</th>
                    <th style="width:64px">Tipo</th>
                    <th>Recepcionista</th>
                    <th class="r" style="width:90px">Monto</th>
                </tr>
            </thead>
            <tbody>
                @foreach($resumenDia['checkins_dia'] as $e)
                <tr>
                    <td class="hora">{{ \Carbon\Carbon::parse($e->created_at)->format('H:i') }}</td>
                    <td class="c hab">{{ $e->habitacion?->numero ?? '—' }}</td>
                    <td class="guest">{{ $e->cliente?->nombre ?? '—' }}</td>
                    <td><span class="tipo-tag">{{ $tipoLabel($e->tipo_llegada) }}</span></td>
                    <td style="font-size:12px;color:var(--muted)">{{ $e->recepcionista?->nombre ?? '—' }}</td>
                    <td class="r monto">S/ {{ number_format($e->monto_cancelado ?? 0, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5">Total habitaciones del día</td>
                    <td class="r">S/ {{ number_format($resumenDia['checkins_dia']->sum('monto_cancelado'), 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif

    {{-- Ventas tienda del día --}}
    @if($resumenDia['ventas_dia']->count() > 0)
    <div class="section">
        <div class="sec-title">Ventas de tienda del día <span class="count">{{ $resumenDia['ventas_dia']->count() }} ventas</span></div>
        <table class="rooms">
            <thead>
                <tr>
                    <th style="width:52px">Hora</th>
                    <th>Productos</th>
                    <th>Recepcionista</th>
                    <th style="width:96px">Método</th>
                    <th class="r" style="width:90px">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($resumenDia['ventas_dia'] as $v)
                @php [$pmLabel, $pmClass] = $pmMap($v->metodo_pago); @endphp
                <tr>
                    <td class="hora">{{ \Carbon\Carbon::parse($v->created_at)->format('H:i') }}</td>
                    <td style="font-size:12px">
                        @foreach($v->detalles as $d)
                            <div>{{ $d->cantidad }}× {{ $d->descripcion }}</div>
                        @endforeach
                    </td>
                    <td style="font-size:12px;color:var(--muted)">{{ $v->usuario?->nombre ?? '—' }}</td>
                    <td><span class="pill {{ $pmClass }}">{{ $pmLabel }}</span></td>
                    <td class="r monto">S/ {{ number_format($v->total, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4">Total tienda del día</td>
                    <td class="r">S/ {{ number_format($resumenDia['ventas_dia']->sum('total'), 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif

    @endif

</div>{{-- .page --}}

</body>
</html>

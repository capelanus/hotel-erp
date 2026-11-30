<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Resumen del Día — {{ $dia->format('d/m/Y') }}</title>
    <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0 }
        body { font-family: 'DM Sans', Arial, sans-serif; background: #f0f0f0; color: #000; font-size: 12px }

        .page { background: #fff; max-width: 960px; margin: 0 auto; padding: 16px }

        .print-bar { display: flex; gap: 10px; justify-content: space-between; align-items: center; margin-bottom: 16px; padding: 12px 16px; background: #6F7D5C; border-radius: 8px }
        .print-bar a { color: rgba(255,255,255,0.8); text-decoration: none; font-size: 13px; font-weight: 500 }
        .btn-print { background: #fff; color: #1E1407; border: none; border-radius: 6px; padding: 8px 20px; font-size: 13px; font-weight: 700; cursor: pointer; font-family: 'DM Sans', sans-serif }

        @media print {
            body { background: #fff }
            .print-bar { display: none }
            .page { padding: 0; max-width: 100% }
            @page { margin: 10mm }
        }

        table { width: 100%; border-collapse: collapse }
        td, th { border: 1px solid #000; padding: 4px 7px; font-size: 11px }

        .bg-orange  { background: #FF8C00; color: #fff; font-weight: 700 }
        .bg-yellow  { background: #FFD700; font-weight: 700 }
        .bg-dark    { background: #333; color: #fff; font-weight: 700 }
        .bg-green   { background: #E2EFDA }
        .bg-total   { background: #FFF2CC; font-weight: 700 }

        .center { text-align: center }
        .right  { text-align: right }
        .bold   { font-weight: 700 }
        .italic { font-style: italic }
        .muted  { color: #666 }

        h1 { font-size: 15px; font-weight: 700; text-align: center; margin-bottom: 4px }
        .subtitle { font-size: 11px; color: #555; text-align: center; margin-bottom: 16px }

        .section-title { font-size: 13px; font-weight: 700; margin: 20px 0 8px; border-left: 4px solid #FF8C00; padding-left: 8px }

        .kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-bottom: 20px }
        .kpi { background: #fff; border: 1.5px solid #ddd; border-radius: 8px; padding: 10px 12px }
        .kpi-label { font-size: 9px; font-weight: 700; letter-spacing: 0.07em; text-transform: uppercase; color: #9B8C7A }
        .kpi-value { font-size: 22px; font-weight: 700; color: #1E1407; line-height: 1.1; margin-top: 2px }
        .kpi-sub   { font-size: 9px; color: #9B8C7A; margin-top: 2px }

        .kpi.bruto  { border-color: #3E7155 }
        .kpi.bruto .kpi-value { color: #3E7155 }
        .kpi.neto   { border-color: #1a3d6e }
        .kpi.neto .kpi-value  { color: #1a3d6e }
        .kpi.gastos { border-color: #8c2240 }
        .kpi.gastos .kpi-value { color: #8c2240 }
    </style>
</head>
<body>

<div class="print-bar">
    <a href="{{ route('estancias.reporteCheckins') }}">← Volver a Check-ins por día</a>
    <span style="color:#fff;font-weight:700;font-size:14px">Resumen financiero — {{ $dia->locale('es')->isoFormat('dddd D [de] MMMM YYYY') }}</span>
    <button class="btn-print" onclick="window.print()">🖨️ Imprimir / PDF</button>
</div>

<div class="page">

    <h1>RESUMEN FINANCIERO DEL DÍA</h1>
    <div class="subtitle">
        Mi Hostal Hostel &nbsp;|&nbsp;
        {{ $dia->format('d/m/Y') }} 07:00 — {{ $dia->copy()->addDay()->format('d/m/Y') }} 07:00
        &nbsp;·&nbsp; {{ $detallesTurnos->count() }} {{ $detallesTurnos->count() === 1 ? 'turno' : 'turnos' }}
    </div>

    {{-- KPIs del día --}}
    <div class="kpi-grid">
        <div class="kpi">
            <div class="kpi-label">Habitaciones</div>
            <div class="kpi-value">{{ $resumen['hab_horas'] + $resumen['hab_noches'] }}</div>
            <div class="kpi-sub">{{ $resumen['hab_horas'] }} horas · {{ $resumen['hab_noches'] }} noches</div>
        </div>
        <div class="kpi bruto">
            <div class="kpi-label">Ingreso bruto</div>
            <div class="kpi-value">S/. {{ number_format($resumen['ingreso_bruto'], 2) }}</div>
            <div class="kpi-sub">Hotel + Tienda</div>
        </div>
        <div class="kpi gastos">
            <div class="kpi-label">Gastos del día</div>
            <div class="kpi-value">S/. {{ number_format($resumen['gastos'], 2) }}</div>
            <div class="kpi-sub">Incl. comisiones pagadas</div>
        </div>
        <div class="kpi neto">
            <div class="kpi-label">Ingreso neto del día</div>
            <div class="kpi-value">S/. {{ number_format($resumen['ingreso_neto'], 2) }}</div>
            <div class="kpi-sub">Bruto − gastos</div>
        </div>
    </div>

    {{-- Tabla de ingresos por método de pago --}}
    <div class="section-title">Ingresos por método de pago</div>
    <table style="margin-bottom:16px">
        <thead>
            <tr>
                <th class="bg-dark">Turno</th>
                <th class="bg-dark center">Horario</th>
                <th class="bg-dark center">Hab H</th>
                <th class="bg-dark center">Hab N</th>
                <th colspan="3" class="bg-orange center">HOTEL</th>
                <th colspan="3" class="bg-orange center">TIENDA</th>
                <th class="bg-yellow center">Bruto</th>
                <th class="bg-yellow center">Gastos</th>
                <th class="bg-yellow center">Neto</th>
            </tr>
            <tr>
                <th></th>
                <th></th>
                <th class="center muted" style="font-size:9px">horas</th>
                <th class="center muted" style="font-size:9px">noches</th>
                <th class="center" style="background:#FFD9A0">Efect.</th>
                <th class="center" style="background:#FFD9A0">Yape</th>
                <th class="center" style="background:#FFD9A0">POS</th>
                <th class="center" style="background:#FFD9A0">Efect.</th>
                <th class="center" style="background:#FFD9A0">Yape</th>
                <th class="center" style="background:#FFD9A0">POS</th>
                <th></th><th></th><th></th>
            </tr>
        </thead>
        <tbody>
            @foreach($detallesTurnos as $d)
            <tr>
                <td class="bold">{{ $d['turno']->usuario?->nombre ?? '—' }}</td>
                <td class="center muted">{{ $d['desde']->format('H:i') }}–{{ $d['hasta']->format('H:i') }}</td>
                <td class="center">{{ $d['hab_horas'] ?: '—' }}</td>
                <td class="center">{{ $d['hab_noches'] ?: '—' }}</td>
                <td class="right">{{ number_format($d['hotel_efectivo'], 2) }}</td>
                <td class="right">{{ number_format($d['hotel_yape'], 2) }}</td>
                <td class="right">{{ number_format($d['hotel_pos'], 2) }}</td>
                <td class="right">{{ number_format($d['tienda_efectivo'], 2) }}</td>
                <td class="right">{{ number_format($d['tienda_yape'], 2) }}</td>
                <td class="right">{{ number_format($d['tienda_pos'], 2) }}</td>
                <td class="right bold">{{ number_format($d['ingreso_bruto'], 2) }}</td>
                <td class="right" style="color:#8c2240">{{ number_format($d['gastos'], 2) }}</td>
                <td class="right bold" style="color:#1a3d6e">{{ number_format($d['ingreso_neto'], 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="bg-total">
                <td colspan="4" class="bold">TOTAL DEL DÍA</td>
                <td class="right">{{ number_format($resumen['hotel_efectivo'], 2) }}</td>
                <td class="right">{{ number_format($resumen['hotel_yape'], 2) }}</td>
                <td class="right">{{ number_format($resumen['hotel_pos'], 2) }}</td>
                <td class="right">{{ number_format($resumen['tienda_efectivo'], 2) }}</td>
                <td class="right">{{ number_format($resumen['tienda_yape'], 2) }}</td>
                <td class="right">{{ number_format($resumen['tienda_pos'], 2) }}</td>
                <td class="right bold">S/. {{ number_format($resumen['ingreso_bruto'], 2) }}</td>
                <td class="right bold" style="color:#8c2240">S/. {{ number_format($resumen['gastos'], 2) }}</td>
                <td class="right bold" style="color:#1a3d6e">S/. {{ number_format($resumen['ingreso_neto'], 2) }}</td>
            </tr>
            {{-- Fila resumen por método --}}
            <tr style="background:#f9f9f9">
                <td colspan="4" class="italic muted" style="font-size:10px">Totales efectivo / yape / pos</td>
                <td colspan="3" class="center bold" style="font-size:10px">
                    Efect: S/. {{ number_format($resumen['hotel_efectivo'] + $resumen['tienda_efectivo'], 2) }}
                </td>
                <td colspan="3" class="center bold" style="font-size:10px">
                    Yape: S/. {{ number_format($resumen['hotel_yape'] + $resumen['tienda_yape'], 2) }}
                    &nbsp;·&nbsp;
                    POS: S/. {{ number_format($resumen['hotel_pos'] + $resumen['tienda_pos'], 2) }}
                </td>
                <td colspan="3"></td>
            </tr>
        </tfoot>
    </table>

    {{-- Movimientos de dinero: cada entrada y salida, turno por turno --}}
    <div class="section-title">Movimientos de dinero por turno</div>
    <p class="muted" style="font-size:10px;margin:-4px 0 6px">
        Cada cobro y cada salida en orden de hora, con su método de pago. «Efectivo en caja» es lo que debería
        haber en el cajón después de cada movimiento, partiendo de lo que el turno recibió del anterior.
        Cada turno se muestra completo, aunque empiece o termine fuera del día hotelero (07:00 a 07:00).
    </p>
    @forelse($movimientosTurnos as $mt)
        @include('turno.partials.movimientos', [
            'bloque'  => $mt['bloque'],
            'titulo'  => 'Turno de ' . ($mt['turno']->usuario?->nombre ?? '—') . ' · '
                         . $mt['desde']->format($mt['desde']->isSameDay($dia) ? 'H:i' : 'd/m H:i') . ' – '
                         . ($mt['turno']->fin_turno ? $mt['hasta']->format($mt['hasta']->isSameDay($mt['desde']) ? 'H:i' : 'd/m H:i') : 'en curso'),
            'contado' => $mt['contado'],
        ])
    @empty
        <p class="muted italic" style="font-size:11px">No hubo movimientos de dinero en los turnos de recepción.</p>
    @endforelse
    @if($fueraDeTurno['movimientos']->isNotEmpty())
        @include('turno.partials.movimientos', [
            'bloque'     => $fueraDeTurno,
            'titulo'     => 'Registrado fuera de los turnos de recepción',
            'conCaja'    => false,
            'conUsuario' => true,
        ])
    @endif

    {{-- Gastos detallados por turno --}}
    @php $hayGastos = $detallesTurnos->filter(fn($d) => $d['gastos_lista']->isNotEmpty())->isNotEmpty(); @endphp
    @if($hayGastos)
    <div class="section-title">Gastos del día</div>
    <table style="max-width:560px;margin-bottom:16px">
        <thead>
            <tr>
                <th class="bg-dark">Recepcionista</th>
                <th class="bg-dark">Categoría</th>
                <th class="bg-dark">Descripción</th>
                <th class="bg-dark right">Monto</th>
            </tr>
        </thead>
        <tbody>
            @foreach($detallesTurnos as $d)
                @foreach($d['gastos_lista'] as $g)
                <tr>
                    <td>{{ $d['turno']->usuario?->nombre ?? '—' }}</td>
                    <td>{{ \App\Models\Gasto::$categorias[$g->categoria] ?? $g->categoria }}</td>
                    <td class="muted" style="font-size:10px">{{ $g->descripcion ?: '—' }}</td>
                    <td class="right bold">S/. {{ number_format($g->monto, 2) }}</td>
                </tr>
                @endforeach
            @endforeach
        </tbody>
        <tfoot>
            <tr class="bg-yellow">
                <td colspan="3" class="bold">TOTAL GASTOS</td>
                <td class="right bold">S/. {{ number_format($resumen['gastos'], 2) }}</td>
            </tr>
        </tfoot>
    </table>
    @endif

    @if($resumen['entregas'] > 0)
    {{-- No es gasto: el efectivo pasó de la caja a administración --}}
    <div class="section-title">Efectivo entregado a administración</div>
    <table style="max-width:560px;margin-bottom:16px">
        <thead>
            <tr>
                <th class="bg-dark">Hora</th>
                <th class="bg-dark">Entregó</th>
                <th class="bg-dark">Detalle</th>
                <th class="bg-dark right">Monto</th>
            </tr>
        </thead>
        <tbody>
            @foreach($resumen['entregas_lista'] as $en)
            <tr>
                <td>{{ $en->created_at->format('H:i') }}</td>
                <td>{{ $en->usuario?->nombre ?? '—' }}</td>
                <td class="muted" style="font-size:10px">{{ $en->descripcion }}</td>
                <td class="right bold">S/. {{ number_format($en->monto, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="bg-yellow">
                <td colspan="3" class="bold">TOTAL ENTREGADO (no es gasto)</td>
                <td class="right bold">S/. {{ number_format($resumen['entregas'], 2) }}</td>
            </tr>
        </tfoot>
    </table>
    @endif

    {{-- Turnos del día --}}
    <div class="section-title">Turnos del día</div>
    <table style="max-width:460px">
        <thead>
            <tr>
                <th class="bg-dark">Recepcionista</th>
                <th class="bg-dark center">Inicio</th>
                <th class="bg-dark center">Fin</th>
                <th class="bg-dark center">Duración</th>
            </tr>
        </thead>
        <tbody>
            @foreach($resumen['turnos'] as $t)
            <tr>
                <td class="bold">{{ $t->usuario?->nombre ?? '—' }}</td>
                <td class="center">{{ \Carbon\Carbon::parse($t->inicio_turno)->format('H:i') }}</td>
                <td class="center">{{ $t->fin_turno ? \Carbon\Carbon::parse($t->fin_turno)->format('H:i') : 'activo' }}</td>
                <td class="center muted">
                    @if($t->fin_turno)
                        @php
                            $durMin = \Carbon\Carbon::parse($t->inicio_turno)->diffInMinutes(\Carbon\Carbon::parse($t->fin_turno));
                            echo floor($durMin/60).'h '.($durMin%60).'min';
                        @endphp
                    @else
                        —
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

</div>{{-- .page --}}
</body>
</html>

<x-app-layout>
<x-slot name="header">Panel gerencial</x-slot>

@php
    // Helper de variación vs mes anterior
    $delta = function ($actualV, $prevV, $higherIsBetter = true) {
        if ($prevV == 0) {
            $pct = $actualV > 0 ? 100 : 0;
            $up  = $actualV > 0;
        } else {
            $pct = ($actualV - $prevV) / abs($prevV) * 100;
            $up  = $pct >= 0;
        }
        $good  = $higherIsBetter ? $up : !$up;
        $arrow = $up ? '▲' : '▼';
        $color = abs($pct) < 0.05 ? '#9B8C7A' : ($good ? '#2F7D52' : '#B5473C');
        return ['pct' => number_format(abs($pct), 0) . '%', 'arrow' => $arrow, 'color' => $color];
    };
    $money0 = fn($v) => 'S/ ' . number_format($v, 0);
    $money2 = fn($v) => 'S/ ' . number_format($v, 2);

    $maxDia = 0;
    foreach ($ingresosPorDia as $d) { $maxDia = max($maxDia, $d['hotel'] + $d['tienda']); }
    $maxDia = $maxDia ?: 1;

    $totalMetodos = array_sum($metodos) ?: 1;
    $maxTipo = $porTipo ? max($porTipo) : 1;
    $maxGasto = $gastosCat ? max($gastosCat) : 1;
    $maxRecep = $ranking ? max(array_column($ranking, 'monto')) : 1;

    $metodoMeta = [
        'efectivo'  => ['Efectivo', '#2F7D52'],
        'yape_plin' => ['Yape / Plin', '#6B4FBB'],
        'pos'       => ['POS / Tarjeta', '#2E6FB0'],
    ];
@endphp

<style>
    .pnl-head { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.75rem; margin-bottom:1.5rem }
    .pnl-nav { display:flex; align-items:center; gap:8px }
    .pnl-nav a, .pnl-nav span.cur { display:inline-flex; align-items:center; justify-content:center; height:38px; padding:0 14px; border:1.5px solid #E3DACB; border-radius:8px; background:#fff; color:#1E1407; font-size:0.85rem; font-weight:600; text-decoration:none }
    .pnl-nav a:hover { border-color:#B8935A; background:#FDFAF5 }
    .pnl-nav span.cur { background:#6F7D5C; color:#fff; border-color:#6F7D5C; min-width:180px; text-transform:capitalize }
    .pnl-nav a.disabled { opacity:0.4; pointer-events:none }

    .kpis { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:16px }
    @media(max-width:900px){ .kpis { grid-template-columns:repeat(2,1fr) } }
    @media(max-width:520px){ .kpis { grid-template-columns:1fr } }
    .kpi { background:#fff; border:1px solid #EDE3D4; border-radius:14px; padding:16px 18px }
    .kpi.hero { background:linear-gradient(135deg,#6F7D5C,#59694A); border-color:#59694A }
    .kpi .lbl { font-size:0.68rem; font-weight:700; letter-spacing:0.06em; text-transform:uppercase; color:#9B8C7A }
    .kpi.hero .lbl { color:rgba(255,255,255,0.72) }
    .kpi .val { font-family:'Cormorant Garamond',Georgia,serif; font-size:2rem; font-weight:700; color:#1E1407; line-height:1.05; margin-top:4px }
    .kpi.hero .val { color:#fff }
    .kpi .delta { font-size:0.75rem; font-weight:600; margin-top:6px }
    .kpi .delta small { color:#9B8C7A; font-weight:500 }
    .kpi.hero .delta small { color:rgba(255,255,255,0.6) }

    .mini-strip { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:22px }
    @media(max-width:900px){ .mini-strip { grid-template-columns:repeat(2,1fr) } }
    .mini { background:#FDFAF5; border:1px solid #EDE3D4; border-radius:12px; padding:12px 14px }
    .mini .lbl { font-size:0.66rem; font-weight:700; letter-spacing:0.05em; text-transform:uppercase; color:#9B8C7A }
    .mini .val { font-size:1.15rem; font-weight:700; color:#1E1407; margin-top:3px }
    .mini .sub { font-size:0.7rem; color:#9B8C7A; margin-top:1px }

    .card { background:#fff; border:1px solid #EDE3D4; border-radius:14px; padding:18px 20px; margin-bottom:18px }
    .card h3 { font-size:0.8rem; font-weight:700; letter-spacing:0.03em; text-transform:uppercase; color:#59694A; margin:0 0 14px; display:flex; align-items:center; justify-content:space-between }
    .card h3 .tot { font-size:0.78rem; color:#9B8C7A; font-weight:600; text-transform:none; letter-spacing:0 }
    .cols2 { display:grid; grid-template-columns:1fr 1fr; gap:18px }
    @media(max-width:820px){ .cols2 { grid-template-columns:1fr } }

    /* Bar chart diario */
    .daybars { display:flex; align-items:flex-end; gap:3px; height:180px; padding-top:6px }
    .daycol { flex:1; display:flex; flex-direction:column; justify-content:flex-end; height:100%; position:relative; min-width:0 }
    .daycol .stack { display:flex; flex-direction:column-reverse; border-radius:3px 3px 0 0; overflow:hidden }
    .daycol .seg-h { background:#6F7D5C }
    .daycol .seg-t { background:#D4AA6E }
    .daycol .lab { font-size:0.55rem; color:#9B8C7A; text-align:center; margin-top:4px; white-space:nowrap }
    .daycol:hover .stack { filter:brightness(1.08) }
    .legend { display:flex; gap:16px; margin-top:12px; font-size:0.72rem; color:#7A7060 }
    .legend span { display:inline-flex; align-items:center; gap:6px }
    .dot { width:10px; height:10px; border-radius:3px; display:inline-block }

    /* Barras horizontales */
    .hbar { margin-bottom:11px }
    .hbar .top { display:flex; justify-content:space-between; font-size:0.8rem; margin-bottom:4px }
    .hbar .top .n { font-weight:600; color:#1E1407 }
    .hbar .top .m { font-weight:700; color:#59694A; font-variant-numeric:tabular-nums }
    .hbar .track { height:9px; background:#F1EADF; border-radius:999px; overflow:hidden }
    .hbar .fill { height:100%; border-radius:999px }


    /* Comparación y ocupación */
    .cmp { width:100%; border-collapse:collapse; font-size:0.84rem }
    .cmp th { text-align:right; font-size:0.66rem; font-weight:700; letter-spacing:0.05em; text-transform:uppercase; color:#9B8C7A; padding:6px 8px; border-bottom:1.5px solid #EDE3D4; white-space:nowrap }
    .cmp th:first-child, .cmp td:first-child { text-align:left }
    .cmp td { text-align:right; padding:8px; border-bottom:1px solid #F1EADF; font-variant-numeric:tabular-nums; white-space:nowrap }
    .cmp td.now { font-weight:700; color:#1E1407 }
    .cmp td.old { color:#7A7060 }
    .cmp tr.sel td { background:#F6F1E7 }
    .cmp-wrap { overflow-x:auto; -webkit-overflow-scrolling:touch; max-width:100% }
    .card, .cols2 > * { min-width:0 }
    @media (max-width:640px) { .cmp { font-size:0.76rem } .cmp td, .cmp th { padding:6px 5px } .cmp td:first-child { white-space:normal; min-width:110px } }
    .heat { display:grid; grid-template-columns:repeat(7,1fr); gap:4px }
    .heat .hd { font-size:0.62rem; font-weight:700; color:#9B8C7A; text-align:center; text-transform:uppercase }
    .heat .c { border-radius:6px; padding:5px 2px; text-align:center; min-height:40px; display:flex; flex-direction:column; justify-content:center }
    .heat .c .d { font-size:0.6rem; opacity:.75 }
    .heat .c .p { font-size:0.78rem; font-weight:700 }
    .dow { display:grid; grid-template-columns:repeat(7,1fr); gap:6px; align-items:end; height:150px }
    .dow .col { display:flex; flex-direction:column; align-items:center; justify-content:flex-end; height:100% }
    .dow .bars { display:flex; align-items:flex-end; gap:3px; height:100%; width:100% ; justify-content:center }
    .dow .b { width:38%; border-radius:3px 3px 0 0; min-height:2px }
    .dow .v { font-size:0.68rem; font-weight:700; color:#1E1407; margin-bottom:2px }
    .dow-lab { display:grid; grid-template-columns:repeat(7,1fr); gap:6px; margin-top:5px; font-size:0.66rem; font-weight:700; color:#9B8C7A; text-align:center; text-transform:uppercase }
    .lectura { font-size:0.78rem; color:#4A3728; background:#FDFAF5; border:1px solid #EDE3D4; border-radius:10px; padding:9px 12px; margin-top:12px; line-height:1.5 }

    /* Tendencias */
    .mbars { display:flex; align-items:flex-end; gap:10px; height:190px; padding-top:18px }
    .mbars .g { flex:1; display:flex; flex-direction:column; align-items:center; height:100%; min-width:0 }
    .mbars .set { flex:1; display:flex; align-items:flex-end; gap:3px; width:100%; justify-content:center }
    .mbars .b { flex:1; max-width:22px; border-radius:3px 3px 0 0; min-height:2px; position:relative }
    .mbars .lab { font-size:0.66rem; font-weight:700; color:#7A7060; margin-top:6px; white-space:nowrap }
    .mbars .num { font-size:0.6rem; font-weight:700; color:#2F7D52; white-space:nowrap }
    .stk { display:flex; align-items:center; gap:10px; margin-bottom:9px }
    .stk .ml { width:62px; flex-shrink:0; font-size:0.74rem; font-weight:700; color:#1E1407 }
    .stk .bar { flex:1; display:flex; height:16px; border-radius:5px; overflow:hidden; background:#F1EADF; min-width:0 }
    .stk .tt { width:76px; flex-shrink:0; text-align:right; font-size:0.74rem; font-weight:700; color:#59694A; font-variant-numeric:tabular-nums }
    .donut { display:flex; align-items:center; gap:18px; flex-wrap:wrap }
    .empty-mini { text-align:center; color:#9B8C7A; font-size:0.8rem; font-style:italic; padding:20px 0 }
</style>

{{-- Cabecera + navegación de mes --}}
<div class="pnl-head">
    <div>
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Panel gerencial</h1>
        <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">
            Los números del negocio · <span title="Para que la comparación sea justa, un mes en curso se mide contra el mismo número de días del mes anterior.">{{ $etiquetaRango }}</span>
        </p>
    </div>
    <div class="pnl-nav">
        <a href="{{ route('panel.index', ['mes' => $mesAnterior]) }}" title="Mes anterior">←</a>
        <span class="cur">{{ $tituloMes }}</span>
        <a href="{{ route('panel.index', ['mes' => $mesSiguiente]) }}" title="Mes siguiente" class="{{ $esMesActual ? 'disabled' : '' }}">→</a>
    </div>
</div>

{{-- KPIs principales --}}
@php
    $dIng = $delta($actual['ingresos'], $anterior['ingresos'], true);
    $dGas = $delta($actual['gastos'], $anterior['gastos'], false);
    $dUti = $delta($actual['utilidad'], $anterior['utilidad'], true);
    $dOcu = $delta($actual['ocupacion'], $anterior['ocupacion'], true);
@endphp
<div class="kpis">
    <div class="kpi">
        <div class="lbl">Ingresos</div>
        <div class="val">{{ $money0($actual['ingresos']) }}</div>
        <div class="delta" style="color:{{ $dIng['color'] }}">{{ $dIng['arrow'] }} {{ $dIng['pct'] }} <small>vs igual rango</small></div>
    </div>
    <div class="kpi">
        <div class="lbl">Gastos</div>
        <div class="val">{{ $money0($actual['gastos']) }}</div>
        <div class="delta" style="color:{{ $dGas['color'] }}">{{ $dGas['arrow'] }} {{ $dGas['pct'] }} <small>vs igual rango</small></div>
    </div>
    <div class="kpi hero">
        <div class="lbl">Utilidad neta</div>
        <div class="val">{{ $money0($actual['utilidad']) }}</div>
        <div class="delta" style="color:{{ $actual['utilidad'] >= 0 ? '#CDE8D6' : '#F3C9C4' }}">{{ $dUti['arrow'] }} {{ $dUti['pct'] }} <small>vs igual rango</small></div>
    </div>
    <div class="kpi">
        <div class="lbl">Ocupación</div>
        <div class="val">{{ number_format($actual['ocupacion'], 1) }}%</div>
        <div class="delta" style="color:{{ $dOcu['color'] }}">{{ $dOcu['arrow'] }} {{ $dOcu['pct'] }} <small>vs igual rango</small></div>
    </div>
</div>

{{-- Métricas secundarias --}}
<div class="mini-strip">
    <div class="mini">
        <div class="lbl">Hotel · Tienda</div>
        <div class="val">{{ $money0($actual['hotel']) }} · {{ $money0($actual['tienda']) }}</div>
        <div class="sub">reparto de ingresos</div>
    </div>
    <div class="mini">
        <div class="lbl">Check-ins</div>
        <div class="val">{{ $actual['checkins'] }}</div>
        <div class="sub">{{ $actual['checkins_noches'] }} noche · {{ $actual['checkins_horas'] }} horas</div>
    </div>
    <div class="mini">
        <div class="lbl">ADR</div>
        <div class="val">{{ $money2($actual['adr']) }}</div>
        <div class="sub" title="Ingreso de alojamiento ÷ noches-habitación vendidas (sin contar las estadías por horas)">por noche vendida</div>
    </div>
    <div class="mini">
        <div class="lbl">RevPAR</div>
        <div class="val">{{ $money2($actual['revpar']) }}</div>
        <div class="sub" title="Ingreso de alojamiento ÷ noches-habitación disponibles ({{ $numHabitaciones }} hab. × {{ $rangos['dias'] }} días)">por noche disponible</div>
    </div>
    <div class="mini">
        <div class="lbl">Noches vendidas</div>
        <div class="val">{{ $actual['room_nights'] }}</div>
        <div class="sub">de {{ $actual['capacidad'] }} · horas aparte ({{ $actual['checkins_horas'] }})</div>
    </div>
    <div class="mini">
        <div class="lbl">Reservas web</div>
        <div class="val">{{ $reservasWeb }}</div>
        <div class="sub">recibidas en el rango</div>
    </div>
</div>

{{-- ═════════ Comparación del mes ═════════ --}}
@php
    $filasCmp = [
        ['Ocupación',        'ocupacion', fn ($v) => number_format($v, 1) . '%', true],
        ['Tarifa promedio por noche (ADR)', 'adr',    $money2, true],
        ['Ingreso por habitación disponible (RevPAR)', 'revpar', $money2, true],
        ['Noches vendidas',  'room_nights', fn ($v) => number_format($v, 0), true],
        ['Ingresos',         'ingresos', $money0, true],
        ['Gastos',           'gastos',   $money0, false],
        ['Utilidad neta',    'utilidad', $money0, true],
    ];
    $dEst = $delta($estadia['actual'], $estadia['anterior'], true);
@endphp
<div class="card">
    <h3>Este mes frente al anterior <span class="tot">{{ $rangos['parcial'] ? 'mismo número de días' : 'mes completo' }}{{ $anioPasado ? ' · y frente al año pasado' : '' }}</span></h3>
    <div class="cmp-wrap">
    <table class="cmp">
        <thead><tr>
            <th>Indicador</th><th>{{ $tituloMes }}</th><th>Mes anterior</th><th>Cambio</th>
            @if($anioPasado)<th>Hace un año</th><th>Cambio</th>@endif
        </tr></thead>
        <tbody>
            @foreach($filasCmp as [$lbl, $k, $fmt, $mejor])
            @php $d = $delta($actual[$k], $anterior[$k], $mejor); @endphp
            <tr>
                <td>{{ $lbl }}</td>
                <td class="now">{{ $fmt($actual[$k]) }}</td>
                <td class="old">{{ $fmt($anterior[$k]) }}</td>
                <td style="color:{{ $d['color'] }};font-weight:700">{{ $d['arrow'] }} {{ $d['pct'] }}</td>
                @if($anioPasado)
                    @php $da = $delta($actual[$k], $anioPasado[$k], $mejor); @endphp
                    <td class="old">{{ $fmt($anioPasado[$k]) }}</td>
                    <td style="color:{{ $da['color'] }};font-weight:700">{{ $da['arrow'] }} {{ $da['pct'] }}</td>
                @endif
            </tr>
            @endforeach
            <tr>
                <td>Estadía promedio</td>
                <td class="now">{{ number_format($estadia['actual'], 1) }} noches</td>
                <td class="old">{{ number_format($estadia['anterior'], 1) }} noches</td>
                <td style="color:{{ $dEst['color'] }};font-weight:700">{{ $dEst['arrow'] }} {{ $dEst['pct'] }}</td>
                @if($anioPasado)<td class="old">—</td><td></td>@endif
            </tr>
        </tbody>
    </table>
    </div>
    @php
        $cOcu = $actual['ocupacion'] - $anterior['ocupacion'];
        $cAdr = $actual['adr'] - $anterior['adr'];
        $lectura = match (true) {
            $anterior['room_nights'] == 0 => null,
            $cOcu >= 0 && $cAdr >= 0 => 'Subieron la ocupación y la tarifa promedio: el mes va mejor en volumen y en precio.',
            $cOcu >= 0 && $cAdr < 0  => 'Se llenó más pero a menor tarifa promedio. Si la ocupación ya es alta, hay margen para sostener el precio.',
            $cOcu < 0 && $cAdr >= 0  => 'La tarifa promedio subió pero se vendieron menos noches. Conviene revisar los días flojos (abajo) antes de subir más el precio.',
            default                  => 'Bajaron la ocupación y la tarifa promedio frente al mes anterior. Mira qué días de la semana y qué tipo de habitación quedaron vacíos.',
        };
    @endphp
    @if($lectura)<div class="lectura"><strong>Lectura:</strong> {{ $lectura }}</div>@endif
</div>

{{-- ═════════ Ocupación por día ═════════ --}}
@php
    $sA = $ocupacion['serie']; $sP = $ocupacion['serie_prev'];
    $W = 640; $H = 190; $pl = 34; $pr = 10; $pt = 10; $pb = 24;
    $nX = 31;
    $x = fn ($dia) => round($pl + ($dia - 1) / ($nX - 1) * ($W - $pl - $pr), 1);
    $y = fn ($pct) => round($pt + (100 - $pct) / 100 * ($H - $pt - $pb), 1);
    $pts = fn ($serie) => collect($serie)->map(fn ($p) => $x($p['dia']) . ',' . $y($p['pct']))->implode(' ');
    $dowLbl = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 7 => 'Dom'];
    $heat = function ($pct) {
        $a = 0.08 + 0.92 * ($pct / 100);
        return 'background:rgba(89,105,74,' . round($a, 2) . ');color:' . ($pct >= 55 ? '#fff' : '#1E1407');
    };
@endphp
<div class="card">
    <h3>Ocupación por día <span class="tot">{{ number_format($actual['ocupacion'], 1) }}% en el rango · {{ $numHabitaciones }} habitaciones</span></h3>
    <svg viewBox="0 0 {{ $W }} {{ $H }}" style="width:100%;height:auto;display:block" role="img" aria-label="Ocupación diaria del mes frente al mes anterior">
        @foreach([0, 25, 50, 75, 100] as $g)
            <line x1="{{ $pl }}" x2="{{ $W - $pr }}" y1="{{ $y($g) }}" y2="{{ $y($g) }}" stroke="#EDE3D4" stroke-width="1"/>
            <text x="{{ $pl - 6 }}" y="{{ $y($g) + 3 }}" font-size="9" fill="#9B8C7A" text-anchor="end">{{ $g }}%</text>
        @endforeach
        @foreach([1, 5, 10, 15, 20, 25, 30] as $d)
            <text x="{{ $x($d) }}" y="{{ $H - 8 }}" font-size="9" fill="#9B8C7A" text-anchor="middle">{{ $d }}</text>
        @endforeach
        @if(count($sP) > 1)<polyline points="{{ $pts($sP) }}" fill="none" stroke="#C9BDA9" stroke-width="2" stroke-dasharray="4 3" stroke-linejoin="round"/>@endif
        @if(count($sA) > 1)<polyline points="{{ $pts($sA) }}" fill="none" stroke="#59694A" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>@endif
        @foreach($sA as $p)
            <circle cx="{{ $x($p['dia']) }}" cy="{{ $y($p['pct']) }}" r="3" fill="{{ in_array($p['dow'], [5, 6]) ? '#D4AA6E' : '#59694A' }}"><title>{{ $dowLbl[$p['dow']] }} {{ $p['dia'] }}: {{ $p['ocupadas'] }} de {{ $numHabitaciones }} ({{ $p['pct'] }}%)</title></circle>
        @endforeach
    </svg>
    <div class="legend">
        <span><span class="dot" style="background:#59694A"></span> {{ $tituloMes }}</span>
        <span><span class="dot" style="background:#C9BDA9"></span> Mes anterior</span>
        <span><span class="dot" style="background:#D4AA6E;border-radius:50%"></span> Viernes y sábado</span>
    </div>
</div>

<div class="cols2">
    {{-- Calendario de calor --}}
    <div class="card">
        <h3>Qué días se llenó <span class="tot">más oscuro = más lleno</span></h3>
        @if(empty($sA))
            <div class="empty-mini">Sin datos.</div>
        @else
        <div class="heat">
            @foreach($dowLbl as $l)<div class="hd">{{ $l }}</div>@endforeach
            @for($i = 1; $i < $sA[0]['dow']; $i++)<div></div>@endfor
            @foreach($sA as $p)
                <div class="c" style="{{ $heat($p['pct']) }}" title="{{ $p['ocupadas'] }} de {{ $numHabitaciones }} habitaciones">
                    <span class="d">{{ $p['dia'] }}</span><span class="p">{{ round($p['pct']) }}%</span>
                </div>
            @endforeach
        </div>
        @endif
    </div>

    {{-- Día de la semana --}}
    <div class="card">
        <h3>Ocupación por día de la semana <span class="tot">últimas 8 semanas</span></h3>
        <div class="dow">
            @foreach($dowLbl as $i => $l)
            @php $a = $ocupacion['dow'][$i]['pct']; $b = $ocupacion['dow_prev'][$i]['pct']; @endphp
            <div class="col">
                <div class="v">{{ $a === null ? '—' : round($a) . '%' }}</div>
                <div class="bars" style="height:calc(100% - 18px)">
                    <div class="b" style="height:{{ $b ?? 0 }}%;background:#C9BDA9" title="8 semanas anteriores: {{ $b === null ? 'sin datos' : $b . '%' }}"></div>
                    <div class="b" style="height:{{ $a ?? 0 }}%;background:#59694A" title="Últimas 8 semanas: {{ $a === null ? 'sin datos' : $a . '%' }}"></div>
                </div>
            </div>
            @endforeach
        </div>
        <div class="dow-lab">@foreach($dowLbl as $l)<span>{{ $l }}</span>@endforeach</div>
        <div class="legend">
            <span><span class="dot" style="background:#59694A"></span> Últimas 8 semanas</span>
            <span><span class="dot" style="background:#C9BDA9"></span> 8 anteriores</span>
        </div>
        @php
            $conDato = collect($ocupacion['dow'])->filter(fn ($d) => $d['pct'] !== null);
            $mejorD  = $conDato->sortByDesc('pct')->keys()->first();
            $peorD   = $conDato->sortBy('pct')->keys()->first();
        @endphp
        @if($conDato->count() >= 2 && $mejorD !== $peorD)
        <div class="lectura">
            El día más lleno es <strong>{{ $dowLbl[$mejorD] }}</strong> ({{ round($ocupacion['dow'][$mejorD]['pct']) }}%) y el más flojo <strong>{{ $dowLbl[$peorD] }}</strong> ({{ round($ocupacion['dow'][$peorD]['pct']) }}%).
            Los días flojos son donde una promoción o un precio menor suman; los llenos, donde se puede cobrar más.
        </div>
        @endif
    </div>
</div>

{{-- Ocupación por tipo --}}
<div class="card">
    <h3>Ocupación por tipo de habitación <span class="tot">noches vendidas de las disponibles</span></h3>
    @forelse($ocupacion['por_tipo'] as $tipo => $t)
    @php $dt = $delta($t['pct'], $t['pct_prev'], true); @endphp
    <div class="hbar">
        <div class="top">
            <span class="n">{{ $tiposLabel[$tipo] ?? ucfirst(str_replace('_', ' ', $tipo)) }} <span style="font-weight:400;color:#9B8C7A">· {{ $t['cuartos'] }} hab.</span></span>
            <span class="m">{{ number_format($t['pct'], 1) }}% <span style="font-weight:500;color:#9B8C7A">({{ $t['noches'] }} de {{ $t['capacidad'] }})</span>
                <span style="color:{{ $dt['color'] }};font-size:0.72rem">{{ $dt['arrow'] }} {{ $dt['pct'] }}</span></span>
        </div>
        <div class="track"><div class="fill" style="width:{{ $t['pct'] }}%;background:#59694A"></div></div>
    </div>
    @empty
        <div class="empty-mini">Sin habitaciones registradas.</div>
    @endforelse
</div>

{{-- ═════════ Comparación con otros meses ═════════ --}}
<div class="card">
    <h3>Mes a mes <span class="tot">últimos {{ count($meses) }} {{ count($meses) === 1 ? 'mes' : 'meses' }} con datos</span></h3>
    @if(count($meses) < 2)
        <div class="empty-mini">Todavía no hay otro mes con datos para comparar.</div>
    @else
    @php $maxRev = max(array_column($meses, 'revpar')) ?: 1; @endphp
    <div class="cmp-wrap">
    <table class="cmp">
        <thead><tr>
            <th>Mes</th><th>Ocupación</th><th>ADR</th><th>RevPAR</th><th style="text-align:left;min-width:90px"></th><th>Estadía</th><th>Ingresos</th><th>Gastos</th><th>Utilidad</th>
        </tr></thead>
        <tbody>
            @foreach(array_reverse($meses) as $m)
            <tr class="{{ $m['mes'] === $mesActual ? 'sel' : '' }}">
                <td><a href="{{ route('panel.index', ['mes' => $m['mes']]) }}" style="color:#1E1407;font-weight:700;text-decoration:none">{{ $m['label'] }}</a>@if($m['parcial'])<span style="font-size:0.65rem;color:#B8935A"> · {{ $m['dias'] }} días</span>@endif</td>
                <td class="now">{{ number_format($m['ocupacion'], 1) }}%</td>
                <td>{{ $money2($m['adr']) }}</td>
                <td class="now">{{ $money2($m['revpar']) }}</td>
                <td style="text-align:left"><div style="height:8px;border-radius:999px;background:#59694A;width:{{ max(3, round($m['revpar'] / $maxRev * 100)) }}%"></div></td>
                <td>{{ number_format($m['estadia'], 1) }}</td>
                <td>{{ $money0($m['ingresos']) }}</td>
                <td style="color:#B5473C">{{ $money0($m['gastos']) }}</td>
                <td style="font-weight:700;color:{{ $m['utilidad'] >= 0 ? '#2F7D52' : '#B5473C' }}">{{ $money0($m['utilidad']) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    </div>
    <p style="font-size:0.72rem;color:#9B8C7A;margin:10px 0 0;line-height:1.5">
        RevPAR junta precio y ocupación: es el número que mejor compara un mes con otro. El mes en curso va hasta hoy, así que sus totales en soles no son comparables con meses completos; sus porcentajes y promedios sí.
    </p>
    @endif
</div>

{{-- ═════════ Dinero mes a mes ═════════ --}}
@if(count($meses) >= 2)
@php
    $maxM = max(1, max(array_map(fn ($m) => max($m['ingresos'], $m['gastos'], abs($m['utilidad'])), $meses)));
    $kfmt = fn ($v) => abs($v) >= 1000 ? number_format($v / 1000, 1) . 'k' : number_format($v, 0);
    $canalColor = ['walkin' => '#59694A', 'taxi' => '#B5473C', 'booking' => '#2E6FB0', 'web' => '#6B4FBB', 'horas' => '#D4AA6E',
        'whatsapp' => '#2F7D52', 'telefono' => '#8A6D3B', 'recepcion' => '#7A9E7E', 'sin_canal' => '#C9BDA9'];
    // Canales sin color propio: uno distinto para cada uno, siempre el mismo.
    $extra = ['#8E5572', '#3F8F9B', '#C97B3A', '#7C6A9C', '#A3A04B', '#5E7FA8'];
    foreach (array_values(array_diff(array_keys($tendencias['canales']), array_keys($canalColor))) as $i => $c) {
        $canalColor[$c] = $extra[$i % count($extra)];
    }
    $colorDe = fn ($c) => $canalColor[$c] ?? '#9B8C7A';
@endphp
<div class="card">
    <h3>Ingresos, gastos y utilidad por mes <span class="tot">en soles</span></h3>
    <div class="mbars">
        @foreach($meses as $m)
        <div class="g" title="{{ $m['label'] }}: ingresos {{ $money0($m['ingresos']) }} · gastos {{ $money0($m['gastos']) }} · utilidad {{ $money0($m['utilidad']) }}">
            <div class="num">{{ $kfmt($m['utilidad']) }}</div>
            <div class="set">
                <div class="b" style="height:{{ round($m['ingresos'] / $maxM * 100) }}%;background:#59694A"></div>
                <div class="b" style="height:{{ round($m['gastos'] / $maxM * 100) }}%;background:#B5473C"></div>
                <div class="b" style="height:{{ round(max(0, $m['utilidad']) / $maxM * 100) }}%;background:#D4AA6E"></div>
            </div>
            <div class="lab">{{ $m['label'] }}{{ $m['parcial'] ? '*' : '' }}</div>
        </div>
        @endforeach
    </div>
    <div class="legend">
        <span><span class="dot" style="background:#59694A"></span> Ingresos</span>
        <span><span class="dot" style="background:#B5473C"></span> Gastos</span>
        <span><span class="dot" style="background:#D4AA6E"></span> Utilidad (cifra arriba)</span>
        @if(collect($meses)->contains('parcial', true))<span>* mes en curso</span>@endif
    </div>
</div>

<div class="cols2">
    <div class="card">
        <h3>De dónde viene el dinero <span class="tot">neto de comisiones, por mes</span></h3>
        @foreach(array_reverse($tendencias['meses']) as $t)
        @php $tot = array_sum($t['canales']) ?: 1; @endphp
        <div class="stk">
            <span class="ml">{{ $t['label'] }}</span>
            <div class="bar">
                @foreach($t['canales'] as $c => $v)
                <div style="width:{{ round($v / $tot * 100, 1) }}%;background:{{ $colorDe($c) }}" title="{{ $tendencias['canales'][$c] }}: {{ $money0($v) }} ({{ round($v / $tot * 100) }}%)"></div>
                @endforeach
            </div>
            <span class="tt">{{ $money0(array_sum($t['canales'])) }}</span>
        </div>
        @endforeach
        <div class="legend" style="flex-wrap:wrap">
            @foreach($tendencias['canales'] as $c => $l)<span><span class="dot" style="background:{{ $colorDe($c) }}"></span> {{ $l }}</span>@endforeach
        </div>
    </div>

    <div class="card">
        <h3>Noches frente a horas <span class="tot">parte del ingreso de hotel</span></h3>
        @foreach(array_reverse($meses) as $m)
        @php $th = max(1, $m['ingreso_noches'] + $m['ingreso_horas']); $ph = round($m['ingreso_horas'] / $th * 100); @endphp
        <div class="stk">
            <span class="ml">{{ $m['label'] }}</span>
            <div class="bar">
                <div style="width:{{ 100 - $ph }}%;background:#59694A" title="Noches: {{ $money0($m['ingreso_noches']) }}"></div>
                <div style="width:{{ $ph }}%;background:#D4AA6E" title="Horas: {{ $money0($m['ingreso_horas']) }}"></div>
            </div>
            <span class="tt">{{ $ph }}% horas</span>
        </div>
        @endforeach
        <div class="legend">
            <span><span class="dot" style="background:#59694A"></span> Noches</span>
            <span><span class="dot" style="background:#D4AA6E"></span> Por horas</span>
        </div>
    </div>
</div>
@endif

{{-- Ingresos por día --}}
<div class="card">
    <h3>Ingresos por día <span class="tot">{{ $money0($actual['ingresos']) }} en el mes</span></h3>
    <div class="daybars">
        @foreach($ingresosPorDia as $dia => $val)
        @php $tot = $val['hotel'] + $val['tienda']; $hPct = round($tot / $maxDia * 100); @endphp
        <div class="daycol" title="Día {{ $dia }}: {{ $money2($tot) }} (hotel {{ $money2($val['hotel']) }} · tienda {{ $money2($val['tienda']) }})">
            <div class="stack" style="height:{{ $hPct }}%">
                <div class="seg-h" style="height:{{ $tot > 0 ? round($val['hotel'] / $tot * 100) : 0 }}%"></div>
                <div class="seg-t" style="height:{{ $tot > 0 ? round($val['tienda'] / $tot * 100) : 0 }}%"></div>
            </div>
            @if($dia % 2 == 1)<div class="lab">{{ $dia }}</div>@else<div class="lab">&nbsp;</div>@endif
        </div>
        @endforeach
    </div>
    <div class="legend">
        <span><span class="dot" style="background:#6F7D5C"></span> Hotel</span>
        <span><span class="dot" style="background:#D4AA6E"></span> Tienda</span>
    </div>
</div>

<div class="cols2">
    {{-- Métodos de pago --}}
    <div class="card">
        <h3>Ingresos por método <span class="tot">{{ $money0(array_sum($metodos)) }}</span></h3>
        @foreach($metodoMeta as $key => $meta)
        @php $val = $metodos[$key] ?? 0; $pct = round($val / $totalMetodos * 100); @endphp
        <div class="hbar">
            <div class="top"><span class="n">{{ $meta[0] }} <span style="color:#9B8C7A;font-weight:500">· {{ $pct }}%</span></span><span class="m">{{ $money2($val) }}</span></div>
            <div class="track"><div class="fill" style="width:{{ $pct }}%;background:{{ $meta[1] }}"></div></div>
        </div>
        @endforeach
    </div>

    {{-- Ingresos por tipo de habitación --}}
    <div class="card">
        <h3>Ingresos por tipo de habitación</h3>
        @forelse($porTipo as $tipo => $monto)
        <div class="hbar">
            <div class="top"><span class="n">{{ $tiposLabel[$tipo] ?? ucfirst(str_replace('_',' ',$tipo)) }}</span><span class="m">{{ $money2($monto) }}</span></div>
            <div class="track"><div class="fill" style="width:{{ round($monto / $maxTipo * 100) }}%;background:#6F7D5C"></div></div>
        </div>
        @empty
        <div class="empty-mini">Sin ingresos de hotel este mes</div>
        @endforelse
    </div>
</div>

<div class="cols2">
    {{-- Gastos por categoría --}}
    <div class="card">
        <h3>Gastos por categoría <span class="tot">{{ $money0($actual['gastos']) }}</span></h3>
        @forelse($gastosCat as $label => $monto)
        <div class="hbar">
            <div class="top"><span class="n">{{ $label }}</span><span class="m" style="color:#B5473C">{{ $money2($monto) }}</span></div>
            <div class="track"><div class="fill" style="width:{{ round($monto / $maxGasto * 100) }}%;background:#B5473C"></div></div>
        </div>
        @empty
        <div class="empty-mini">Sin gastos registrados este mes</div>
        @endforelse
    </div>

    {{-- Ranking recepcionistas --}}
    <div class="card">
        <h3>Ingreso hotel por recepcionista</h3>
        @forelse($ranking as $r)
        <div class="hbar">
            <div class="top"><span class="n">{{ $r['nombre'] }}</span><span class="m">{{ $money2($r['monto']) }}</span></div>
            <div class="track"><div class="fill" style="width:{{ round($r['monto'] / $maxRecep * 100) }}%;background:#B8935A"></div></div>
        </div>
        @empty
        <div class="empty-mini">Sin cobros de hotel este mes</div>
        @endforelse
    </div>
</div>

{{-- ═══ Qué deja cada canal ═══ --}}
<style>
.pnl-tabla { width:100%;border-collapse:collapse;font-size:0.82rem }
.pnl-tabla th { text-align:left;font-size:0.66rem;text-transform:uppercase;letter-spacing:.06em;color:#9B8C7A;padding:7px 8px;border-bottom:1.5px solid #EDE3D4;white-space:nowrap }
.pnl-tabla td { padding:7px 8px;border-bottom:1px solid #F0EAE0 }
.pnl-tabla td.num, .pnl-tabla th.num { text-align:right;font-variant-numeric:tabular-nums }
.pnl-tabla tr:last-child td { border-bottom:none }
.pnl-chip { font-size:0.64rem;font-weight:700;padding:2px 7px;border-radius:999px;background:#EDE3D4;color:#4A3728 }
</style>
<div class="card">
    <h3>Qué deja cada canal <span class="tot">neto después de comisiones</span></h3>
    <table class="pnl-tabla">
        <thead>
            <tr>
                <th>Canal</th>
                <th class="num">Estadías</th>
                <th class="num">Ingresos</th>
                <th class="num">Comisión</th>
                <th class="num">Neto</th>
                <th class="num" title="Lo que cuesta cada estadía que trae ese canal">Costo / estadía</th>
            </tr>
        </thead>
        <tbody>
            @forelse($porCanal as $c)
            <tr>
                <td style="font-weight:600;color:#1E1407">{{ $c['label'] }}</td>
                <td class="num">{{ $c['estancias'] }}</td>
                <td class="num">{{ $money2($c['ingresos']) }}</td>
                <td class="num" style="color:{{ $c['comision'] > 0 ? '#B5473C' : '#9B8C7A' }}">{{ $c['comision'] > 0 ? '−' . $money2($c['comision']) : '—' }}</td>
                <td class="num" style="font-weight:700;color:#3E7155">{{ $money2($c['neto']) }}</td>
                <td class="num" style="color:#9B8C7A">{{ $c['comision'] > 0 ? $money2($c['comision_por_estancia']) : '—' }}</td>
            </tr>
            @empty
            <tr><td colspan="6"><div class="empty-mini">Sin movimientos en el rango</div></td></tr>
            @endforelse
        </tbody>
    </table>
    <p style="font-size:0.72rem;color:#9B8C7A;margin-top:0.75rem;line-height:1.5">
        El canal sale del origen de la reserva si la estadía vino de una, y si no, de cómo llegó el huésped.
        Los adelantos de reserva se cuentan en el canal de su reserva. La comisión es la pactada con el taxista en cada estadía.
    </p>
</div>

{{-- ═══ Reservas: de solicitud a llegada ═══ --}}
@php $kt = $kpisReservas['totales']; @endphp
<div class="card">
    <h3>Reservas del rango <span class="tot">{{ $kt['creadas'] }} creadas</span></h3>

    <div class="mini-strip" style="margin-bottom:1rem">
        <div class="mini">
            <div class="lbl">Con adelanto</div>
            <div class="val">{{ number_format($kt['pct_adelanto'], 0) }}%</div>
            <div class="sub">{{ $kt['con_adelanto'] }} de {{ $kt['creadas'] }} · {{ $money0($kt['ingreso_abonado']) }} cobrados</div>
        </div>
        <div class="mini">
            <div class="lbl">Llegaron</div>
            <div class="val">{{ number_format($kt['pct_conversion'], 0) }}%</div>
            <div class="sub">{{ $kt['llegaron'] }} con check-in</div>
        </div>
        <div class="mini">
            <div class="lbl">No-show</div>
            <div class="val" style="color:{{ $kt['pct_no_show'] > 20 ? '#B5473C' : '#1E1407' }}">{{ number_format($kt['pct_no_show'], 0) }}%</div>
            <div class="sub">{{ $kt['no_show'] }} no llegaron</div>
        </div>
        <div class="mini">
            <div class="lbl">Canceladas</div>
            <div class="val">{{ number_format($kt['pct_canceladas'], 0) }}%</div>
            <div class="sub">{{ $kt['canceladas'] }} canceladas</div>
        </div>
        <div class="mini">
            <div class="lbl">Anticipación</div>
            <div class="val">{{ number_format($kt['anticipacion'], 1) }}</div>
            <div class="sub">días antes de llegar</div>
        </div>
    </div>

    <div class="cols2">
        <div>
            <h3 style="font-size:0.78rem">Por origen</h3>
            <table class="pnl-tabla">
                <thead><tr><th>Origen</th><th class="num">Creadas</th><th class="num">Con adelanto</th><th class="num">Llegaron</th><th class="num">No-show</th></tr></thead>
                <tbody>
                    @forelse($kpisReservas['por_origen'] as $origen => $k)
                    <tr>
                        <td>{{ config('reservas.origenes')[$origen] ?? ($origen === 'sin_origen' ? 'Sin origen' : ($origen === 'admin' ? 'Sin origen (antiguo)' : ucfirst($origen))) }}</td>
                        <td class="num">{{ $k['creadas'] }}</td>
                        <td class="num">{{ number_format($k['pct_adelanto'], 0) }}%</td>
                        <td class="num" style="color:#3E7155">{{ number_format($k['pct_conversion'], 0) }}%</td>
                        <td class="num" style="color:{{ $k['pct_no_show'] > 20 ? '#B5473C' : '#9B8C7A' }}">{{ number_format($k['pct_no_show'], 0) }}%</td>
                    </tr>
                    @empty
                    <tr><td colspan="5"><div class="empty-mini">Sin reservas en el rango</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>
            <h3 style="font-size:0.78rem">Por recepcionista</h3>
            <table class="pnl-tabla">
                <thead><tr><th>Quien la tomó</th><th class="num">Creadas</th><th class="num">Con adelanto</th><th class="num">Llegaron</th><th class="num">No-show</th></tr></thead>
                <tbody>
                    @forelse($kpisReservas['por_recepcionista'] as $nombre => $k)
                    <tr>
                        <td>{{ $nombre }}</td>
                        <td class="num">{{ $k['creadas'] }}</td>
                        <td class="num">{{ number_format($k['pct_adelanto'], 0) }}%</td>
                        <td class="num" style="color:#3E7155">{{ number_format($k['pct_conversion'], 0) }}%</td>
                        <td class="num" style="color:{{ $k['pct_no_show'] > 20 ? '#B5473C' : '#9B8C7A' }}">{{ number_format($k['pct_no_show'], 0) }}%</td>
                    </tr>
                    @empty
                    <tr><td colspan="5"><div class="empty-mini">Sin reservas con responsable</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ═════════ Reservas mes a mes ═════════ --}}
@if(count($tendencias['meses']) >= 2)
<div class="card">
    <h3>Reservas mes a mes <span class="tot">cómo terminaron las que se hicieron cada mes</span></h3>
    <div class="cmp-wrap">
    <table class="cmp">
        <thead><tr><th>Mes</th><th>Hechas</th><th>Con adelanto</th><th>Llegaron</th><th>No llegaron</th><th>Canceladas</th><th>Anticipación</th><th>Abonado</th></tr></thead>
        <tbody>
        @foreach(array_reverse($tendencias['meses']) as $t)
        @php $k = $t['reservas']; @endphp
        <tr class="{{ $t['mes'] === $mesActual ? 'sel' : '' }}">
            <td style="font-weight:700">{{ $t['label'] }}</td>
            <td class="now">{{ $k['creadas'] }}</td>
            <td>{{ $k['pct_adelanto'] }}%</td>
            <td style="color:#2F7D52;font-weight:700">{{ $k['pct_conversion'] }}%</td>
            <td style="color:{{ $k['pct_no_show'] > 15 ? '#B5473C' : '#7A7060' }}">{{ $k['pct_no_show'] }}%</td>
            <td style="color:{{ $k['pct_canceladas'] > 20 ? '#B5473C' : '#7A7060' }}">{{ $k['pct_canceladas'] }}%</td>
            <td>{{ $k['anticipacion'] }} días</td>
            <td>{{ $money0($k['ingreso_abonado']) }}</td>
        </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    <p style="font-size:0.72rem;color:#9B8C7A;margin:10px 0 0;line-height:1.5">Las reservas recientes todavía pueden estar por llegar, así que el «llegaron» del mes en curso sube con los días.</p>
</div>
@endif

<div class="cols2">
    {{-- Huéspedes --}}
    @php
        $hu = $huespedes['actual']; $huP = $huespedes['anterior'];
        $dRep = $delta($hu['pct_repiten'], $huP['pct_repiten'], true);
        $maxNac = $hu['nacionalidades'] ? max($hu['nacionalidades']) : 1;
        $circ = 2 * M_PI * 38; $arc = $hu['personas'] ? $hu['repiten'] / $hu['personas'] * $circ : 0;
    @endphp
    <div class="card">
        <h3>Huéspedes <span class="tot">{{ $hu['personas'] }} personas con documento</span></h3>
        @if($hu['personas'] === 0)
            <div class="empty-mini">Sin huéspedes en el rango.</div>
        @else
        <div class="donut">
            <svg viewBox="0 0 100 100" width="104" height="104" role="img" aria-label="Huéspedes que repiten">
                <circle cx="50" cy="50" r="38" fill="none" stroke="#F1EADF" stroke-width="13"/>
                <circle cx="50" cy="50" r="38" fill="none" stroke="#D4AA6E" stroke-width="13" stroke-dasharray="{{ round($arc, 1) }} {{ round($circ, 1) }}" transform="rotate(-90 50 50)"/>
                <text x="50" y="48" text-anchor="middle" font-size="17" font-weight="700" fill="#1E1407">{{ round($hu['pct_repiten']) }}%</text>
                <text x="50" y="61" text-anchor="middle" font-size="7.5" fill="#9B8C7A">repiten</text>
            </svg>
            <div style="font-size:0.84rem;color:#4A3728;line-height:1.7">
                <div><strong style="color:#D4AA6E">{{ $hu['repiten'] }}</strong> ya habían venido <span style="color:{{ $dRep['color'] }};font-size:0.74rem;font-weight:700">{{ $dRep['arrow'] }} {{ $dRep['pct'] }}</span></div>
                <div><strong>{{ $hu['nuevos'] }}</strong> vinieron por primera vez</div>
                @if($hu['sin_documento'])<div style="font-size:0.74rem;color:#9B8C7A">{{ $hu['sin_documento'] }} estadías sin documento no se pueden contar</div>@endif
            </div>
        </div>
        <div style="margin-top:14px">
            @foreach($hu['nacionalidades'] as $n => $c)
            <div class="hbar">
                <div class="top"><span class="n">{{ $n }}</span><span class="m">{{ $c }} <span style="font-weight:500;color:#9B8C7A">· {{ round($c / $hu['personas'] * 100) }}%</span></span></div>
                <div class="track"><div class="fill" style="width:{{ round($c / $maxNac * 100) }}%;background:#59694A"></div></div>
            </div>
            @endforeach
        </div>
        @endif
    </div>

    {{-- Cuadre de caja --}}
    <div class="card">
        <h3>Cuadre de caja por recepcionista <span class="tot">cierres con conteo</span></h3>
        @if(empty($cuadres))
            <div class="empty-mini">Todavía no hay cierres de turno con conteo en este rango (existen desde noviembre de 2026).</div>
        @else
        <div class="cmp-wrap">
        <table class="cmp">
            <thead><tr><th>Recepcionista</th><th>Cierres</th><th>Cuadraron</th><th>Sobró</th><th>Faltó</th><th>Neto</th></tr></thead>
            <tbody>
            @foreach($cuadres as $c)
            <tr>
                <td style="font-weight:700">{{ $c['nombre'] }}@if($c['sin_conteo'])<div style="font-size:0.66rem;font-weight:400;color:#B5473C">{{ $c['sin_conteo'] }} sin contar la caja</div>@endif</td>
                <td class="now">{{ $c['turnos'] }}</td>
                <td>{{ $c['cuadraron'] }}</td>
                <td style="color:#8A6D3B">{{ $c['sobrante'] > 0 ? $money2($c['sobrante']) : '—' }}</td>
                <td style="color:#B5473C">{{ $c['faltante'] > 0 ? $money2($c['faltante']) : '—' }}</td>
                <td style="font-weight:700;color:{{ abs($c['neto']) < 0.01 ? '#2F7D52' : ($c['neto'] < 0 ? '#B5473C' : '#8A6D3B') }}">{{ abs($c['neto']) < 0.01 ? '✓' : $money2($c['neto']) }}</td>
            </tr>
            @endforeach
            </tbody>
        </table>
        </div>
        <p style="font-size:0.72rem;color:#9B8C7A;margin:10px 0 0;line-height:1.5">Diferencia entre lo que contó al cerrar y lo que el sistema esperaba. «Sin contar» son turnos que cerró el sistema porque nadie hizo el cierre.</p>
        @endif
    </div>
</div>

{{-- ═══ Calidad de datos ═══ --}}
<div class="card" style="border-color:{{ $incompletos['total'] > 0 ? '#E8D5A0' : '#DDD0C0' }}">
    <h3>
        Registros incompletos
        <span class="tot" style="color:{{ $incompletos['total'] > 0 ? '#B5473C' : '#3E7155' }}">
            {{ $incompletos['total'] > 0 ? $incompletos['total'] . ' de ' . $actual['checkins_noches'] . ' check-ins por noche' : 'todo completo ✓' }}
        </span>
    </h3>

    @if($incompletos['total'] === 0)
        <div class="empty-mini">Todos los check-ins por noche del rango tienen documento, nombre y nacionalidad.</div>
    @else
        <p style="font-size:0.75rem;color:#9B8C7A;margin-bottom:0.75rem;line-height:1.5">
            Sin documento ni nombre completo no se puede armar el registro de huéspedes para Migraciones.
            Lo que falta se completa entrando al check-in.
        </p>

        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;margin-bottom:0.875rem">
            @foreach($incompletos['por_recepcionista'] as $nombre => $n)
                <span class="pnl-chip">{{ $nombre }}: {{ $n }}</span>
            @endforeach
        </div>

        <table class="pnl-tabla">
            <thead><tr><th>Fecha</th><th>Hab.</th><th>Huésped</th><th>Falta</th><th>Quien lo registró</th></tr></thead>
            <tbody>
                @foreach($incompletos['casos']->take(20) as $c)
                <tr>
                    <td style="white-space:nowrap">{{ $c['fecha']?->format('d/m') }}</td>
                    <td>{{ $c['habitacion'] ?? '—' }}</td>
                    <td>
                        <a href="{{ route('estancias.edit', $c['estancia_id']) }}" style="color:#2D5F8A;text-decoration:none;font-weight:600">{{ $c['huesped'] ?: '—' }}</a>
                    </td>
                    <td style="color:#B5473C">{{ implode(' · ', $c['faltas']) }}</td>
                    <td style="color:#9B8C7A">{{ $c['recepcionista'] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @if($incompletos['total'] > 20)
            <p style="font-size:0.72rem;color:#9B8C7A;margin-top:0.625rem">… y {{ $incompletos['total'] - 20 }} más.</p>
        @endif
    @endif
</div>

</x-app-layout>

<x-app-layout>

    {{-- En el celular la tabla de 11 columnas no cabe: cada día pasa a ser
         una tarjeta y los totales se acomodan en una cuadrícula más angosta. --}}
    <style>
        .rc-lista { display:none }
        @media (max-width: 760px) {
            .rc-titulo { font-size:1.5rem !important }
            .rc-filtro { width:100% }
            .rc-filtro > div { flex:1; min-width:0 }
            .rc-filtro input[type=date] { width:100%; box-sizing:border-box }
            .rc-meses { flex-wrap:nowrap !important; overflow-x:auto; margin-left:-1rem; margin-right:-1rem; padding:0 1rem 4px; scrollbar-width:none }
            .rc-meses::-webkit-scrollbar { display:none }
            .rc-kpis1 { grid-template-columns:repeat(3, minmax(0,1fr)) !important; gap:0.5rem !important }
            .rc-kpis1 > div { padding:0.6rem 0.7rem !important; min-width:0 }
            .rc-kpis1 > div > div:first-of-type { font-size:1.5rem !important }
            .rc-kpis1 > div:first-child { grid-column:1 / -1; display:flex; align-items:baseline; justify-content:space-between }
            .rc-kpis2 { gap:0.5rem !important }
            .rc-kpis2 > div { padding:0.6rem 0.7rem !important; min-width:0 }
            .rc-kpis2 > div > div:first-of-type { font-size:1.05rem !important; white-space:nowrap }
            .rc-kpis2 > div > div:last-child { display:none }
            .rc-kpis2 > div > span { letter-spacing:0.02em !important; white-space:nowrap; font-size:0.56rem !important }
            .rc-nota { font-size:0.66rem !important }
            .rc-tabla { display:none }
            .rc-lista { display:flex; flex-direction:column; gap:0.6rem }
        }
    </style>

    {{-- Header --}}
    <div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:0.75rem">
        <div>
            <h1 class="rc-titulo" style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Check-ins por día</h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">
                Del {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }} · {{ $porDia->count() }} {{ $porDia->count() === 1 ? 'día' : 'días' }}
            </p>
        </div>

        <form method="GET" action="{{ route('estancias.reporteCheckins') }}" class="rc-filtro"
              style="display:flex;align-items:flex-end;gap:0.5rem;flex-wrap:wrap">
            <div>
                <label style="display:block;font-size:0.62rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.07em;margin-bottom:3px">Desde</label>
                <input type="date" name="desde" value="{{ $desde->format('Y-m-d') }}"
                       style="padding:7px 9px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none"
                       onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
            </div>
            <div>
                <label style="display:block;font-size:0.62rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.07em;margin-bottom:3px">Hasta</label>
                <input type="date" name="hasta" value="{{ $hasta->format('Y-m-d') }}"
                       style="padding:7px 9px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none"
                       onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
            </div>
            <button type="submit"
                    style="padding:8px 16px;font-size:0.78rem;font-weight:700;background:#6F7D5C;color:#fff;border:none;border-radius:7px;cursor:pointer;font-family:'DM Sans',sans-serif"
                    onmouseover="this.style.background='#5a6649'" onmouseout="this.style.background='#6F7D5C'">
                Filtrar
            </button>
        </form>
    </div>

    {{-- Filtro rápido por mes --}}
    @php
        $mesesBtn = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
        $anioActual = now('America/Lima')->year;
        $mesActualNum = now('America/Lima')->month;
        // Detectar si el filtro activo es exactamente un mes completo
        $mesFiltrado = null;
        if ($desde->day === 1 && $hasta->copy()->addDay()->day === 1 && $desde->month === $hasta->month && $desde->year === $hasta->year) {
            $mesFiltrado = $desde->month;
        }
    @endphp
    <div class="rc-meses" style="display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;margin-bottom:1.25rem">
        <span style="font-size:0.62rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.07em;margin-right:4px">{{ $anioActual }}</span>
        @foreach($mesesBtn as $i => $label)
        @php
            $numMes   = $i + 1;
            $inicio   = \Carbon\Carbon::create($anioActual, $numMes, 1)->format('Y-m-d');
            $fin      = \Carbon\Carbon::create($anioActual, $numMes, 1)->endOfMonth()->format('Y-m-d');
            $activo   = $mesFiltrado === $numMes && $desde->year === $anioActual;
            $esFuturo = $numMes > $mesActualNum;
        @endphp
        @if(!$esFuturo)
        <a href="{{ route('estancias.reporteCheckins', ['desde' => $inicio, 'hasta' => $fin]) }}"
           style="padding:5px 11px;font-size:0.75rem;font-weight:{{ $activo ? '700' : '600' }};border-radius:999px;border:1.5px solid {{ $activo ? '#B8935A' : '#DDD0C0' }};background:{{ $activo ? '#FEF4CC' : '#FDFAF5' }};color:{{ $activo ? '#7a5800' : '#9B8C7A' }};text-decoration:none;transition:all 0.15s;white-space:nowrap"
           onmouseover="this.style.borderColor='#B8935A';this.style.color='#7a5800'"
           onmouseout="this.style.borderColor='{{ $activo ? '#B8935A' : '#DDD0C0' }}';this.style.color='{{ $activo ? '#7a5800' : '#9B8C7A' }}'">
            {{ $label }}
        </a>
        @endif
        @endforeach
    </div>

    {{-- KPIs fila 1: conteos --}}
    <div class="rc-kpis1" style="display:grid;grid-template-columns:repeat(7,1fr);gap:0.625rem;margin-bottom:0.625rem">
        <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.75rem;padding:0.875rem 1rem">
            <span style="font-size:0.6rem;font-weight:700;letter-spacing:0.07em;text-transform:uppercase;color:#9B8C7A">Total check-ins</span>
            <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.9rem;font-weight:700;color:#1E1407;line-height:1.1;margin-top:2px">{{ $totales['total'] }}</div>
        </div>
        @foreach([
            ['walkin',       '#1e5c38', 'Walkin',       'walkin_bruto'],
            ['booking',      '#1a3d6e', 'Booking',      'booking_bruto'],
            ['taxi',         '#8c2240', 'Taxi',         'taxi_bruto'],
            ['horas',        '#7a5800', 'Horas',        'horas_bruto'],
            ['renovaciones', '#6F4E10', 'Renovaciones', 'renov_bruto'],
            ['reservas',     '#6B4FA0', 'Reservas',     'reservas_bruto'],
        ] as [$tipo, $color, $label, $brutoKey])
        <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.75rem;padding:0.875rem 1rem">
            <span style="font-size:0.6rem;font-weight:700;letter-spacing:0.07em;text-transform:uppercase;color:#9B8C7A">{{ $label }}</span>
            <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.9rem;font-weight:700;color:{{ $color }};line-height:1.1;margin-top:2px">{{ $totales[$tipo] }}</div>
            @if($totales[$brutoKey] > 0)
            <div style="font-size:0.68rem;font-weight:700;color:{{ $color }};margin-top:2px">S/. {{ number_format($totales[$brutoKey], 2) }}</div>
            @endif
            @if(($totales[$tipo . '_previo'] ?? 0) > 0)
            <div style="font-size:0.62rem;color:#9B8C7A;margin-top:1px" title="Adelantos de reserva o noches guardadas que el huésped ya había pagado antes">+ {{ number_format($totales[$tipo . '_previo'], 0) }} pagado antes</div>
            @endif
        </div>
        @endforeach
    </div>

    <p class="rc-nota" style="font-size:0.68rem;color:#9B8C7A;margin:-0.25rem 0 0.75rem;line-height:1.5">
        El monto bajo cada tipo es <strong>lo que entró en caja</strong> con esos check-ins, así que los
        tipos suman el <strong>ingreso bruto</strong>. Lo que el huésped ya había pagado antes (adelanto de
        reserva, noche guardada) aparece como «pagado antes»: cuenta en el día en que se cobró, no dos veces.
    </p>

    @if($totales['reservas_nuevas'] > 0)
    <div style="background:#EEE8F7;border:1.5px solid #d9cdee;border-radius:0.75rem;padding:0.7rem 1rem;margin-bottom:0.75rem;font-size:0.8rem;color:#4A3728;display:flex;flex-wrap:wrap;gap:4px 18px">
        <span><strong style="color:#6B4FA0">{{ $totales['reservas_nuevas'] }} {{ $totales['reservas_nuevas'] === 1 ? 'reserva hecha' : 'reservas hechas' }}</strong> en el período</span>
        <span>Valen <strong>S/. {{ number_format($totales['reservas_valor'], 2) }}</strong></span>
        <span>Abonado <strong style="color:#3E7155">S/. {{ number_format($totales['reservas_abonado'], 2) }}</strong></span>
        <span>Por cobrar <strong style="color:#8c2240">S/. {{ number_format($totales['reservas_por_cobrar'], 2) }}</strong></span>
    </div>
    @endif

    {{-- KPIs fila 2: financiero --}}
    <div class="rc-kpis2" style="display:grid;grid-template-columns:repeat(3,1fr);gap:0.625rem;margin-bottom:1.5rem">
        <div style="background:#FDFAF5;border:1.5px solid #3E7155;border-radius:0.75rem;padding:0.875rem 1rem">
            <span style="font-size:0.6rem;font-weight:700;letter-spacing:0.07em;text-transform:uppercase;color:#3E7155">Ingreso bruto</span>
            <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.55rem;font-weight:700;color:#3E7155;line-height:1.1;margin-top:4px">
                <span style="font-size:0.85rem">S/.</span> {{ number_format($totales['bruto'], 2) }}
            </div>
            <div style="font-size:0.65rem;color:#9B8C7A;margin-top:3px">Dinero que entró en el período</div>
        </div>
        <div style="background:#FDFAF5;border:1.5px solid #8c2240;border-radius:0.75rem;padding:0.875rem 1rem">
            <span style="font-size:0.6rem;font-weight:700;letter-spacing:0.07em;text-transform:uppercase;color:#8c2240">Gastos</span>
            <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.55rem;font-weight:700;color:#8c2240;line-height:1.1;margin-top:4px">
                <span style="font-size:0.85rem">S/.</span> {{ number_format($totales['gastos'], 2) }}
            </div>
            <div style="font-size:0.65rem;color:#9B8C7A;margin-top:3px">Gastos registrados en el período</div>
        </div>
        <div style="background:#FDFAF5;border:1.5px solid #1a3d6e;border-radius:0.75rem;padding:0.875rem 1rem">
            <span style="font-size:0.6rem;font-weight:700;letter-spacing:0.07em;text-transform:uppercase;color:#1a3d6e">Ingreso neto</span>
            <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.55rem;font-weight:700;color:{{ $totales['neto'] >= 0 ? '#1a3d6e' : '#8c2240' }};line-height:1.1;margin-top:4px">
                <span style="font-size:0.85rem">S/.</span> {{ number_format($totales['neto'], 2) }}
            </div>
            <div style="font-size:0.65rem;color:#9B8C7A;margin-top:3px">Bruto − gastos</div>
        </div>
    </div>

    {{-- Tabla por día --}}
    @if($porDia->isEmpty())
        <div class="g-card" style="padding:2rem;text-align:center">
            <p style="font-size:0.82rem;color:#9B8C7A;font-style:italic">Sin check-ins en este rango de fechas.</p>
        </div>
    @else
        <div class="g-card rc-tabla" style="overflow:hidden">
            <table class="g-table">
                <thead><tr>
                    <th>Fecha</th>
                    <th style="text-align:center">Total</th>
                    <th style="text-align:center;color:#1e5c38">Walkin</th>
                    <th style="text-align:center;color:#1a3d6e">Booking</th>
                    <th style="text-align:center;color:#8c2240">Taxi</th>
                    <th style="text-align:center;color:#7a5800">Horas</th>
                    <th style="text-align:center;color:#6F4E10">Renov.</th>
                    <th style="text-align:center;color:#6B4FA0">Reservas</th>
                    <th style="text-align:right;color:#3E7155">Bruto</th>
                    <th style="text-align:right;color:#8c2240">Gastos</th>
                    <th style="text-align:right;color:#1a3d6e">Neto</th>
                </tr></thead>
                <tbody>
                    @foreach($porDia as $dia)
                    @php
                        $esActivo   = $dia['fecha'] === $diaHoteleroActivo;
                        $tieneResumen = !$esActivo && in_array($dia['fecha'], $diasConResumen);
                        $urlDia     = $tieneResumen
                            ? route('turno.resumenDia', $dia['fecha'])
                            : route('estancias.detalleCheckinsDia', $dia['fecha']);
                    @endphp
                    <tr style="cursor:pointer;transition:background 0.12s"
                        onclick="window.location='{{ $urlDia }}'"
                        onmouseover="this.style.background='#F5EFE6'"
                        onmouseout="this.style.background=''">
                        <td style="font-weight:600;color:#1E1407">
                            {{ \Carbon\Carbon::parse($dia['fecha'])->locale('es')->isoFormat('ddd D MMM YYYY') }}
                            @if($esActivo)
                                <span style="font-size:0.62rem;color:#B8935A;font-weight:700;margin-left:4px">● en curso</span>
                            @elseif($tieneResumen)
                                <span style="font-size:0.62rem;color:#6F7D5C;font-weight:700;margin-left:4px">↗ resumen</span>
                            @endif
                        </td>
                        <td style="text-align:center">
                            <span style="font-family:'Cormorant Garamond',serif;font-size:1.15rem;font-weight:700;color:#1E1407">{{ $dia['total'] }}</span>
                        </td>

                        @foreach([
                            ['walkin',  '#1e5c38', $dia['walkin'],  $dia['walkin_bruto'],  $dia['walkin_previo']],
                            ['booking', '#1a3d6e', $dia['booking'], $dia['booking_bruto'], $dia['booking_previo']],
                            ['taxi',    '#8c2240', $dia['taxi'],    $dia['taxi_bruto'],    $dia['taxi_previo']],
                            ['horas',   '#7a5800', $dia['horas'],   $dia['horas_bruto'],   $dia['horas_previo']],
                        ] as [$tipo, $color, $cnt, $amt, $previo])
                        <td style="text-align:center">
                            @if($cnt)
                                <div style="font-weight:700;color:{{ $color }}">{{ $cnt }}</div>
                                @if($amt > 0)
                                <div style="font-size:0.65rem;color:{{ $color }};white-space:nowrap">{{ number_format($amt, 0) }}</div>
                                @endif
                                @if($previo > 0)
                                <div style="font-size:0.6rem;color:#9B8C7A;white-space:nowrap" title="Pagado antes (adelanto o noche guardada)">+{{ number_format($previo, 0) }} antes</div>
                                @endif
                            @else
                                <span style="color:#C5B8A4">—</span>
                            @endif
                        </td>
                        @endforeach

                        <td style="text-align:center">
                            @if($dia['renovaciones'])
                                <div style="font-weight:700;color:#6F4E10">{{ $dia['renovaciones'] }}</div>
                                @if($dia['renov_bruto'] > 0)
                                <div style="font-size:0.65rem;color:#6F4E10;white-space:nowrap">{{ number_format($dia['renov_bruto'], 0) }}</div>
                                @endif
                            @else
                                <span style="color:#C5B8A4">—</span>
                            @endif
                        </td>

                        <td style="text-align:center">
                            @if($dia['reservas'])
                                <div style="font-weight:700;color:#6B4FA0">{{ $dia['reservas'] }}</div>
                                @if($dia['reservas_bruto'] > 0)
                                <div style="font-size:0.65rem;color:#6B4FA0;white-space:nowrap">{{ number_format($dia['reservas_bruto'], 0) }}</div>
                                @endif
                            @elseif(!$dia['reservas_nuevas'])
                                <span style="color:#C5B8A4">—</span>
                            @endif
                            @if($dia['reservas_nuevas'])
                                <div style="font-size:0.6rem;color:#9B8C7A;white-space:nowrap;margin-top:2px" title="Reservas hechas este día: valen S/ {{ number_format($dia['reservas_valor'], 2) }}, abonado S/ {{ number_format($dia['reservas_abonado'], 2) }}, por cobrar S/ {{ number_format($dia['reservas_por_cobrar'], 2) }}">
                                    {{ $dia['reservas_nuevas'] }} {{ $dia['reservas_nuevas'] === 1 ? 'nueva' : 'nuevas' }} · valen {{ number_format($dia['reservas_valor'], 0) }}
                                </div>
                            @endif
                        </td>

                        <td style="text-align:right;font-weight:700;color:#3E7155">S/. {{ number_format($dia['bruto'], 2) }}</td>
                        <td style="text-align:right;font-weight:{{ $dia['gastos'] ? '700' : '400' }};color:{{ $dia['gastos'] ? '#8c2240' : '#9B8C7A' }}">
                            {{ $dia['gastos'] ? 'S/. '.number_format($dia['gastos'], 2) : '—' }}
                        </td>
                        <td style="text-align:right;font-weight:700;color:{{ $dia['neto'] >= 0 ? '#1a3d6e' : '#8c2240' }}">
                            S/. {{ number_format($dia['neto'], 2) }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Celular: una tarjeta por día --}}
        <div class="rc-lista">
            @foreach($porDia as $dia)
            @php
                $esActivo     = $dia['fecha'] === $diaHoteleroActivo;
                $tieneResumen = !$esActivo && in_array($dia['fecha'], $diasConResumen);
                $urlDia       = $tieneResumen
                    ? route('turno.resumenDia', $dia['fecha'])
                    : route('estancias.detalleCheckinsDia', $dia['fecha']);
                $chips = collect([
                    ['Walk-in',  '#1e5c38', '#d6f0e2', $dia['walkin'],       $dia['walkin_bruto'],   $dia['walkin_previo']],
                    ['Booking',  '#1a3d6e', '#d4e6f7', $dia['booking'],      $dia['booking_bruto'],  $dia['booking_previo']],
                    ['Taxi',     '#8c2240', '#fce4ec', $dia['taxi'],         $dia['taxi_bruto'],     $dia['taxi_previo']],
                    ['Horas',    '#7a5800', '#fef4cc', $dia['horas'],        $dia['horas_bruto'],    $dia['horas_previo']],
                    ['Renov.',   '#6F4E10', '#EDE3D4', $dia['renovaciones'], $dia['renov_bruto'],    0],
                    ['Reservas', '#6B4FA0', '#EEE8F7', $dia['reservas'],     $dia['reservas_bruto'], 0],
                ])->filter(fn ($c) => $c[3] > 0);
            @endphp
            <a href="{{ $urlDia }}" style="display:block;background:#FDFAF5;border:1.5px solid {{ $esActivo ? '#D4AA6E' : '#DDD0C0' }};border-radius:0.75rem;padding:0.75rem 0.875rem;text-decoration:none;color:inherit">
                <div style="display:flex;align-items:baseline;justify-content:space-between;gap:0.5rem">
                    <div style="font-weight:700;color:#1E1407;font-size:0.9rem">
                        {{ \Illuminate\Support\Str::ucfirst(\Carbon\Carbon::parse($dia['fecha'])->locale('es')->isoFormat('ddd D MMM')) }}
                        @if($esActivo)
                            <span style="font-size:0.62rem;color:#B8935A;font-weight:700;margin-left:4px">● en curso</span>
                        @elseif($tieneResumen)
                            <span style="font-size:0.62rem;color:#6F7D5C;font-weight:700;margin-left:4px">resumen ›</span>
                        @else
                            <span style="font-size:0.62rem;color:#9B8C7A;font-weight:700;margin-left:4px">detalle ›</span>
                        @endif
                    </div>
                    <div style="font-size:0.72rem;color:#9B8C7A;white-space:nowrap">
                        <span style="font-family:'Cormorant Garamond',serif;font-size:1.15rem;font-weight:700;color:#1E1407">{{ $dia['total'] }}</span>
                        {{ $dia['total'] === 1 ? 'check-in' : 'check-ins' }}
                    </div>
                </div>
                @if($chips->isNotEmpty())
                <div style="display:flex;flex-wrap:wrap;gap:4px;margin-top:0.5rem">
                    @foreach($chips as [$lbl, $color, $bg, $cnt, $amt, $previo])
                        <span style="font-size:0.68rem;font-weight:700;color:{{ $color }};background:{{ $bg }};padding:2px 8px;border-radius:999px;white-space:nowrap">
                            {{ $cnt }} {{ $lbl }}@if($amt > 0) · {{ number_format($amt, 0) }}@endif
                            @if($previo > 0)<span style="font-weight:400;opacity:.75" title="Pagado antes (adelanto o noche guardada)">+{{ number_format($previo, 0) }} antes</span>@endif
                        </span>
                    @endforeach
                </div>
                @endif
                @if($dia['reservas_nuevas'])
                <div style="font-size:0.7rem;color:#4A3728;margin-top:0.5rem;line-height:1.5">
                    <strong style="color:#6B4FA0">{{ $dia['reservas_nuevas'] }} {{ $dia['reservas_nuevas'] === 1 ? 'reserva hecha' : 'reservas hechas' }} hoy</strong>
                    · valen S/. {{ number_format($dia['reservas_valor'], 0) }}
                    · abonado <span style="color:#3E7155;font-weight:700">{{ number_format($dia['reservas_abonado'], 0) }}</span>
                    · por cobrar <span style="color:#8c2240;font-weight:700">{{ number_format($dia['reservas_por_cobrar'], 0) }}</span>
                </div>
                @endif
                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:0.5rem;margin-top:0.6rem;padding-top:0.55rem;border-top:1px solid #EDE3D4">
                    <div>
                        <div style="font-size:0.58rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#3E7155">Bruto</div>
                        <div style="font-size:0.85rem;font-weight:700;color:#3E7155;white-space:nowrap">S/. {{ number_format($dia['bruto'], 2) }}</div>
                    </div>
                    <div>
                        <div style="font-size:0.58rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#8c2240">Gastos</div>
                        <div style="font-size:0.85rem;font-weight:700;color:{{ $dia['gastos'] ? '#8c2240' : '#C5B8A4' }};white-space:nowrap">{{ $dia['gastos'] ? 'S/. '.number_format($dia['gastos'], 2) : '—' }}</div>
                    </div>
                    <div style="text-align:right">
                        <div style="font-size:0.58rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#1a3d6e">Neto</div>
                        <div style="font-size:0.85rem;font-weight:700;color:{{ $dia['neto'] >= 0 ? '#1a3d6e' : '#8c2240' }};white-space:nowrap">S/. {{ number_format($dia['neto'], 2) }}</div>
                    </div>
                </div>
            </a>
            @endforeach
        </div>
    @endif

</x-app-layout>

<x-app-layout>

    {{-- En el celular la tabla de 10 columnas no cabe: cada movimiento pasa a ser una tarjeta. --}}
    <style>
        .dc-lista { display:none }
        @media (max-width: 760px) {
            .dc-titulo { font-size:1.45rem !important }
            .dc-tabla { display:none }
            .dc-lista { display:flex; flex-direction:column; gap:0.6rem }
        }
    </style>

    {{-- Header --}}
    <div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:0.75rem">
        <div>
            <a href="{{ route('estancias.reporteCheckins') }}"
               style="display:inline-flex;align-items:center;gap:5px;font-size:0.72rem;color:#9B8C7A;text-decoration:none;margin-bottom:6px"
               onmouseover="this.style.color='#1E1407'" onmouseout="this.style.color='#9B8C7A'">
                <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
                Volver a check-ins por día
            </a>
            <h1 class="dc-titulo" style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">
                Check-ins del {{ $dia->locale('es')->isoFormat('dddd D [de] MMMM YYYY') }}
            </h1>
            @php
                $totalRenovaciones = $renovaciones->sum(fn($r) => $r['pago']?->monto ?? 0);
                $totalGeneral = $checkins->sum('monto_cancelado') + $totalRenovaciones;
            @endphp
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">
                {{ $checkins->count() }} {{ $checkins->count() === 1 ? 'check-in' : 'check-ins' }}
                @if($renovaciones->count() > 0)
                    · {{ $renovaciones->count() }} {{ $renovaciones->count() === 1 ? 'renovación' : 'renovaciones' }}
                @endif
                · <span style="white-space:nowrap">Total cobrado: <span style="font-weight:700;color:#3E7155">S/. {{ number_format($totalGeneral, 2) }}</span></span>
            </p>
        </div>
        <a href="{{ route('turno.resumenDia', $dia->format('Y-m-d')) }}"
           style="display:inline-flex;align-items:center;gap:6px;font-size:0.78rem;font-weight:700;color:#fff;background:#6F7D5C;padding:8px 16px;border-radius:8px;text-decoration:none"
           onmouseover="this.style.background='#5a6649'" onmouseout="this.style.background='#6F7D5C'">
            Resumen financiero del día
        </a>
    </div>

    @if($checkins->isEmpty() && $renovaciones->isEmpty())
        <div class="g-card" style="padding:2rem;text-align:center">
            <p style="font-size:0.82rem;color:#9B8C7A;font-style:italic">Sin actividad este día.</p>
        </div>
    @else
        <div class="g-card dc-tabla" style="overflow:hidden">
            <table class="g-table">
                <thead><tr>
                    <th>Tipo</th>
                    <th>Hora</th>
                    <th>Salida</th>
                    <th>Hab.</th>
                    <th>Huésped</th>
                    <th>Nacionalidad</th>
                    <th>Pago</th>
                    <th style="text-align:right">Monto</th>
                    <th>Recepcionó</th>
                    <th>Cerró</th>
                </tr></thead>
                <tbody>
                    {{-- Check-ins --}}
                    @foreach($checkins as $e)
                    @php
                        $tipoBg = ['walkin'=>'#d6f0e2','noche_completa'=>'#d6f0e2','booking'=>'#d4e6f7','taxi'=>'#fce4ec','horas'=>'#fef4cc'][$e->tipo_llegada] ?? '#EDE3D4';
                        $tipoColor = ['walkin'=>'#1e5c38','noche_completa'=>'#1e5c38','booking'=>'#1a3d6e','taxi'=>'#8c2240','horas'=>'#7a5800'][$e->tipo_llegada] ?? '#4A3728';
                        $tipoLblD2 = ['walkin'=>'Walk-in','booking'=>'Booking','taxi'=>'Taxi','horas'=>'Horas','noche_completa'=>'Noche completa'][$e->tipo_llegada] ?? ucfirst($e->tipo_llegada);
                        $finalizada = $e->estado === 'finalizada';
                    @endphp
                    <tr>
                        <td>
                            <span style="font-size:0.68rem;font-weight:700;padding:2px 8px;border-radius:999px;background:{{ $tipoBg }};color:{{ $tipoColor }}">
                                {{ $tipoLblD2 }}
                            </span>
                        </td>
                        <td style="color:#4A3728;font-size:0.78rem">
                            {{ $e->checkin_hora ? \Carbon\Carbon::parse($e->checkin_hora)->format('H:i') : '—' }}
                        </td>
                        <td style="color:{{ $finalizada ? '#4A3728' : '#C5B8A4' }};font-size:0.78rem">
                            @if($finalizada && $e->checkout_hora)
                                {{ \Carbon\Carbon::parse($e->checkout_hora)->format('H:i') }}
                                @if($e->checkout_fecha && \Carbon\Carbon::parse($e->checkout_fecha)->toDateString() !== $dia->toDateString())
                                    <span style="color:#9B8C7A;font-size:0.7rem">({{ \Carbon\Carbon::parse($e->checkout_fecha)->format('d/m') }})</span>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td><span style="font-family:'Cormorant Garamond',serif;font-size:1.05rem;font-weight:700;color:#1E1407">{{ $e->habitacion->numero ?? '—' }}</span></td>
                        <td style="font-weight:600;color:#1E1407">{{ $e->cliente->nombre ?? '—' }}</td>
                        <td style="color:#4A3728;font-size:0.78rem">{{ $e->cliente->nacionalidad ?? '—' }}</td>
                        <td style="font-size:0.75rem;color:#4A3728">
                            @if($e->pagos->isEmpty())
                                —
                            @else
                                <div style="display:flex;flex-direction:column;gap:2px">
                                    @foreach($e->pagos as $p)
                                        <span style="text-transform:capitalize">
                                            {{ str_replace('_',' ', $p->metodo_pago) }}
                                            @if($p->recepcionista_id !== $e->recepcionista_id)
                                                <span style="color:#9B8C7A;font-size:0.7rem">· {{ $p->recepcionista?->nombre ?? '—' }}</span>
                                            @endif
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td style="text-align:right;font-weight:700;color:#3E7155">
                            @if($e->pagos->count() > 1)
                                <div style="display:flex;flex-direction:column;gap:2px;align-items:flex-end">
                                    @foreach($e->pagos as $p)
                                        <span style="font-size:0.78rem">{{ number_format($p->monto, 2) }}</span>
                                    @endforeach
                                    <span style="font-size:0.7rem;color:#9B8C7A;border-top:1px solid #DDD0C0;padding-top:2px;margin-top:1px">S/. {{ number_format($e->monto_cancelado, 2) }}</span>
                                </div>
                            @else
                                S/. {{ number_format($e->monto_cancelado, 2) }}
                            @endif
                        </td>
                        <td style="color:#4A3728;font-size:0.78rem">{{ $e->recepcionista->nombre ?? '—' }}</td>
                        <td style="color:{{ $finalizada ? '#4A3728' : '#C5B8A4' }};font-size:0.78rem">
                            {{ $finalizada ? ($e->recepcionistaCheckout->nombre ?? '—') : '—' }}
                        </td>
                    </tr>
                    @endforeach

                    {{-- Renovaciones --}}
                    @foreach($renovaciones as $r)
                    @php $est = $r['estancia']; $pago = $r['pago']; $h = $r['h']; @endphp
                    <tr style="background:#FDFAF5">
                        <td>
                            <span style="font-size:0.68rem;font-weight:700;padding:2px 8px;border-radius:999px;background:#EDE3D4;color:#6F4E10">
                                Renovación
                            </span>
                        </td>
                        <td style="color:#4A3728;font-size:0.78rem">{{ $h->created_at->format('H:i') }}</td>
                        <td style="color:#4A3728;font-size:0.78rem">
                            @if($est?->checkout_fecha)
                                {{ \Carbon\Carbon::parse($est->checkout_hora)->format('H:i') }}
                                @if(\Carbon\Carbon::parse($est->checkout_fecha)->toDateString() !== $dia->toDateString())
                                    <span style="color:#9B8C7A;font-size:0.7rem">({{ \Carbon\Carbon::parse($est->checkout_fecha)->format('d/m') }})</span>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td><span style="font-family:'Cormorant Garamond',serif;font-size:1.05rem;font-weight:700;color:#1E1407">{{ $est?->habitacion?->numero ?? '—' }}</span></td>
                        <td style="font-weight:600;color:#1E1407">{{ $est?->cliente?->nombre ?? '—' }}</td>
                        <td style="color:#4A3728;font-size:0.78rem">{{ $est?->cliente?->nacionalidad ?? '—' }}</td>
                        <td style="font-size:0.75rem;color:#4A3728;text-transform:capitalize">
                            {{ $pago ? str_replace('_', ' ', $pago->metodo_pago) : '—' }}
                        </td>
                        <td style="text-align:right;font-weight:700;color:#3E7155">
                            {{ $pago ? 'S/. ' . number_format($pago->monto, 2) : '—' }}
                        </td>
                        <td style="color:#4A3728;font-size:0.78rem">{{ $h->usuario?->nombre ?? '—' }}</td>
                        <td style="color:#C5B8A4;font-size:0.78rem">—</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Celular: una tarjeta por check-in o renovación --}}
        @php
            $fueraDelDia = fn ($fecha) => $fecha && \Carbon\Carbon::parse($fecha)->toDateString() !== $dia->toDateString()
                ? ' (' . \Carbon\Carbon::parse($fecha)->format('d/m') . ')' : '';
            $movimientos = collect();
            foreach ($checkins as $e) {
                $finalizada = $e->estado === 'finalizada';
                $movimientos->push([
                    'tipo'   => ['walkin'=>'Walk-in','booking'=>'Booking','taxi'=>'Taxi','horas'=>'Horas','noche_completa'=>'Noche completa'][$e->tipo_llegada] ?? ucfirst($e->tipo_llegada),
                    'bg'     => ['walkin'=>'#d6f0e2','noche_completa'=>'#d6f0e2','booking'=>'#d4e6f7','taxi'=>'#fce4ec','horas'=>'#fef4cc'][$e->tipo_llegada] ?? '#EDE3D4',
                    'color'  => ['walkin'=>'#1e5c38','noche_completa'=>'#1e5c38','booking'=>'#1a3d6e','taxi'=>'#8c2240','horas'=>'#7a5800'][$e->tipo_llegada] ?? '#4A3728',
                    'hab'    => $e->habitacion->numero ?? '—',
                    'nombre' => $e->cliente->nombre ?? '—',
                    'nac'    => $e->cliente->nacionalidad ?? null,
                    'hora'   => $e->checkin_hora ? \Carbon\Carbon::parse($e->checkin_hora)->format('H:i') : '—',
                    'salida' => $finalizada && $e->checkout_hora
                        ? \Carbon\Carbon::parse($e->checkout_hora)->format('H:i') . $fueraDelDia($e->checkout_fecha) : null,
                    'pagos'  => $e->pagos->map(fn ($p) => [
                        'metodo' => str_replace('_', ' ', $p->metodo_pago),
                        'monto'  => (float) $p->monto,
                        'quien'  => $p->recepcionista_id !== $e->recepcionista_id ? ($p->recepcionista?->nombre ?? '—') : null,
                    ]),
                    'total'  => (float) $e->monto_cancelado,
                    'recibio'=> $e->recepcionista->nombre ?? '—',
                    'cerro'  => $finalizada ? ($e->recepcionistaCheckout->nombre ?? '—') : null,
                    'renov'  => false,
                ]);
            }
            foreach ($renovaciones as $r) {
                $est = $r['estancia']; $pago = $r['pago']; $h = $r['h'];
                $movimientos->push([
                    'tipo'   => 'Renovación', 'bg' => '#EDE3D4', 'color' => '#6F4E10',
                    'hab'    => $est?->habitacion?->numero ?? '—',
                    'nombre' => $est?->cliente?->nombre ?? '—',
                    'nac'    => $est?->cliente?->nacionalidad ?? null,
                    'hora'   => $h->created_at->format('H:i'),
                    'salida' => $est?->checkout_fecha
                        ? \Carbon\Carbon::parse($est->checkout_hora)->format('H:i') . $fueraDelDia($est->checkout_fecha) : null,
                    'pagos'  => collect($pago ? [['metodo' => str_replace('_', ' ', $pago->metodo_pago), 'monto' => (float) $pago->monto, 'quien' => null]] : []),
                    'total'  => (float) ($pago?->monto ?? 0),
                    'recibio'=> $h->usuario?->nombre ?? '—',
                    'cerro'  => null,
                    'renov'  => true,
                ]);
            }
        @endphp
        <div class="dc-lista">
            @foreach($movimientos as $m)
            <div style="background:{{ $m['renov'] ? '#FDFAF5' : '#fff' }};border:1.5px solid #DDD0C0;border-radius:0.75rem;padding:0.75rem 0.875rem">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem">
                    <div style="display:flex;align-items:center;gap:0.5rem;min-width:0">
                        <span style="font-family:'Cormorant Garamond',serif;font-size:1.35rem;font-weight:700;color:#1E1407;line-height:1">{{ $m['hab'] }}</span>
                        <span style="font-size:0.66rem;font-weight:700;padding:2px 8px;border-radius:999px;background:{{ $m['bg'] }};color:{{ $m['color'] }};white-space:nowrap">{{ $m['tipo'] }}</span>
                    </div>
                    <div style="font-weight:700;color:#3E7155;font-size:0.95rem;white-space:nowrap">S/. {{ number_format($m['total'], 2) }}</div>
                </div>
                <div style="font-weight:600;color:#1E1407;font-size:0.85rem;margin-top:0.4rem">
                    {{ $m['nombre'] }}@if($m['nac'])<span style="font-weight:400;color:#9B8C7A;font-size:0.75rem"> · {{ $m['nac'] }}</span>@endif
                </div>
                <div style="font-size:0.75rem;color:#4A3728;margin-top:0.25rem">
                    {{ $m['renov'] ? 'Renovó' : 'Entró' }} {{ $m['hora'] }}
                    @if($m['salida']) · {{ $m['renov'] ? 'nueva salida' : 'salió' }} {{ $m['salida'] }}@elseif(!$m['renov']) · <span style="color:#9B8C7A">sigue en la habitación</span>@endif
                </div>
                @if($m['pagos']->isNotEmpty())
                <div style="display:flex;flex-wrap:wrap;gap:4px;margin-top:0.45rem">
                    @foreach($m['pagos'] as $p)
                        <span style="font-size:0.68rem;color:#4A3728;background:#F5EFE6;padding:2px 8px;border-radius:999px;text-transform:capitalize;white-space:nowrap">
                            {{ $p['metodo'] }} {{ number_format($p['monto'], 2) }}@if($p['quien']) · {{ $p['quien'] }}@endif
                        </span>
                    @endforeach
                </div>
                @endif
                <div style="font-size:0.68rem;color:#9B8C7A;margin-top:0.45rem">
                    {{ $m['renov'] ? 'Renovó' : 'Recibió' }}: {{ $m['recibio'] }}@if($m['cerro']) · Cerró: {{ $m['cerro'] }}@endif
                </div>
            </div>
            @endforeach
        </div>
    @endif

    {{-- ===== Reservas del día en dinero ===== --}}
    @if($reservasDia->isNotEmpty() || $abonosDia->isNotEmpty())
    @php
        $vivas       = $reservasDia->where('estado', '!=', 'cancelada');
        $rValor      = $vivas->sum(fn ($r) => (float) $r->total + (float) ($r->early_checkin_cobro ?? 0));
        $rAbonado    = $vivas->sum(fn ($r) => $r->total_abonado);
        $rPorCobrar  = $vivas->sum(fn ($r) => $r->por_pagar);
        $metodoLbl   = fn ($m) => \App\Services\MovimientosDinero::metodoLabel($m);
    @endphp
    <div class="g-card" style="padding:1rem 1.1rem;margin-top:1.25rem">
        <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.3rem;font-weight:600;color:#1E1407;margin:0">Reservas hechas este día</h2>
        <p style="font-size:0.8rem;color:#9B8C7A;margin:3px 0 0.75rem">
            {{ $vivas->count() }} {{ $vivas->count() === 1 ? 'reserva' : 'reservas' }}
            · valen <strong style="color:#1E1407">S/. {{ number_format($rValor, 2) }}</strong>
            · abonado <strong style="color:#3E7155">S/. {{ number_format($rAbonado, 2) }}</strong>
            · por cobrar <strong style="color:#8c2240">S/. {{ number_format($rPorCobrar, 2) }}</strong>
        </p>
        @if($reservasDia->isEmpty())
            <p style="font-size:0.8rem;color:#9B8C7A;font-style:italic">No se hizo ninguna reserva este día.</p>
        @else
        <div style="overflow-x:auto;-webkit-overflow-scrolling:touch">
            <table class="g-table" style="min-width:640px">
                <thead><tr>
                    <th>Hora</th><th>Reserva</th><th>Huésped</th><th>Llegada</th><th>Origen</th>
                    <th style="text-align:right">Vale</th><th style="text-align:right">Abonado</th><th style="text-align:right">Por cobrar</th><th>Registró</th>
                </tr></thead>
                <tbody>
                @foreach($reservasDia as $r)
                    @php $cancelada = $r->estado === 'cancelada'; @endphp
                    <tr style="{{ $cancelada ? 'opacity:.55' : '' }}">
                        <td style="white-space:nowrap">{{ $r->created_at->format('H:i') }}</td>
                        <td style="white-space:nowrap"><a href="{{ route('reservas.show', $r) }}" style="color:#2D5F8A;font-weight:700">{{ $r->codigo ?: '#' . $r->id }}</a>@if($cancelada) <span style="font-size:0.65rem;color:#8c2240">cancelada</span>@endif</td>
                        <td>{{ $r->nombre_huesped }}</td>
                        <td style="white-space:nowrap">{{ $r->fecha_llegada?->format('d/m') }} · {{ $r->noches }} {{ (int) $r->noches === 1 ? 'noche' : 'noches' }}</td>
                        <td>{{ $r->origenLabel() }}</td>
                        <td style="text-align:right;white-space:nowrap">{{ number_format((float) $r->total + (float) ($r->early_checkin_cobro ?? 0), 2) }}</td>
                        <td style="text-align:right;white-space:nowrap;color:#3E7155;font-weight:700">
                            {{ number_format($r->total_abonado, 2) }}
                            @if($r->abonos->isNotEmpty())<div style="font-size:0.65rem;font-weight:400;color:#9B8C7A">{{ $r->abonos->map(fn ($a) => $metodoLbl($a->metodo_pago))->unique()->implode(', ') }}</div>@endif
                        </td>
                        <td style="text-align:right;white-space:nowrap;color:{{ $r->por_pagar > 0 ? '#8c2240' : '#9B8C7A' }};font-weight:700">{{ number_format($r->por_pagar, 2) }}</td>
                        <td>{{ $r->atendidoPor?->nombre ?? ($r->origen === 'web' ? 'Web' : '—') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @endif

        @if($abonosDia->isNotEmpty())
        <h3 style="font-size:0.72rem;font-weight:700;letter-spacing:0.07em;text-transform:uppercase;color:#6B4FA0;margin:1.1rem 0 0.4rem">
            Adelantos cobrados este día · S/. {{ number_format($abonosDia->sum('monto'), 2) }}
        </h3>
        <div style="overflow-x:auto;-webkit-overflow-scrolling:touch">
            <table class="g-table" style="min-width:520px">
                <thead><tr><th>Hora</th><th>Reserva</th><th>Huésped</th><th>Método</th><th style="text-align:right">Monto</th><th>Cobró</th></tr></thead>
                <tbody>
                @foreach($abonosDia as $a)
                    <tr>
                        <td style="white-space:nowrap">{{ $a->created_at->format('H:i') }}</td>
                        <td style="white-space:nowrap">@if($a->reserva)<a href="{{ route('reservas.show', $a->reserva) }}" style="color:#2D5F8A;font-weight:700">{{ $a->reserva->codigo ?: '#' . $a->reserva_id }}</a>@else #{{ $a->reserva_id }}@endif</td>
                        <td>{{ $a->reserva?->nombre_huesped ?? '—' }}</td>
                        <td>{{ $metodoLbl($a->metodo_pago) }}</td>
                        <td style="text-align:right;font-weight:700;color:#3E7155;white-space:nowrap">{{ number_format($a->monto, 2) }}</td>
                        <td>{{ $a->usuario?->nombre ?? '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
    @endif

    {{-- ===== Resumen de todo el día hasta la hora actual ===== --}}
    @php
        $rm      = $resumenDinero['movimientos'];
        $rt      = $resumenDinero['totales'];
        $entradas = $rm->where('tipo', 'entrada')->groupBy('concepto');
        $salidas  = $rm->where('tipo', 'salida')->reject(fn ($m) => !empty($m['entrega']))->groupBy('concepto');
        $entregado = (float) $rm->filter(fn ($m) => !empty($m['entrega']))->sum('monto');
        $totEntra = (float) $rt['total']['entrada'];
        $totGasto = (float) $salidas->flatten(1)->sum('monto');
        $porTipo  = $checkins->groupBy('tipo_llegada');
        $tipoLbl  = ['walkin' => 'Walk-in', 'booking' => 'Booking', 'taxi' => 'Taxi', 'horas' => 'Horas'];
        $rVivas   = $reservasDia->where('estado', '!=', 'cancelada');
        $fila = 'display:flex;justify-content:space-between;gap:1rem;padding:5px 0;border-bottom:1px solid #EDE3D4;font-size:0.82rem;color:#4A3728';
        $sub  = 'font-size:0.62rem;font-weight:700;letter-spacing:0.07em;text-transform:uppercase;margin:0 0 0.35rem';
    @endphp
    <div class="g-card" style="padding:1rem 1.1rem;margin-top:1.25rem;border:1.5px solid #D4AA6E">
        <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.3rem;font-weight:600;color:#1E1407;margin:0">Resumen del día</h2>
        <p style="font-size:0.8rem;color:#9B8C7A;margin:3px 0 0.9rem">
            Desde las 07:00 {{ $enCurso ? 'hasta ahora (' . $corte->format('H:i') . ')' : 'hasta las 07:00 del día siguiente' }}
        </p>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:1.1rem 1.5rem">
            <div>
                <p style="{{ $sub }};color:#1E1407">Actividad</p>
                @foreach($tipoLbl as $k => $lbl)
                    @if(($porTipo[$k] ?? collect())->count())
                    <div style="{{ $fila }}"><span>{{ $lbl }}</span><strong>{{ $porTipo[$k]->count() }}</strong></div>
                    @endif
                @endforeach
                <div style="{{ $fila }}"><span>Check-ins</span><strong>{{ $checkins->count() }}</strong></div>
                <div style="{{ $fila }}"><span>Renovaciones</span><strong>{{ $renovaciones->count() }}</strong></div>
                <div style="{{ $fila }}"><span>Reservas hechas</span><strong>{{ $rVivas->count() }}</strong></div>
                @if($rVivas->count())
                <div style="{{ $fila }};font-size:0.75rem"><span>&nbsp;&nbsp;valen / abonado / por cobrar</span><span style="white-space:nowrap">{{ number_format($rVivas->sum(fn ($r) => (float) $r->total + (float) ($r->early_checkin_cobro ?? 0)), 0) }} / {{ number_format($rVivas->sum(fn ($r) => $r->total_abonado), 0) }} / {{ number_format($rVivas->sum(fn ($r) => $r->por_pagar), 0) }}</span></div>
                @endif
            </div>
            <div>
                <p style="{{ $sub }};color:#3E7155">Entró</p>
                @forelse($entradas as $concepto => $g)
                    <div style="{{ $fila }}"><span>{{ $concepto }} <span style="color:#9B8C7A">({{ $g->count() }})</span></span><strong style="white-space:nowrap">S/. {{ number_format($g->sum('monto'), 2) }}</strong></div>
                @empty
                    <div style="{{ $fila }};color:#9B8C7A;font-style:italic"><span>Nada todavía</span></div>
                @endforelse
                <div style="{{ $fila }};border-bottom:0;font-weight:700;color:#3E7155"><span>Total ingresos</span><span style="white-space:nowrap">S/. {{ number_format($totEntra, 2) }}</span></div>
            </div>
            <div>
                <p style="{{ $sub }};color:#6B4FA0">Por método</p>
                @foreach(\App\Services\MovimientosDinero::METODOS as $k => $lbl)
                    @if($rt[$k]['entrada'] > 0)
                    <div style="{{ $fila }}"><span>{{ $lbl }}</span><strong style="white-space:nowrap">S/. {{ number_format($rt[$k]['entrada'], 2) }}</strong></div>
                    @endif
                @endforeach
                @if($entregado > 0)
                <div style="{{ $fila }};color:#1a3d6e"><span>Efectivo entregado a administración</span><strong style="white-space:nowrap">S/. {{ number_format($entregado, 2) }}</strong></div>
                @endif
            </div>
            <div>
                <p style="{{ $sub }};color:#8c2240">Gastos</p>
                @forelse($salidas as $concepto => $g)
                    <div style="{{ $fila }}"><span>{{ $concepto }} <span style="color:#9B8C7A">({{ $g->count() }})</span></span><strong style="white-space:nowrap">S/. {{ number_format($g->sum('monto'), 2) }}</strong></div>
                @empty
                    <div style="{{ $fila }};color:#9B8C7A;font-style:italic"><span>Sin gastos</span></div>
                @endforelse
                <div style="{{ $fila }};border-bottom:0;font-weight:700;color:#8c2240"><span>Total gastos</span><span style="white-space:nowrap">S/. {{ number_format($totGasto, 2) }}</span></div>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:0.5rem;margin-top:1rem;padding-top:0.8rem;border-top:2px solid #EDE3D4">
            <div><div style="{{ $sub }};color:#3E7155">Bruto</div><div style="font-size:1.05rem;font-weight:700;color:#3E7155;white-space:nowrap">S/. {{ number_format($totEntra, 2) }}</div></div>
            <div><div style="{{ $sub }};color:#8c2240">Gastos</div><div style="font-size:1.05rem;font-weight:700;color:#8c2240;white-space:nowrap">S/. {{ number_format($totGasto, 2) }}</div></div>
            <div style="text-align:right"><div style="{{ $sub }};color:#1a3d6e">Neto</div><div style="font-size:1.05rem;font-weight:700;color:#1a3d6e;white-space:nowrap">S/. {{ number_format($totEntra - $totGasto, 2) }}</div></div>
        </div>
        <p style="font-size:0.68rem;color:#9B8C7A;margin:0.6rem 0 0;line-height:1.5">Incluye tienda e ingresos a caja, además de check-ins, renovaciones y adelantos. Lo entregado a administración no es gasto.</p>
    </div>

</x-app-layout>

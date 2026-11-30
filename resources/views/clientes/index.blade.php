<x-app-layout>

    {{-- Arrival type cards --}}
    <div style="margin-bottom:2rem">
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15;margin-bottom:0.3rem">Check-in</h1>
        <p style="font-size:0.82rem;color:#9B8C7A;margin-bottom:1.5rem">Selecciona el tipo de llegada para iniciar el registro</p>

        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:0.875rem">

            <a href="{{ route('clientes.create', ['tipo' => 'walkin']) }}"
               style="display:flex;align-items:center;gap:1rem;background:#FDFAF5;border:1.5px solid #DDD0C0;border-left:4px solid #3E7155;border-radius:0.75rem;padding:1.1rem 1.25rem;text-decoration:none;transition:all 0.18s;cursor:pointer"
               onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 20px rgba(62,113,85,0.14)';this.style.borderColor='#3E7155'"
               onmouseout="this.style.transform='';this.style.boxShadow='';this.style.borderColor='#DDD0C0';this.style.borderLeftColor='#3E7155'">
                <div style="flex-shrink:0;width:36px;height:36px;border-radius:8px;background:rgba(62,113,85,0.1);display:flex;align-items:center;justify-content:center">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#3E7155" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/>
                    </svg>
                </div>
                <div>
                    <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.1rem;font-weight:600;color:#1E1407;line-height:1.1">Walk-in</div>
                    <div style="font-size:0.7rem;color:#9B8C7A;margin-top:2px">Llegada directa</div>
                </div>
            </a>

            <a href="{{ route('clientes.create', ['tipo' => 'booking']) }}"
               style="display:flex;align-items:center;gap:1rem;background:#FDFAF5;border:1.5px solid #DDD0C0;border-left:4px solid #2D5F8A;border-radius:0.75rem;padding:1.1rem 1.25rem;text-decoration:none;transition:all 0.18s;cursor:pointer"
               onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 20px rgba(45,95,138,0.14)';this.style.borderColor='#2D5F8A'"
               onmouseout="this.style.transform='';this.style.boxShadow='';this.style.borderColor='#DDD0C0';this.style.borderLeftColor='#2D5F8A'">
                <div style="flex-shrink:0;width:36px;height:36px;border-radius:8px;background:rgba(45,95,138,0.1);display:flex;align-items:center;justify-content:center">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#2D5F8A" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3"/>
                    </svg>
                </div>
                <div>
                    <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.1rem;font-weight:600;color:#1E1407;line-height:1.1">Booking</div>
                    <div style="font-size:0.7rem;color:#9B8C7A;margin-top:2px">Reserva online</div>
                </div>
            </a>

            <a href="{{ route('clientes.create', ['tipo' => 'taxi']) }}"
               style="display:flex;align-items:center;gap:1rem;background:#FDFAF5;border:1.5px solid #DDD0C0;border-left:4px solid #A6375A;border-radius:0.75rem;padding:1.1rem 1.25rem;text-decoration:none;transition:all 0.18s;cursor:pointer"
               onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 20px rgba(166,55,90,0.14)';this.style.borderColor='#A6375A'"
               onmouseout="this.style.transform='';this.style.boxShadow='';this.style.borderColor='#DDD0C0';this.style.borderLeftColor='#A6375A'">
                <div style="flex-shrink:0;width:36px;height:36px;border-radius:8px;background:rgba(166,55,90,0.1);display:flex;align-items:center;justify-content:center">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#A6375A" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/>
                    </svg>
                </div>
                <div>
                    <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.1rem;font-weight:600;color:#1E1407;line-height:1.1">Taxi</div>
                    <div style="font-size:0.7rem;color:#9B8C7A;margin-top:2px">Referido por taxi</div>
                </div>
            </a>

            <a href="{{ route('clientes.create', ['tipo' => 'horas']) }}"
               style="display:flex;align-items:center;gap:1rem;background:#FDFAF5;border:1.5px solid #DDD0C0;border-left:4px solid #A07820;border-radius:0.75rem;padding:1.1rem 1.25rem;text-decoration:none;transition:all 0.18s;cursor:pointer"
               onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 20px rgba(160,120,32,0.14)';this.style.borderColor='#A07820'"
               onmouseout="this.style.transform='';this.style.boxShadow='';this.style.borderColor='#DDD0C0';this.style.borderLeftColor='#A07820'">
                <div style="flex-shrink:0;width:36px;height:36px;border-radius:8px;background:rgba(160,120,32,0.1);display:flex;align-items:center;justify-content:center">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#A07820" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                    </svg>
                </div>
                <div>
                    <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.1rem;font-weight:600;color:#1E1407;line-height:1.1">Por Horas</div>
                    <div style="font-size:0.7rem;color:#9B8C7A;margin-top:2px">Estancia corta</div>
                </div>
            </a>

        </div>
    </div>

    {{-- Flash --}}
    @if(session('success'))
        <div class="flash-success">{{ session('success') }}</div>
    @endif

    {{-- Date navigator --}}
    @php
        $ayer      = $fecha->copy()->subDay()->toDateString();
        $manana    = $fecha->copy()->addDay()->toDateString();
        $locale    = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
        $diasSem   = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
        $fechaLabel = $diasSem[$fecha->dayOfWeek] . ', ' . $fecha->day . ' de ' . $locale[$fecha->month - 1];
    @endphp

    <div style="display:flex;align-items:center;justify-content:flex-end;margin-bottom:0.6rem">
        <a href="{{ route('clientes.fichaDiaria', ['fecha' => $fecha->toDateString()]) }}"
           style="display:flex;align-items:center;gap:0.35rem;font-size:0.75rem;font-weight:600;color:#6F7D5C;text-decoration:none;padding:4px 12px;border:1px solid #B8C4A4;border-radius:999px;background:#F5F8F2"
           onmouseover="this.style.background='#E8F0E0'" onmouseout="this.style.background='#F5F8F2'">
            📋 Ver ficha del día
        </a>
    </div>

    <div style="display:flex;align-items:center;justify-content:space-between;background:#FDFAF5;border:1px solid #DDD0C0;border-radius:0.75rem;padding:0.625rem 1rem;margin-bottom:1.5rem">
        <a href="{{ route('clientes.index', ['fecha' => $ayer]) }}"
           style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;border-radius:50%;color:#9B8C7A;text-decoration:none;font-size:1.2rem;font-weight:bold;transition:background 0.15s"
           onmouseover="this.style.background='#EDE3D4'" onmouseout="this.style.background=''">‹</a>

        <div style="display:flex;align-items:center;gap:0.75rem">
            <input type="date" id="fecha-picker" style="position:absolute;opacity:0;pointer-events:none"
                   value="{{ $fecha->toDateString() }}" max="{{ \Carbon\Carbon::today()->toDateString() }}"
                   onchange="window.location='{{ url('/clientes') }}?fecha='+this.value">
            <button onclick="document.getElementById('fecha-picker').showPicker()"
                    style="font-size:0.9rem;font-weight:600;color:#1E1407;background:none;border:none;cursor:pointer;font-family:'DM Sans',sans-serif">
                {{ $fechaLabel }}
            </button>
            @if(!$esHoy)
                <a href="{{ route('clientes.index') }}"
                   style="font-size:0.72rem;font-weight:600;background:#FEF4CC;color:#7a5800;padding:3px 10px;border-radius:999px;text-decoration:none;border:1px solid #D4AA6E">
                    → Ir a hoy
                </a>
            @endif
        </div>

        @if(!$esHoy)
            <a href="{{ route('clientes.index', ['fecha' => $manana]) }}"
               style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;border-radius:50%;color:#9B8C7A;text-decoration:none;font-size:1.2rem;font-weight:bold;transition:background 0.15s"
               onmouseover="this.style.background='#EDE3D4'" onmouseout="this.style.background=''">›</a>
        @else
            <div style="width:32px"></div>
        @endif
    </div>

    {{-- ====================== SECCIONES POR TURNO ====================== --}}

    @forelse($seccionesTurnos as $seccion)
    @php
        $labelColors = [
            'Mañana' => ['bg' => '#E8F4EE', 'color' => '#1e5c38', 'border' => '#3E7155'],
            'Tarde'  => ['bg' => '#EEF2FF', 'color' => '#1a3d6e', 'border' => '#2D5F8A'],
            'Noche'  => ['bg' => '#F5F0FF', 'color' => '#5B2D8A', 'border' => '#7C4DBC'],
        ];
        $lc = $labelColors[$seccion['label']] ?? $labelColors['Noche'];
        $estaAbierto = is_null($seccion['turno']->fin_turno);
    @endphp

    <div style="margin-bottom:2rem">

        {{-- Turno header --}}
        <div style="display:flex;align-items:center;gap:0.75rem;margin-bottom:0.875rem;flex-wrap:wrap">
            <span style="font-size:0.72rem;font-weight:700;padding:3px 12px;border-radius:999px;background:{{ $lc['bg'] }};color:{{ $lc['color'] }};border:1.5px solid {{ $lc['border'] }};letter-spacing:0.04em;text-transform:uppercase">
                {{ $seccion['label'] }}
            </span>
            <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.2rem;font-weight:600;color:#1E1407;margin:0">
                {{ $seccion['turno']->usuario?->nombre ?? '—' }}
            </h2>
            <span style="font-size:0.75rem;color:#9B8C7A">
                {{ $seccion['desde']->format('H:i') }} →
                @if($estaAbierto)
                    <span style="color:#B8935A;font-weight:600">en curso</span>
                @else
                    {{ $seccion['hasta']->format('H:i') }}
                @endif
            </span>
            @if($seccion['checkins']->count() || $seccion['renovs']->count() || $seccion['abonosReservas']->count() || $seccion['pagosAdicionales']->count())
                <span style="font-size:0.72rem;font-weight:600;background:#F5EFE6;color:#9B8C7A;padding:2px 8px;border-radius:999px;border:1px solid #DDD0C0">
                    {{ $seccion['checkins']->count() }} {{ $seccion['checkins']->count() === 1 ? 'entrada' : 'entradas' }}
                    @if($seccion['renovs']->count()) · {{ $seccion['renovs']->count() }} {{ $seccion['renovs']->count() === 1 ? 'renovación' : 'renovaciones' }} @endif
                    @if($seccion['pagosAdicionales']->count()) · {{ $seccion['pagosAdicionales']->count() }} {{ $seccion['pagosAdicionales']->count() === 1 ? 'conversión' : 'conversiones' }} @endif
                    @if($seccion['abonosReservas']->count()) · <span style="color:#6B4FA0">{{ $seccion['abonosReservas']->count() }} {{ $seccion['abonosReservas']->count() === 1 ? 'reserva' : 'reservas' }} (S/. {{ number_format($seccion['abonosReservas']->sum('monto'), 2) }})</span> @endif
                </span>
            @endif
        </div>

        {{-- Check-ins del turno --}}
        @if($seccion['checkins']->isEmpty() && $seccion['renovs']->isEmpty() && $seccion['pagosAdicionales']->isEmpty())
            <div style="background:#FDFAF5;border:1px dashed #DDD0C0;border-radius:0.75rem;padding:1.25rem;text-align:center;margin-bottom:0.75rem">
                <p style="font-size:0.82rem;color:#C5B8A4;font-style:italic">Sin entradas en este turno</p>
            </div>
        @else

            @if($seccion['checkins']->isNotEmpty())
            <div class="g-card" style="overflow:hidden;margin-bottom:0.75rem">
                <table class="g-table">
                    <thead>
                        <tr>
                            <th>Hab.</th>
                            <th>Huésped</th>
                            <th>Tipo</th>
                            <th>Entrada</th>
                            <th>Salida prev.</th>
                            <th>Monto</th>
                            <th style="width:60px"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($seccion['checkins'] as $e)
                        @php
                            $badgeClass = match($e->tipo_llegada) {
                                'walkin'         => 'badge-walkin',
                                'noche_completa' => 'badge-walkin',
                                'booking'        => 'badge-booking',
                                'taxi'           => 'badge-taxi',
                                'horas'          => 'badge-horas',
                                'cambio_hab'     => 'badge-cambio-hab',
                                default          => '',
                            };
                            $tipoLabel = ['walkin'=>'Walk-in','booking'=>'Booking','taxi'=>'Taxi','horas'=>'Horas','noche_completa'=>'Noche completa','cambio_hab'=>'Cambio hab.'][$e->tipo_llegada] ?? ucfirst($e->tipo_llegada);
                        @endphp
                        <tr>
                            <td><span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.05rem;font-weight:700;color:#1E1407">{{ $e->habitacion->numero ?? '-' }}</span></td>
                            <td style="font-weight:500;color:#4A3728"><a href="{{ route('estancias.detalle', $e->id) }}" style="color:#4A3728;text-decoration:none;font-weight:600" onmouseover="this.style.color='#B8935A'" onmouseout="this.style.color='#4A3728'">{{ $e->cliente->nombre ?? '-' }}</a></td>
                            <td style="white-space:nowrap">
                                <span class="type-badge {{ $badgeClass }}">{{ $tipoLabel }}</span>
                                @if($e->tipo_llegada === 'taxi' && ($e->comision_taxi ?? 0) > 0)
                                <span style="background:#FDF0F4;color:#7a1a35;border:1px solid #f5bfcc;border-radius:999px;font-size:0.68rem;font-weight:700;padding:2px 7px;margin-left:3px">S/. {{ number_format($e->comision_taxi, 2) }}</span>
                                @endif
                            </td>
                            <td style="color:#9B8C7A">{{ $e->checkin_hora ? \Carbon\Carbon::parse($e->checkin_hora)->format('H:i') : '-' }}</td>
                            <td style="color:#9B8C7A">
                                {{ $e->checkout_fecha ? \Carbon\Carbon::parse($e->checkout_fecha)->format('d/m/Y') : '-' }}
                                {{ $e->checkout_hora ? ' · '.\Carbon\Carbon::parse($e->checkout_hora)->format('H:i') : '' }}
                            </td>
                            <td style="font-weight:600;color:#1E1407">
                                @php
                                    $montoFila = (float)($montoInicialPorEstancia[$e->id] ?? $e->monto_cancelado ?? 0);
                                    $nochesFila = (int)($e->noches ?? 0);
                                    $ppnFila = ($nochesFila > 0 && $e->tipo_llegada !== 'horas') ? $montoFila / $nochesFila : null;
                                @endphp
                                S/. {{ number_format($montoFila, 2) }}
                                @if($e->metodo_pago)
                                    <div style="font-size:0.68rem;font-weight:500;color:#9B8C7A;text-transform:capitalize">{{ str_replace('_',' ', $e->metodo_pago) }}</div>
                                @endif
                                @if($ppnFila !== null)
                                    <div style="font-size:0.68rem;color:#9B8C7A;margin-top:1px">{{ $nochesFila }} noche{{ $nochesFila !== 1 ? 's' : '' }} · S/. {{ number_format($ppnFila, 2) }}/noche</div>
                                @endif
                                @if($e->tipo_deuda === 'cliente_debe' && ($e->monto_deuda ?? 0) > 0)
                                    <div style="font-size:0.65rem;font-weight:700;color:#7a5800;background:#fef4cc;padding:1px 6px;border-radius:4px;margin-top:3px;display:inline-block;border:1px solid #D4AA6E">⚠ Debe S/. {{ number_format($e->monto_deuda, 2) }}</div>
                                @elseif($e->tipo_deuda === 'hotel_debe' && ($e->monto_deuda ?? 0) > 0)
                                    <div style="font-size:0.65rem;font-weight:700;color:#1a3d6e;background:#ddeaf7;padding:1px 6px;border-radius:4px;margin-top:3px;display:inline-block;border:1px solid #93B4D4">↩ Cambio S/. {{ number_format($e->monto_deuda, 2) }}</div>
                                @endif
                                @if($e->reserva_id)
                                    <div style="font-size:0.65rem;font-weight:700;color:#6B4FA0;margin-top:2px">Reserva</div>
                                @endif
                            </td>
                            <td style="text-align:right">
                                <a href="{{ route('estancias.edit', $e->id) }}"
                                   style="display:inline-flex;align-items:center;gap:4px;font-size:0.75rem;font-weight:600;color:#9B8C7A;text-decoration:none;padding:4px 10px;border:1.5px solid #DDD0C0;border-radius:6px;transition:all 0.15s;font-family:'DM Sans',sans-serif"
                                   onmouseover="this.style.borderColor='#B8935A';this.style.color='#B8935A'"
                                   onmouseout="this.style.borderColor='#DDD0C0';this.style.color='#9B8C7A'">
                                    <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z"/>
                                    </svg>
                                    Editar
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif

            {{-- Renovaciones del turno --}}
            @if($seccion['renovs']->isNotEmpty())
            <div class="g-card" style="overflow:hidden;margin-bottom:0.75rem">
                <div style="padding:0.6rem 1rem 0.4rem;background:#FDFAF5;border-bottom:1px solid #EDE3D4">
                    <span style="font-size:0.7rem;font-weight:700;color:#B8935A;text-transform:uppercase;letter-spacing:0.06em">Renovaciones</span>
                </div>
                <table class="g-table">
                    <thead>
                        <tr>
                            <th>Hab.</th>
                            <th>Huésped</th>
                            <th>Tipo</th>
                            <th>Hora</th>
                            <th>Nueva salida</th>
                            <th>Cobrado</th>
                            <th style="width:100px"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($seccion['renovs'] as $item)
                        @php
                            $e  = $item['estancia'];
                            $h  = $item['historial'];
                            $co = $e->checkout_fecha ? \Carbon\Carbon::parse($e->checkout_fecha)->format('d/m/Y') : '-';
                            $badgeClass = match($e->tipo_llegada) {
                                'walkin'     => 'badge-walkin', 'booking'    => 'badge-booking',
                                'taxi'       => 'badge-taxi',   'horas'      => 'badge-horas',
                                'cambio_hab' => 'badge-cambio-hab', default  => '',
                            };
                        @endphp
                        <tr id="renov-row-{{ $h->id }}">
                            <td><span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.05rem;font-weight:700;color:#1E1407">{{ $e->habitacion->numero ?? '-' }}</span></td>
                            <td style="font-weight:500;color:#4A3728"><a href="{{ route('estancias.detalle', $e->id) }}" style="color:#4A3728;text-decoration:none;font-weight:600" onmouseover="this.style.color='#B8935A'" onmouseout="this.style.color='#4A3728'">{{ $e->cliente->nombre ?? '-' }}</a></td>
                            <td style="white-space:nowrap">
                                <span class="type-badge" style="background:#fef4cc;color:#7a5800;border:1px solid #D4AA6E">Renovación</span>
                                @if($e->tipo_llegada === 'taxi' && ($e->comision_taxi ?? 0) > 0)
                                <span style="background:#FDF0F4;color:#7a1a35;border:1px solid #f5bfcc;border-radius:999px;font-size:0.68rem;font-weight:700;padding:2px 7px;margin-left:3px">S/. {{ number_format($e->comision_taxi, 2) }}</span>
                                @endif
                            </td>
                            <td style="color:#9B8C7A">{{ $item['renovado_at']->format('H:i') }}</td>
                            <td style="color:#9B8C7A">{{ $co }}{{ $e->checkout_hora ? ' · '.\Carbon\Carbon::parse($e->checkout_hora)->format('H:i') : '' }}</td>
                            <td style="font-weight:600;color:#1E1407">
                                @if($item['pago'])
                                    S/. {{ number_format($item['pago']->monto, 2) }}
                                    <div style="font-size:0.68rem;font-weight:500;color:#9B8C7A;text-transform:capitalize">{{ str_replace('_',' ', $item['pago']->metodo_pago) }}</div>
                                @else
                                    <span style="color:#DDD0C0">—</span>
                                @endif
                            </td>
                            <td style="text-align:right">
                                <div style="display:flex;gap:4px;justify-content:flex-end">
                                    <button type="button" onclick="toggleEditRenov({{ $h->id }})"
                                            style="font-size:0.72rem;font-weight:600;color:#B8935A;padding:4px 8px;border:1.5px solid #D4AA6E;border-radius:6px;background:#fff;cursor:pointer;font-family:'DM Sans',sans-serif">Editar</button>
                                    <form method="POST" action="{{ route('renovaciones.eliminar', $h->id) }}" onsubmit="return confirm('¿Eliminar esta renovación y revertir la fecha de salida?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" style="font-size:0.72rem;font-weight:600;color:#8c2240;padding:4px 8px;border:1.5px solid #f0b3c7;border-radius:6px;background:#fce4ec;cursor:pointer;font-family:'DM Sans',sans-serif">Eliminar</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <tr id="renov-edit-{{ $h->id }}" style="display:none;background:#FDFAF5">
                            <td colspan="7" style="padding:0.875rem 1rem">
                                <form method="POST" action="{{ route('renovaciones.editar', $h->id) }}" style="display:flex;align-items:flex-end;gap:0.75rem;flex-wrap:wrap">
                                    @csrf
                                    <div>
                                        <label style="display:block;font-size:0.7rem;font-weight:600;color:#9B8C7A;margin-bottom:3px">Nueva salida</label>
                                        <input type="date" name="checkout_fecha" value="{{ $e->checkout_fecha ? \Carbon\Carbon::parse($e->checkout_fecha)->format('Y-m-d') : '' }}"
                                               style="border:1.5px solid #DDD0C0;border-radius:6px;padding:7px 10px;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407">
                                    </div>
                                    <div>
                                        <label style="display:block;font-size:0.7rem;font-weight:600;color:#9B8C7A;margin-bottom:3px">Hora salida</label>
                                        <input type="time" name="checkout_hora" value="{{ $e->checkout_hora ?? '12:00' }}"
                                               style="border:1.5px solid #DDD0C0;border-radius:6px;padding:7px 10px;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407">
                                    </div>
                                    <div>
                                        <label style="display:block;font-size:0.7rem;font-weight:600;color:#9B8C7A;margin-bottom:3px">Cobrado (S/.)</label>
                                        <input type="number" step="0.01" min="0" name="monto" value="{{ $item['pago'] ? $item['pago']->monto : '' }}" placeholder="0.00"
                                               style="width:90px;border:1.5px solid #DDD0C0;border-radius:6px;padding:7px 10px;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407">
                                    </div>
                                    <div>
                                        <label style="display:block;font-size:0.7rem;font-weight:600;color:#9B8C7A;margin-bottom:3px">Método</label>
                                        <select name="metodo_pago" style="border:1.5px solid #DDD0C0;border-radius:6px;padding:7px 10px;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;background:#fff">
                                            <option value="efectivo" {{ ($item['pago']?->metodo_pago ?? '') === 'efectivo'   ? 'selected' : '' }}>Efectivo</option>
                                            <option value="yape_plin" {{ ($item['pago']?->metodo_pago ?? '') === 'yape_plin' ? 'selected' : '' }}>Yape / Plin</option>
                                            <option value="pos" {{ ($item['pago']?->metodo_pago ?? '') === 'pos'             ? 'selected' : '' }}>POS</option>
                                        </select>
                                    </div>
                                    <div style="display:flex;gap:6px">
                                        <button type="submit" style="background:#3E7155;color:#fff;font-size:0.78rem;font-weight:700;padding:8px 14px;border-radius:6px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif">Guardar</button>
                                        <button type="button" onclick="toggleEditRenov({{ $h->id }})" style="background:#EDE3D4;color:#4A3728;font-size:0.78rem;font-weight:500;padding:8px 12px;border-radius:6px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif">Cancelar</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif

        {{-- Conversiones / cobros adicionales del turno (noche_completa, horas_adicionales para check-ins de otro turno) --}}
        @if($seccion['pagosAdicionales']->isNotEmpty())
        <div class="g-card" style="overflow:hidden;margin-bottom:0.75rem">
            <div style="padding:0.6rem 1rem 0.4rem;background:#FEF8E8;border-bottom:1px solid #D4AA6E">
                <span style="font-size:0.7rem;font-weight:700;color:#7a5800;text-transform:uppercase;letter-spacing:0.06em">Conversiones / cobros adicionales</span>
            </div>
            <table class="g-table">
                <thead>
                    <tr>
                        <th>Hab.</th>
                        <th>Huésped</th>
                        <th>Tipo</th>
                        <th>Hora</th>
                        <th>Método</th>
                        <th style="text-align:right">Cobrado</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($seccion['pagosAdicionales'] as $item)
                    @php
                        $pa = $item['pago'];
                        $ea = $item['estancia'];
                        $tipoLabel  = match($pa->tipo) {
                            'noche_completa'   => 'Noche completa',
                            'horas_adicionales'=> '+Horas',
                            'cobro_deuda'      => 'Cobro deuda',
                            default            => 'Tiempo adicional',
                        };
                        $tipoBg     = $pa->tipo === 'noche_completa' ? '#d6f0e2' : '#fef4cc';
                        $tipoColor  = $pa->tipo === 'noche_completa' ? '#1e5c38' : '#7a5800';
                    @endphp
                    <tr>
                        <td><span style="font-family:'Cormorant Garamond',serif;font-size:1.05rem;font-weight:700;color:#1E1407">{{ $ea?->habitacion?->numero ?? '—' }}</span></td>
                        <td style="font-weight:500;color:#4A3728"><a href="{{ route('estancias.detalle', $ea->id) }}" style="color:#4A3728;text-decoration:none;font-weight:600" onmouseover="this.style.color='#B8935A'" onmouseout="this.style.color='#4A3728'">{{ $ea?->cliente?->nombre ?? '—' }}</a></td>
                        <td><span style="font-size:0.68rem;font-weight:700;padding:2px 8px;border-radius:999px;background:{{ $tipoBg }};color:{{ $tipoColor }}">{{ $tipoLabel }}</span></td>
                        <td style="color:#9B8C7A;font-size:0.78rem">{{ $pa->created_at->format('H:i') }}</td>
                        <td style="font-size:0.75rem;color:#4A3728;text-transform:capitalize">{{ str_replace('_', ' ', $pa->metodo_pago) }}</td>
                        <td style="text-align:right;font-weight:700;color:#3E7155">S/. {{ number_format($pa->monto, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        @endif

        {{-- Abonos de reservas del turno --}}
        @if($seccion['abonosReservas']->isNotEmpty())
        <div class="g-card" style="overflow:hidden;margin-bottom:0.75rem">
            <div style="padding:0.6rem 1rem 0.4rem;background:#F4F0FA;border-bottom:1px solid #C8B8E8">
                <span style="font-size:0.7rem;font-weight:700;color:#6B4FA0;text-transform:uppercase;letter-spacing:0.06em">Reservas</span>
            </div>
            <table class="g-table">
                <thead>
                    <tr><th>Huésped</th><th>Llegada</th><th>Pago</th><th>Hora</th><th style="text-align:right">Abono</th></tr>
                </thead>
                <tbody>
                    @foreach($seccion['abonosReservas'] as $abono)
                    @php
                        $mLabel = ['efectivo'=>'Efectivo','yape_plin'=>'Yape/Plin','pos'=>'POS','transferencia'=>'Transferencia'][$abono->metodo_pago] ?? $abono->metodo_pago;
                        $mColor = ['efectivo'=>'#3E7155','yape_plin'=>'#6B4FA0','pos'=>'#2D5F8A','transferencia'=>'#B8935A'][$abono->metodo_pago] ?? '#9B8C7A';
                    @endphp
                    <tr>
                        <td style="font-weight:600">{{ $abono->reserva?->nombre_huesped ?? '—' }}</td>
                        <td style="color:#9B8C7A;font-size:0.78rem">{{ $abono->reserva ? \Carbon\Carbon::parse($abono->reserva->fecha_llegada)->format('d/m') : '—' }}</td>
                        <td><span style="font-size:0.68rem;font-weight:700;color:{{ $mColor }}">{{ $mLabel }}</span></td>
                        <td style="color:#9B8C7A;font-size:0.75rem">{{ $abono->created_at->format('H:i') }}</td>
                        <td style="text-align:right;font-weight:700;color:#6B4FA0">S/. {{ number_format($abono->monto, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        {{-- Gastos del turno --}}
        @if($seccion['gastos']->isNotEmpty())
        <div class="g-card" style="overflow:hidden;margin-bottom:0.75rem">
            <div style="padding:0.6rem 1rem 0.4rem;background:#FFF8F8;border-bottom:1px solid #f0b3c7">
                <span style="font-size:0.7rem;font-weight:700;color:#8c2240;text-transform:uppercase;letter-spacing:0.06em">Gastos y comisiones</span>
            </div>
            <table class="g-table">
                <thead>
                    <tr>
                        <th>Categoría</th><th>Descripción</th><th>Hora</th><th style="text-align:right">Monto</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($seccion['gastos'] as $g)
                    <tr>
                        <td>
                            <span style="font-size:0.68rem;font-weight:700;padding:2px 9px;border-radius:999px;background:#fce4ec;color:#8c2240;border:1px solid #f0b3c7">
                                {{ \App\Models\Gasto::$categorias[$g->categoria] ?? $g->categoria }}
                            </span>
                            @if($g->categoria === 'comision_taxi' && $g->taxista)
                                <span style="display:block;font-size:0.68rem;color:#8c2240;font-weight:600;margin-top:2px">{{ $g->taxista->nombre }}{{ $g->taxista->placa ? ' · '.$g->taxista->placa : '' }}</span>
                            @endif
                        </td>
                        <td style="color:#4A3728;font-size:0.82rem">{{ $g->descripcion ?: '—' }}</td>
                        <td style="color:#9B8C7A;font-size:0.75rem">{{ $g->created_at->format('H:i') }}</td>
                        <td style="text-align:right;font-weight:700;color:#A6375A">S/. {{ number_format($g->monto, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        {{-- Totales del turno --}}
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:0.5rem">
            <div style="background:#FDFAF5;border:1px solid #DDD0C0;border-radius:0.625rem;padding:0.75rem 1rem">
                <div style="font-size:0.6rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#9B8C7A">Bruto turno</div>
                <div style="font-size:1.1rem;font-weight:700;color:#3E7155;margin-top:2px">S/. {{ number_format($seccion['bruto'], 2) }}</div>
            </div>
            <div style="background:#FDFAF5;border:1px solid #DDD0C0;border-radius:0.625rem;padding:0.75rem 1rem">
                <div style="font-size:0.6rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#9B8C7A">Gastos turno</div>
                <div style="font-size:1.1rem;font-weight:700;color:#A6375A;margin-top:2px">S/. {{ number_format($seccion['gastos_total'], 2) }}</div>
            </div>
            <div style="background:#FDFAF5;border:1px solid #DDD0C0;border-radius:0.625rem;padding:0.75rem 1rem">
                <div style="font-size:0.6rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#9B8C7A">Neto turno</div>
                <div style="font-size:1.1rem;font-weight:700;color:{{ $seccion['neto'] >= 0 ? '#1a3d6e' : '#A6375A' }};margin-top:2px">S/. {{ number_format($seccion['neto'], 2) }}</div>
            </div>
        </div>

    </div>{{-- /seccion --}}
    @empty
        {{-- Sin turnos: mostrar check-ins sin agrupar --}}
        @if($checkinHoy->isNotEmpty())
        <div style="margin-bottom:2rem">
            <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.25rem;font-weight:600;color:#1E1407;margin-bottom:0.875rem">
                Check-ins {{ $esHoy ? 'de hoy' : 'del '.$fecha->day.' de '.$locale[$fecha->month - 1] }}
            </h2>
            <div class="g-card" style="overflow:hidden">
                <table class="g-table">
                    <thead><tr>
                        <th>Hab.</th><th>Huésped</th><th>Tipo</th><th>Entrada</th><th>Salida prev.</th><th>Monto</th><th style="width:60px"></th>
                    </tr></thead>
                    <tbody>
                        @foreach($checkinHoy as $e)
                        @php $tipoLabelAll = ['walkin'=>'Walk-in','booking'=>'Booking','taxi'=>'Taxi','horas'=>'Horas','noche_completa'=>'Noche completa','cambio_hab'=>'Cambio hab.'][$e->tipo_llegada] ?? ucfirst($e->tipo_llegada); @endphp
                        <tr>
                            <td><span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.05rem;font-weight:700;color:#1E1407">{{ $e->habitacion->numero ?? '-' }}</span></td>
                            <td style="font-weight:500;color:#4A3728"><a href="{{ route('estancias.detalle', $e->id) }}" style="color:#4A3728;text-decoration:none;font-weight:600" onmouseover="this.style.color='#B8935A'" onmouseout="this.style.color='#4A3728'">{{ $e->cliente->nombre ?? '-' }}</a></td>
                            <td style="white-space:nowrap">
                                <span class="type-badge badge-{{ $e->tipo_llegada === 'noche_completa' ? 'walkin' : ($e->tipo_llegada === 'cambio_hab' ? 'cambio-hab' : $e->tipo_llegada) }}">{{ $tipoLabelAll }}</span>
                                @if($e->tipo_llegada === 'taxi' && ($e->comision_taxi ?? 0) > 0)
                                <span style="background:#FDF0F4;color:#7a1a35;border:1px solid #f5bfcc;border-radius:999px;font-size:0.68rem;font-weight:700;padding:2px 7px;margin-left:3px">S/. {{ number_format($e->comision_taxi, 2) }}</span>
                                @endif
                            </td>
                            <td style="color:#9B8C7A">{{ $e->checkin_hora ? \Carbon\Carbon::parse($e->checkin_hora)->format('H:i') : '-' }}</td>
                            <td style="color:#9B8C7A">
                                {{ $e->checkout_fecha ? \Carbon\Carbon::parse($e->checkout_fecha)->format('d/m/Y') : '-' }}
                                {{ $e->checkout_hora ? ' · '.\Carbon\Carbon::parse($e->checkout_hora)->format('H:i') : '' }}
                            </td>
                            <td style="font-weight:600;color:#1E1407">
                                @php
                                    $montoFila2 = (float)($montoInicialPorEstancia[$e->id] ?? $e->monto_cancelado ?? 0);
                                    $nochesFila2 = (int)($e->noches ?? 0);
                                    $ppnFila2 = ($nochesFila2 > 0 && $e->tipo_llegada !== 'horas') ? $montoFila2 / $nochesFila2 : null;
                                @endphp
                                S/. {{ number_format($montoFila2, 2) }}
                                @if($ppnFila2 !== null)
                                    <div style="font-size:0.68rem;color:#9B8C7A;margin-top:1px">{{ $nochesFila2 }} noche{{ $nochesFila2 !== 1 ? 's' : '' }} · S/. {{ number_format($ppnFila2, 2) }}/noche</div>
                                @endif
                            </td>
                            <td><a href="{{ route('estancias.edit', $e->id) }}" style="font-size:0.75rem;font-weight:600;color:#9B8C7A;text-decoration:none;padding:4px 10px;border:1.5px solid #DDD0C0;border-radius:6px">Editar</a></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @else
        <div style="text-align:center;padding:3rem 1rem;background:#FDFAF5;border:1px dashed #DDD0C0;border-radius:0.75rem;margin-bottom:2rem">
            <p style="font-size:0.9rem;color:#9B8C7A;font-weight:500">No hay check-ins registrados para este día</p>
        </div>
        @endif
    @endforelse

    {{-- Registrado fuera de un turno de recepción (por ejemplo, administración atendiendo): se dice quién fue --}}
    @if($sinTurnoCheckins->isNotEmpty() || $sinTurnoRenovs->isNotEmpty() || $sinTurnoAbonos->isNotEmpty())
    @php
        $idsFuera = $sinTurnoCheckins->pluck('recepcionista_id')
            ->merge($sinTurnoRenovs->map(fn ($r) => $r['historial']->usuario_id))
            ->merge($sinTurnoAbonos->pluck('usuario_id'))->filter()->unique();
        $quienesFuera = \App\Models\Usuario::whereIn('id', $idsFuera)->orderBy('nombre')->get();
        $soloAdmin = $quienesFuera->isNotEmpty() && $quienesFuera->every(fn ($u) => $u->rol === 'admin');
    @endphp
    <div style="margin-bottom:2rem">
        <div style="display:flex;align-items:center;gap:0.75rem;margin-bottom:0.875rem;flex-wrap:wrap">
            <span style="font-size:0.72rem;font-weight:700;padding:3px 12px;border-radius:999px;background:#F5EFE6;color:#9B8C7A;border:1.5px solid #DDD0C0;letter-spacing:0.04em;text-transform:uppercase">{{ $soloAdmin ? 'Administración' : 'Sin turno' }}</span>
            <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.2rem;font-weight:600;color:{{ $quienesFuera->isNotEmpty() ? '#1E1407' : '#9B8C7A' }};margin:0">
                {{ $quienesFuera->isNotEmpty() ? $quienesFuera->pluck('nombre')->implode(', ') : 'Sin turno asignado' }}
            </h2>
            @if($quienesFuera->isNotEmpty())
            <span style="font-size:0.78rem;color:#9B8C7A">registrado fuera de un turno de recepción</span>
            @endif
        </div>
        @if($sinTurnoCheckins->isNotEmpty())
        <div class="g-card" style="overflow:hidden;margin-bottom:0.75rem">
            <table class="g-table">
                <thead><tr>
                    <th>Hab.</th><th>Huésped</th><th>Tipo</th><th>Entrada</th><th>Salida prev.</th><th>Monto</th><th style="width:60px"></th>
                </tr></thead>
                <tbody>
                    @foreach($sinTurnoCheckins as $e)
                    @php $tipoLabelSt = ['walkin'=>'Walk-in','booking'=>'Booking','taxi'=>'Taxi','horas'=>'Horas','noche_completa'=>'Noche completa','cambio_hab'=>'Cambio hab.'][$e->tipo_llegada] ?? ucfirst($e->tipo_llegada); @endphp
                    <tr>
                        <td><span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.05rem;font-weight:700;color:#1E1407">{{ $e->habitacion->numero ?? '-' }}</span></td>
                        <td style="font-weight:500;color:#4A3728"><a href="{{ route('estancias.detalle', $e->id) }}" style="color:#4A3728;text-decoration:none;font-weight:600" onmouseover="this.style.color='#B8935A'" onmouseout="this.style.color='#4A3728'">{{ $e->cliente->nombre ?? '-' }}</a></td>
                        <td style="white-space:nowrap">
                            <span class="type-badge badge-{{ $e->tipo_llegada === 'noche_completa' ? 'walkin' : ($e->tipo_llegada === 'cambio_hab' ? 'cambio-hab' : $e->tipo_llegada) }}">{{ $tipoLabelSt }}</span>
                            @if($e->tipo_llegada === 'taxi' && ($e->comision_taxi ?? 0) > 0)
                            <span style="background:#FDF0F4;color:#7a1a35;border:1px solid #f5bfcc;border-radius:999px;font-size:0.68rem;font-weight:700;padding:2px 7px;margin-left:3px">S/. {{ number_format($e->comision_taxi, 2) }}</span>
                            @endif
                        </td>
                        <td style="color:#9B8C7A">{{ $e->checkin_hora ? \Carbon\Carbon::parse($e->checkin_hora)->format('H:i') : '-' }}</td>
                        <td style="color:#9B8C7A">{{ $e->checkout_fecha ? \Carbon\Carbon::parse($e->checkout_fecha)->format('d/m/Y') : '-' }}{{ $e->checkout_hora ? ' · '.\Carbon\Carbon::parse($e->checkout_hora)->format('H:i') : '' }}</td>
                        <td style="font-weight:600;color:#1E1407">
                            @php
                                $montoFila3 = (float)($montoInicialPorEstancia[$e->id] ?? $e->monto_cancelado ?? 0);
                                $nochesFila3 = (int)($e->noches ?? 0);
                                $ppnFila3 = ($nochesFila3 > 0 && $e->tipo_llegada !== 'horas') ? $montoFila3 / $nochesFila3 : null;
                            @endphp
                            S/. {{ number_format($montoFila3, 2) }}
                            @if($ppnFila3 !== null)
                                <div style="font-size:0.68rem;color:#9B8C7A;margin-top:1px">{{ $nochesFila3 }} noche{{ $nochesFila3 !== 1 ? 's' : '' }} · S/. {{ number_format($ppnFila3, 2) }}/noche</div>
                            @endif
                        </td>
                        <td><a href="{{ route('estancias.edit', $e->id) }}" style="font-size:0.75rem;font-weight:600;color:#9B8C7A;text-decoration:none;padding:4px 10px;border:1.5px solid #DDD0C0;border-radius:6px">Editar</a></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
        @if($sinTurnoAbonos->isNotEmpty())
        <div class="g-card" style="overflow:hidden;margin-bottom:0.75rem">
            <div style="padding:0.6rem 1rem 0.4rem;background:#F4F0FA;border-bottom:1px solid #C8B8E8">
                <span style="font-size:0.7rem;font-weight:700;color:#6B4FA0;text-transform:uppercase;letter-spacing:0.06em">Reservas (sin turno)</span>
            </div>
            <table class="g-table">
                <thead><tr><th>Huésped</th><th>Llegada</th><th>Pago</th><th>Hora</th><th style="text-align:right">Abono</th></tr></thead>
                <tbody>
                    @foreach($sinTurnoAbonos as $abono)
                    <tr>
                        <td style="font-weight:500;color:#4A3728">{{ $abono->reserva?->nombre_huesped ?? '—' }}</td>
                        <td style="color:#9B8C7A">{{ $abono->reserva?->fecha_llegada?->format('d/m/Y') ?? '—' }}</td>
                        <td><span style="font-size:0.7rem;font-weight:600;color:#6B4FA0">{{ str_replace('_',' ', $abono->metodo_pago) }}</span></td>
                        <td style="color:#9B8C7A;font-size:0.75rem">{{ $abono->created_at->format('H:i') }}</td>
                        <td style="text-align:right;font-weight:700;color:#6B4FA0">S/. {{ number_format($abono->monto, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
    @endif

    {{-- ====================== TOTAL DEL DÍA HOTELERO ====================== --}}
    @if($seccionesTurnos->isNotEmpty() || $sinTurnoAbonos->isNotEmpty())
    @php $netoDia = $brutoDia - $gastosDia; @endphp
    <div style="background:#1E1407;border-radius:0.875rem;padding:1.25rem 1.5rem;display:grid;grid-template-columns:repeat({{ $abonosDiaMonto > 0 ? 4 : 3 }},1fr);gap:1rem;margin-top:0.5rem">
        <div>
            <div style="font-size:0.6rem;font-weight:700;text-transform:uppercase;letter-spacing:0.07em;color:#9B8C7A">Bruto del día</div>
            <div style="font-size:1.5rem;font-weight:700;color:#6FCF97;line-height:1.1;margin-top:4px">S/. {{ number_format($brutoDia, 2) }}</div>
            <div style="font-size:0.68rem;color:#9B8C7A;margin-top:2px">Total cobrado</div>
        </div>
        @if($abonosDiaMonto > 0)
        <div>
            <div style="font-size:0.6rem;font-weight:700;text-transform:uppercase;letter-spacing:0.07em;color:#C8B8E8">Reservas del día</div>
            <div style="font-size:1.5rem;font-weight:700;color:#C8B8E8;line-height:1.1;margin-top:4px">S/. {{ number_format($abonosDiaMonto, 2) }}</div>
            <div style="font-size:0.68rem;color:#9B8C7A;margin-top:2px">{{ $todosAbonosDia->count() }} abono{{ $todosAbonosDia->count() !== 1 ? 's' : '' }} de reservas</div>
        </div>
        @endif
        <div>
            <div style="font-size:0.6rem;font-weight:700;text-transform:uppercase;letter-spacing:0.07em;color:#9B8C7A">Gastos del día</div>
            <div style="font-size:1.5rem;font-weight:700;color:#F48FB1;line-height:1.1;margin-top:4px">S/. {{ number_format($gastosDia, 2) }}</div>
            <div style="font-size:0.68rem;color:#9B8C7A;margin-top:2px">Gastos y comisiones</div>
        </div>
        <div>
            <div style="font-size:0.6rem;font-weight:700;text-transform:uppercase;letter-spacing:0.07em;color:#9B8C7A">Neto del día</div>
            <div style="font-size:1.5rem;font-weight:700;color:{{ $netoDia >= 0 ? '#93C5FD' : '#F48FB1' }};line-height:1.1;margin-top:4px">S/. {{ number_format($netoDia, 2) }}</div>
            <div style="font-size:0.68rem;color:#9B8C7A;margin-top:2px">Bruto − gastos</div>
        </div>
    </div>
    @endif

    {{-- ====================== DESGLOSE POR MÉTODO DE PAGO ====================== --}}
    @if($seccionesTurnos->isNotEmpty() && $brutoDia > 0)
    <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.875rem;padding:1.1rem 1.5rem;margin-top:0.625rem;display:grid;grid-template-columns:repeat(3,1fr);gap:1rem">
        <div style="display:flex;align-items:center;gap:0.75rem">
            <div style="width:34px;height:34px;border-radius:8px;background:rgba(62,113,85,0.1);display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="#3E7155" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z"/></svg>
            </div>
            <div>
                @php $efectivoNeto = $efectivoDia - $gastosEfectivoDia; @endphp
                @if($cajaAhora)
                    {{-- El cajón ahora: lo recibido del turno anterior + lo que entró − lo que salió
                         (gastos y entregas) en el turno en curso. No mezcla plata de otro día. --}}
                    <div style="font-size:0.6rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#9B8C7A">
                        Efectivo en caja ahora
                        <span style="font-weight:400;color:#C49A8A">(turno de {{ $cajaAhora['turno']->usuario?->nombre }} desde {{ \Carbon\Carbon::parse($cajaAhora['turno']->inicio_turno)->format('H:i') }})</span>
                    </div>
                    <div style="font-size:1.2rem;font-weight:700;color:{{ $cajaAhora['efectivo_final'] >= 0 ? '#3E7155' : '#E57373' }};line-height:1.1;margin-top:1px">S/. {{ number_format($cajaAhora['efectivo_final'], 2) }}</div>
                    <div style="font-size:0.65rem;color:#9B8C7A;margin-top:2px">
                        recibido {{ number_format($cajaAhora['recibido'], 2) }}
                        + entró {{ number_format($cajaAhora['totales']['efectivo']['entrada'], 2) }}
                        − salió {{ number_format($cajaAhora['totales']['efectivo']['salida'] - $cajaAhora['guardado_entregado'], 2) }}
                    </div>
                    @if($cajaAhora['guardado'] > 0)
                        <div style="font-size:0.65rem;color:#1a3d6e;margin-top:2px">
                            Guardado de ayer para administración: S/. {{ number_format($cajaAhora['guardado'], 2) }}
                            · {{ $cajaAhora['guardado_pendiente'] > 0 ? 'falta entregar S/. ' . number_format($cajaAhora['guardado_pendiente'], 2) : 'todo entregado' }}
                        </div>
                    @endif
                @else
                    <div style="font-size:0.6rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#9B8C7A">Efectivo cobrado <span style="font-weight:400;color:#C49A8A">(- gastos en efectivo)</span></div>
                    <div style="font-size:1.2rem;font-weight:700;color:{{ $efectivoNeto >= 0 ? '#3E7155' : '#E57373' }};line-height:1.1;margin-top:1px">S/. {{ number_format($efectivoNeto, 2) }}</div>
                @endif
                @php
                    // Con turno en curso: lo entregado en ESE turno. Si no, lo del día (por turno).
                    $entregadoMostrar = $cajaAhora
                        ? (float) $cajaAhora['movimientos']->where('concepto', 'Entregado a administración')->sum('monto')
                        : $entregasDiaTotal;
                @endphp
                @if($entregadoMostrar > 0)
                    <div style="font-size:0.65rem;color:#1a3d6e;margin-top:2px" title="{{ $entregasDia->map(fn ($e) => $e->created_at->format('H:i') . ' ' . $e->descripcion . ' (' . ($e->usuario?->nombre ?? '—') . ')')->implode(' · ') }}">
                        Entregado a administración {{ $cajaAhora ? 'en este turno' : 'en el día' }}: S/. {{ number_format($entregadoMostrar, 2) }}
                    </div>
                @endif
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:0.75rem">
            <div style="width:34px;height:34px;border-radius:8px;background:rgba(107,79,160,0.1);display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="#6B4FA0" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3"/></svg>
            </div>
            <div>
                <div style="font-size:0.6rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#9B8C7A">Yape / Plin</div>
                <div style="font-size:1.2rem;font-weight:700;color:#6B4FA0;line-height:1.1;margin-top:1px">S/. {{ number_format($yapeDia, 2) }}</div>
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:0.75rem">
            <div style="width:34px;height:34px;border-radius:8px;background:rgba(45,95,138,0.1);display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="#2D5F8A" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"/></svg>
            </div>
            <div>
                <div style="font-size:0.6rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#9B8C7A">POS / Tarjeta</div>
                <div style="font-size:1.2rem;font-weight:700;color:#2D5F8A;line-height:1.1;margin-top:1px">S/. {{ number_format($posDia, 2) }}</div>
            </div>
        </div>
    </div>
    @endif


    <script>
    function toggleEditRenov(id) {
        const edit = document.getElementById('renov-edit-' + id);
        edit.style.display = edit.style.display === 'none' ? 'table-row' : 'none';
    }
    </script>

</x-app-layout>

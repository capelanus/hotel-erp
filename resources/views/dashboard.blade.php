<x-app-layout>

    @php
        $hoyStr  = today()->toDateString();
        $diasSem = ['Dom','Lun','Mar','Mié','Jue','Vie','Sáb'];
        $dias    = $calendario['dias'];
        $filas   = $calendario['filas'];
        $totalCols = count($dias);
    @endphp

    <div>

        {{-- Page title --}}
        <div style="margin-bottom:1.25rem">
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Ocupación</h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Estancias en curso y reservas confirmadas</p>
        </div>

        {{-- Flash --}}
        @foreach(['success'=>'flash-success','error'=>'flash-error','info'=>'flash-info'] as $key=>$cls)
            @if(session($key))
                <div class="{{ $cls }}">{{ session($key) }}</div>
            @endif
        @endforeach

        {{-- KPIs del día --}}
        <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:0.75rem;margin-bottom:1.25rem">

            {{-- Ocupación --}}
            <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.75rem;padding:1rem 1.1rem;display:flex;flex-direction:column;gap:4px">
                <span style="font-size:0.65rem;font-weight:700;letter-spacing:0.07em;text-transform:uppercase;color:#9B8C7A">Ocupación</span>
                <div style="display:flex;align-items:baseline;gap:5px">
                    <span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2rem;font-weight:700;color:#1E1407;line-height:1">{{ $habOcupadas }}</span>
                    <span style="font-size:0.78rem;color:#9B8C7A">/ {{ $totalHab }} hab.</span>
                </div>
                @php $pct = $totalHab > 0 ? round($habOcupadas / $totalHab * 100) : 0; @endphp
                <div style="height:3px;background:#EDE3D4;border-radius:99px;margin-top:4px">
                    <div style="height:3px;background:#3E7155;border-radius:99px;width:{{ $pct }}%"></div>
                </div>
                <span style="font-size:0.7rem;color:#3E7155;font-weight:600">{{ $pct }}% ocupado</span>
            </div>

            {{-- Ingresos hoy --}}
            <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.75rem;padding:1rem 1.1rem;display:flex;flex-direction:column;gap:4px">
                <span style="font-size:0.65rem;font-weight:700;letter-spacing:0.07em;text-transform:uppercase;color:#9B8C7A">Ingresos hoy</span>
                <div style="display:flex;align-items:baseline;gap:5px">
                    <span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2rem;font-weight:700;color:#1E1407;line-height:1">{{ number_format($ingresosHoy, 0) }}</span>
                    <span style="font-size:0.78rem;color:#9B8C7A">S/.</span>
                </div>
                <span style="font-size:0.7rem;color:#9B8C7A;margin-top:4px">Check-ins de hoy</span>
            </div>

            {{-- Checkouts hoy --}}
            <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.75rem;padding:1rem 1.1rem;display:flex;flex-direction:column;gap:4px">
                <span style="font-size:0.65rem;font-weight:700;letter-spacing:0.07em;text-transform:uppercase;color:#9B8C7A">Checkouts hoy</span>
                <div style="display:flex;align-items:baseline;gap:5px">
                    <span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2rem;font-weight:700;color:#1E1407;line-height:1">{{ $checkoutsHoy }}</span>
                    <span style="font-size:0.78rem;color:#9B8C7A">finalizados</span>
                </div>
                <span style="font-size:0.7rem;color:#9B8C7A;margin-top:4px">Salidas del día</span>
            </div>

            {{-- En limpieza --}}
            <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.75rem;padding:1rem 1.1rem;display:flex;flex-direction:column;gap:4px">
                <span style="font-size:0.65rem;font-weight:700;letter-spacing:0.07em;text-transform:uppercase;color:#9B8C7A">Limpieza</span>
                <div style="display:flex;align-items:baseline;gap:5px">
                    <span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2rem;font-weight:700;color:#1E1407;line-height:1">{{ $enLimpieza }}</span>
                    <span style="font-size:0.78rem;color:#9B8C7A">hab.</span>
                </div>
                <span style="font-size:0.7rem;color:{{ $enLimpieza > 0 ? '#A07820' : '#9B8C7A' }};margin-top:4px">{{ $enLimpieza > 0 ? 'Pendientes de preparar' : 'Todo en orden' }}</span>
            </div>

            {{-- Deuda activa --}}
            <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.75rem;padding:1rem 1.1rem;display:flex;flex-direction:column;gap:4px">
                <span style="font-size:0.65rem;font-weight:700;letter-spacing:0.07em;text-transform:uppercase;color:#9B8C7A">Deuda activa</span>
                <div style="display:flex;align-items:baseline;gap:5px">
                    <span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2rem;font-weight:700;color:{{ $deudaTotal > 0 ? '#A6375A' : '#1E1407' }};line-height:1">{{ number_format($deudaTotal, 0) }}</span>
                    <span style="font-size:0.78rem;color:#9B8C7A">S/.</span>
                </div>
                <span style="font-size:0.7rem;color:{{ $deudaTotal > 0 ? '#A6375A' : '#9B8C7A' }};margin-top:4px">{{ $deudaTotal > 0 ? 'Estancias con saldo pendiente' : 'Sin deudas activas' }}</span>
            </div>

        </div>

        {{-- Leyenda --}}
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:0.5rem;margin-bottom:0.875rem">
            <span style="font-size:0.68rem;font-weight:700;padding:3px 10px;border-radius:999px;background:#d6f0e2;color:#1e5c38;border:1px solid #b0ddc4">Noche</span>
            <span style="font-size:0.68rem;font-weight:700;padding:3px 10px;border-radius:999px;background:#d4e6f7;color:#1a3d6e;border:1px solid #a8cff0">Booking</span>
            <span style="font-size:0.68rem;font-weight:700;padding:3px 10px;border-radius:999px;background:#fef4cc;color:#7a5800;border:1px solid #D4AA6E">Horas</span>
            <span style="font-size:0.68rem;font-weight:700;padding:3px 10px;border-radius:999px;background:#fce4ec;color:#8c2240;border:1px solid #f0b3c7">Taxi</span>
            <span style="font-size:0.68rem;font-weight:700;padding:3px 10px;border-radius:999px;background:#fff;color:#4A3728;border:1.5px dashed #9B8C7A">Reserva (aún sin check-in)</span>
            <a href="{{ route('reservas.index') }}" style="font-size:0.72rem;font-weight:700;color:#2D5F8A;text-decoration:none;margin-left:auto">Ir a reservas →</a>
        </div>

        {{-- Calendario --}}
        <style>
            .cal-col-dia { min-width: calc((100vw - 18.5rem - 84px) / 7); }
            .cal-hab { width:84px;min-width:84px;position:sticky;left:0;z-index:10;border:1px solid #DDD0C0;padding:0 6px;text-align:center }
            .cal-seg { overflow:hidden;text-align:center;padding:0 6px;vertical-align:middle;cursor:pointer }
            .cal-seg-label { font-size:0.8rem;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;line-height:1.2 }
            .cal-seg-sub { font-size:0.66rem;opacity:0.7;margin-top:1px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis }
        </style>
        <div id="calendario-scroll" style="overflow-x:auto;overflow-y:auto;width:100%;max-width:calc(100vw - 4rem);max-height:calc(100vh - 280px);display:block;position:relative;border-radius:0.75rem;border:1px solid #DDD0C0;background:#FDFAF5">
            <table class="border-collapse" style="border-spacing:0">

                <thead style="position:sticky;top:0;z-index:30">
                    <tr>
                        <th class="cal-hab" style="background:#EDE3D4;z-index:31;padding:8px;font-size:0.65rem;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#9B8C7A">HAB</th>
                        @foreach($dias as $dia)
                            @php $isHoy = $dia->toDateString() === $hoyStr; @endphp
                            <th {{ $isHoy ? 'id=col-hoy' : '' }}
                                class="cal-col-dia"
                                style="background:{{ $isHoy ? '#fef4cc' : '#F5EFE6' }};border:1px solid #DDD0C0;text-align:center;padding:7px 4px">
                                <div style="color:#9B8C7A;font-size:0.65rem;font-weight:600;text-transform:uppercase;letter-spacing:0.05em">{{ $diasSem[$dia->dayOfWeek] }}</div>
                                <div style="font-weight:700;font-size:0.85rem;color:{{ $isHoy ? '#A07820' : '#4A3728' }};margin-top:1px">{{ $dia->format('d/m') }}</div>
                            </th>
                        @endforeach
                    </tr>
                </thead>

                <tbody>
                    @foreach($filas as $fila)
                        @php
                            $esHab  = $fila['clase'] === 'habitacion';
                            $altura = $esHab ? 54 : 46;
                            $segs   = collect($fila['segmentos'])->keyBy('offset');
                            $i      = 0;
                        @endphp
                        <tr>
                            <td class="cal-hab" style="height:{{ $altura }}px;background:{{ $esHab ? '#FDFAF5' : '#F1F5F9' }};{{ $esHab ? '' : 'border-color:#c5d0e0;' }}">
                                <div style="font-family:'Cormorant Garamond',serif;font-size:{{ $esHab ? '1.1rem' : '0.72rem' }};font-weight:700;color:{{ $esHab ? '#1E1407' : '#475569' }};line-height:1.1">{{ $fila['label'] }}</div>
                                @if($fila['sublabel'])
                                    <div style="font-size:0.56rem;color:#9B8C7A;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $fila['sublabel'] }}</div>
                                @endif
                            </td>

                            @while($i < $totalCols)
                                @if($segs->has($i))
                                    @php $s = $segs->get($i); @endphp
                                    <td colspan="{{ $s['span'] }}" class="cal-seg"
                                        style="height:{{ $altura }}px;background:{{ $s['bg'] }};border:1.5px {{ $s['dashed'] ? 'dashed' : 'solid' }} {{ $s['border'] }};opacity:{{ $s['opacity'] }}"
                                        title="{{ $s['title'] }}"
                                        @if($s['url']) onclick="window.location='{{ $s['url'] }}'" @endif
                                        onmouseover="this.style.opacity='0.75'" onmouseout="this.style.opacity='{{ $s['opacity'] }}'">
                                        <div class="cal-seg-label" style="color:{{ $s['text'] }}">{{ $s['clase'] === 'reserva' ? '⏳ ' : '' }}{{ $s['label'] }}</div>
                                        @if($s['sub'])
                                            <div class="cal-seg-sub" style="color:{{ $s['text'] }}">{{ $s['sub'] }}</div>
                                        @endif
                                    </td>
                                    @php $i += max(1, $s['span']); @endphp
                                @else
                                    <td class="cal-col-dia" style="height:{{ $altura }}px;border:1px solid {{ $esHab ? '#EDE3D4' : '#e2e8f0' }};background:{{ $esHab ? '#FDFAF5' : '#F8FAFC' }}"></td>
                                    @php $i++; @endphp
                                @endif
                            @endwhile
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

    </div>

    <script>
        // Centrar la columna de hoy. offsetLeft es estable (no depende del scroll
        // actual ni del header sticky, que es lo que descuadraba el cálculo viejo).
        function centrarHoy() {
            const hoy = document.getElementById('col-hoy');
            const cont = document.getElementById('calendario-scroll');
            if (!hoy || !cont) return;
            cont.scrollLeft = Math.max(0, hoy.offsetLeft - (cont.clientWidth / 2) + (hoy.offsetWidth / 2));
        }
        window.addEventListener('load', function () {
            centrarHoy();
            requestAnimationFrame(centrarHoy);
            setTimeout(centrarHoy, 250);
        });
    </script>

    {{-- Próximas llegadas (reservas reales) --}}
    <div style="margin-top:2rem;border-top:1px solid #DDD0C0;padding-top:1.75rem">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.5rem;margin-bottom:1rem">
            <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.25rem;font-weight:600;color:#1E1407;margin:0">
                Próximas llegadas
                <span style="font-size:0.78rem;font-weight:600;color:#9B8C7A;font-family:'DM Sans',sans-serif">({{ $proximasReservas->count() }} en los próximos 60 días)</span>
            </h2>
            <div style="display:flex;gap:0.5rem;flex-wrap:wrap">
                @if(($contadores['por_cerrar'] ?? 0) > 0)
                <a href="{{ route('reservas.index', ['tab' => 'por_cerrar']) }}"
                   style="font-size:0.72rem;font-weight:700;color:#8c2240;text-decoration:none;padding:5px 12px;border:1.5px solid #f0b3c7;border-radius:7px;background:#FDF0F4">
                    {{ $contadores['por_cerrar'] }} sin cerrar →
                </a>
                @endif
                @if(($contadores['sin_adelanto'] ?? 0) > 0)
                <a href="{{ route('reservas.index', ['tab' => 'sin_adelanto']) }}"
                   style="font-size:0.72rem;font-weight:700;color:#7a5800;text-decoration:none;padding:5px 12px;border:1.5px solid #D4AA6E;border-radius:7px;background:#FEF9EC">
                    {{ $contadores['sin_adelanto'] }} sin adelanto →
                </a>
                @endif
                <a href="{{ route('reservas.index') }}" style="font-size:0.72rem;font-weight:700;color:#2D5F8A;text-decoration:none;padding:5px 12px;border:1.5px solid #93B4D4;border-radius:7px">Ver todas →</a>
            </div>
        </div>

        @if($proximasReservas->isEmpty())
            <p style="font-size:0.85rem;color:#9B8C7A">No hay reservas activas para los próximos días.</p>
        @else
            <div class="g-card" style="overflow:hidden">
                <div style="overflow-x:auto">
                <table class="g-table">
                    <thead>
                        <tr>
                            <th>Llegada</th>
                            <th>Huésped</th>
                            <th>Tipo / Hab.</th>
                            <th style="text-align:center">Noches</th>
                            <th>Total</th>
                            <th>Por pagar</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($proximasReservas as $r)
                            @php
                                $ee = $r->estadoEnum();
                                $ec = $ee->color();
                                $porPagar = $r->por_pagar;
                                $esHoy = $r->fecha_llegada->isToday();
                            @endphp
                            <tr onclick="window.location='{{ route('reservas.show', $r) }}'" style="cursor:pointer"
                                onmouseover="this.style.background='#F5EFE6'" onmouseout="this.style.background=''">
                                <td>
                                    <span style="font-weight:600">{{ $r->fecha_llegada->format('d/m/Y') }}</span>
                                    <div style="font-size:0.68rem;color:#9B8C7A">
                                        {{ substr((string) $r->hora_llegada, 0, 5) }}
                                        @if($esHoy) · <span style="color:#1e5c38;font-weight:700">hoy</span> @endif
                                    </div>
                                </td>
                                <td style="font-weight:500">{{ $r->nombre_huesped }}</td>
                                <td>
                                    <span style="font-size:0.78rem;text-transform:capitalize">{{ $r->tipo_habitacion ? str_replace('_',' ',$r->tipo_habitacion) : '—' }}</span>
                                    <div style="font-size:0.66rem;color:{{ $r->habitacion ? '#9B8C7A' : '#A6375A' }}">{{ $r->habitacion ? 'Hab. ' . $r->habitacion->numero : 'sin asignar' }}</div>
                                </td>
                                <td style="text-align:center">{{ $r->noches }}</td>
                                <td>S/ {{ number_format($r->total, 2) }}</td>
                                <td>
                                    @if($porPagar > 0)
                                        <span style="font-weight:700;color:#8c2240">S/ {{ number_format($porPagar, 2) }}</span>
                                    @else
                                        <span style="font-weight:700;color:#1e5c38">Pagado</span>
                                    @endif
                                </td>
                                <td>
                                    <span style="font-size:0.65rem;font-weight:700;color:{{ $ec['c'] }};background:{{ $ec['bg'] }};border:1px solid {{ $ec['b'] }};padding:3px 8px;border-radius:999px;white-space:nowrap">{{ $ee->labelCorto() }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            </div>
        @endif
    </div>

</x-app-layout>

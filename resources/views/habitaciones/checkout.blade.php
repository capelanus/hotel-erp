<x-app-layout>
    <x-slot name="header">Check-out</x-slot>

    <div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.5rem">
        <div>
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Check-out</h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Haz clic en una habitación para ver el resumen y procesar la salida</p>
        </div>
        @if(!$habitacionesOcupadas->isEmpty())
            <span style="font-size:0.78rem;font-weight:600;background:#fce4ec;color:#8c2240;padding:4px 12px;border-radius:999px;border:1px solid #f0b3c7">
                {{ $habitacionesOcupadas->count() }} {{ $habitacionesOcupadas->count() === 1 ? 'habitación ocupada' : 'habitaciones ocupadas' }}
            </span>
        @endif
    </div>

    @if(session('success'))
        <div class="flash-success">{{ session('success') }}</div>
    @endif

    @if($habitacionesOcupadas->isEmpty())
        <div style="text-align:center;padding:4rem 1rem;background:#FDFAF5;border:1px dashed #DDD0C0;border-radius:0.875rem">
            <div style="width:56px;height:56px;background:#d6f0e2;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem">
                <svg width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="#1e5c38" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                </svg>
            </div>
            <p style="font-size:1rem;font-weight:600;color:#1e5c38">Todo libre</p>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:4px">No hay habitaciones ocupadas en este momento</p>
        </div>
    @else
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:0.875rem;margin-bottom:2.5rem;align-items:stretch">
            @foreach($habitacionesOcupadas as $habitacion)
                @php
                    $estancia = $habitacion->estanciaActiva;
                    $tipo = $estancia?->tipo_llegada;
                    $colors = [
                        'walkin'         => ['bg'=>'#e8f7ef','border'=>'#4a7c59','accent'=>'#3E7155','badge_bg'=>'#d6f0e2','badge_c'=>'#1e5c38'],
                        'noche_completa' => ['bg'=>'#e8f7ef','border'=>'#4a7c59','accent'=>'#3E7155','badge_bg'=>'#d6f0e2','badge_c'=>'#1e5c38'],
                        'booking'        => ['bg'=>'#e8f1fa','border'=>'#3b6fa0','accent'=>'#2D5F8A','badge_bg'=>'#d4e6f7','badge_c'=>'#1a3d6e'],
                        'taxi'           => ['bg'=>'#fbeef3','border'=>'#c4637c','accent'=>'#A6375A','badge_bg'=>'#fce4ec','badge_c'=>'#8c2240'],
                        'horas'          => ['bg'=>'#fef9ec','border'=>'#c4892a','accent'=>'#A07820','badge_bg'=>'#fef4cc','badge_c'=>'#7a5800'],
                        'cambio_hab'     => ['bg'=>'#FDFAF5','border'=>'#C5B8A4','accent'=>'#9B8C7A','badge_bg'=>'#EDE3D4','badge_c'=>'#4A3728'],
                    ];
                    $c = $colors[$tipo] ?? ['bg'=>'#FDFAF5','border'=>'#DDD0C0','accent'=>'#9B8C7A','badge_bg'=>'#EDE3D4','badge_c'=>'#4A3728'];
                @endphp

                @if($estancia)
                    @php
                        // ── Cálculos para el modal ──────────────────────────────
                        $ahoraLima   = \Carbon\Carbon::now('America/Lima');
                        $totalPagado = $estancia->pagos->sum('monto') ?: ($estancia->monto_cancelado ?? 0);
                        $deudaCliente = ($estancia->tipo_deuda === 'cliente_debe' && ($estancia->monto_deuda ?? 0) > 0)
                                        ? (float) $estancia->monto_deuda : 0;
                        $deudaHotel   = ($estancia->tipo_deuda === 'hotel_debe' && ($estancia->monto_deuda ?? 0) > 0)
                                        ? (float) $estancia->monto_deuda : 0;

                        // Late checkout: cuenta desde la salida pactada (fecha + hora), no
                        // desde el mediodía. Si compró tiempo adicional hasta las 22:00, no
                        // hay late hasta pasadas las 22:00.
                        $esLate   = false;
                        $horasLate = 0;
                        $lateFee  = 0;
                        if ($tipo !== 'horas' && $estancia->checkout_fecha) {
                            $salidaPactada = \Carbon\Carbon::parse(
                                substr((string) $estancia->getRawOriginal('checkout_fecha'), 0, 10) . ' '
                                . substr((string) ($estancia->getRawOriginal('checkout_hora') ?: '12:00'), 0, 5),
                                'America/Lima'
                            );
                            $esLate = $ahoraLima->gt($salidaPactada);
                            if ($esLate) {
                                $minLate   = (int) $salidaPactada->diffInMinutes($ahoraLima);
                                $horasLate = max(1, (int) ceil($minLate / 60));
                                $precioHora = 10.0;
                                $lateFee   = $horasLate * $precioHora;
                            }
                        }

                        $totalACobrar = $deudaCliente + $lateFee;

                        // Huésped que paga noche a noche: hasta qué día cubre lo pagado
                        // y cuánto es una noche, para cobrarla sin tocar la renovación.
                        $pagadoHasta  = $deudaCliente > 0 ? $estancia->pagadoHasta() : null;
                        $precioUnaNoche = $estancia->precioNocheReferencia();

                        // Precio estancia
                        $precioNoche   = (float) ($habitacion->precio_noche ?? 0);
                        $noches        = (int) ($estancia->noches ?? 0);
                        $precioTotal   = $precioNoche * $noches;

                        /* Noches que el huésped pagó y no va a dormir si se va hoy.
                           Si sale antes de su fecha de salida, el hotel puede
                           guardarle esas noches como crédito (máx. 45 días). */
                        $nochesSinUsar = 0;
                        if ($tipo !== 'horas' && $estancia->checkout_fecha) {
                            $nochesSinUsar = max(0, (int) \Carbon\Carbon::today('America/Lima')
                                ->diffInDays(\Carbon\Carbon::parse($estancia->checkout_fecha)->startOfDay(), false));
                            $nochesSinUsar = min($nochesSinUsar, max(0, $noches));
                        }
                        $montoSugeridoGuardar = round($nochesSinUsar * $precioNoche, 2);
                        // Nunca más de lo que realmente pagó.
                        if ($montoSugeridoGuardar > $totalPagado) {
                            $montoSugeridoGuardar = round((float) $totalPagado, 2);
                        }

                        // Días en el hostel (para horas o info extra)
                        $checkinCarbon = \Carbon\Carbon::parse($estancia->checkin_fecha)->setTime(
                            ...explode(':', $estancia->checkin_hora ?? '00:00')
                        );
                        $durHoras = (int) $checkinCarbon->diffInHours($ahoraLima);

                        // Horas sin segundos, y fechas cortas para la tarjeta.
                        $hIn  = $estancia->checkin_hora ? substr($estancia->checkin_hora, 0, 5) : '—';
                        $hOut = substr($estancia->checkout_hora ?? '12:00', 0, 5);
                        $fIn  = \Carbon\Carbon::parse($estancia->checkin_fecha);
                        $fOut = $estancia->checkout_fecha ? \Carbon\Carbon::parse($estancia->checkout_fecha) : \Carbon\Carbon::today('America/Lima');
                        $hoyLima = \Carbon\Carbon::today('America/Lima');
                        $salidaVencida = $fOut->copy()->setTime(...array_map('intval', explode(':', $hOut)))->lt($ahoraLima);
                        // Contador hasta la salida: minutos que faltan (negativo si ya pasó).
                        $salidaDt = \Carbon\Carbon::parse($fOut->format('Y-m-d') . ' ' . $hOut, 'America/Lima');
                        $minFaltan = (int) floor(($salidaDt->getTimestamp() - $ahoraLima->getTimestamp()) / 60);
                        $durTexto = function (int $min) {
                            $min = abs($min);
                            $d = intdiv($min, 1440); $h = intdiv($min % 1440, 60); $m = $min % 60;
                            return $d > 0 ? "{$d} d {$h} h" : ($h > 0 ? "{$h} h {$m} min" : "{$m} min");
                        };
                        $contTexto = $minFaltan >= 0 ? 'Faltan ' . $durTexto($minFaltan) : 'Pasado hace ' . $durTexto($minFaltan);
                        // Verde con margen, ámbar en las últimas 2 h, rojo si ya pasó.
                        $contColor = $minFaltan < 0 ? ['#fce4ec', '#8c2240'] : ($minFaltan <= 120 ? ['#fef4cc', '#7a5800'] : ['#e6f4ec', '#1e5c38']);
                        $tipoLabel = ['walkin'=>'Walk-in','booking'=>'Booking','taxi'=>'Taxi','horas'=>'Horas','noche_completa'=>'Noche completa','cambio_hab'=>'Cambio hab.'][$tipo] ?? ucfirst($tipo ?? '—');
                        $diaCorto = fn ($d) => $d->isSameDay($hoyLima) ? 'Hoy' : ($d->isSameDay($hoyLima->copy()->addDay()) ? 'Mañana' : ($d->isSameDay($hoyLima->copy()->subDay()) ? 'Ayer' : $d->format('d/m')));
                        // Noche completa (solo horas): completa el precio de la noche.
                        $nocheCompletaPrecio = (float) config('tarifas.noche_completa');
                        $nocheCompletaDif    = max(0, round($nocheCompletaPrecio - (float) $totalPagado, 2));
                    @endphp

                    <div style="background:{{ $c['bg'] }};border:1.5px solid {{ $c['border'] }};border-top:4px solid {{ $c['accent'] }};border-radius:0.75rem;overflow:hidden;display:flex;flex-direction:column">
                        {{-- Cabecera: número, tipo y huésped --}}
                        <div style="padding:0.8rem 0.9rem 0.5rem">
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem">
                                <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.75rem;font-weight:700;color:#1E1407;line-height:1">
                                    {{ $habitacion->numero }}
                                </div>
                                <span style="font-size:0.65rem;font-weight:700;background:{{ $c['badge_bg'] }};color:{{ $c['badge_c'] }};padding:3px 8px;border-radius:999px;white-space:nowrap">
                                    {{ $tipoLabel }}
                                </span>
                            </div>
                            <div style="margin-top:0.45rem;font-size:0.8rem;font-weight:600;color:#4A3728;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;min-height:1.1rem">
                                <a href="{{ route('estancias.detalle', $estancia->id) }}" style="color:#4A3728;text-decoration:none" onmouseover="this.style.color='#B8935A'" onmouseout="this.style.color='#4A3728'">{{ $estancia->cliente?->nombre ?? '—' }}</a>
                            </div>
                        </div>

                        {{-- Entrada / salida --}}
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1px;background:{{ $c['border'] }}33;border-top:1px solid {{ $c['border'] }}55;border-bottom:1px solid {{ $c['border'] }}55">
                            <div style="background:rgba(255,255,255,0.55);padding:0.45rem 0.9rem">
                                <div style="font-size:0.58rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.05em">Check-in</div>
                                <div style="font-size:0.85rem;font-weight:700;color:#1E1407;line-height:1.2">{{ $hIn }}</div>
                                <div style="font-size:0.65rem;color:#6B5744">{{ $diaCorto($fIn) }}</div>
                            </div>
                            <div style="background:rgba(255,255,255,0.55);padding:0.45rem 0.9rem;border-left:1px solid {{ $c['border'] }}55">
                                <div style="font-size:0.58rem;font-weight:700;color:{{ $salidaVencida ? '#8c2240' : '#9B8C7A' }};text-transform:uppercase;letter-spacing:0.05em">Check-out</div>
                                <div style="font-size:0.85rem;font-weight:700;color:{{ $salidaVencida ? '#8c2240' : '#1E1407' }};line-height:1.2">{{ $hOut }}</div>
                                <div style="font-size:0.65rem;color:{{ $salidaVencida ? '#8c2240' : '#6B5744' }}">{{ $diaCorto($fOut) }}{{ $salidaVencida ? ' · vencido' : '' }}</div>
                            </div>
                        </div>

                        {{-- Contador hasta la salida (se actualiza solo cada minuto) --}}
                        <div class="co-cont" data-salida="{{ $salidaDt->getTimestamp() }}"
                             style="margin:0.5rem 0.9rem 0;padding:5px 8px;border-radius:6px;text-align:center;font-size:0.76rem;font-weight:700;font-variant-numeric:tabular-nums;background:{{ $contColor[0] }};color:{{ $contColor[1] }}">
                            ⏳ {{ $contTexto }}
                        </div>

                        {{-- Dinero y avisos --}}
                        <div style="padding:0.55rem 0.9rem 0.6rem;flex:1">
                            <div style="display:flex;justify-content:space-between;align-items:baseline">
                                <span style="font-size:0.62rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.05em">Pagado</span>
                                <span style="font-size:0.88rem;font-weight:700;color:#1E1407">S/. {{ number_format($totalPagado, 2) }}</span>
                            </div>
                            @if($tipo !== 'horas' && $noches > 0)
                                <div style="font-size:0.65rem;color:#6B5744;margin-top:1px;text-align:right">{{ $noches }} noche{{ $noches !== 1 ? 's' : '' }}</div>
                            @elseif($tipo === 'horas')
                                <div style="font-size:0.65rem;color:#6B5744;margin-top:1px;text-align:right">{{ $durHoras }} h en el cuarto</div>
                            @endif
                            <div style="display:flex;flex-wrap:wrap;gap:4px;margin-top:0.4rem">
                                @if($esLate)
                                    <span style="font-size:0.65rem;font-weight:700;color:#8c2240;background:#fce4ec;padding:2px 6px;border-radius:4px">⏰ Late +{{ $horasLate }}h · S/. {{ number_format($lateFee, 2) }}</span>
                                @endif
                                @if($deudaCliente > 0)
                                    <span style="font-size:0.65rem;font-weight:700;color:#7a5800;background:#fef4cc;padding:2px 6px;border-radius:4px">Debe S/. {{ number_format($deudaCliente, 2) }}{{ $pagadoHasta ? ' · pagado hasta el ' . $pagadoHasta->format('d/m') : '' }}</span>
                                @endif
                            </div>
                        </div>

                        {{-- Acciones --}}
                        <div style="display:flex;flex-direction:column;gap:6px;padding:0 0.75rem 0.6rem">
                            <button type="button"
                                    onclick="document.getElementById('modal-co-{{ $estancia->id }}').style.display='flex'"
                                    style="width:100%;background:{{ $c['accent'] }};color:#fff;font-size:0.75rem;font-weight:700;padding:9px 6px;border-radius:6px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif;touch-action:manipulation"
                                    onmouseover="this.style.opacity='0.85'" onmouseout="this.style.opacity='1'">
                                Check-out
                            </button>
                            @if($tipo !== 'horas')
                            <button type="button"
                                    onclick="document.getElementById('modal-ta-{{ $estancia->id }}').style.display='flex'"
                                    style="width:100%;background:#eef4fb;color:#1a3d6e;font-size:0.75rem;font-weight:700;padding:9px 6px;border-radius:6px;border:1px solid #93B4D4;cursor:pointer;font-family:'DM Sans',sans-serif;touch-action:manipulation"
                                    onmouseover="this.style.background='#ddeaf7'" onmouseout="this.style.background='#eef4fb'">
                                ⏱ Tiempo adicional
                            </button>
                            <button type="button"
                                    onclick="document.getElementById('modal-rn-{{ $estancia->id }}').style.display='flex'"
                                    style="width:100%;background:{{ $salidaVencida ? '#3E7155' : '#e8f7ef' }};color:{{ $salidaVencida ? '#fff' : '#1e5c38' }};font-size:0.75rem;font-weight:700;padding:9px 6px;border-radius:6px;border:1px solid #b0ddc4;cursor:pointer;font-family:'DM Sans',sans-serif;touch-action:manipulation"
                                    onmouseover="this.style.opacity='0.85'" onmouseout="this.style.opacity='1'">
                                🔁 Renovar{{ $salidaVencida ? ' (se queda)' : '' }}
                            </button>
                            @else
                            <button type="button"
                                    onclick="document.getElementById('modal-ah-{{ $estancia->id }}').style.display='flex'"
                                    style="width:100%;background:#fef9ec;color:#7a5800;font-size:0.75rem;font-weight:700;padding:9px 6px;border-radius:6px;border:1px solid #D4AA6E;cursor:pointer;font-family:'DM Sans',sans-serif;touch-action:manipulation"
                                    onmouseover="this.style.background='#fef4cc'" onmouseout="this.style.background='#fef9ec'">
                                + Añadir horas
                            </button>
                            <button type="button"
                                    onclick="document.getElementById('modal-nc-{{ $estancia->id }}').style.display='flex'"
                                    style="width:100%;background:#e8f7ef;color:#1e5c38;font-size:0.75rem;font-weight:700;padding:9px 6px;border-radius:6px;border:1px solid #b0ddc4;cursor:pointer;font-family:'DM Sans',sans-serif;touch-action:manipulation"
                                    onmouseover="this.style.background='#d6f0e2'" onmouseout="this.style.background='#e8f7ef'">
                                🌙 Noche completa{{ $nocheCompletaDif > 0 ? ' · +S/. ' . number_format($nocheCompletaDif, 2) : '' }}
                            </button>
                            @endif
                            @if($deudaCliente > 0)
                            <button type="button"
                                    onclick="document.getElementById('modal-cd-{{ $estancia->id }}').style.display='flex'"
                                    style="width:100%;background:#fef4cc;color:#7a5800;font-size:0.75rem;font-weight:700;padding:9px 6px;border-radius:6px;border:1.5px solid #D4AA6E;cursor:pointer;font-family:'DM Sans',sans-serif;touch-action:manipulation"
                                    onmouseover="this.style.background='#fde68a'" onmouseout="this.style.background='#fef4cc'">
                                💰 Cobrar deuda S/. {{ number_format($deudaCliente, 2) }}
                            </button>
                            @endif
                            <form action="{{ route('habitaciones.mantenimientoHuesped', $habitacion) }}" method="POST"
                                  onsubmit="return confirm('¿Solicitar mantenimiento para Hab. {{ $habitacion->numero }}?')">
                                @csrf
                                <button type="submit"
                                        style="width:100%;background:#ffeee8;color:#7a2600;font-size:0.75rem;font-weight:700;padding:9px 6px;border-radius:6px;border:1px solid #f0a68a;cursor:pointer;font-family:'DM Sans',sans-serif;touch-action:manipulation"
                                        onmouseover="this.style.background='#ffd9cc'" onmouseout="this.style.background='#ffeee8'">
                                    Mantenimiento
                                </button>
                            </form>
                        </div>

                        {{-- Observaciones sobre el huésped (se guardan solas) --}}
                        <div style="padding:0.5rem 0.75rem 0.75rem;border-top:1px dashed {{ $c['border'] }}77">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:3px">
                                <label for="obs-{{ $estancia->id }}" style="font-size:0.6rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.05em">Observaciones</label>
                                <span id="obs-estado-{{ $estancia->id }}" style="font-size:0.6rem;color:#9B8C7A"></span>
                            </div>
                            <textarea id="obs-{{ $estancia->id }}" rows="2" maxlength="2000"
                                      placeholder="Notas sobre el huésped…"
                                      data-url="{{ route('estancias.observaciones', $estancia->id) }}"
                                      onchange="guardarObs(this, '{{ $estancia->id }}')"
                                      style="width:100%;box-sizing:border-box;resize:vertical;min-height:44px;padding:6px 8px;border:1px solid {{ $c['border'] }}88;border-radius:6px;font-size:0.75rem;font-family:'DM Sans',sans-serif;background:rgba(255,255,255,0.7);color:#1E1407">{{ $estancia->observaciones }}</textarea>
                        </div>
                    </div>

                    {{-- ── MODAL CHECK-OUT ─────────────────────────────────── --}}
                    <div id="modal-co-{{ $estancia->id }}"
                         style="display:none;position:fixed;inset:0;background:rgba(30,20,7,0.55);z-index:900;align-items:center;justify-content:center;padding:1rem"
                         onclick="if(event.target===this)this.style.display='none'">
                        <div style="background:#FDFAF5;border-radius:1rem;width:100%;max-width:480px;max-height:92vh;overflow-y:auto;box-shadow:0 24px 64px rgba(0,0,0,0.35)">

                            {{-- Header modal --}}
                            <div style="display:flex;align-items:center;justify-content:space-between;padding:1.1rem 1.25rem 0.75rem;border-bottom:1px solid #EDE3D4">
                                <div style="display:flex;align-items:center;gap:0.6rem">
                                    <span style="font-family:'Cormorant Garamond',serif;font-size:1.5rem;font-weight:700;color:#1E1407">
                                        Hab. {{ $habitacion->numero }}
                                    </span>
                                    <span style="font-size:0.65rem;font-weight:700;background:{{ $c['badge_bg'] }};color:{{ $c['badge_c'] }};padding:2px 8px;border-radius:999px">
                                        {{ ['walkin'=>'Walk-in','booking'=>'Booking','taxi'=>'Taxi','horas'=>'Horas','noche_completa'=>'Noche completa','cambio_hab'=>'Cambio hab.'][$tipo] ?? ucfirst($tipo ?? '—') }}
                                    </span>
                                </div>
                                <button onclick="document.getElementById('modal-co-{{ $estancia->id }}').style.display='none'"
                                        style="background:none;border:none;font-size:1.4rem;cursor:pointer;color:#9B8C7A;line-height:1;padding:0 4px">×</button>
                            </div>

                            <div style="padding:1.25rem">

                                {{-- Huésped --}}
                                @if($tipo !== 'horas')
                                <div style="background:#F5EFE6;border-radius:0.625rem;padding:0.75rem 1rem;margin-bottom:1rem">
                                    <div style="font-size:0.7rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.3rem">Huésped</div>
                                    <div style="font-size:1rem;font-weight:700;color:#1E1407">{{ $estancia->cliente?->nombre ?? '—' }}</div>
                                    <div style="font-size:0.78rem;color:#6B5744;margin-top:2px">{{ $estancia->num_huespedes ?? 1 }} {{ ($estancia->num_huespedes ?? 1) === 1 ? 'persona' : 'personas' }}</div>
                                </div>
                                @endif

                                {{-- Fechas y duración --}}
                                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.5rem;margin-bottom:1rem">
                                    <div style="background:#fff;border:1px solid #DDD0C0;border-radius:0.5rem;padding:0.6rem 0.75rem">
                                        <div style="font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;margin-bottom:2px">Entrada</div>
                                        <div style="font-size:0.82rem;font-weight:600;color:#1E1407">
                                            {{ \Carbon\Carbon::parse($estancia->checkin_fecha)->format('d/m/Y') }}
                                        </div>
                                        <div style="font-size:0.72rem;color:#6B5744">{{ $hIn }}</div>
                                    </div>
                                    <div style="background:#fff;border:1px solid #DDD0C0;border-radius:0.5rem;padding:0.6rem 0.75rem">
                                        <div style="font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;margin-bottom:2px">Salida pactada</div>
                                        <div style="font-size:0.82rem;font-weight:600;color:#1E1407">
                                            {{ $estancia->checkout_fecha ? \Carbon\Carbon::parse($estancia->checkout_fecha)->format('d/m/Y') : 'Hoy' }}
                                        </div>
                                        <div style="font-size:0.72rem;color:#6B5744">{{ $hOut }}</div>
                                    </div>
                                </div>

                                @if($estancia->observaciones)
                                <div style="background:#FEF9EC;border:1px solid #D4AA6E;border-radius:0.5rem;padding:0.5rem 0.75rem;margin-bottom:1rem">
                                    <div style="font-size:0.62rem;font-weight:700;color:#7a5800;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:2px">Observaciones</div>
                                    <div style="font-size:0.78rem;color:#4A3728;white-space:pre-line">{{ $estancia->observaciones }}</div>
                                </div>
                                @endif

                                {{-- Resumen económico --}}
                                <div style="border:1.5px solid #DDD0C0;border-radius:0.625rem;overflow:hidden;margin-bottom:1rem">
                                    <div style="background:#F5EFE6;padding:0.45rem 0.875rem;font-size:0.68rem;font-weight:700;color:#6B5744;text-transform:uppercase;letter-spacing:0.05em">
                                        Resumen de la estadía
                                    </div>
                                    <div style="padding:0.75rem 0.875rem;display:flex;flex-direction:column;gap:0.45rem">

                                        @if($tipo === 'horas')
                                            <div style="display:flex;justify-content:space-between;font-size:0.82rem">
                                                <span style="color:#6B5744">Servicio por horas ({{ $durHoras }}h aprox.)</span>
                                                <span style="font-weight:600;color:#1E1407">S/. {{ number_format($totalPagado, 2) }}</span>
                                            </div>
                                        @else
                                            @php
                                                $precioPrimeraNoche = (float) ($estancia->precio_primera_noche ?? 0);
                                                $tieneWalkinRate    = $precioPrimeraNoche > 0 && $precioPrimeraNoche != $precioNoche;
                                            @endphp
                                            @if($tieneWalkinRate)
                                                <div style="display:flex;justify-content:space-between;font-size:0.82rem">
                                                    <span style="color:#6B5744">1ª noche (walk-in)</span>
                                                    <span style="font-weight:600;color:#1E1407">S/. {{ number_format($precioPrimeraNoche, 2) }}</span>
                                                </div>
                                                @if($noches > 1)
                                                <div style="display:flex;justify-content:space-between;font-size:0.82rem">
                                                    <span style="color:#6B5744">{{ $noches - 1 }} noche{{ ($noches - 1) !== 1 ? 's' : '' }} × S/. {{ number_format($precioNoche, 2) }}</span>
                                                    <span style="font-weight:600;color:#1E1407">S/. {{ number_format(($noches - 1) * $precioNoche, 2) }}</span>
                                                </div>
                                                @endif
                                            @elseif($precioTotal > 0)
                                                <div style="display:flex;justify-content:space-between;font-size:0.82rem">
                                                    <span style="color:#6B5744">{{ $noches }} noche{{ $noches !== 1 ? 's' : '' }} × S/. {{ number_format($precioNoche, 2) }}</span>
                                                    <span style="font-weight:600;color:#1E1407">S/. {{ number_format($precioTotal, 2) }}</span>
                                                </div>
                                            @endif
                                        @endif

                                        @if($totalPagado > 0)
                                        <div style="display:flex;justify-content:space-between;font-size:0.82rem;padding-top:0.35rem;border-top:1px solid #EDE3D4">
                                            <span style="color:#1e5c38">✓ Ya cobrado</span>
                                            <span style="font-weight:600;color:#1e5c38">S/. {{ number_format($totalPagado, 2) }}</span>
                                        </div>
                                        @foreach($estancia->pagos as $pago)
                                        <div style="display:flex;justify-content:space-between;font-size:0.72rem;color:#9B8C7A;padding-left:0.75rem">
                                            <span>
                                                {{ ['efectivo'=>'Efectivo','yape_plin'=>'Yape/Plin','pos'=>'POS','transferencia'=>'Transferencia'][$pago->metodo_pago] ?? $pago->metodo_pago }}
                                                · {{ $pago->created_at->format('d/m H:i') }}
                                                @if($pago->esNocheGuardada())
                                                    <span style="color:#7a5800;font-weight:700">· noche guardada</span>
                                                @elseif($pago->esAbonoReserva())
                                                    <span style="color:#2D5F8A;font-weight:700">· adelanto de reserva</span>
                                                @endif
                                            </span>
                                            <span>S/. {{ number_format($pago->monto, 2) }}</span>
                                        </div>
                                        @endforeach
                                        @endif

                                        @if($deudaCliente > 0)
                                        <div style="display:flex;justify-content:space-between;font-size:0.82rem;padding-top:0.35rem;border-top:1px solid #EDE3D4">
                                            <span style="color:#8c2240;font-weight:600">⚠ Deuda registrada</span>
                                            <span style="font-weight:700;color:#8c2240">S/. {{ number_format($deudaCliente, 2) }}</span>
                                        </div>
                                        @endif

                                        @if($deudaHotel > 0)
                                        <div style="display:flex;justify-content:space-between;font-size:0.82rem;padding-top:0.35rem;border-top:1px solid #EDE3D4">
                                            <span style="color:#1a3d6e">Hotel debe devolución</span>
                                            <span style="font-weight:600;color:#1a3d6e">S/. {{ number_format($deudaHotel, 2) }}</span>
                                        </div>
                                        @endif

                                    </div>
                                </div>

                                {{-- Late checkout --}}
                                @if($esLate)
                                <div style="background:#fce4ec;border:1.5px solid #f0b3c7;border-radius:0.625rem;padding:0.75rem 0.875rem;margin-bottom:1rem">
                                    <div style="display:flex;align-items:center;gap:0.4rem;margin-bottom:0.3rem">
                                        <span style="font-size:0.95rem">⏰</span>
                                        <span style="font-size:0.82rem;font-weight:700;color:#8c2240">Late check-out — {{ $horasLate }}h después de las {{ $hOut }}</span>
                                    </div>
                                    <div style="font-size:0.78rem;color:#8c2240">
                                        Hora actual: {{ $ahoraLima->format('H:i') }} · Tarifa: S/. 10.00/h
                                    </div>
                                    <div style="margin-top:0.4rem;font-size:0.88rem;font-weight:700;color:#8c2240">
                                        Cargo estimado: S/. {{ number_format($lateFee, 2) }}
                                    </div>
                                </div>
                                @endif

                                {{-- Total a cobrar --}}
                                @if($totalACobrar > 0)
                                <div style="background:{{ $esLate ? '#fce4ec' : '#fef4cc' }};border:2px solid {{ $esLate ? '#f0b3c7' : '#D4AA6E' }};border-radius:0.625rem;padding:0.75rem 0.875rem;margin-bottom:1rem;display:flex;justify-content:space-between;align-items:center">
                                    <span style="font-size:0.85rem;font-weight:700;color:{{ $esLate ? '#8c2240' : '#7a5800' }}">Total a cobrar ahora</span>
                                    <span style="font-size:1.15rem;font-weight:800;color:{{ $esLate ? '#8c2240' : '#7a5800' }}">S/. {{ number_format($totalACobrar, 2) }}</span>
                                </div>
                                @endif

                                {{-- Formulario checkout --}}
                                <form action="{{ route('estancias.checkout', $estancia->id) }}" method="POST">
                                    @csrf

                                    @if($totalACobrar > 0 || $esLate)
                                    <div style="margin-bottom:1rem">
                                        <div style="font-size:0.72rem;font-weight:700;color:#6B5744;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.5rem">
                                            Registrar cobro al checkout (opcional)
                                        </div>
                                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.5rem">
                                            <div>
                                                <label style="font-size:0.75rem;color:#6B5744;display:block;margin-bottom:3px">Monto S/.</label>
                                                <input type="number" name="pago_checkout" step="0.01" min="0"
                                                       value="{{ number_format($totalACobrar, 2, '.', '') }}"
                                                       style="width:100%;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:6px;font-size:0.85rem;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box">
                                            </div>
                                            <div>
                                                <label style="font-size:0.75rem;color:#6B5744;display:block;margin-bottom:3px">Método</label>
                                                <select name="metodo_pago_checkout"
                                                        style="width:100%;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:6px;font-size:0.85rem;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box">
                                                    <option value="">— sin cobro —</option>
                                                    <option value="efectivo">Efectivo</option>
                                                    <option value="yape_plin">Yape / Plin</option>
                                                    <option value="pos">POS / Tarjeta</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    @else
                                    <input type="hidden" name="pago_checkout" value="0">
                                    @endif

                                    {{-- Se va antes: guardarle la noche que ya pagó --}}
                                    @if($nochesSinUsar > 0 && $totalPagado > 0)
                                    <div style="background:#FEF4CC;border:1.5px solid #D4AA6E;border-radius:0.625rem;padding:0.75rem 0.875rem;margin-bottom:1rem">
                                        <label style="display:flex;align-items:flex-start;gap:0.5rem;cursor:pointer">
                                            <input type="checkbox" name="guardar_noches" value="1"
                                                   onchange="document.getElementById('ng-box-{{ $estancia->id }}').style.display = this.checked ? 'block' : 'none'"
                                                   style="margin-top:3px;width:16px;height:16px;flex-shrink:0;accent-color:#7a5800">
                                            <span>
                                                <span style="font-size:0.82rem;font-weight:700;color:#7a5800">Se va antes — guardarle la noche</span>
                                                <span style="display:block;font-size:0.75rem;color:#7a5800;margin-top:2px">
                                                    Le quedan {{ $nochesSinUsar }} noche{{ $nochesSinUsar > 1 ? 's' : '' }} pagada{{ $nochesSinUsar > 1 ? 's' : '' }}
                                                    sin usar. Queda como crédito en «Noches guardadas».
                                                </span>
                                            </span>
                                        </label>

                                        <div id="ng-box-{{ $estancia->id }}" style="display:none;margin-top:0.75rem;padding-top:0.75rem;border-top:1px solid #D4AA6E">
                                            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:0.5rem;margin-bottom:0.5rem">
                                                <div>
                                                    <label style="font-size:0.72rem;color:#7a5800;display:block;margin-bottom:3px">Noches</label>
                                                    <input type="number" name="noches_guardadas" min="1" max="{{ max(1, $noches) }}"
                                                           value="{{ max(1, $nochesSinUsar) }}"
                                                           style="width:100%;padding:7px 9px;border:1.5px solid #D4AA6E;border-radius:6px;font-size:0.82rem;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box">
                                                </div>
                                                <div>
                                                    <label style="font-size:0.72rem;color:#7a5800;display:block;margin-bottom:3px">Monto S/.</label>
                                                    <input type="number" name="monto_noches_guardadas" step="0.01" min="1"
                                                           value="{{ number_format(max(1, $montoSugeridoGuardar), 2, '.', '') }}"
                                                           style="width:100%;padding:7px 9px;border:1.5px solid #D4AA6E;border-radius:6px;font-size:0.82rem;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box">
                                                </div>
                                                <div>
                                                    <label style="font-size:0.72rem;color:#7a5800;display:block;margin-bottom:3px">Vence en (días)</label>
                                                    <input type="number" name="dias_noches_guardadas" min="1" max="45" value="45"
                                                           style="width:100%;padding:7px 9px;border:1.5px solid #D4AA6E;border-radius:6px;font-size:0.82rem;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box">
                                                </div>
                                            </div>
                                            <label style="font-size:0.72rem;color:#7a5800;display:block;margin-bottom:3px">Motivo</label>
                                            <input type="text" name="motivo_noches_guardadas" maxlength="200"
                                                   placeholder="Ej.: salió antes por viaje, se le guarda la noche"
                                                   style="width:100%;padding:7px 9px;border:1.5px solid #D4AA6E;border-radius:6px;font-size:0.82rem;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box">
                                            <p style="font-size:0.7rem;color:#7a5800;margin:0.5rem 0 0">
                                                Máximo 45 días. El dinero ya está en caja: al usarla no se vuelve a contar como ingreso.
                                            </p>
                                        </div>
                                    </div>
                                    @endif

                                    <div style="display:flex;gap:0.6rem">
                                        <button type="button"
                                                onclick="document.getElementById('modal-co-{{ $estancia->id }}').style.display='none'"
                                                style="flex:1;padding:10px;border:1.5px solid #DDD0C0;background:#fff;border-radius:8px;font-size:0.82rem;font-weight:600;color:#6B5744;cursor:pointer;font-family:'DM Sans',sans-serif">
                                            Cancelar
                                        </button>
                                        <button type="submit"
                                                style="flex:2;padding:10px;background:{{ $c['accent'] }};color:#fff;border:none;border-radius:8px;font-size:0.85rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif"
                                                onmouseover="this.style.opacity='0.85'" onmouseout="this.style.opacity='1'">
                                            Confirmar check-out
                                        </button>
                                    </div>
                                </form>

                            </div>
                        </div>
                    </div>
                    {{-- ── FIN MODAL CHECK-OUT ─────────────────────────────── --}}

                    {{-- ── MODAL RENOVAR (noches) ──────────────────────────── --}}
                    @if($tipo !== 'horas')
                    @php $precioRenov = $precioUnaNoche > 0 ? $precioUnaNoche : $precioNoche; @endphp
                    <div id="modal-rn-{{ $estancia->id }}"
                         style="display:none;position:fixed;inset:0;background:rgba(30,20,7,0.55);z-index:900;align-items:center;justify-content:center;padding:1rem"
                         onclick="if(event.target===this)this.style.display='none'">
                        <div style="background:#FDFAF5;border-radius:1rem;width:100%;max-width:400px;box-shadow:0 24px 64px rgba(0,0,0,0.35)">
                            <div style="display:flex;align-items:center;justify-content:space-between;padding:1.1rem 1.25rem 0.75rem;border-bottom:1px solid #EDE3D4">
                                <div>
                                    <span style="font-family:'Cormorant Garamond',serif;font-size:1.35rem;font-weight:700;color:#1E1407">🔁 Renovar noches</span>
                                    <div style="font-size:0.72rem;color:#9B8C7A;margin-top:1px">Hab. {{ $habitacion->numero }} — {{ $estancia->cliente?->nombre ?? '—' }}</div>
                                </div>
                                <button onclick="document.getElementById('modal-rn-{{ $estancia->id }}').style.display='none'"
                                        style="background:none;border:none;font-size:1.4rem;cursor:pointer;color:#9B8C7A;line-height:1;padding:0 4px">×</button>
                            </div>
                            <div style="padding:1.25rem">
                                <div style="background:#e8f7ef;border:1px solid #b0ddc4;border-radius:0.625rem;padding:0.75rem 1rem;margin-bottom:1.25rem">
                                    <div style="font-size:0.72rem;color:#1e5c38;font-weight:700;margin-bottom:4px">Salida actual</div>
                                    <div style="font-size:0.95rem;font-weight:700;color:{{ $salidaVencida ? '#8c2240' : '#1E1407' }}">
                                        {{ $fOut->format('d/m/Y') }} — {{ $hOut }}{{ $salidaVencida ? ' · ya pasó' : '' }}
                                    </div>
                                    <div style="font-size:0.72rem;color:#1e5c38;margin-top:3px">
                                        Nueva salida: <strong id="rn-nueva-{{ $estancia->id }}">{{ $fOut->copy()->addDay()->format('d/m/Y') }} — 12:00</strong>
                                        @if($salidaVencida) · el late check-out no se cobra: se queda la noche @endif
                                    </div>
                                </div>

                                <form action="{{ route('estancias.renovar', $estancia->id) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="tipo_llegada" value="{{ in_array($tipo, ['walkin', 'booking']) ? $tipo : 'walkin' }}">
                                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.6rem;margin-bottom:1rem">
                                        <div>
                                            <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:6px">Noches</label>
                                            <div style="display:flex;align-items:center;border:1.5px solid #b0ddc4;border-radius:8px;overflow:hidden;background:#fff">
                                                <button type="button" onclick="ajustarRenov('{{ $estancia->id }}', -1)"
                                                        style="padding:8px 12px;background:none;border:none;font-size:1.1rem;font-weight:700;color:#1e5c38;cursor:pointer">−</button>
                                                <input type="number" name="dias" id="rn-dias-{{ $estancia->id }}" value="1" min="1" max="30" readonly
                                                       data-precio="{{ $precioRenov }}" data-base="{{ $fOut->format('Y-m-d') }}"
                                                       style="width:40px;text-align:center;border:none;font-size:1rem;font-weight:700;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;outline:none">
                                                <button type="button" onclick="ajustarRenov('{{ $estancia->id }}', 1)"
                                                        style="padding:8px 12px;background:none;border:none;font-size:1.1rem;font-weight:700;color:#1e5c38;cursor:pointer">+</button>
                                            </div>
                                        </div>
                                        <div>
                                            <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:6px">Monto S/.</label>
                                            <input type="number" name="monto_adicional" id="rn-monto-{{ $estancia->id }}" step="0.01" min="0"
                                                   value="{{ number_format($precioRenov, 2, '.', '') }}"
                                                   style="width:100%;padding:9px 10px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:0.95rem;font-weight:700;font-family:'DM Sans',sans-serif;background:#fff;color:#1E1407;box-sizing:border-box">
                                            <div style="font-size:0.65rem;color:#9B8C7A;margin-top:3px">S/. {{ number_format($precioRenov, 2) }} por noche</div>
                                        </div>
                                    </div>

                                    <div style="margin-bottom:0.75rem">
                                        <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:6px">Método de pago</label>
                                        <select name="metodo_pago" id="rn-metodo-{{ $estancia->id }}"
                                                style="width:100%;padding:9px 10px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:0.85rem;font-family:'DM Sans',sans-serif;background:#fff;color:#1E1407">
                                            <option value="efectivo">Efectivo</option>
                                            <option value="yape_plin">Yape / Plin</option>
                                            <option value="pos">POS / Tarjeta</option>
                                        </select>
                                    </div>
                                    <label style="display:flex;align-items:center;gap:0.5rem;font-size:0.8rem;color:#7a5800;margin-bottom:1.25rem;cursor:pointer">
                                        <input type="checkbox" name="paga_despues" value="1"
                                               onchange="document.getElementById('rn-metodo-{{ $estancia->id }}').disabled = this.checked"
                                               style="width:16px;height:16px;accent-color:#7a5800">
                                        Lo paga después (queda como deuda)
                                    </label>

                                    <div style="display:flex;gap:0.6rem">
                                        <button type="button" onclick="document.getElementById('modal-rn-{{ $estancia->id }}').style.display='none'"
                                                style="flex:1;padding:10px;border:1.5px solid #DDD0C0;background:#fff;border-radius:8px;font-size:0.82rem;font-weight:600;color:#6B5744;cursor:pointer;font-family:'DM Sans',sans-serif">Cancelar</button>
                                        <button type="submit"
                                                style="flex:2;padding:10px;background:#3E7155;color:#fff;border:none;border-radius:8px;font-size:0.85rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif"
                                                onmouseover="this.style.opacity='0.85'" onmouseout="this.style.opacity='1'">Confirmar renovación</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @once
                    <script>
                    function ajustarRenov(id, delta) {
                        var input = document.getElementById('rn-dias-' + id);
                        var monto = document.getElementById('rn-monto-' + id);
                        var nueva = document.getElementById('rn-nueva-' + id);
                        var val = parseInt(input.value) + delta;
                        if (val < 1) val = 1;
                        if (val > 30) val = 30;
                        input.value = val;
                        monto.value = (val * (parseFloat(input.dataset.precio) || 0)).toFixed(2);
                        var d = new Date(input.dataset.base + 'T12:00:00');
                        d.setDate(d.getDate() + val);
                        var p = function (n) { return (n < 10 ? '0' : '') + n; };
                        nueva.textContent = p(d.getDate()) + '/' + p(d.getMonth() + 1) + '/' + d.getFullYear() + ' — 12:00';
                    }
                    </script>
                    @endonce
                    @endif
                    {{-- ── FIN MODAL RENOVAR ───────────────────────────────── --}}

                    {{-- ── MODAL TIEMPO ADICIONAL ──────────────────────────── --}}
                    @if($tipo !== 'horas')
                    @php $precioLate = 10.0; @endphp
                    <div id="modal-ta-{{ $estancia->id }}"
                         style="display:none;position:fixed;inset:0;background:rgba(30,20,7,0.55);z-index:900;align-items:center;justify-content:center;padding:1rem"
                         onclick="if(event.target===this)this.style.display='none'">
                        <div style="background:#FDFAF5;border-radius:1rem;width:100%;max-width:400px;box-shadow:0 24px 64px rgba(0,0,0,0.35)">

                            <div style="display:flex;align-items:center;justify-content:space-between;padding:1.1rem 1.25rem 0.75rem;border-bottom:1px solid #EDE3D4">
                                <div>
                                    <span style="font-family:'Cormorant Garamond',serif;font-size:1.35rem;font-weight:700;color:#1E1407">⏱ Tiempo adicional</span>
                                    <div style="font-size:0.72rem;color:#9B8C7A;margin-top:1px">Hab. {{ $habitacion->numero }} — {{ $estancia->cliente?->nombre ?? '—' }}</div>
                                </div>
                                <button onclick="document.getElementById('modal-ta-{{ $estancia->id }}').style.display='none'"
                                        style="background:none;border:none;font-size:1.4rem;cursor:pointer;color:#9B8C7A;line-height:1;padding:0 4px">×</button>
                            </div>

                            <div style="padding:1.25rem">
                                <div style="background:#EEF4FB;border:1px solid #93B4D4;border-radius:0.625rem;padding:0.75rem 1rem;margin-bottom:1.25rem">
                                    <div style="font-size:0.72rem;color:#1a3d6e;font-weight:700;margin-bottom:4px">Checkout actual</div>
                                    <div style="font-size:0.95rem;font-weight:700;color:#1E1407">
                                        {{ $estancia->checkout_fecha ? \Carbon\Carbon::parse($estancia->checkout_fecha)->format('d/m/Y') : 'Hoy' }}
                                        — {{ $hOut }}
                                    </div>
                                    <div style="font-size:0.72rem;color:#1a3d6e;margin-top:3px">
                                        Precio late checkout: S/. {{ number_format($precioLate, 2) }}/h
                                    </div>
                                </div>

                                <form action="{{ route('estancias.tiempoAdicional', $estancia->id) }}" method="POST"
                                      id="form-ta-{{ $estancia->id }}">
                                    @csrf

                                    <div style="margin-bottom:1rem">
                                        <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:6px">
                                            Horas adicionales
                                        </label>
                                        <div style="display:flex;align-items:center;gap:0.75rem">
                                            <div style="display:flex;align-items:center;border:1.5px solid #93B4D4;border-radius:8px;overflow:hidden;background:#fff">
                                                <button type="button"
                                                        onclick="ajustarHoras('{{ $estancia->id }}', -1)"
                                                        style="padding:8px 14px;background:none;border:none;font-size:1.1rem;font-weight:700;color:#1a3d6e;cursor:pointer">−</button>
                                                <input type="number" name="horas" id="horas-ta-{{ $estancia->id }}"
                                                       value="1" min="1" max="24" readonly
                                                       data-precio="{{ $precioLate }}"
                                                       style="width:48px;text-align:center;border:none;font-size:1rem;font-weight:700;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;outline:none">
                                                <button type="button"
                                                        onclick="ajustarHoras('{{ $estancia->id }}', 1)"
                                                        style="padding:8px 14px;background:none;border:none;font-size:1.1rem;font-weight:700;color:#1a3d6e;cursor:pointer">+</button>
                                            </div>
                                            <div style="font-size:0.82rem;color:#9B8C7A">horas</div>
                                        </div>
                                    </div>

                                    <div style="background:#fef4cc;border:1.5px solid #D4AA6E;border-radius:0.625rem;padding:0.6rem 0.875rem;margin-bottom:1rem;display:flex;justify-content:space-between;align-items:center">
                                        <span style="font-size:0.82rem;font-weight:600;color:#7a5800">Total a cobrar</span>
                                        <span id="total-ta-{{ $estancia->id }}" style="font-size:1.1rem;font-weight:800;color:#7a5800">
                                            S/. {{ number_format($precioLate, 2) }}
                                        </span>
                                    </div>

                                    <div style="margin-bottom:1.25rem">
                                        <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:6px">
                                            Método de pago
                                        </label>
                                        <select name="metodo_pago" required
                                                style="width:100%;padding:9px 10px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:0.85rem;font-family:'DM Sans',sans-serif;background:#fff;color:#1E1407">
                                            <option value="efectivo">Efectivo</option>
                                            <option value="yape_plin">Yape / Plin</option>
                                            <option value="pos">POS / Tarjeta</option>
                                        </select>
                                    </div>

                                    <div style="display:flex;gap:0.6rem">
                                        <button type="button"
                                                onclick="document.getElementById('modal-ta-{{ $estancia->id }}').style.display='none'"
                                                style="flex:1;padding:10px;border:1.5px solid #DDD0C0;background:#fff;border-radius:8px;font-size:0.82rem;font-weight:600;color:#6B5744;cursor:pointer;font-family:'DM Sans',sans-serif">
                                            Cancelar
                                        </button>
                                        <button type="submit"
                                                style="flex:2;padding:10px;background:#1a3d6e;color:#fff;border:none;border-radius:8px;font-size:0.85rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif"
                                                onmouseover="this.style.background='#122a52'" onmouseout="this.style.background='#1a3d6e'">
                                            Confirmar tiempo adicional
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    @once
                    <script>
                    function ajustarHoras(id, delta) {
                        var input  = document.getElementById('horas-ta-' + id);
                        var total  = document.getElementById('total-ta-' + id);
                        var precio = parseFloat(input.dataset.precio) || 0;
                        var val    = parseInt(input.value) + delta;
                        if (val < 1) val = 1;
                        if (val > 24) val = 24;
                        input.value = val;
                        total.textContent = 'S/. ' + (val * precio).toFixed(2);
                    }
                    </script>
                    @endonce
                    @endif
                    {{-- ── FIN MODAL TIEMPO ADICIONAL ──────────────────────── --}}

                    {{-- ── MODALES EXCLUSIVOS PARA HORAS ──────────────────── --}}
                    @if($tipo === 'horas')
                    @php $precioHoraExtra = 10.0; @endphp

                    {{-- Modal: Añadir horas --}}
                    <div id="modal-ah-{{ $estancia->id }}"
                         style="display:none;position:fixed;inset:0;background:rgba(30,20,7,0.55);z-index:900;align-items:center;justify-content:center;padding:1rem"
                         onclick="if(event.target===this)this.style.display='none'">
                        <div style="background:#FDFAF5;border-radius:1rem;width:100%;max-width:380px;box-shadow:0 24px 64px rgba(0,0,0,0.35)">
                            <div style="display:flex;align-items:center;justify-content:space-between;padding:1.1rem 1.25rem 0.75rem;border-bottom:1px solid #EDE3D4">
                                <div>
                                    <span style="font-family:'Cormorant Garamond',serif;font-size:1.35rem;font-weight:700;color:#1E1407">+ Añadir horas</span>
                                    <div style="font-size:0.72rem;color:#9B8C7A;margin-top:1px">Hab. {{ $habitacion->numero }} · S/. {{ number_format($precioHoraExtra, 2) }}/hora</div>
                                </div>
                                <button onclick="document.getElementById('modal-ah-{{ $estancia->id }}').style.display='none'"
                                        style="background:none;border:none;font-size:1.4rem;cursor:pointer;color:#9B8C7A;line-height:1;padding:0 4px">×</button>
                            </div>
                            <div style="padding:1.25rem">
                                <div style="background:#fef9ec;border:1px solid #D4AA6E;border-radius:0.625rem;padding:0.75rem 1rem;margin-bottom:1.25rem">
                                    <div style="font-size:0.72rem;color:#7a5800;font-weight:700;margin-bottom:4px">Checkout actual</div>
                                    <div style="font-size:0.95rem;font-weight:700;color:#1E1407">
                                        {{ $estancia->checkout_fecha ? \Carbon\Carbon::parse($estancia->checkout_fecha)->format('d/m/Y') : 'Hoy' }}
                                        — {{ $hOut }}
                                    </div>
                                </div>

                                <form action="{{ route('estancias.anadirHoras', $estancia->id) }}" method="POST">
                                    @csrf
                                    <div style="margin-bottom:1rem">
                                        <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:6px">Horas a añadir</label>
                                        <div style="display:flex;align-items:center;gap:0.75rem">
                                            <div style="display:flex;align-items:center;border:1.5px solid #D4AA6E;border-radius:8px;overflow:hidden;background:#fff">
                                                <button type="button" onclick="ajustarHorasExt('{{ $estancia->id }}', -1)"
                                                        style="padding:8px 14px;background:none;border:none;font-size:1.1rem;font-weight:700;color:#7a5800;cursor:pointer">−</button>
                                                <input type="number" name="horas" id="horas-ah-{{ $estancia->id }}"
                                                       value="1" min="1" max="24" readonly
                                                       data-precio="{{ $precioHoraExtra }}"
                                                       style="width:48px;text-align:center;border:none;font-size:1rem;font-weight:700;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;outline:none">
                                                <button type="button" onclick="ajustarHorasExt('{{ $estancia->id }}', 1)"
                                                        style="padding:8px 14px;background:none;border:none;font-size:1.1rem;font-weight:700;color:#7a5800;cursor:pointer">+</button>
                                            </div>
                                            <div style="font-size:0.82rem;color:#9B8C7A">horas</div>
                                        </div>
                                    </div>

                                    <div style="background:#fef4cc;border:1.5px solid #D4AA6E;border-radius:0.625rem;padding:0.6rem 0.875rem;margin-bottom:1rem;display:flex;justify-content:space-between;align-items:center">
                                        <span style="font-size:0.82rem;font-weight:600;color:#7a5800">Total a cobrar</span>
                                        <span id="total-ah-{{ $estancia->id }}" style="font-size:1.1rem;font-weight:800;color:#7a5800">S/. {{ number_format($precioHoraExtra, 2) }}</span>
                                    </div>

                                    <div style="margin-bottom:1.25rem">
                                        <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:6px">Método de pago</label>
                                        <select name="metodo_pago" required
                                                style="width:100%;padding:9px 10px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:0.85rem;font-family:'DM Sans',sans-serif;background:#fff;color:#1E1407">
                                            <option value="efectivo">Efectivo</option>
                                            <option value="yape_plin">Yape / Plin</option>
                                            <option value="pos">POS / Tarjeta</option>
                                        </select>
                                    </div>

                                    <div style="display:flex;gap:0.6rem">
                                        <button type="button" onclick="document.getElementById('modal-ah-{{ $estancia->id }}').style.display='none'"
                                                style="flex:1;padding:10px;border:1.5px solid #DDD0C0;background:#fff;border-radius:8px;font-size:0.82rem;font-weight:600;color:#6B5744;cursor:pointer;font-family:'DM Sans',sans-serif">Cancelar</button>
                                        <button type="submit"
                                                style="flex:2;padding:10px;background:#A07820;color:#fff;border:none;border-radius:8px;font-size:0.85rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif"
                                                onmouseover="this.style.background='#7a5800'" onmouseout="this.style.background='#A07820'">Confirmar horas</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    {{-- Modal: Noche completa --}}
                    <div id="modal-nc-{{ $estancia->id }}"
                         style="display:none;position:fixed;inset:0;background:rgba(30,20,7,0.55);z-index:900;align-items:center;justify-content:center;padding:1rem"
                         onclick="if(event.target===this)this.style.display='none'">
                        <div style="background:#FDFAF5;border-radius:1rem;width:100%;max-width:380px;box-shadow:0 24px 64px rgba(0,0,0,0.35)">
                            <div style="display:flex;align-items:center;justify-content:space-between;padding:1.1rem 1.25rem 0.75rem;border-bottom:1px solid #EDE3D4">
                                <div>
                                    <span style="font-family:'Cormorant Garamond',serif;font-size:1.35rem;font-weight:700;color:#1E1407">🌙 Noche completa</span>
                                    <div style="font-size:0.72rem;color:#9B8C7A;margin-top:1px">Hab. {{ $habitacion->numero }} · Convertir a walk-in</div>
                                </div>
                                <button onclick="document.getElementById('modal-nc-{{ $estancia->id }}').style.display='none'"
                                        style="background:none;border:none;font-size:1.4rem;cursor:pointer;color:#9B8C7A;line-height:1;padding:0 4px">×</button>
                            </div>
                            <div style="padding:1.25rem">
                                <div style="background:#e8f7ef;border:1.5px solid #b0ddc4;border-radius:0.625rem;padding:0.875rem 1rem;margin-bottom:1.25rem">
                                    <div style="font-size:0.78rem;font-weight:700;color:#1e5c38;margin-bottom:6px">El huésped se queda la noche entera</div>
                                    <div style="display:flex;justify-content:space-between;font-size:0.82rem;color:#2e5540;margin-bottom:3px">
                                        <span>Ya pagado (horas)</span>
                                        <span style="font-weight:600">S/. {{ number_format($totalPagado, 2) }}</span>
                                    </div>
                                    <div style="display:flex;justify-content:space-between;font-size:0.82rem;color:#2e5540;margin-bottom:3px">
                                        <span>Precio de la noche</span>
                                        <span style="font-weight:600">S/. {{ number_format($nocheCompletaPrecio, 2) }}</span>
                                    </div>
                                    <div style="display:flex;justify-content:space-between;font-size:0.82rem;color:#2e5540;margin-bottom:3px">
                                        <span>Diferencia a cobrar</span>
                                        <span style="font-weight:700">+ S/. {{ number_format($nocheCompletaDif, 2) }}</span>
                                    </div>
                                    <div style="border-top:1px solid #b0ddc4;padding-top:6px;margin-top:6px;display:flex;justify-content:space-between;font-size:0.9rem">
                                        <span style="font-weight:700;color:#1e5c38">Nuevo checkout</span>
                                        <span style="font-weight:700;color:#1e5c38">Mañana 12:00</span>
                                    </div>
                                </div>

                                <div style="background:#fef4cc;border:1.5px solid #D4AA6E;border-radius:0.625rem;padding:0.6rem 0.875rem;margin-bottom:1rem;display:flex;justify-content:space-between;align-items:center">
                                    <span style="font-size:0.82rem;font-weight:600;color:#7a5800">Cobrar ahora</span>
                                    <span style="font-size:1.1rem;font-weight:800;color:#7a5800">S/. {{ number_format($nocheCompletaDif, 2) }}</span>
                                </div>

                                <form action="{{ route('estancias.nocheCompleta', $estancia->id) }}" method="POST">
                                    @csrf
                                    @if($nocheCompletaDif <= 0)
                                    <p style="font-size:0.78rem;color:#1e5c38;margin:0 0 1rem">Con lo pagado por horas ya cubre la noche: no hay nada que cobrar.</p>
                                    @endif
                                    <div style="margin-bottom:1.25rem;{{ $nocheCompletaDif <= 0 ? 'display:none' : '' }}">
                                        <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:6px">Método de pago</label>
                                        <select name="metodo_pago" required
                                                style="width:100%;padding:9px 10px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:0.85rem;font-family:'DM Sans',sans-serif;background:#fff;color:#1E1407">
                                            <option value="efectivo">Efectivo</option>
                                            <option value="yape_plin">Yape / Plin</option>
                                            <option value="pos">POS / Tarjeta</option>
                                        </select>
                                    </div>

                                    <div style="display:flex;gap:0.6rem">
                                        <button type="button" onclick="document.getElementById('modal-nc-{{ $estancia->id }}').style.display='none'"
                                                style="flex:1;padding:10px;border:1.5px solid #DDD0C0;background:#fff;border-radius:8px;font-size:0.82rem;font-weight:600;color:#6B5744;cursor:pointer;font-family:'DM Sans',sans-serif">Cancelar</button>
                                        <button type="submit"
                                                style="flex:2;padding:10px;background:#3E7155;color:#fff;border:none;border-radius:8px;font-size:0.85rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif"
                                                onmouseover="this.style.opacity='0.85'" onmouseout="this.style.opacity='1'">Confirmar noche completa</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    @once
                    <script>
                    function ajustarHorasExt(id, delta) {
                        var input  = document.getElementById('horas-ah-' + id);
                        var total  = document.getElementById('total-ah-' + id);
                        var precio = parseFloat(input.dataset.precio) || 0;
                        var val    = parseInt(input.value) + delta;
                        if (val < 1) val = 1;
                        if (val > 24) val = 24;
                        input.value = val;
                        total.textContent = 'S/. ' + (val * precio).toFixed(2);
                    }
                    </script>
                    @endonce
                    @endif
                    {{-- ── FIN MODALES HORAS ─────────────────────────────── --}}

                    {{-- ── MODAL COBRAR DEUDA ──────────────────────────────── --}}
                    @if($deudaCliente > 0)
                    <div id="modal-cd-{{ $estancia->id }}"
                         style="display:none;position:fixed;inset:0;background:rgba(30,20,7,0.55);z-index:900;align-items:center;justify-content:center;padding:1rem"
                         onclick="if(event.target===this)this.style.display='none'">
                        <div style="background:#FDFAF5;border-radius:1rem;width:100%;max-width:380px;box-shadow:0 24px 64px rgba(0,0,0,0.35)">

                            <div style="display:flex;align-items:center;justify-content:space-between;padding:1.1rem 1.25rem 0.75rem;border-bottom:1px solid #EDE3D4">
                                <div>
                                    <span style="font-family:'Cormorant Garamond',serif;font-size:1.35rem;font-weight:700;color:#1E1407">💰 Cobrar deuda</span>
                                    <div style="font-size:0.72rem;color:#9B8C7A;margin-top:1px">Hab. {{ $habitacion->numero }} — {{ $estancia->cliente?->nombre ?? '—' }}</div>
                                </div>
                                <button onclick="document.getElementById('modal-cd-{{ $estancia->id }}').style.display='none'"
                                        style="background:none;border:none;font-size:1.4rem;cursor:pointer;color:#9B8C7A;line-height:1;padding:0 4px">×</button>
                            </div>

                            <div style="padding:1.25rem">
                                <div style="background:#fef4cc;border:1.5px solid #D4AA6E;border-radius:0.625rem;padding:0.75rem 1rem;margin-bottom:1.25rem">
                                    <div style="font-size:0.72rem;color:#7a5800;font-weight:700;margin-bottom:4px">Saldo pendiente</div>
                                    <div style="font-size:1.3rem;font-weight:800;color:#7a5800">S/. {{ number_format($deudaCliente, 2) }}</div>
                                    @if($pagadoHasta)
                                        <div style="font-size:0.72rem;color:#7a5800;margin-top:4px">
                                            Lo pagado cubre hasta el <strong>{{ $pagadoHasta->format('d/m') }}</strong>.
                                            Si paga día a día, cobra aquí la noche: no uses Renovar.
                                        </div>
                                    @endif
                                </div>

                                <form action="{{ route('estancias.cobrarDeuda', $estancia->id) }}" method="POST">
                                    @csrf
                                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.5rem;margin-bottom:1rem">
                                        <div>
                                            <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:6px">Monto S/.</label>
                                            <input type="number" name="monto" step="0.01" min="0.01" id="cd-monto-{{ $estancia->id }}"
                                                   value="{{ number_format($deudaCliente, 2, '.', '') }}"
                                                   style="width:100%;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:6px;font-size:0.9rem;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box">
                                        </div>
                                        <div>
                                            <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:6px">Método</label>
                                            <select name="metodo_pago"
                                                    style="width:100%;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:6px;font-size:0.85rem;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box">
                                                <option value="efectivo">Efectivo</option>
                                                <option value="yape_plin">Yape / Plin</option>
                                                <option value="pos">POS / Tarjeta</option>
                                            </select>
                                        </div>
                                    </div>
                                    @if($precioUnaNoche > 0 && $deudaCliente > $precioUnaNoche)
                                        <div style="display:flex;gap:0.4rem;margin:-0.4rem 0 1rem">
                                            <button type="button"
                                                    onclick="document.getElementById('cd-monto-{{ $estancia->id }}').value='{{ number_format($precioUnaNoche, 2, '.', '') }}'"
                                                    style="flex:1;padding:6px;border:1.5px solid #D4AA6E;background:#fff;border-radius:6px;font-size:0.72rem;font-weight:700;color:#7a5800;cursor:pointer;font-family:'DM Sans',sans-serif">
                                                1 noche · S/. {{ number_format($precioUnaNoche, 2) }}
                                            </button>
                                            <button type="button"
                                                    onclick="document.getElementById('cd-monto-{{ $estancia->id }}').value='{{ number_format($deudaCliente, 2, '.', '') }}'"
                                                    style="flex:1;padding:6px;border:1.5px solid #D4AA6E;background:#fff;border-radius:6px;font-size:0.72rem;font-weight:700;color:#7a5800;cursor:pointer;font-family:'DM Sans',sans-serif">
                                                Todo · S/. {{ number_format($deudaCliente, 2) }}
                                            </button>
                                        </div>
                                    @endif
                                    <div style="display:flex;gap:0.6rem">
                                        <button type="button"
                                                onclick="document.getElementById('modal-cd-{{ $estancia->id }}').style.display='none'"
                                                style="flex:1;padding:10px;border:1.5px solid #DDD0C0;background:#fff;border-radius:8px;font-size:0.82rem;font-weight:600;color:#6B5744;cursor:pointer;font-family:'DM Sans',sans-serif">
                                            Cancelar
                                        </button>
                                        <button type="submit"
                                                style="flex:2;padding:10px;background:#B8935A;color:#fff;border:none;border-radius:8px;font-size:0.85rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif"
                                                onmouseover="this.style.opacity='0.85'" onmouseout="this.style.opacity='1'">
                                            Registrar cobro
                                        </button>
                                    </div>
                                </form>
                            </div>

                        </div>
                    </div>
                    @endif
                    {{-- ── FIN MODAL COBRAR DEUDA ───────────────────────────── --}}

                @else
                    <div style="border:1.5px dashed #DDD0C0;border-radius:0.75rem;padding:1rem;opacity:0.5">
                        <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.75rem;font-weight:700;color:#9B8C7A">{{ $habitacion->numero }}</div>
                        <div style="font-size:0.72rem;color:#DDD0C0;margin-top:4px">Sin estancia</div>
                    </div>
                @endif
            @endforeach
        </div>
    @endif

    @once
    <script>
    // Contadores de salida: se recalculan cada 30 s sin recargar la página.
    function pintarContadores() {
        var ahora = Math.floor(Date.now() / 1000);
        document.querySelectorAll('.co-cont').forEach(function (el) {
            var min = Math.floor((parseInt(el.dataset.salida) - ahora) / 60), a = Math.abs(min);
            var d = Math.floor(a / 1440), h = Math.floor((a % 1440) / 60), m = a % 60;
            var t = d > 0 ? d + ' d ' + h + ' h' : (h > 0 ? h + ' h ' + m + ' min' : m + ' min');
            el.textContent = '⏳ ' + (min >= 0 ? 'Faltan ' + t : 'Pasado hace ' + t);
            var c = min < 0 ? ['#fce4ec', '#8c2240'] : (min <= 120 ? ['#fef4cc', '#7a5800'] : ['#e6f4ec', '#1e5c38']);
            el.style.background = c[0]; el.style.color = c[1];
        });
    }
    pintarContadores(); setInterval(pintarContadores, 30000);

    function guardarObs(ta, id) {
        var estado = document.getElementById('obs-estado-' + id);
        estado.textContent = 'Guardando…';
        fetch(ta.dataset.url, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'Accept': 'application/json',
                      'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').getAttribute('content')},
            body: JSON.stringify({observaciones: ta.value})
        }).then(function (r) { if (!r.ok) throw new Error(); return r.json(); })
          .then(function (d) { estado.textContent = 'Guardado ' + d.guardado; })
          .catch(function () { estado.textContent = 'No se guardó, reintenta'; estado.style.color = '#8c2240'; });
    }
    </script>
    @endonce

    {{-- Próximos checkouts --}}
    <div style="border-top:1px solid #DDD0C0;padding-top:1.75rem">
        <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.25rem;font-weight:600;color:#1E1407;margin-bottom:1rem">
            Próximas salidas <span style="font-size:0.9rem;font-weight:400;color:#9B8C7A;font-family:'DM Sans',sans-serif">(próximos 2 días)</span>
        </h2>

        @if($proximosCheckouts->isEmpty())
            <p style="font-size:0.85rem;color:#9B8C7A">No hay check-outs previstos en los próximos 2 días.</p>
        @else
            <div class="g-card" style="overflow:hidden">
                <table class="g-table">
                    <thead>
                        <tr>
                            <th>Hab.</th>
                            <th>Huésped</th>
                            <th>Fecha salida</th>
                            <th>Hora</th>
                            <th>Tipo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($proximosCheckouts as $e)
                            @php
                                $badgeClass = match($e->tipo_llegada) {
                                    'walkin','noche_completa' => 'badge-walkin',
                                    'booking'    => 'badge-booking',
                                    'taxi'       => 'badge-taxi',
                                    'horas'      => 'badge-horas',
                                    'cambio_hab' => 'badge-cambio-hab',
                                    default      => '',
                                };
                                $tipoLbl = ['walkin'=>'Walk-in','booking'=>'Booking','taxi'=>'Taxi','horas'=>'Horas','noche_completa'=>'Noche completa','cambio_hab'=>'Cambio hab.'][$e->tipo_llegada] ?? ucfirst($e->tipo_llegada ?? '');
                            @endphp
                            <tr>
                                <td><span style="font-family:'Cormorant Garamond',serif;font-size:1.05rem;font-weight:700;color:#1E1407">{{ $e->habitacion->numero ?? '-' }}</span></td>
                                <td style="font-weight:500"><a href="{{ route('estancias.detalle', $e->id) }}" style="color:#4A3728;text-decoration:none" onmouseover="this.style.color='#B8935A'" onmouseout="this.style.color='#4A3728'">{{ $e->cliente->nombre ?? '-' }}</a></td>
                                <td>{{ \Carbon\Carbon::parse($e->checkout_fecha)->format('d/m/Y') }}</td>
                                <td>{{ $e->checkout_hora ? substr($e->checkout_hora, 0, 5) : '-' }}</td>
                                <td><span class="type-badge {{ $badgeClass }}">{{ $tipoLbl }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

</x-app-layout>

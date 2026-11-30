<x-app-layout>
<x-slot name="header">Reserva — {{ $reserva->nombre_huesped }}</x-slot>

@php
    $estadoEnum   = $reserva->estadoEnum();
    $sc           = $estadoEnum->color();
    $esActiva     = $estadoEnum->esActiva();
    $puedeCheckin = $estadoEnum->puedeIrA(\App\Enums\EstadoReserva::Llego);
    $puedeNoShow  = $estadoEnum->puedeIrA(\App\Enums\EstadoReserva::NoShow);
    $puedeCancelar= $esActiva;
    $porPagar     = $reserva->por_pagar;
    $totalAbonado = $reserva->total_abonado;
    $abonosVivos  = $reserva->abonos->whereNull('destino')->sum('monto') ?: ($reserva->abonos->isEmpty() ? (float) $reserva->adelanto : 0);
    $gratis       = $reserva->puedeCancelarGratis();
    // El dinero solo se devuelve hasta 24 h antes del check-in; fuera de
    // plazo, solo administración puede hacer la excepción.
    $esAdmin          = auth()->user()?->rol === 'admin';
    $devolucionVencida = ! $gratis && $abonosVivos > 0;
    $sinCargoBloqueado = $devolucionVencida && ! $esAdmin;
    $formConError = old('_form');

    $metodoLabel = ['efectivo'=>'Efectivo','yape_plin'=>'Yape/Plin','pos'=>'POS','transferencia'=>'Transferencia'];
    $metodoColor = ['efectivo'=>'#3E7155','yape_plin'=>'#6B4FA0','pos'=>'#2D5F8A','transferencia'=>'#B8935A'];

    // Las plantillas de mensaje vienen de App\Services\ReservaMensajes
    $cancelacionLimite = $reserva->cancelacion_gratuita_hasta;
    $cancelacionFecha  = $cancelacionLimite->format('d/m/Y');
    $cancelacionHora   = $cancelacionLimite->format('H:i');
    $textoConfirmacion = $plantillas['confirmacion']['texto'];
@endphp

<style>
.rs-modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.55);z-index:1000;align-items:flex-start;justify-content:center;padding:2rem 1rem;overflow-y:auto}
.rs-modal>div{background:#FDFAF5;border-radius:1rem;padding:1.75rem;max-width:520px;width:100%;box-shadow:0 20px 60px rgba(0,0,0,0.25);margin:auto}
.rs-modal h2{font-family:'Cormorant Garamond',Georgia,serif;font-size:1.35rem;font-weight:700;color:#1E1407}
.rs-label{display:block;font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.07em;margin-bottom:4px}
.rs-input{width:100%;border:1.5px solid #DDD0C0;border-radius:7px;padding:9px 10px;font-size:0.9rem;font-family:'DM Sans',sans-serif;color:#1E1407;background:#fff;box-sizing:border-box}
.rs-input:focus{outline:none;border-color:#B8935A}
.rs-btn{padding:10px 16px;border:none;border-radius:7px;font-size:0.85rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif}
.rs-btn-soft{background:#EDE3D4;color:#4A3728}
.rs-btn-soft:hover{background:#DDD0C0}
.rs-act{flex:1;min-width:140px;padding:12px;border-radius:8px;font-size:0.85rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;border:1.5px solid transparent;display:flex;align-items:center;justify-content:center;gap:6px}
.rs-card-title{font-size:0.72rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:0.75rem}
.rs-kv{font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:3px}
</style>

<div style="max-width:720px">

    {{-- Header --}}
    <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:0.75rem">
        <div>
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:4px;flex-wrap:wrap">
                <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1">
                    {{ $reserva->nombre_huesped }}
                </h1>
                <span style="font-size:0.68rem;font-weight:700;background:{{ $sc['bg'] }};color:{{ $sc['c'] }};border:1px solid {{ $sc['b'] }};padding:4px 10px;border-radius:999px;text-transform:uppercase;letter-spacing:0.06em">
                    {{ $estadoEnum->label() }}
                </span>
                @if($reserva->origen === 'web')
                    <span title="Reservada por el huésped desde la web"
                          style="display:inline-flex;align-items:center;gap:3px;font-size:0.65rem;font-weight:800;letter-spacing:0.04em;padding:4px 10px;border-radius:999px;background:#FEF4CC;color:#8a5a10;border:1px solid #D4AA6E;text-transform:uppercase">
                        🌐 Web
                    </span>
                @else
                    <span title="Registrada por recepción · origen: {{ $reserva->origenLabel() }}"
                          style="display:inline-flex;align-items:center;gap:3px;font-size:0.65rem;font-weight:800;letter-spacing:0.04em;padding:4px 10px;border-radius:999px;background:#EAF1E4;color:#4A6B3A;border:1px solid #b7d1a8;text-transform:uppercase">
                        🛎️ {{ $reserva->origenLabel() }}
                    </span>
                @endif
            </div>
            <p style="font-size:0.82rem;color:#9B8C7A">
                Reserva #{{ $reserva->id }} · {{ $reserva->fecha_reserva->format('d/m/Y') }}
                @if($reserva->origen !== 'web')
                    · Atendió: {{ $reserva->atendidoPor?->nombre ?? '-' }}
                @endif
            </p>
            @if($reserva->codigo)
            <div style="display:inline-flex;align-items:center;gap:8px;margin-top:6px;background:#F5EFE6;border:1.5px solid #B8935A;border-radius:8px;padding:5px 12px">
                <span style="font-size:0.62rem;font-weight:700;letter-spacing:0.1em;text-transform:uppercase;color:#8a7a62">Código</span>
                <span id="rs-codigo" style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:1rem;font-weight:800;letter-spacing:2px;color:#1E1407">{{ $reserva->codigo }}</span>
                <button type="button" onclick="copiarCodigo(this)"
                        style="background:none;border:none;cursor:pointer;font-size:0.7rem;font-weight:700;color:#8a7a62;font-family:'DM Sans',sans-serif">Copiar</button>
            </div>
            @endif
        </div>
        <div style="display:flex;align-items:center;gap:0.625rem">
            <a href="{{ route('reservas.voucher', $reserva) }}" class="rs-btn"
               style="background:#B8935A;color:#fff;padding:7px 16px;font-size:0.78rem;text-decoration:none"
               title="PDF con el código y cómo llegar, para enviárselo por WhatsApp">⬇ Voucher PDF</a>
            @if($esActiva)
            <button onclick="abrirModal('editar-modal')" class="rs-btn rs-btn-soft" style="border:1.5px solid #DDD0C0;padding:7px 16px;font-size:0.78rem">✏️ Editar</button>
            @endif
            <a href="{{ route('reservas.index') }}" style="font-size:0.8rem;color:#9B8C7A;text-decoration:none">← Volver</a>
        </div>
    </div>

    @if(session('success'))
        <div class="flash-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div style="background:#fce4ec;border:1px solid #f0b3c7;color:#8c2240;padding:0.75rem 1rem;border-radius:8px;margin-bottom:1rem;font-size:0.875rem">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div style="background:#fce4ec;border:1px solid #f0b3c7;color:#8c2240;padding:0.75rem 1rem;border-radius:8px;margin-bottom:1rem;font-size:0.875rem">
            @foreach($errors->all() as $e) <div>• {{ $e }}</div> @endforeach
        </div>
    @endif

    {{-- Avisos de estado --}}
    @if($estadoEnum === \App\Enums\EstadoReserva::Solicitada && $reserva->fecha_limite_adelanto)
        <div style="background:{{ $reserva->fecha_limite_adelanto->isPast() ? '#fce4ec' : '#FEF9EC' }};border:1px solid {{ $reserva->fecha_limite_adelanto->isPast() ? '#f0b3c7' : '#E8D5A0' }};border-radius:8px;padding:0.625rem 0.875rem;margin-bottom:1rem;font-size:0.82rem;color:#4A3728">
            @if($reserva->fecha_limite_adelanto->isPast())
                ⚠️ <strong>Sin adelanto</strong> y el plazo venció el {{ $reserva->fecha_limite_adelanto->format('d/m/Y H:i') }}. Contacta al huésped o cancela.
            @else
                ⏳ Esperando adelanto hasta el <strong>{{ $reserva->fecha_limite_adelanto->format('d/m/Y H:i') }}</strong>.
            @endif
        </div>
    @endif
    @if($estadoEnum === \App\Enums\EstadoReserva::NoShow)
        <div style="background:#EDE3D4;border:1px solid #DDD0C0;border-radius:8px;padding:0.625rem 0.875rem;margin-bottom:1rem;font-size:0.82rem;color:#4A3728">
            🚫 Marcada como <strong>no-show</strong> el {{ $reserva->no_show_at?->format('d/m/Y H:i') }}. Si el huésped llega tarde, aún puedes hacer el check-in desde aquí.
        </div>
    @endif
    @if($estadoEnum->esCancelada())
        <div style="background:#fce4ec;border:1px solid #f0b3c7;border-radius:8px;padding:0.625rem 0.875rem;margin-bottom:1rem;font-size:0.82rem;color:#8c2240">
            ❌ {{ $estadoEnum->label() }} el {{ $reserva->cancelada_at?->format('d/m/Y H:i') }}{{ $reserva->motivo_cancelacion ? ' · ' . $reserva->motivo_cancelacion : '' }}
        </div>
    @endif
    @if($estadoEnum === \App\Enums\EstadoReserva::Llego && $reserva->estancia)
        <div style="background:#d6f0e2;border:1px solid #b0ddc4;border-radius:8px;padding:0.625rem 0.875rem;margin-bottom:1rem;font-size:0.82rem;color:#1e5c38">
            ✅ Check-in hecho · Hab. {{ $reserva->estancia->habitacion?->numero ?? '—' }} · estancia #{{ $reserva->estancia->id }}
            @if($reserva->cliente_id)
                · <a href="{{ route('clientes.historial', $reserva->cliente_id) }}" style="color:#1e5c38;font-weight:700">ver historial del huésped</a>
            @endif
        </div>
    @endif

    {{-- Detalles --}}
    <div class="g-card" style="padding:1.25rem;margin-bottom:1.25rem">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
            <div>
                <div class="rs-kv">Habitación</div>
                @if($reserva->habitacion)
                    <div style="font-family:'Cormorant Garamond',serif;font-size:1.5rem;font-weight:700;color:#1E1407">{{ $reserva->habitacion->numero }}</div>
                    <div style="font-size:0.75rem;color:#9B8C7A;text-transform:capitalize">{{ str_replace('_',' ',$reserva->habitacion->tipo) }}</div>
                @else
                    <div style="font-size:0.95rem;font-weight:700;color:#1E1407;text-transform:capitalize">{{ $reserva->tipo_habitacion ? str_replace('_',' ',$reserva->tipo_habitacion) : '—' }}</div>
                    <div style="color:#9B8C7A;font-size:0.75rem">Sin asignar</div>
                @endif
                @if($esActiva)
                <form method="POST" action="{{ route('reservas.asignarHabitacion', $reserva) }}" style="margin-top:6px;display:flex;gap:5px;align-items:center">
                    @csrf
                    <select name="habitacion_id" class="rs-input" style="padding:5px 7px;font-size:0.76rem;width:auto;flex:1">
                        <option value="">— Sin asignar —</option>
                        @foreach($habitacionesAsignables as $hab)
                            <option value="{{ $hab->id }}" {{ $reserva->habitacion_id == $hab->id ? 'selected' : '' }}>
                                {{ $hab->numero }} · {{ str_replace('_',' ', $hab->tipo) }}{{ $hab->tipo === $reserva->tipo_habitacion ? ' ✓' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="rs-btn rs-btn-soft" style="padding:5px 10px;font-size:0.72rem;border:1.5px solid #DDD0C0">Asignar</button>
                </form>
                @endif
            </div>
            <div>
                <div class="rs-kv">Llegada</div>
                <div style="font-size:1.1rem;font-weight:700;color:#1E1407">{{ $reserva->fecha_llegada->format('d/m/Y') }}</div>
                <div style="font-size:0.78rem;color:#9B8C7A">{{ $reserva->hora_llegada_formateada }} · sale {{ $reserva->fecha_salida->format('d/m') }}
                    @if($reserva->early_checkin_cobro)
                        <span style="color:#7a2600;font-weight:700"> · Early +S/{{ number_format($reserva->early_checkin_cobro,2) }}</span>
                    @endif
                </div>
            </div>
            <div>
                <div class="rs-kv">Noches / Pax</div>
                <div style="font-size:1.1rem;font-weight:700;color:#1E1407">{{ $reserva->noches }} noche{{ $reserva->noches == 1 ? '' : 's' }} · {{ $reserva->num_pax }} pax</div>
            </div>
            <div>
                <div class="rs-kv">Contacto</div>
                <div style="font-size:0.85rem;color:#1E1407">
                    {{ $reserva->telefono_huesped ?: '—' }}
                    @if($reserva->telefono_huesped)
                        <a href="https://wa.me/{{ \App\Support\Telefono::paraWhatsapp(\App\Support\Telefono::normalizar($reserva->telefono_huesped)) }}" target="_blank" rel="noopener"
                           style="margin-left:6px;font-size:0.7rem;font-weight:700;color:#1e8449;text-decoration:none">WhatsApp ↗</a>
                    @endif
                </div>
                <div style="font-size:0.75rem;color:#9B8C7A">{{ $reserva->email_huesped ?: '' }}</div>
            </div>
            <div>
                <div class="rs-kv">Documento</div>
                <div style="font-size:0.85rem;color:#1E1407;font-variant-numeric:tabular-nums">{{ $reserva->documento_huesped ?: '—' }}</div>
            </div>
            <div>
                <div class="rs-kv">Nacionalidad</div>
                <div style="font-size:0.85rem;color:#1E1407">{{ $reserva->nacionalidad_huesped ?: '—' }}</div>
            </div>
            <div>
                <div class="rs-kv">Próximo seguimiento</div>
                <div style="font-size:0.85rem;color:{{ $reserva->proximo_seguimiento_at && $reserva->proximo_seguimiento_at->isPast() ? '#8c2240' : '#1E1407' }}">
                    {{ $reserva->proximo_seguimiento_at?->format('d/m/Y H:i') ?? '—' }}
                </div>
            </div>
        </div>

        @if($reserva->notas_huesped)
        <div style="margin-top:1rem;background:#FEF9EC;border:1px solid #E8D5A0;border-radius:6px;padding:0.625rem 0.75rem">
            <div style="font-size:0.65rem;font-weight:700;color:#A07820;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:3px">Notas del huésped</div>
            <div style="font-size:0.85rem;color:#4A3728">{{ $reserva->notas_huesped }}</div>
        </div>
        @endif
    </div>

    {{-- Acciones --}}
    @if($esActiva || $puedeCheckin)
    <div style="display:flex;gap:0.625rem;flex-wrap:wrap;margin-bottom:1.25rem">
        @if($puedeCheckin)
        <button onclick="abrirModal('checkin-modal')" class="rs-act" style="flex:2;background:#3E7155;color:#fff"
                onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
            ✅ Convertir a Check-in
        </button>
        @endif
        @if($esActiva && $reserva->por_pagar > 0)
        {{-- Abonar sin hacer check-in: el huésped completa el pago antes de llegar --}}
        <button type="button" onclick="irAAbono()" class="rs-act" style="background:#d6f0e2;color:#1e5c38;border-color:#b0ddc4">
            💵 Registrar abono · falta S/ {{ number_format($reserva->por_pagar, 2) }}
        </button>
        @endif
        @if($esActiva)
        <button onclick="abrirModal('contacto-modal')" class="rs-act" style="background:#e3f0fb;color:#1a3d6e;border-color:#93B4D4">📞 Contactado</button>
        <button onclick="abrirModal('reprogramar-modal')" class="rs-act" style="background:#FEF4CC;color:#7a5800;border-color:#D4AA6E">📅 Reprogramar</button>
        @endif
        @if($puedeNoShow)
        <button onclick="abrirModal('noshow-modal')" class="rs-act" style="background:#EDE3D4;color:#4A3728;border-color:#DDD0C0">🚫 No-show</button>
        @endif
        @if($puedeCancelar)
        <button onclick="abrirModal('cancelar-modal')" class="rs-act" style="background:#fce4ec;color:#8c2240;border-color:#f0b3c7">❌ Cancelar</button>
        @endif
    </div>
    @if(!$reserva->habitacion_id && $puedeCheckin)
        <p style="font-size:0.75rem;color:#9B8C7A;margin:-0.5rem 0 1.25rem;text-align:center">La habitación se asignará al confirmar el check-in</p>
    @endif
    @endif

    {{-- Resumen económico --}}
    <div class="g-card" style="padding:1.25rem;margin-bottom:1.25rem">
        <div class="rs-card-title">Resumen de pagos</div>
        <div style="display:flex;flex-direction:column;gap:0">
            <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #EDE3D4">
                <span style="font-size:0.85rem;color:#4A3728">{{ $reserva->noches }} noche{{ $reserva->noches > 1 ? 's' : '' }} × S/ {{ number_format($reserva->precio_noche,2) }}{{ $reserva->precio_primera_noche ? ' (1ª S/ ' . number_format($reserva->precio_primera_noche, 2) . ')' : '' }}</span>
                <span style="font-size:0.88rem;font-weight:700;color:#1E1407">S/ {{ number_format($reserva->total,2) }}</span>
            </div>
            @if($reserva->descuento_monto > 0)
            {{-- El total de arriba ya lleva el descuento: esta fila solo informa cuánto fue. --}}
            <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #EDE3D4">
                <span style="font-size:0.85rem;color:#6B4FA0">
                    Código {{ $reserva->codigoDescuento?->codigo ?? '' }} · {{ rtrim(rtrim(number_format($reserva->descuento_porcentaje, 2), '0'), '.') }} % (ya descontado)
                </span>
                <span style="font-size:0.88rem;font-weight:700;color:#6B4FA0">−S/ {{ number_format($reserva->descuento_monto,2) }}</span>
            </div>
            @endif
            @if($reserva->recargo_ventana > 0)
            {{-- El total de arriba ya lleva el recargo: esta fila solo informa.
                 Si se le cambia la habitación por una interior hay que devolverlo. --}}
            <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #EDE3D4">
                <span style="font-size:0.85rem;color:#7a2600">
                    Ventana a la calle{{ $reserva->habitacion ? ' · ' . $reserva->habitacion->numero : '' }} (ya incluido)
                </span>
                <span style="font-size:0.88rem;font-weight:700;color:#7a2600">+S/ {{ number_format($reserva->recargo_ventana,2) }}</span>
            </div>
            @endif
            @if($reserva->early_checkin_cobro)
            <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #EDE3D4">
                <span style="font-size:0.85rem;color:#7a2600">Early check-in</span>
                <span style="font-size:0.88rem;font-weight:700;color:#7a2600">+S/ {{ number_format($reserva->early_checkin_cobro,2) }}</span>
            </div>
            @endif
            <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #EDE3D4">
                <span style="font-size:0.85rem;color:#4A3728">Total abonado
                    <span style="font-size:0.7rem;color:#9B8C7A">({{ $reserva->abonos->count() ?: ($reserva->adelanto > 0 ? 1 : 0) }} abono{{ ($reserva->abonos->count() ?: ($reserva->adelanto > 0 ? 1 : 0)) != 1 ? 's' : '' }})</span>
                </span>
                <span style="font-size:0.88rem;font-weight:700;color:#3E7155">−S/ {{ number_format($totalAbonado,2) }}</span>
            </div>
            <div style="display:flex;justify-content:space-between;padding:10px 0">
                <span style="font-size:0.9rem;font-weight:700;color:#1E1407">Por pagar</span>
                <span style="font-size:1.1rem;font-weight:800;color:{{ $porPagar > 0 ? '#8c2240' : '#1e5c38' }}">
                    {{ $porPagar > 0 ? 'S/ ' . number_format($porPagar,2) : 'Pagado ✓' }}
                </span>
            </div>
        </div>
    </div>

    {{-- Abonos --}}
    <div class="g-card" id="abonos" style="padding:1.25rem;margin-bottom:1.25rem">
        <div class="rs-card-title" style="margin-bottom:0.875rem">Abonos recibidos</div>

        @if($reserva->abonos->isNotEmpty())
            <div style="display:flex;flex-direction:column;gap:0;margin-bottom:0.875rem">
                @foreach($reserva->abonos as $abono)
                @php $mc = $metodoColor[$abono->metodo_pago] ?? '#9B8C7A'; @endphp
                <div style="display:flex;align-items:center;justify-content:space-between;padding:7px 0;border-bottom:1px solid #F0EAE0;gap:8px;flex-wrap:wrap">
                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                        <span style="font-size:0.7rem;font-weight:700;color:{{ $mc }};background:{{ $mc }}18;padding:2px 8px;border-radius:999px">{{ $metodoLabel[$abono->metodo_pago] ?? $abono->metodo_pago }}</span>
                        <span style="font-size:0.78rem;color:#9B8C7A">{{ $abono->created_at->format('d/m H:i') }}</span>
                        @if($abono->usuario)<span style="font-size:0.72rem;color:#9B8C7A">· {{ $abono->usuario->nombre }}</span>@endif
                        @if($abono->notas)<span style="font-size:0.75rem;color:#9B8C7A;font-style:italic">· {{ $abono->notas }}</span>@endif
                        @if($abono->destino)
                            <span style="font-size:0.65rem;font-weight:700;color:#4A3728;background:#EDE3D4;padding:2px 8px;border-radius:999px">{{ $abono->destinoLabel() }}</span>
                        @endif
                    </div>
                    <span style="font-size:0.95rem;font-weight:700;color:{{ $abono->destino === 'devuelto' ? '#8c2240' : '#3E7155' }}">S/ {{ number_format($abono->monto,2) }}</span>
                </div>
                @endforeach
                <div style="display:flex;justify-content:space-between;padding:8px 0">
                    <span style="font-size:0.82rem;font-weight:700;color:#1E1407">Total abonado</span>
                    <span style="font-size:1rem;font-weight:800;color:#3E7155">S/ {{ number_format($totalAbonado,2) }}</span>
                </div>
            </div>
        @elseif($reserva->adelanto > 0)
            <div style="display:flex;align-items:center;justify-content:space-between;padding:7px 0;border-bottom:1px solid #F0EAE0;margin-bottom:0.875rem">
                <div style="display:flex;align-items:center;gap:10px">
                    <span style="font-size:0.7rem;font-weight:700;color:#9B8C7A;background:#F5EFE6;padding:2px 8px;border-radius:999px;text-transform:capitalize">{{ $reserva->metodo_adelanto ?: 'Sin método' }}</span>
                    <span style="font-size:0.78rem;color:#9B8C7A">Abono inicial</span>
                </div>
                <span style="font-size:0.95rem;font-weight:700;color:#3E7155">S/ {{ number_format($reserva->adelanto,2) }}</span>
            </div>
        @else
            <p style="font-size:0.82rem;color:#9B8C7A;font-style:italic;margin-bottom:0.875rem">Sin abonos registrados.</p>
        @endif

        @if($esActiva)
        <form method="POST" action="{{ route('reservas.agregarAbono', $reserva) }}" style="border-top:1.5px solid #EDE3D4;padding-top:0.875rem">
            @csrf
            <div style="font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.07em;margin-bottom:0.625rem">Registrar nuevo abono</div>
            <div style="display:grid;grid-template-columns:1fr 1fr auto;gap:0.625rem;align-items:end">
                <div>
                    <label class="rs-label">Monto (S/)</label>
                    <input type="number" name="monto" id="abono-monto" step="0.01" min="0.01" placeholder="0.00" required class="rs-input"
                           @if($reserva->por_pagar > 0) value="{{ number_format($reserva->por_pagar, 2, '.', '') }}" @endif>
                </div>
                <div>
                    <label class="rs-label">Método</label>
                    <select name="metodo_pago" required class="rs-input">
                        <option value="efectivo">Efectivo</option>
                        <option value="yape_plin">Yape / Plin</option>
                        <option value="pos">POS</option>
                        <option value="transferencia">Transferencia</option>
                    </select>
                </div>
                <button type="submit" class="rs-btn" style="background:#3E7155;color:#fff;white-space:nowrap"
                        onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">+ Agregar</button>
            </div>
            <div style="margin-top:0.5rem">
                <input type="text" name="notas" placeholder="Notas opcionales (ej: transfirió a las 3pm)" class="rs-input" style="font-size:0.82rem;padding:7px 10px">
            </div>
        </form>
        @endif
    </div>

    {{-- Seguimiento --}}
    <div class="g-card" style="padding:1.25rem;margin-bottom:1.25rem">
        <div class="rs-card-title">Bitácora de seguimiento</div>

        @if(!$estadoEnum->esCancelada())
        <form method="POST" action="{{ route('reservas.seguimientos.store', $reserva) }}" style="margin-bottom:1rem">
            @csrf
            <div style="display:grid;grid-template-columns:130px 1fr;gap:0.625rem;margin-bottom:0.5rem">
                <select name="canal" required class="rs-input">
                    @foreach($canales as $val => $lbl)
                        <option value="{{ $val }}">{{ $lbl }}</option>
                    @endforeach
                </select>
                <input type="text" name="nota" required maxlength="1000" placeholder="¿Qué se habló? (ej: confirma llegada 3pm, pide cama extra)" class="rs-input">
            </div>
            <div style="display:flex;gap:0.625rem;align-items:end;flex-wrap:wrap">
                <div style="flex:1;min-width:200px">
                    <label class="rs-label">Próximo seguimiento (opcional)</label>
                    <input type="datetime-local" name="proximo_seguimiento_at" class="rs-input">
                </div>
                <button type="submit" class="rs-btn rs-btn-soft" style="border:1.5px solid #DDD0C0">Guardar nota</button>
            </div>
        </form>
        @endif

        @if($reserva->seguimientos->isEmpty())
            <p style="font-size:0.82rem;color:#9B8C7A;font-style:italic">Sin seguimientos todavía.</p>
        @else
            <div style="display:flex;flex-direction:column">
                @foreach($reserva->seguimientos as $s)
                <div style="display:flex;gap:10px;padding:8px 0;border-bottom:1px solid #F0EAE0;align-items:flex-start">
                    <span style="font-size:0.65rem;font-weight:700;padding:3px 8px;border-radius:999px;white-space:nowrap;background:{{ $s->canal === 'sistema' ? '#EDE3D4' : '#e3f0fb' }};color:{{ $s->canal === 'sistema' ? '#4A3728' : '#1a3d6e' }}">{{ $s->canalLabel() }}</span>
                    <div style="flex:1;min-width:0">
                        <div style="font-size:0.85rem;color:#1E1407;white-space:pre-wrap">{{ $s->nota }}</div>
                        <div style="font-size:0.7rem;color:#9B8C7A;margin-top:2px">{{ $s->created_at->format('d/m/Y H:i') }}{{ $s->usuario ? ' · ' . $s->usuario->nombre : '' }}</div>
                    </div>
                </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Historial de estados --}}
    @if($reserva->transiciones->isNotEmpty())
    <div class="g-card" style="padding:1.25rem;margin-bottom:1.25rem">
        <div class="rs-card-title">Historial de estados</div>
        <div style="display:flex;flex-direction:column">
            @foreach($reserva->transiciones as $t)
            @php $ta = \App\Enums\EstadoReserva::tryFrom($t->a); $tc = $ta?->color() ?? ['bg'=>'#EDE3D4','c'=>'#4A3728','b'=>'#DDD0C0']; @endphp
            <div style="display:flex;gap:10px;padding:7px 0;border-bottom:1px solid #F0EAE0;align-items:center;flex-wrap:wrap">
                <span style="font-size:0.72rem;color:#9B8C7A;white-space:nowrap;font-variant-numeric:tabular-nums">{{ $t->created_at->format('d/m/Y H:i') }}</span>
                @if($t->de)
                    <span style="font-size:0.72rem;color:#9B8C7A">{{ \App\Enums\EstadoReserva::tryFrom($t->de)?->label() ?? $t->de }} →</span>
                @else
                    <span style="font-size:0.72rem;color:#9B8C7A">Creada →</span>
                @endif
                <span style="font-size:0.65rem;font-weight:700;padding:2px 8px;border-radius:999px;background:{{ $tc['bg'] }};color:{{ $tc['c'] }};border:1px solid {{ $tc['b'] }}">{{ $ta?->label() ?? $t->a }}</span>
                <span style="font-size:0.75rem;color:#4A3728">{{ $t->usuario?->nombre ?? 'Sistema' }}{{ $t->motivo ? ' · ' . $t->motivo : '' }}</span>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Mensajes para el huésped --}}
    <div class="g-card" style="padding:1.25rem;margin-bottom:1.25rem">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:0.75rem;flex-wrap:wrap;gap:0.5rem">
            <div class="rs-card-title" style="margin:0">Mensajes para el huésped</div>
            @if(!$tieneWhatsapp)
                <span style="font-size:0.7rem;color:#8c2240;font-weight:700">Sin teléfono válido para WhatsApp</span>
            @endif
        </div>

        {{-- Selector de plantilla --}}
        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:0.875rem">
            @foreach($plantillas as $clave => $p)
                <button type="button" id="pl-btn-{{ $clave }}" onclick="elegirPlantilla('{{ $clave }}')"
                        style="display:inline-flex;align-items:center;gap:5px;font-size:0.76rem;font-weight:700;padding:7px 12px;border-radius:7px;cursor:pointer;font-family:'DM Sans',sans-serif;border:1.5px solid #DDD0C0;background:#F5EFE6;color:#4A3728">
                    {{ $p['icono'] }} {{ $p['label'] }}
                </button>
            @endforeach
        </div>

        <div id="pl-nota" style="font-size:0.72rem;color:#9B8C7A;margin-bottom:0.5rem"></div>

        <pre id="whatsapp-msg"
             style="background:#f0f8f4;border:1.5px solid #b0ddc4;border-radius:8px;padding:1rem;font-family:'DM Sans',monospace;font-size:0.78rem;color:#1E1407;white-space:pre-wrap;line-height:1.6;overflow-x:auto;max-height:300px;overflow-y:auto"></pre>

        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:0.875rem">
            {{-- El POST deja constancia en la bitácora y la pestaña nueva acaba en WhatsApp --}}
            <form method="POST" id="wa-form" action="" target="_blank" style="margin:0">
                @csrf
                <button type="submit" {{ $tieneWhatsapp ? '' : 'disabled' }}
                        style="display:inline-flex;align-items:center;gap:6px;background:{{ $tieneWhatsapp ? '#25D366' : '#DDD0C0' }};color:#fff;font-size:0.8rem;font-weight:700;padding:9px 16px;border-radius:7px;border:none;cursor:{{ $tieneWhatsapp ? 'pointer' : 'not-allowed' }};font-family:'DM Sans',sans-serif">
                    <svg width="15" height="15" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/></svg>
                    Enviar por WhatsApp
                </button>
            </form>
            <button onclick="copiarMensaje()" id="copy-btn" class="rs-btn rs-btn-soft" style="border:1.5px solid #DDD0C0">Copiar</button>
            @if($reserva->email_huesped)
            <a id="mail-link" href="#"
               style="display:inline-flex;align-items:center;gap:6px;background:#EDE3D4;color:#4A3728;font-size:0.8rem;font-weight:700;padding:9px 16px;border-radius:7px;text-decoration:none;font-family:'DM Sans',sans-serif">
                Enviar por email
            </a>
            @endif
        </div>
        <p style="font-size:0.7rem;color:#9B8C7A;margin-top:0.625rem">
            Al enviar por WhatsApp queda registrado en la bitácora. El recordatorio y «¿sigue en pie?» además marcan la reserva como contactada.
        </p>
    </div>

    {{-- ══ Modales ══ --}}

    {{-- Editar --}}
    @if($esActiva)
    <div id="editar-modal" class="rs-modal">
        <div>
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem">
                <h2>Editar reserva</h2>
                <button type="button" onclick="cerrarModal('editar-modal')" style="background:none;border:none;cursor:pointer;color:#9B8C7A;font-size:1.4rem;line-height:1;padding:4px">×</button>
            </div>
            <form method="POST" action="{{ route('reservas.update', $reserva) }}">
                @csrf @method('PUT')
                <input type="hidden" name="_form" value="editar">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;margin-bottom:1rem">
                    <div style="grid-column:1/-1">
                        <label class="rs-label">Nombre del huésped</label>
                        <input type="text" name="nombre_huesped" value="{{ old('nombre_huesped', $reserva->nombre_huesped) }}" required class="rs-input">
                    </div>
                    <div>
                        <label class="rs-label">WhatsApp / Teléfono *</label>
                        <input type="tel" name="telefono_huesped" value="{{ old('telefono_huesped', $reserva->telefono_huesped) }}" required class="rs-input" placeholder="+51 999 888 777">
                    </div>
                    <div>
                        <label class="rs-label">Documento</label>
                        <input type="text" name="documento_huesped" value="{{ old('documento_huesped', $reserva->documento_huesped) }}" maxlength="30" class="rs-input">
                    </div>
                    <div>
                        <label class="rs-label">Nacionalidad</label>
                        <select name="nacionalidad_huesped" class="rs-input">
                            <option value="">— Por confirmar —</option>
                            @foreach($nacionalidades as $nac)
                                <option value="{{ $nac }}" {{ old('nacionalidad_huesped', $reserva->nacionalidad_huesped) === $nac ? 'selected' : '' }}>{{ $nac }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="rs-label">Email</label>
                        <input type="email" name="email_huesped" value="{{ old('email_huesped', $reserva->email_huesped) }}" class="rs-input">
                    </div>
                    <div>
                        <label class="rs-label">Nº de personas</label>
                        <input type="number" name="num_pax" value="{{ old('num_pax', $reserva->num_pax) }}" min="1" max="20" required class="rs-input">
                    </div>
                    <div>
                        <label class="rs-label">Tipo de habitación *</label>
                        <select name="tipo_habitacion" required class="rs-input">
                            @foreach($tiposHabitacion as $t)
                                <option value="{{ $t->tipo }}" {{ old('tipo_habitacion', $reserva->tipo_habitacion) === $t->tipo ? 'selected' : '' }}>{{ $t->label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="rs-label">Origen *</label>
                        <select name="origen" required class="rs-input">
                            @if($reserva->origen === \App\Models\Reserva::ORIGEN_LEGADO || !array_key_exists($reserva->origen, $origenes))
                                <option value="" disabled {{ old('origen') ? '' : 'selected' }}>— Sin origen (antiguo) —</option>
                            @endif
                            @foreach($origenes as $val => $lbl)
                                <option value="{{ $val }}" {{ old('origen', $reserva->origen) === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="rs-label">Precio / noche (S/)</label>
                        <input type="number" name="precio_noche" id="edit-precio-noche" value="{{ old('precio_noche', $reserva->precio_noche) }}" step="0.01" min="0" required class="rs-input" oninput="editRecalcDesdeNoche()">
                    </div>
                    <div>
                        <label class="rs-label">Total acordado (S/)</label>
                        <input type="number" name="total" id="edit-total" value="{{ old('total', $reserva->total) }}" step="0.01" min="0" required class="rs-input" style="font-weight:700;color:#3E7155;background:#f0f8f4">
                    </div>
                    <div style="grid-column:1/-1">
                        <label class="rs-label">Notas del huésped</label>
                        <textarea name="notas_huesped" rows="2" class="rs-input" style="resize:vertical">{{ old('notas_huesped', $reserva->notas_huesped) }}</textarea>
                    </div>
                </div>
                <p style="font-size:0.72rem;color:#9B8C7A;margin-bottom:1rem">Fechas y noches se cambian con <strong>Reprogramar</strong>; los abonos, en su sección.</p>
                <div style="display:flex;gap:0.625rem">
                    <button type="button" onclick="cerrarModal('editar-modal')" class="rs-btn rs-btn-soft">Cancelar</button>
                    <button type="submit" class="rs-btn" style="flex:1;background:#B8935A;color:#fff">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Contactado --}}
    <div id="contacto-modal" class="rs-modal">
        <div>
            <h2 style="margin-bottom:4px">Marcar como contactado</h2>
            <p style="font-size:0.8rem;color:#9B8C7A;margin-bottom:1rem">La reserva pasa a «Recordada» (si aún no lo estaba) y queda en la bitácora.</p>
            <form method="POST" action="{{ route('reservas.contactado', $reserva) }}">
                @csrf
                <input type="hidden" name="_form" value="contacto">
                <div style="margin-bottom:0.75rem">
                    <label class="rs-label">Canal</label>
                    <select name="canal" class="rs-input" required>
                        @foreach($canales as $val => $lbl)
                            <option value="{{ $val }}">{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="margin-bottom:0.75rem">
                    <label class="rs-label">Nota</label>
                    <input type="text" name="nota" maxlength="1000" class="rs-input" placeholder="Ej: confirma que llega a las 3pm">
                </div>
                <div style="margin-bottom:1.25rem">
                    <label class="rs-label">Próximo seguimiento (opcional)</label>
                    <input type="datetime-local" name="proximo_seguimiento_at" class="rs-input">
                </div>
                <div style="display:flex;gap:0.625rem">
                    <button type="button" onclick="cerrarModal('contacto-modal')" class="rs-btn rs-btn-soft">Cancelar</button>
                    <button type="submit" class="rs-btn" style="flex:1;background:#1a3d6e;color:#fff">Guardar contacto</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Reprogramar --}}
    <div id="reprogramar-modal" class="rs-modal">
        <div>
            <h2 style="margin-bottom:4px">Reprogramar reserva</h2>
            <p style="font-size:0.8rem;color:#9B8C7A;margin-bottom:1rem">Los abonos se conservan. Se verifica que haya cupo del tipo en las nuevas fechas.</p>
            <form method="POST" action="{{ route('reservas.reprogramar', $reserva) }}">
                @csrf
                <input type="hidden" name="_form" value="reprogramar">
                @if(session('confirmar_fecha_requerida') && $formConError === 'reprogramar')
                <div style="background:#FEF9EC;border:1.5px solid #E8D5A0;border-radius:8px;padding:0.75rem;margin-bottom:0.75rem;font-size:0.82rem;color:#4A3728">
                    ⚠️ La fecha está fuera del rango normal.
                    <label style="display:flex;align-items:center;gap:6px;font-weight:700;margin-top:6px"><input type="checkbox" name="confirmar_fecha" value="1"> Sí, es correcta</label>
                </div>
                @endif
                @if(session('confirmar_overbooking_requerido'))
                <div style="background:#FDF0F4;border:1.5px solid #f0b3c7;border-radius:8px;padding:0.75rem;margin-bottom:0.75rem;font-size:0.82rem;color:#8c2240">
                    ⛔ No queda cupo de ese tipo en las nuevas fechas. Si aun así hay que reprogramarla, explica por qué:
                    <input type="text" name="override_motivo" maxlength="255" class="rs-input" style="margin-top:6px"
                           placeholder="Motivo de la sobreventa" value="{{ old('override_motivo') }}">
                </div>
                @endif
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;margin-bottom:0.75rem">
                    <div>
                        <label class="rs-label">Nueva fecha de llegada</label>
                        <input type="date" name="fecha_llegada" value="{{ old('fecha_llegada', $reserva->fecha_llegada->format('Y-m-d')) }}" required class="rs-input">
                    </div>
                    <div>
                        <label class="rs-label">Hora</label>
                        <input type="time" name="hora_llegada" value="{{ old('hora_llegada', substr($reserva->hora_llegada, 0, 5)) }}" required class="rs-input">
                    </div>
                    <div>
                        <label class="rs-label">Noches</label>
                        <input type="number" name="noches" value="{{ old('noches', $reserva->noches) }}" min="1" max="365" required class="rs-input">
                    </div>
                    <div>
                        <label class="rs-label">Motivo (opcional)</label>
                        <input type="text" name="motivo" maxlength="255" class="rs-input" value="{{ old('motivo') }}">
                    </div>
                </div>
                <p style="font-size:0.72rem;color:#9B8C7A;margin-bottom:1rem">Si cambian las noches, el total se recalcula con el precio por noche de la reserva.</p>
                <div style="display:flex;gap:0.625rem">
                    <button type="button" onclick="cerrarModal('reprogramar-modal')" class="rs-btn rs-btn-soft">Cancelar</button>
                    <button type="submit" class="rs-btn" style="flex:1;background:#B8935A;color:#fff">Reprogramar</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Cancelar --}}
    <div id="cancelar-modal" class="rs-modal">
        <div>
            <h2 style="margin-bottom:4px">Cancelar reserva</h2>
            <p style="font-size:0.8rem;color:#9B8C7A;margin-bottom:1rem">
                Devolución del dinero solo hasta el {{ $cancelacionFecha }} a las {{ $cancelacionHora }} (24 horas antes del check-in).
                {{ $gratis ? 'Aún está dentro del plazo.' : 'El plazo ya venció.' }}
            </p>
            <form method="POST" action="{{ route('reservas.cancelar', $reserva) }}">
                @csrf @method('DELETE')
                <input type="hidden" name="_form" value="cancelar">
                <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:0.875rem">
                    <label style="display:flex;gap:10px;align-items:flex-start;border:1.5px solid #DDD0C0;border-radius:8px;padding:10px;{{ $sinCargoBloqueado ? 'opacity:0.6;cursor:not-allowed' : 'cursor:pointer' }}">
                        <input type="radio" name="con_cargo" value="0" {{ $gratis ? 'checked' : '' }} {{ $sinCargoBloqueado ? 'disabled' : '' }} onchange="cancelarNota()">
                        <span style="font-size:0.85rem;color:#1E1407"><strong>Sin cargo</strong>
                            @if($sinCargoBloqueado)
                            <br><span style="font-size:0.75rem;color:#8c2240">No disponible: el plazo de devolución ya venció. Solo administración puede autorizar devolver los S/ {{ number_format($abonosVivos, 2) }}.</span>
                            @elseif($devolucionVencida)
                            <br><span style="font-size:0.75rem;color:#8c2240">Fuera de plazo: como administración puedes hacer la excepción. Se registrará la devolución de S/ {{ number_format($abonosVivos, 2) }} como gasto de tu turno.</span>
                            @elseif($abonosVivos > 0)
                            <br><span style="font-size:0.75rem;color:#8c2240">Se registrará la devolución de S/ {{ number_format($abonosVivos, 2) }} como gasto de tu turno.</span>
                            @endif
                        </span>
                    </label>
                    <label style="display:flex;gap:10px;align-items:flex-start;border:1.5px solid #DDD0C0;border-radius:8px;padding:10px;cursor:pointer">
                        <input type="radio" name="con_cargo" value="1" {{ $gratis ? '' : 'checked' }} onchange="cancelarNota()">
                        <span style="font-size:0.85rem;color:#1E1407"><strong>Con cargo</strong> (tardía o política de 1 noche)
                            @if($abonosVivos > 0)<br><span style="font-size:0.75rem;color:#3E7155">Se retienen los S/ {{ number_format($abonosVivos, 2) }} abonados.</span>@else<br><span style="font-size:0.75rem;color:#9B8C7A">No hay abonos que retener.</span>@endif
                        </span>
                    </label>
                </div>
                <div style="margin-bottom:1.25rem">
                    <label class="rs-label">Motivo</label>
                    <input type="text" name="motivo" maxlength="255" class="rs-input" placeholder="Ej: cambió de planes, no respondió, etc.">
                </div>
                <div style="display:flex;gap:0.625rem">
                    <button type="button" onclick="cerrarModal('cancelar-modal')" class="rs-btn rs-btn-soft">Volver</button>
                    <button type="submit" class="rs-btn" style="flex:1;background:#8c2240;color:#fff">Confirmar cancelación</button>
                </div>
            </form>
        </div>
    </div>

    {{-- No-show --}}
    @if($puedeNoShow)
    <div id="noshow-modal" class="rs-modal">
        <div>
            <h2 style="margin-bottom:4px">Marcar no-show</h2>
            <p style="font-size:0.8rem;color:#9B8C7A;margin-bottom:1rem">
                El huésped no llegó. @if($abonosVivos > 0) Los S/ {{ number_format($abonosVivos, 2) }} abonados quedan retenidos como ingreso por no-show. @endif
                Si aparece más tarde, podrás hacer el check-in igual.
            </p>
            <form method="POST" action="{{ route('reservas.noShow', $reserva) }}">
                @csrf
                <div style="margin-bottom:1.25rem">
                    <label class="rs-label">Motivo (opcional)</label>
                    <input type="text" name="motivo" maxlength="255" class="rs-input" placeholder="Ej: no contestó llamadas">
                </div>
                <div style="display:flex;gap:0.625rem">
                    <button type="button" onclick="cerrarModal('noshow-modal')" class="rs-btn rs-btn-soft">Volver</button>
                    <button type="submit" class="rs-btn" style="flex:1;background:#4A3728;color:#fff">Marcar no-show</button>
                </div>
            </form>
        </div>
    </div>
    @endif
    @endif

    {{-- Check-in --}}
    @if($puedeCheckin)
    <div id="checkin-modal" class="rs-modal" style="align-items:center">
        <div style="max-width:460px;padding:2rem">
            <h2 style="font-size:1.45rem;margin-bottom:2px">Check-in — {{ $reserva->nombre_huesped }}</h2>
            <p style="font-size:0.8rem;color:#9B8C7A;margin-bottom:1.25rem">
                {{ $reserva->habitacion ? 'Hab. ' . $reserva->habitacion->numero . ' · ' : '' }}{{ $reserva->noches }} noche{{ $reserva->noches > 1 ? 's' : '' }}
            </p>

            <div style="background:#F5EFE6;border-radius:0.625rem;padding:0.875rem 1rem;margin-bottom:1.25rem;font-size:0.85rem">
                <div style="display:flex;justify-content:space-between;padding:5px 0;border-bottom:1px solid #DDD0C0">
                    <span style="color:#4A3728">Total de la reserva</span>
                    <span style="font-weight:700;color:#1E1407">S/ {{ number_format($reserva->total + ($reserva->early_checkin_cobro ?? 0), 2) }}</span>
                </div>
                @if($reserva->abonos->isNotEmpty())
                    @foreach($reserva->abonos as $ab)
                    <div style="display:flex;justify-content:space-between;padding:4px 0;border-bottom:1px solid #DDD0C0">
                        <span style="color:#4A3728;font-size:0.8rem">Abono {{ $loop->iteration }}
                            <span style="font-size:0.7rem;color:#9B8C7A">({{ $metodoLabel[$ab->metodo_pago] ?? $ab->metodo_pago }})</span>
                        </span>
                        <span style="font-weight:700;color:#3E7155">−S/ {{ number_format($ab->monto, 2) }}</span>
                    </div>
                    @endforeach
                @elseif($reserva->adelanto > 0)
                <div style="display:flex;justify-content:space-between;padding:5px 0;border-bottom:1px solid #DDD0C0">
                    <span style="color:#4A3728">Abono recibido</span>
                    <span style="font-weight:700;color:#3E7155">−S/ {{ number_format($totalAbonado, 2) }}</span>
                </div>
                @endif
                <div style="display:flex;justify-content:space-between;padding:6px 0">
                    <span style="font-weight:700;color:#1E1407">Saldo por cobrar</span>
                    <span style="font-weight:800;color:{{ $porPagar > 0 ? '#8c2240' : '#1e5c38' }};font-size:1.1rem">
                        {{ $porPagar > 0 ? 'S/ ' . number_format($porPagar, 2) : 'Sin saldo ✓' }}
                    </span>
                </div>
            </div>

            <form method="POST" action="{{ route('reservas.convertirCheckin', $reserva) }}">
                @csrf
                @if(!$reserva->habitacion_id)
                <div style="margin-bottom:1rem">
                    <label class="rs-label" style="font-size:0.7rem">Asignar habitación <span style="color:#8c2240">*</span></label>
                    @if($habitacionesDisponibles->isEmpty())
                        <div style="background:#fce4ec;border-radius:6px;padding:8px 12px;font-size:0.82rem;color:#8c2240">No hay habitaciones disponibles en este momento.</div>
                    @else
                    <select name="habitacion_id" required class="rs-input">
                        <option value="">Seleccionar habitación…</option>
                        @foreach($habitacionesDisponibles as $hab)
                            <option value="{{ $hab->id }}" {{ $hab->tipo === $reserva->tipo_habitacion ? '' : '' }}>
                                Hab. {{ $hab->numero }} — {{ str_replace('_',' ', ucwords($hab->tipo,'_')) }}{{ $hab->tipo === $reserva->tipo_habitacion ? ' ✓' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @endif
                </div>
                @endif

                {{-- Documento y nacionalidad se confirman en el mostrador: sin
                     ellos el registro del huésped queda incompleto. --}}
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;margin-bottom:1rem">
                    <div>
                        <label class="rs-label" style="font-size:0.7rem">Documento <span style="color:#8c2240">*</span></label>
                        <input type="text" name="documento_huesped" maxlength="30" required class="rs-input"
                               value="{{ $reserva->documento_huesped }}" placeholder="DNI / pasaporte">
                    </div>
                    <div>
                        <label class="rs-label" style="font-size:0.7rem">Nacionalidad <span style="color:#8c2240">*</span></label>
                        <select name="nacionalidad_huesped" required class="rs-input"
                                onchange="document.getElementById('checkin-extranjero').style.display = (this.value && this.value !== 'Peruana') ? 'block' : 'none'">
                            <option value="">Seleccionar…</option>
                            @foreach($nacionalidades as $nac)
                                <option value="{{ $nac }}" {{ $nacionalidadSugerida === $nac ? 'selected' : '' }}>{{ $nac }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div id="checkin-extranjero" style="display:{{ $nacionalidadSugerida && $nacionalidadSugerida !== 'Peruana' ? 'block' : 'none' }};background:#FEF4CC;border-radius:6px;padding:8px 12px;margin:-0.25rem 0 1rem;font-size:0.78rem;color:#7a5800">
                    Huésped extranjero: recuerda hacer también su registro de Migraciones.
                </div>

                <div style="margin-bottom:1rem">
                    <label class="rs-label" style="font-size:0.7rem">Tipo de llegada</label>
                    <select name="tipo_llegada" required class="rs-input">
                        <option value="booking" selected>Booking / Reserva</option>
                        <option value="walkin">Walk-in</option>
                        <option value="taxi">Taxi</option>
                        <option value="horas">Por horas</option>
                    </select>
                </div>

                <div style="margin-bottom:1rem">
                    <label class="rs-label" style="font-size:0.7rem">Cobrar ahora (S/)</label>
                    <input type="number" name="pago_ahora" id="pago-ahora"
                           value="{{ number_format($porPagar, 2, '.', '') }}"
                           min="0" max="{{ $porPagar }}" step="0.01" class="rs-input" style="font-size:1rem"
                           oninput="actualizarDeuda(this.value)">
                    <p style="font-size:0.7rem;color:#9B8C7A;margin-top:3px">Puede ser 0 si el huésped pagará después</p>
                </div>

                <div style="margin-bottom:1rem" id="metodo-container">
                    <label class="rs-label" style="font-size:0.7rem">Método de pago</label>
                    <select name="metodo_pago_ahora" id="metodo-pago" class="rs-input">
                        <option value="efectivo">Efectivo</option>
                        <option value="yape_plin">Yape / Plin</option>
                        <option value="pos">POS / Tarjeta</option>
                    </select>
                </div>

                <div id="deuda-info" style="background:#fce4ec;border-radius:6px;padding:8px 12px;margin-bottom:1.25rem;font-size:0.82rem;display:none">
                    <span style="color:#8c2240;font-weight:600">Quedará como deuda: </span>
                    <span id="deuda-monto" style="font-weight:800;color:#8c2240">S/ 0.00</span>
                </div>

                <div style="display:flex;gap:0.75rem">
                    <button type="button" onclick="cerrarModal('checkin-modal')" class="rs-btn rs-btn-soft" style="flex:1;padding:12px">Cancelar</button>
                    <button type="submit" class="rs-btn" style="flex:2;padding:12px;background:#3E7155;color:#fff;font-size:0.95rem">Confirmar Check-in</button>
                </div>
            </form>
        </div>
    </div>
    @endif

</div>

<script>
function abrirModal(id)  { var m = document.getElementById(id); if (m) m.style.display = 'flex'; }
function cerrarModal(id) { var m = document.getElementById(id); if (m) m.style.display = 'none'; }
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') document.querySelectorAll('.rs-modal').forEach(function (m) { m.style.display = 'none'; });
});
document.querySelectorAll('.rs-modal').forEach(function (m) {
    m.addEventListener('click', function (e) { if (e.target === m) m.style.display = 'none'; });
});

function cancelarNota() {}

function actualizarDeuda(pagoAhora) {
    var porPagar = {{ (float) $porPagar }};
    var pago = parseFloat(pagoAhora) || 0;
    var deuda = Math.max(0, porPagar - pago);
    var deudaInfo = document.getElementById('deuda-info');
    var deudaMonto = document.getElementById('deuda-monto');
    var metodoContainer = document.getElementById('metodo-container');
    if (!deudaInfo) return;
    deudaMonto.textContent = 'S/ ' + deuda.toFixed(2);
    deudaInfo.style.display = deuda > 0 ? 'block' : 'none';
    metodoContainer.style.display = pago > 0 ? 'block' : 'none';
}

// ── Plantillas de mensaje ──────────────────────────────────────────
const PLANTILLAS = @json(collect($plantillas)->map(fn ($p) => ['label' => $p['label'], 'nota' => $p['nota'], 'texto' => $p['texto']]));
const WA_ACCION  = @json(collect($plantillas)->keys()->mapWithKeys(fn ($k) => [$k => route('reservas.whatsapp', [$reserva->id, $k])]));
const MAIL_ASUNTO = @json(collect($plantillas)->map(fn ($p) => $p['label'] . ' — Mi Hostal Hostel'));
const MAIL_TO = @json($reserva->email_huesped);
let plantillaActual = 'confirmacion';

function elegirPlantilla(clave) {
    plantillaActual = clave;
    document.getElementById('whatsapp-msg').textContent = PLANTILLAS[clave].texto;
    document.getElementById('pl-nota').textContent = PLANTILLAS[clave].nota;
    document.getElementById('wa-form').action = WA_ACCION[clave];

    const mail = document.getElementById('mail-link');
    if (mail && MAIL_TO) {
        mail.href = 'mailto:' + MAIL_TO
            + '?subject=' + encodeURIComponent(MAIL_ASUNTO[clave])
            + '&body=' + encodeURIComponent(PLANTILLAS[clave].texto);
    }

    Object.keys(PLANTILLAS).forEach(function (k) {
        const b = document.getElementById('pl-btn-' + k);
        if (!b) return;
        const on = k === clave;
        b.style.background  = on ? '#1E1407' : '#F5EFE6';
        b.style.color       = on ? '#fff'    : '#4A3728';
        b.style.borderColor = on ? '#1E1407' : '#DDD0C0';
    });
}

function copiarMensaje() {
    var text = document.getElementById('whatsapp-msg').textContent;
    navigator.clipboard.writeText(text).then(function() {
        var btn = document.getElementById('copy-btn');
        var orig = btn.innerHTML;
        btn.innerHTML = '✓ Copiado';
        setTimeout(function(){ btn.innerHTML = orig; }, 2000);
    });
}

function copiarCodigo(btn) {
    var codigo = document.getElementById('rs-codigo').textContent.trim();
    navigator.clipboard.writeText(codigo).then(function() {
        var orig = btn.textContent;
        btn.textContent = '✓';
        setTimeout(function(){ btn.textContent = orig; }, 1500);
    });
}

function editRecalcDesdeNoche() {
    var noches = {{ (int) $reserva->noches }};
    var precio = parseFloat(document.getElementById('edit-precio-noche').value) || 0;
    var primera = {{ $reserva->precio_primera_noche !== null ? (float) $reserva->precio_primera_noche : 'null' }};
    var total = primera !== null ? primera + Math.max(0, noches - 1) * precio : noches * precio;
    if (total > 0) document.getElementById('edit-total').value = total.toFixed(2);
}

document.addEventListener('DOMContentLoaded', function () {
    elegirPlantilla('{{ $estadoEnum === \App\Enums\EstadoReserva::Solicitada ? 'adelanto' : ($reserva->fecha_llegada->isTomorrow() ? 'recordatorio' : ($puedeNoShow && $reserva->llegada_at->isPast() ? 'sigue_en_pie' : 'confirmacion')) }}');
    var pa = document.getElementById('pago-ahora');
    if (pa) actualizarDeuda(pa.value);
    @if($errors->any() && $formConError)
        abrirModal({!! json_encode(match($formConError) { 'editar' => 'editar-modal', 'contacto' => 'contacto-modal', 'reprogramar' => 'reprogramar-modal', 'cancelar' => 'cancelar-modal', default => '' }) !!});
    @elseif(session('confirmar_fecha_requerida'))
        abrirModal('reprogramar-modal');
    @endif
});
</script>

<script>
// Lleva al formulario de abonos con el saldo ya escrito, listo para elegir el método.
function irAAbono() {
    const card = document.getElementById('abonos');
    if (!card) return;
    card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    card.style.boxShadow = '0 0 0 3px #3E7155';
    setTimeout(() => { card.style.boxShadow = ''; }, 1800);
    const monto = document.getElementById('abono-monto');
    if (monto) setTimeout(() => monto.focus(), 400);
}
if (location.hash === '#abonos') document.addEventListener('DOMContentLoaded', irAAbono);
</script>
</x-app-layout>

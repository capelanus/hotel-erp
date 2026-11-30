<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>Portal · Hab. {{ $habitacion->numero }}</title>
    <link href="https://fonts.bunny.net/css?family=cormorant-garamond:500,600,700&family=dm-sans:400,500,600,700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'DM Sans', sans-serif; background: #F5EFE6; color: #1E1407; min-height: 100dvh; padding-bottom: 40px; }

        /* Header */
        .header { background: #1E1407; padding: 14px 18px 16px; }
        .header-top { display: flex; justify-content: space-between; align-items: center; }
        .hotel-name { font-family: 'Cormorant Garamond', serif; font-size: 1.1rem; font-weight: 600; color: #F5EFE6; }
        .header-room { font-family: 'Cormorant Garamond', serif; font-size: 2.5rem; font-weight: 600; color: #F5EFE6; line-height: 1; margin-top: 6px; }
        .header-sub { font-size: 0.72rem; color: #9B8C7A; margin-top: 2px; }
        .logout-btn { font-size: 0.68rem; color: #9B8C7A; text-decoration: none; border: 1px solid #3a3028; border-radius: 999px; padding: 4px 10px; }

        /* Check-out pill */
        .checkout-banner {
            background: #2e2318;
            margin: 0 18px;
            border-radius: 0 0 12px 12px;
            padding: 8px 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .checkout-label { font-size: 0.65rem; color: #9B8C7A; font-weight: 600; text-transform: uppercase; letter-spacing: 0.07em; }
        .checkout-val { font-size: 0.85rem; color: #F5EFE6; font-weight: 700; }

        .page { padding: 18px 16px 0; max-width: 480px; margin: 0 auto; }
        .section-label { font-size: 0.62rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: #9B8C7A; margin-bottom: 10px; }

        /* Alert success */
        .alert-ok { background: #E8F5EE; border: 1.5px solid #a8d5bc; color: #1a6b3a; border-radius: 10px; padding: 10px 14px; font-size: 0.82rem; font-weight: 600; margin-bottom: 16px; display: flex; align-items: center; gap: 8px; }

        /* Services grid */
        .grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-bottom: 24px; }
        .service-card {
            border-radius: 12px;
            padding: 14px;
            cursor: pointer;
            border: 1.5px solid transparent;
            transition: transform 0.1s;
            position: relative;
        }
        .service-card:active { transform: scale(0.97); }
        .service-icon { width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-bottom: 8px; }
        .service-name { font-size: 0.78rem; font-weight: 700; color: #1E1407; line-height: 1.3; }

        /* Mi cuenta card */
        .cuenta-card {
            background: #1E1407;
            border-radius: 12px;
            padding: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
            text-decoration: none;
        }
        .cuenta-card-left .label { font-size: 0.62rem; color: #9B8C7A; font-weight: 700; text-transform: uppercase; letter-spacing: 0.07em; }
        .cuenta-card-left .monto { font-size: 1.5rem; font-weight: 700; color: #F5EFE6; font-family: 'Cormorant Garamond', serif; margin-top: 2px; }
        .cuenta-card-left .sub { font-size: 0.68rem; color: #9B8C7A; margin-top: 1px; }
        .cuenta-arrow { color: #9B8C7A; }

        /* Historial */
        .hist-card { background: white; border-radius: 12px; border: 1.5px solid #DDD0C0; overflow: hidden; }
        .hist-item { display: flex; align-items: center; justify-content: space-between; padding: 11px 14px; border-bottom: 1px solid #F0E8DC; }
        .hist-item:last-child { border-bottom: none; }
        .hist-icon { width: 30px; height: 30px; border-radius: 8px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .hist-info { flex: 1; margin-left: 10px; }
        .hist-name { font-size: 0.8rem; font-weight: 600; color: #1E1407; }
        .hist-time { font-size: 0.68rem; color: #9B8C7A; margin-top: 1px; }
        .hist-estado { font-size: 0.62rem; font-weight: 700; padding: 2px 8px; border-radius: 999px; }
        .estado-pend { background: #FEF9E7; color: #7a5800; border: 1px solid #e8d580; }
        .estado-ok   { background: #E8F5EE; color: #1a6b3a; border: 1px solid #a8d5bc; }

        /* Modal */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(30,20,7,0.6); z-index: 100; align-items: flex-end; }
        .modal-overlay.open { display: flex; }
        .modal { background: #F5EFE6; border-radius: 20px 20px 0 0; padding: 24px 18px 36px; width: 100%; max-width: 480px; margin: 0 auto; max-height: 80vh; overflow-y: auto; }
        .modal-handle { width: 36px; height: 4px; background: #DDD0C0; border-radius: 2px; margin: 0 auto 20px; }
        .modal-title { font-family: 'Cormorant Garamond', serif; font-size: 1.35rem; font-weight: 600; color: #1E1407; margin-bottom: 4px; }
        .modal-sub { font-size: 0.78rem; color: #9B8C7A; margin-bottom: 20px; }
        .field { margin-bottom: 14px; }
        .field label { display: block; font-size: 0.65rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.07em; color: #4A3728; margin-bottom: 5px; }
        .field textarea { width: 100%; padding: 11px 12px; border: 1.5px solid #DDD0C0; border-radius: 9px; font-size: 0.88rem; font-family: 'DM Sans', sans-serif; color: #1E1407; background: white; outline: none; resize: none; height: 80px; }
        .field textarea:focus { border-color: #6F7D5C; }
        .btn-submit { width: 100%; padding: 14px; background: #1E1407; color: white; border: none; border-radius: 10px; font-size: 0.9rem; font-weight: 700; cursor: pointer; font-family: 'DM Sans', sans-serif; }
        .btn-cancel { width: 100%; padding: 12px; background: none; color: #9B8C7A; border: 1.5px solid #DDD0C0; border-radius: 10px; font-size: 0.85rem; font-weight: 600; cursor: pointer; font-family: 'DM Sans', sans-serif; margin-top: 8px; }

        .wifi-card { background: white; border: 1.5px solid #DDD0C0; border-radius: 12px; padding: 14px 16px; margin-bottom: 24px; display: flex; align-items: center; gap: 12px; }
        .wifi-icon { width: 36px; height: 36px; border-radius: 9px; background: #EEF3FD; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .wifi-ssid { font-size: 0.88rem; font-weight: 700; color: #1E1407; }
        .wifi-pass { font-size: 0.78rem; color: #4A3728; font-family: monospace; margin-top: 2px; }
        .wifi-label { font-size: 0.6rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.07em; color: #9B8C7A; }
    </style>
</head>
<body>

{{-- Header --}}
<div class="header">
    <div class="header-top">
        <div class="hotel-name">Mi Hostal Hostel</div>
        <a href="{{ route('huesped.logout') }}" class="logout-btn">Salir</a>
    </div>
    <div class="header-room">Hab. {{ $habitacion->numero }}</div>
    <div class="header-sub">Bienvenido/a, {{ explode(' ', $cliente->nombre)[0] }}</div>
</div>

{{-- Checkout banner --}}
<div class="checkout-banner">
    <div>
        <div class="checkout-label">Check-out</div>
        <div class="checkout-val">
            @php
                $co = $estancia->getRawOriginal('checkout_fecha');
                $coDate = $co ? \Carbon\Carbon::parse(substr($co, 0, 10))->locale('es')->isoFormat('ddd D MMM') : '—';
            @endphp
            {{ $coDate }} · {{ $estancia->checkout_hora ?? '12:00' }}
        </div>
    </div>
    <div style="text-align:right">
        <div class="checkout-label">Noches</div>
        <div class="checkout-val">{{ $estancia->noches ?? '—' }}</div>
    </div>
</div>

<div class="page">

    @if(session('solicitud_ok'))
    <div class="alert-ok" style="margin-top:16px">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        "{{ session('solicitud_ok') }}" enviado — lo atenderemos pronto.
    </div>
    @endif

    {{-- WiFi --}}
    <div class="wifi-card" style="margin-top:16px">
        <div class="wifi-icon">
            <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#2c5bb5" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8.288 15.038a5.25 5.25 0 017.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12.53 18.22l-.53.53-.53-.53a.75.75 0 011.06 0z"/></svg>
        </div>
        <div>
            <div class="wifi-label">WiFi</div>
            <div class="wifi-ssid">MiHostal_Guest</div>
            <div class="wifi-pass">cambia-esta-clave</div>
        </div>
    </div>

    {{-- Servicios --}}
    <div class="section-label">¿En qué te ayudamos?</div>
    <div class="grid">
        @foreach($tipos as $key => $tipo)
        <div class="service-card" style="background:{{ $tipo['color'] }}"
             onclick="abrirModal('{{ $key }}', '{{ $tipo['label'] }}')">
            <div class="service-icon" style="background:{{ $tipo['color_icon'] }}22">
                @include('huesped._icon', ['icon' => $tipo['icon'], 'color' => $tipo['color_icon']])
            </div>
            <div class="service-name">{{ $tipo['label'] }}</div>
        </div>
        @endforeach
    </div>

    {{-- Mi cuenta --}}
    <a href="{{ route('huesped.cuenta') }}" class="cuenta-card">
        <div class="cuenta-card-left">
            <div class="label">Mi cuenta</div>
            <div class="monto">S/. {{ number_format($estancia->monto_cancelado ?? 0, 2) }}</div>
            <div class="sub">Ver detalle de pagos →</div>
        </div>
        <div class="cuenta-arrow">
            <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
        </div>
    </a>

    {{-- Historial solicitudes --}}
    @if($solicitudes->isNotEmpty())
    <div class="section-label">Mis solicitudes</div>
    <div class="hist-card">
        @foreach($solicitudes as $s)
        @php $t = $tipos[$s->tipo] ?? ['label' => $s->tipo, 'color' => '#F5F5F5', 'color_icon' => '#9B8C7A', 'icon' => 'dots']; @endphp
        <div class="hist-item">
            <div class="hist-icon" style="background:{{ $t['color'] }}">
                @include('huesped._icon', ['icon' => $t['icon'], 'color' => $t['color_icon'], 'size' => 16])
            </div>
            <div class="hist-info">
                <div class="hist-name">{{ $t['label'] }}</div>
                <div class="hist-time">{{ $s->created_at->diffForHumans() }}</div>
            </div>
            <span class="hist-estado {{ $s->estado === 'atendida' ? 'estado-ok' : 'estado-pend' }}">
                {{ $s->estado === 'atendida' ? 'Atendida' : 'Pendiente' }}
            </span>
        </div>
        @endforeach
    </div>
    @endif

</div>

{{-- Modal solicitud --}}
<div class="modal-overlay" id="modal-overlay" onclick="if(event.target===this)cerrarModal()">
    <div class="modal">
        <div class="modal-handle"></div>
        <div class="modal-title" id="modal-titulo">Solicitar servicio</div>
        <div class="modal-sub">Recibirás atención en tu habitación</div>
        <form action="{{ route('huesped.solicitud') }}" method="POST" id="modal-form">
            @csrf
            <input type="hidden" name="tipo" id="modal-tipo">
            <div class="field">
                <label>Detalle (opcional)</label>
                <textarea name="descripcion" placeholder="¿Algún detalle adicional?"></textarea>
            </div>
            <button type="submit" class="btn-submit">Enviar solicitud</button>
            <button type="button" class="btn-cancel" onclick="cerrarModal()">Cancelar</button>
        </form>
    </div>
</div>

<script>
    function abrirModal(tipo, titulo) {
        document.getElementById('modal-titulo').textContent = titulo;
        document.getElementById('modal-tipo').value = tipo;
        document.getElementById('modal-overlay').classList.add('open');
        document.body.style.overflow = 'hidden';
    }
    function cerrarModal() {
        document.getElementById('modal-overlay').classList.remove('open');
        document.body.style.overflow = '';
    }
</script>

</body>
</html>

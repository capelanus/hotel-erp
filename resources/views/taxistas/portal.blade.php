<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>Portal Taxista · Mi Hostal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Cormorant+Garamond:wght@500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: #F5EFE6; font-family: 'DM Sans', sans-serif; color: #1E1407; min-height: 100vh; }
        .header { background: #1E1407; padding: 16px 20px; display: flex; align-items: center; justify-content: space-between; }
        .header-title { font-family: 'Cormorant Garamond', serif; font-size: 1.3rem; font-weight: 600; color: #F5EFE6; }
        .header-sub { font-size: 0.72rem; color: #9B8C7A; margin-top: 2px; }
        .page { max-width: 480px; margin: 0 auto; padding: 20px 16px 40px; }
        .section-label { font-size: 0.62rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: #9B8C7A; margin-bottom: 10px; }
        .card { background: white; border-radius: 12px; border: 1.5px solid #DDD0C0; overflow: hidden; margin-bottom: 12px; }
        .card-body { padding: 16px; }
        .tipo-nombre { font-weight: 700; font-size: 0.95rem; color: #1E1407; margin-bottom: 2px; }
        .tipo-meta { display: flex; gap: 16px; align-items: center; flex-wrap: wrap; margin-top: 8px; }
        .precio-tag { display: flex; flex-direction: column; }
        .precio-tag .label { font-size: 0.58rem; text-transform: uppercase; letter-spacing: 0.07em; color: #9B8C7A; font-weight: 700; }
        .precio-tag .valor { font-size: 1rem; font-weight: 700; color: #1E1407; }
        .comision-pill { background: #FDF0F4; color: #7a1a35; border: 1px solid #f5bfcc; border-radius: 999px; font-size: 0.7rem; font-weight: 700; padding: 3px 10px; display: inline-flex; align-items: center; gap: 4px; }
        .disponible-pill { border-radius: 999px; font-size: 0.68rem; font-weight: 700; padding: 3px 10px; }
        .disponible-pill.si { background: #E8F5EE; color: #1a6b3a; border: 1px solid #a8d5bc; }
        .disponible-pill.no { background: #FEF2F2; color: #9B1C1C; border: 1px solid #fca5a5; }
        .btn-reservar { width: 100%; padding: 10px; background: #3E7155; color: white; border: none; border-radius: 8px; font-size: 0.82rem; font-weight: 700; cursor: pointer; font-family: 'DM Sans', sans-serif; margin-top: 12px; }
        .btn-reservar:disabled { background: #C5B8A4; cursor: not-allowed; }
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(30,20,7,0.5); z-index: 100; align-items: flex-end; }
        .modal-overlay.open { display: flex; }
        .modal { background: white; border-radius: 16px 16px 0 0; padding: 24px 20px 32px; width: 100%; max-height: 85vh; overflow-y: auto; }
        .modal-title { font-family: 'Cormorant Garamond', serif; font-size: 1.2rem; font-weight: 600; margin-bottom: 16px; }
        .field { margin-bottom: 14px; }
        .field label { display: block; font-size: 0.65rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.07em; color: #4A3728; margin-bottom: 5px; }
        .field input, .field select, .field textarea { width: 100%; padding: 10px 12px; border: 1.5px solid #DDD0C0; border-radius: 8px; font-size: 0.88rem; font-family: 'DM Sans', sans-serif; color: #1E1407; background: #fff; outline: none; }
        .field textarea { resize: none; height: 72px; }
        .field input:focus, .field select:focus, .field textarea:focus { border-color: #B8935A; }
        .btn-submit { width: 100%; padding: 13px; background: #1E1407; color: white; border: none; border-radius: 10px; font-size: 0.9rem; font-weight: 700; cursor: pointer; font-family: 'DM Sans', sans-serif; }
        .btn-cancel { width: 100%; padding: 11px; background: none; color: #9B8C7A; border: 1.5px solid #DDD0C0; border-radius: 10px; font-size: 0.85rem; font-weight: 600; cursor: pointer; font-family: 'DM Sans', sans-serif; margin-top: 8px; }
        .alert { padding: 12px 14px; border-radius: 8px; font-size: 0.82rem; margin-bottom: 16px; }
        .alert-ok { background: #E8F5EE; color: #1a6b3a; border: 1px solid #a8d5bc; }
        .alert-err { background: #FEF2F2; color: #9B1C1C; border: 1px solid #fca5a5; }
        .mis-reservas { margin-top: 24px; }
        .reserva-item { display: flex; align-items: center; justify-content: space-between; padding: 10px 14px; border-bottom: 1px solid #F0E8DC; }
        .reserva-item:last-child { border-bottom: none; }
        .reserva-estado { font-size: 0.65rem; font-weight: 700; padding: 2px 8px; border-radius: 999px; }
        .estado-pendiente { background: #FEF9E7; color: #7a5800; border: 1px solid #e8d580; }
        .estado-confirmada { background: #E8F5EE; color: #1a6b3a; border: 1px solid #a8d5bc; }
        .estado-cancelada { background: #F5F5F5; color: #6B7280; border: 1px solid #D1D5DB; }
    </style>
</head>
<body>

<div class="header">
    <div>
        <div class="header-title">Mi Hostal Hostel</div>
        <div class="header-sub">Portal Taxista</div>
    </div>
    <div style="text-align:right">
        <div style="font-size:0.72rem;color:#F5EFE6;font-weight:600">{{ $taxista->nombre }}</div>
        @if($taxista->placa)
        <div style="font-size:0.65rem;color:#9B8C7A">{{ $taxista->placa }}</div>
        @endif
    </div>
</div>

<div class="page">

    {{-- Alertas --}}
    @if(session('reserva_ok'))
    <div class="alert alert-ok">
        ✓ Tu solicitud fue enviada. El hotel la confirmará pronto.
    </div>
    @endif

    @if(session('sin_disponibilidad'))
    <div class="alert alert-err">
        No hay habitaciones disponibles de ese tipo en este momento.
    </div>
    @endif

    @if($errors->any())
    <div class="alert alert-err">
        {{ $errors->first() }}
    </div>
    @endif

    {{-- Habitaciones --}}
    <div class="section-label">Habitaciones disponibles</div>

    @forelse($todosTipos as $tipo)
    @php
        $label = $tipoLabels[$tipo['tipo']] ?? ucwords(str_replace('_', ' ', $tipo['tipo']));
        $hayDispo = $tipo['disponibles'] > 0;
    @endphp
    <div class="card">
        <div class="card-body">
            <div style="display:flex;justify-content:space-between;align-items:flex-start">
                <div class="tipo-nombre">{{ $label }}</div>
                <span class="disponible-pill {{ $hayDispo ? 'si' : 'no' }}">
                    {{ $hayDispo ? $tipo['disponibles'].' disponible'.($tipo['disponibles'] > 1 ? 's' : '') : 'Ocupadas' }}
                </span>
            </div>
            <div class="tipo-meta">
                <div class="precio-tag">
                    <span class="label">Precio noche</span>
                    <span class="valor">S/. {{ number_format($tipo['precio_taxi'] ?? 0, 0) }}</span>
                </div>
                @if(($tipo['precio_segunda'] ?? 0) > 0)
                <div class="precio-tag">
                    <span class="label">2.ª noche+</span>
                    <span class="valor">S/. {{ number_format($tipo['precio_segunda'], 0) }}</span>
                </div>
                @endif
                @if(($tipo['comision_taxi'] ?? 0) > 0)
                <span class="comision-pill">
                    <svg width="10" height="10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V6m0 12v-2"/></svg>
                    Tu comisión: S/. {{ number_format($tipo['comision_taxi'], 0) }}
                </span>
                @endif
            </div>
            <button class="btn-reservar" {{ !$hayDispo ? 'disabled' : '' }}
                    onclick="abrirModal('{{ $tipo['tipo'] }}', '{{ $label }}')">
                {{ $hayDispo ? 'Avisar que llego con huésped' : 'Sin disponibilidad' }}
            </button>
        </div>
    </div>
    @empty
    <div class="card">
        <div class="card-body" style="text-align:center;color:#9B8C7A;font-size:0.85rem;padding:24px">
            No hay habitaciones configuradas.
        </div>
    </div>
    @endforelse

    {{-- Mis solicitudes recientes --}}
    @if($misReservas->isNotEmpty())
    <div class="mis-reservas">
        <div class="section-label" style="margin-top:8px">Mis solicitudes recientes</div>
        <div class="card">
            @foreach($misReservas as $r)
            @php
                $rLabel = $tipoLabels[$r->habitacion_tipo] ?? ucwords(str_replace('_', ' ', $r->habitacion_tipo));
                $estadoClass = match($r->estado) {
                    'confirmada' => 'estado-confirmada',
                    'cancelada'  => 'estado-cancelada',
                    default      => 'estado-pendiente',
                };
                $estadoLabel = match($r->estado) {
                    'confirmada' => 'Confirmada',
                    'cancelada'  => 'Cancelada',
                    default      => 'Pendiente',
                };
            @endphp
            <div class="reserva-item">
                <div>
                    <div style="font-size:0.82rem;font-weight:600;color:#1E1407">{{ $rLabel }}</div>
                    <div style="font-size:0.7rem;color:#9B8C7A;margin-top:1px">{{ $r->num_huespedes }} huésped{{ $r->num_huespedes > 1 ? 'es' : '' }} · {{ $r->created_at->diffForHumans() }}</div>
                </div>
                <span class="reserva-estado {{ $estadoClass }}">{{ $estadoLabel }}</span>
            </div>
            @endforeach
        </div>
    </div>
    @endif

</div>

{{-- Modal de solicitud --}}
<div class="modal-overlay" id="modal-overlay" onclick="cerrarModal(event)">
    <div class="modal" onclick="event.stopPropagation()">
        <div class="modal-title" id="modal-tipo-label">Solicitar habitación</div>
        <form action="" method="POST" id="modal-form">
            @csrf
            <input type="hidden" name="habitacion_tipo" id="modal-tipo-value">
            <div class="field">
                <label>N.° de huéspedes <span style="color:#A6375A">*</span></label>
                <select name="num_huespedes" required>
                    @for($i = 1; $i <= 4; $i++)
                    <option value="{{ $i }}">{{ $i }} {{ $i === 1 ? 'persona' : 'personas' }}</option>
                    @endfor
                </select>
            </div>
            <div class="field">
                <label>Notas adicionales (opcional)</label>
                <textarea name="notas" placeholder="Ej: van con equipaje grande, prefieren piso alto..."></textarea>
            </div>
            <button type="submit" class="btn-submit">Enviar aviso de llegada</button>
            <button type="button" class="btn-cancel" onclick="cerrarModal()">Cancelar</button>
        </form>
    </div>
</div>

<script>
    function abrirModal(tipo, label) {
        document.getElementById('modal-tipo-label').textContent = label;
        document.getElementById('modal-tipo-value').value = tipo;
        document.getElementById('modal-form').action = '{{ url('/taxista/portal/' . $taxista->token . '/reservar') }}';
        document.getElementById('modal-overlay').classList.add('open');
        document.body.style.overflow = 'hidden';
    }

    function cerrarModal(e) {
        if (e && e.target !== document.getElementById('modal-overlay')) return;
        document.getElementById('modal-overlay').classList.remove('open');
        document.body.style.overflow = '';
    }
</script>

</body>
</html>

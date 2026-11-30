<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>Mi cuenta · Hab. {{ $habitacion->numero }}</title>
    <link href="https://fonts.bunny.net/css?family=cormorant-garamond:500,600,700&family=dm-sans:400,500,600,700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'DM Sans', sans-serif; background: #F5EFE6; color: #1E1407; min-height: 100dvh; padding-bottom: 40px; }
        .header { background: #1E1407; padding: 14px 18px 16px; display: flex; align-items: center; gap: 12px; }
        .back { color: #9B8C7A; text-decoration: none; display: flex; align-items: center; }
        .header-title { font-family: 'Cormorant Garamond', serif; font-size: 1.3rem; font-weight: 600; color: #F5EFE6; }
        .page { padding: 20px 16px; max-width: 480px; margin: 0 auto; }
        .total-card { background: #1E1407; border-radius: 14px; padding: 20px; margin-bottom: 20px; text-align: center; }
        .total-label { font-size: 0.65rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: #9B8C7A; margin-bottom: 4px; }
        .total-monto { font-family: 'Cormorant Garamond', serif; font-size: 3rem; font-weight: 600; color: #F5EFE6; line-height: 1; }
        .total-sub { font-size: 0.72rem; color: #9B8C7A; margin-top: 4px; }
        .info-row { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #EDE3D4; font-size: 0.85rem; }
        .info-row:last-child { border-bottom: none; }
        .info-label { color: #9B8C7A; }
        .info-val { font-weight: 600; color: #1E1407; text-align: right; }
        .card { background: white; border: 1.5px solid #DDD0C0; border-radius: 12px; overflow: hidden; margin-bottom: 20px; }
        .card-header { padding: 12px 16px; border-bottom: 1px solid #F0E8DC; }
        .card-title { font-size: 0.65rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.09em; color: #9B8C7A; }
        .pago-row { display: flex; justify-content: space-between; align-items: center; padding: 11px 16px; border-bottom: 1px solid #F0E8DC; }
        .pago-row:last-child { border-bottom: none; }
        .pago-desc { font-size: 0.82rem; color: #4A3728; }
        .pago-monto { font-size: 0.88rem; font-weight: 700; color: #1E1407; }
        .pago-metodo { font-size: 0.65rem; color: #9B8C7A; margin-top: 1px; }
        .empty { padding: 20px 16px; text-align: center; font-size: 0.82rem; color: #9B8C7A; }
        .tipo-tag { display: inline-block; background: #EDE3D4; color: #4A3728; border-radius: 6px; font-size: 0.68rem; font-weight: 600; padding: 2px 8px; }
    </style>
</head>
<body>

<div class="header">
    <a href="{{ route('huesped.portal') }}" class="back">
        <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
    </a>
    <div class="header-title">Mi cuenta · Hab. {{ $habitacion->numero }}</div>
</div>

<div class="page">

    <div class="total-card">
        <div class="total-label">Total pagado</div>
        <div class="total-monto">S/. {{ number_format($estancia->monto_cancelado ?? 0, 2) }}</div>
        @if(($estancia->monto_deuda ?? 0) > 0)
        <div class="total-sub" style="color:#f5bfcc">Pendiente por pagar: S/. {{ number_format($estancia->monto_deuda, 2) }}</div>
        @else
        <div class="total-sub">Al día · sin deuda pendiente</div>
        @endif
    </div>

    <div class="card">
        <div class="card-header"><div class="card-title">Detalle de la estancia</div></div>
        @php
            $rawFecha = $estancia->getRawOriginal('checkout_fecha');
            $coFecha = $rawFecha ? \Carbon\Carbon::parse(substr($rawFecha, 0, 10))->locale('es')->isoFormat('D MMM YYYY') : '—';
            $rawCheckin = $estancia->getRawOriginal('checkin_fecha');
            $ciFecha = $rawCheckin ? \Carbon\Carbon::parse(substr($rawCheckin, 0, 10))->locale('es')->isoFormat('D MMM YYYY') : '—';
            $tipoLabel = [
                'estandar' => 'Estándar',
                'doble_2_1' => 'Doble 2×1', 'doble_2_2' => 'Doble 2×2',
                // Denominaciones anteriores: solo para estancias históricas
                'matrimonial_estandar' => 'Matrimonial Estándar',
                'matrimonial_superior' => 'Matrimonial Superior',
                'queen' => 'Queen', 'king' => 'King', 'doble' => 'Doble',
            ][$habitacion->tipo] ?? ucwords(str_replace('_', ' ', $habitacion->tipo));
        @endphp
        <div style="padding: 0 16px">
            <div class="info-row"><span class="info-label">Habitación</span><span class="info-val">{{ $habitacion->numero }} · {{ $tipoLabel }}</span></div>
            <div class="info-row"><span class="info-label">Check-in</span><span class="info-val">{{ $ciFecha }} {{ $estancia->checkin_hora }}</span></div>
            <div class="info-row"><span class="info-label">Check-out previsto</span><span class="info-val">{{ $coFecha }} {{ $estancia->checkout_hora ?? '12:00' }}</span></div>
            <div class="info-row"><span class="info-label">Noches</span><span class="info-val">{{ $estancia->noches ?? '1' }}</span></div>
            <div class="info-row"><span class="info-label">Precio primera noche</span><span class="info-val">S/. {{ number_format($estancia->precio_primera_noche ?? 0, 2) }}</span></div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><div class="card-title">Pagos registrados</div></div>
        @forelse($pagos as $pago)
        <div class="pago-row">
            <div>
                <div class="pago-desc">{{ $pago->descripcion ?? 'Pago en habitación' }}</div>
                <div class="pago-metodo">{{ ucfirst($pago->metodo ?? '') }}</div>
            </div>
            <div class="pago-monto">S/. {{ number_format($pago->monto, 2) }}</div>
        </div>
        @empty
        <div class="empty">Los pagos aparecerán aquí una vez registrados en recepción.</div>
        @endforelse
    </div>

</div>
</body>
</html>

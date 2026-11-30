<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QR Portal Huéspedes · {{ $empresa->nombre }}</title>
    <link href="https://fonts.bunny.net/css?family=cormorant-garamond:600,700&family=dm-sans:400,600,700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'DM Sans', sans-serif; background: #F5EFE6; padding: 24px 20px; }

        /* Barra top (solo pantalla) */
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 28px; }
        .top-title { font-family: 'Cormorant Garamond', serif; font-size: 1.5rem; font-weight: 700; color: #1E1407; }
        .top-sub { font-size: 0.75rem; color: #9B8C7A; margin-top: 2px; }
        .btn-print { padding: 9px 20px; background: #1E1407; color: white; border: none; border-radius: 8px; font-size: 0.82rem; font-weight: 700; cursor: pointer; font-family: 'DM Sans', sans-serif; }
        .btn-back { font-size: 0.78rem; color: #4A3728; text-decoration: none; padding: 8px 14px; border: 1.5px solid #DDD0C0; border-radius: 7px; }

        /* Tarjeta imprimible */
        .print-area {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 20px;
        }

        /* Cartel principal (grande, para mostrador) */
        .qr-main {
            background: white;
            border: 2px solid #DDD0C0;
            border-radius: 20px;
            padding: 32px 36px 28px;
            text-align: center;
            max-width: 380px;
            width: 100%;
        }
        .qr-hotel-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.8rem; font-weight: 700; color: #1E1407;
            margin-bottom: 4px;
        }
        .qr-tagline { font-size: 0.8rem; color: #9B8C7A; margin-bottom: 20px; }
        .qr-box {
            display: inline-block;
            padding: 14px;
            border: 1.5px solid #EDE3D4;
            border-radius: 14px;
            background: white;
            margin-bottom: 16px;
        }
        .qr-instruction {
            background: #F5EFE6;
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 0.82rem;
            color: #4A3728;
            line-height: 1.6;
            margin-bottom: 16px;
        }
        .qr-instruction strong { color: #1E1407; display: block; margin-bottom: 2px; font-size: 0.88rem; }
        .qr-url {
            font-size: 0.6rem;
            color: #C5B8A4;
            word-break: break-all;
            font-family: monospace;
        }

        /* Copias pequeñas (para habitaciones) */
        .copies-title {
            font-size: 0.65rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.1em; color: #9B8C7A; margin-top: 8px;
        }
        .copies-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            width: 100%;
            max-width: 480px;
        }
        .qr-mini {
            background: white;
            border: 1.5px solid #DDD0C0;
            border-radius: 12px;
            padding: 12px 10px;
            text-align: center;
        }
        .qr-mini-box { display: inline-block; padding: 6px; border: 1px solid #EDE3D4; border-radius: 8px; background: white; margin-bottom: 6px; }
        .qr-mini-name { font-family: 'Cormorant Garamond', serif; font-size: 0.85rem; font-weight: 700; color: #1E1407; }
        .qr-mini-sub { font-size: 0.55rem; color: #9B8C7A; }

        @media print {
            body { background: white; padding: 12px; }
            .top-bar { display: none; }
            .qr-main { border: 1.5px solid #ccc; page-break-inside: avoid; }
            .copies-title { page-break-before: always; margin-top: 0; padding-top: 12px; }
            .copies-grid { page-break-inside: avoid; }
            .qr-mini { border: 1px solid #ccc; }
        }
    </style>
</head>
<body>

<div class="top-bar">
    <div>
        <div class="top-title">QR Portal Huéspedes</div>
        <div class="top-sub">Un único código para todos los huéspedes del hotel</div>
    </div>
    <div style="display:flex;gap:8px;align-items:center">
        <a href="{{ route('huesped.solicitudes') }}" class="btn-back">← Solicitudes</a>
        <button class="btn-print" onclick="window.print()">Imprimir</button>
    </div>
</div>

<div class="print-area">

    {{-- Cartel principal --}}
    <div class="qr-main">
        <div class="qr-hotel-name">{{ $empresa->nombre }}</div>
        <div class="qr-tagline">Portal digital de huéspedes</div>

        <div class="qr-box">
            <div id="qr-main-code"></div>
        </div>

        <div class="qr-instruction">
            <strong>¿Cómo usar?</strong>
            1. Escanea el código con tu celular<br>
            2. Ingresa tu DNI (el del check-in)<br>
            3. Accede a los servicios del hotel
        </div>

        <div class="qr-url">{{ $url }}</div>
    </div>

    {{-- Divisor para habitaciones --}}
    <div class="copies-title">Copias para habitaciones (recortar)</div>

    <div class="copies-grid">
        @for ($i = 0; $i < 6; $i++)
        <div class="qr-mini">
            <div class="qr-mini-box">
                <div id="qr-mini-{{ $i }}"></div>
            </div>
            <div class="qr-mini-name">{{ $empresa->nombre }}</div>
            <div class="qr-mini-sub">Escanea para servicios</div>
        </div>
        @endfor
    </div>

</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    const URL_PORTAL = '{{ $url }}';

    new QRCode(document.getElementById('qr-main-code'), {
        text: URL_PORTAL,
        width: 200, height: 200,
        colorDark: '#1E1407', colorLight: '#ffffff',
        correctLevel: QRCode.CorrectLevel.M,
    });

    for (let i = 0; i < 6; i++) {
        new QRCode(document.getElementById('qr-mini-' + i), {
            text: URL_PORTAL,
            width: 90, height: 90,
            colorDark: '#1E1407', colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.M,
        });
    }
</script>

</body>
</html>

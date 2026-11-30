<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Mi Hostal') }} — Acceso</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=cormorant-garamond:400,400i,500i,600,600i,700i&display=swap" rel="stylesheet">
    <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body style="font-family:'DM Sans',sans-serif;margin:0;padding:0;background:#F5EFE6">

<div style="display:flex;min-height:100vh">

    {{-- LEFT: Brand panel --}}
    <div style="display:none;flex:0 0 42%;background:#6F7D5C;padding:3rem;flex-direction:column;justify-content:space-between;position:relative;overflow:hidden" class="md-panel">
        {{-- Decorative geometric --}}
        <div style="position:absolute;top:-80px;right:-80px;width:320px;height:320px;border-radius:50%;border:1px solid rgba(255,255,255,0.08)"></div>
        <div style="position:absolute;top:-40px;right:-40px;width:220px;height:220px;border-radius:50%;border:1px solid rgba(255,255,255,0.06)"></div>
        <div style="position:absolute;bottom:-100px;left:-60px;width:280px;height:280px;border-radius:50%;border:1px solid rgba(255,255,255,0.06)"></div>

        <div style="position:relative;z-index:1">
            <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2.75rem;font-style:italic;font-weight:700;color:#fff;line-height:1;letter-spacing:0.01em">
                Mi Hostal
            </div>
            <div style="font-size:0.65rem;font-weight:700;letter-spacing:0.18em;text-transform:uppercase;color:rgba(255,255,255,0.45);margin-top:6px">
                Hotel Management System
            </div>
        </div>

        <div style="position:relative;z-index:1">
            <div style="width:2.5rem;height:1px;background:#D4AA6E;margin-bottom:1.5rem"></div>
            <p style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.45rem;font-style:italic;font-weight:400;color:rgba(255,255,255,0.82);line-height:1.5;max-width:22rem">
                La hospitalidad no es un servicio —<br>es una forma de vida.
            </p>
        </div>

        <div style="position:relative;z-index:1">
            <div style="font-size:0.7rem;color:rgba(255,255,255,0.3);letter-spacing:0.06em">
                Gestión de huéspedes · Reservas · Operaciones
            </div>
        </div>
    </div>

    {{-- RIGHT: Login form --}}
    <div style="flex:1;display:flex;align-items:center;justify-content:center;padding:2rem">
        <div style="width:100%;max-width:26rem">

            {{-- Mobile brand --}}
            <div style="margin-bottom:2.5rem">
                <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2.25rem;font-style:italic;font-weight:700;color:#1E1407;line-height:1">
                    Mi Hostal
                </div>
                <div style="font-size:0.65rem;font-weight:700;letter-spacing:0.14em;text-transform:uppercase;color:#9B8C7A;margin-top:4px">
                    Hotel Management System
                </div>
            </div>

            <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.6rem;font-weight:600;color:#1E1407;margin-bottom:0.5rem;line-height:1.2">
                Bienvenido de vuelta
            </h2>
            <p style="font-size:0.85rem;color:#9B8C7A;margin-bottom:2rem">
                Ingresa tus credenciales para continuar
            </p>

            {{ $slot }}

        </div>
    </div>
</div>

<style>
    @media (min-width: 768px) {
        .md-panel { display: flex !important; }
    }
    input:-webkit-autofill { -webkit-box-shadow: 0 0 0 1000px #FDFAF5 inset !important; -webkit-text-fill-color: #1E1407 !important; }
</style>
</body>
</html>

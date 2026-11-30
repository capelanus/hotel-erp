<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Hostal Hostel — Tarifario</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Oswald:wght@600;700&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            background: #f0ead4;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-family: 'DM Sans', sans-serif;
            padding: 2rem;
        }

        .wrapper {
            width: 100%;
            max-width: 900px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 2rem;
        }

        /* Logo */
        .logo-block {
            text-align: center;
            line-height: 1;
        }
        .logo-llama {
            font-family: 'Bebas Neue', sans-serif;
            font-size: clamp(5rem, 14vw, 10rem);
            color: #c0211a;
            letter-spacing: 0.04em;
            display: block;
        }
        .logo-hostel {
            font-family: 'Oswald', sans-serif;
            font-size: clamp(1.8rem, 4.5vw, 3.5rem);
            color: #1a2a4a;
            letter-spacing: 0.55em;
            text-transform: uppercase;
            display: block;
            margin-top: -0.25em;
        }

        /* Badges */
        .badges {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.55rem 1.4rem;
            border-radius: 999px;
            font-family: 'Oswald', sans-serif;
            font-size: clamp(0.9rem, 2.2vw, 1.25rem);
            letter-spacing: 0.06em;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .badge-verde {
            border: 2.5px solid #4a8a5a;
            color: #1a4a2a;
        }
        .badge-verde strong {
            font-size: 1.15em;
            font-weight: 700;
        }
        .badge-rojo {
            border: 2.5px solid #c0211a;
            color: #8a1510;
        }

        /* Tabla tarifario */
        .tarifario-table {
            width: 100%;
            border-collapse: collapse;
        }
        .tarifario-table tr {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.9rem 1.75rem;
            border-radius: 8px;
        }
        .tarifario-table tr:nth-child(odd) {
            background: #d6e8cc;
        }
        .tarifario-table tr:nth-child(even) {
            background: transparent;
        }
        .tarifario-table .tipo-nombre {
            font-family: 'Oswald', sans-serif;
            font-size: clamp(1rem, 2.5vw, 1.5rem);
            font-weight: 600;
            color: #1a2a1a;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .tarifario-table .tipo-precio {
            font-family: 'Oswald', sans-serif;
            font-size: clamp(1.1rem, 2.8vw, 1.7rem);
            font-weight: 700;
            color: #c0211a;
            letter-spacing: 0.04em;
        }
        .extra-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.9rem 1.75rem;
            background: #d6e8cc;
            border-radius: 8px;
        }
        .extra-row .tipo-nombre {
            font-family: 'Oswald', sans-serif;
            font-size: clamp(1rem, 2.5vw, 1.5rem);
            font-weight: 600;
            color: #1a2a1a;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .extra-row .tipo-precio {
            font-family: 'Oswald', sans-serif;
            font-size: clamp(1rem, 2.5vw, 1.5rem);
            font-weight: 700;
            color: #1a4a2a;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        /* Reloj footer */
        .footer {
            display: flex;
            justify-content: space-between;
            width: 100%;
            align-items: center;
        }
        .reloj {
            font-family: 'Oswald', sans-serif;
            font-size: 1.1rem;
            color: #8a7a5a;
            letter-spacing: 0.08em;
        }
        .refresh-note {
            font-size: 0.7rem;
            color: #baa88a;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }
    </style>
</head>
<body>

@php
    $tipoNombres = [
        'estandar'              => 'Estándar',
        'doble_2_1'             => 'Doble 2+1',
        'doble_2_2'             => 'Doble 2+2',
        // Denominaciones anteriores: solo para datos históricos
        'matrimonial_estandar'  => 'Matrimonial Estándar',
        'matrimonial_superior'  => 'Matrimonial Superior',
        'queen'                 => 'Queen',
        'king'                  => 'King',
    ];
@endphp

<div class="wrapper">

    {{-- Logo --}}
    <div class="logo-block">
        <span class="logo-llama">Mi Hostal</span>
        <span class="logo-hostel">Hostel</span>
    </div>

    {{-- Badges --}}
    <div class="badges">
        @if($precioDestacar)
        <div class="badge badge-verde">
            1RA NOCHE &nbsp;<strong>S/ {{ number_format($precioDestacar, 0) }}</strong>
        </div>
        @endif
        <div class="badge badge-rojo">IGV no incluido</div>
    </div>

    {{-- Tabla de tipos --}}
    <div style="width:100%;display:flex;flex-direction:column;gap:0.35rem">
        <table class="tarifario-table">
            <tbody>
                @foreach($tiposData as $t)
                @if($t->precio_noche)
                <tr>
                    <td class="tipo-nombre">
                        {{ $tipoNombres[$t->tipo] ?? ucwords(str_replace('_', ' ', $t->tipo)) }}
                    </td>
                    <td class="tipo-precio">S/. {{ number_format($t->precio_noche, 0) }}</td>
                </tr>
                @endif
                @endforeach
            </tbody>
        </table>
        {{-- Fila extra estática --}}
        <div class="extra-row">
            <span class="tipo-nombre">Zona Coworking</span>
            <span class="tipo-precio">Gratis para huéspedes</span>
        </div>
    </div>

    {{-- Footer --}}
    <div class="footer">
        <div class="reloj" id="reloj">--:--</div>
        <div class="refresh-note">Se actualiza automáticamente</div>
    </div>

</div>

<script>
    function actualizarReloj() {
        const ahora = new Date();
        const h = String(ahora.getHours()).padStart(2, '0');
        const m = String(ahora.getMinutes()).padStart(2, '0');
        const s = String(ahora.getSeconds()).padStart(2, '0');
        document.getElementById('reloj').textContent = h + ':' + m + ':' + s;
    }
    actualizarReloj();
    setInterval(actualizarReloj, 1000);

    // Polling: cambia de pantalla en ~3s cuando el recepcionista activa un tipo
    setInterval(function() {
        fetch('/kiosco/estado')
            .then(r => r.json())
            .then(data => { if (data.tipo !== 'tarifario') location.reload(); })
            .catch(function(){});
    }, 3000);
</script>

</body>
</html>

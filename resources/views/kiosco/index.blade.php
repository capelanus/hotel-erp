<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Hostal — Habitaciones disponibles</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #1a120a;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Header */
        .kiosco-header {
            background: linear-gradient(135deg, #2c1f10 0%, #1a120a 100%);
            border-bottom: 1px solid #3a2a1a;
            padding: 1.5rem 2.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .kiosco-header h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2rem;
            font-weight: 700;
            color: #e8d5b0;
            letter-spacing: 0.02em;
        }
        .kiosco-header .subtitle {
            font-size: 0.82rem;
            color: #8a7a6a;
            margin-top: 3px;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        /* Leyenda */
        .leyenda {
            padding: 1rem 2.5rem 0.5rem;
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }
        .leyenda-item {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.75rem;
            color: #8a7a6a;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .leyenda-dot {
            width: 10px; height: 10px; border-radius: 50%;
        }

        /* Grid */
        .grid-wrapper {
            flex: 1;
            padding: 1.5rem 2.5rem 2rem;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 1.25rem;
            align-content: start;
        }

        /* Tarjeta disponible */
        .hab-disponible {
            background: linear-gradient(145deg, #1e2f22, #162419);
            border: 1.5px solid #2e5040;
            border-radius: 16px;
            padding: 1.75rem 1.5rem 1.5rem;
            cursor: default;
            transition: transform 0.15s, box-shadow 0.15s, border-color 0.15s;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .hab-disponible::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            border-radius: 14px 14px 0 0;
        }
        .hab-disponible.walkin::before  { background: #3E7155; }
        .hab-disponible.taxi::before    { background: #7c5cbf; }
        .hab-disponible.horas::before   { background: #b8860b; }

        .hab-numero {
            font-family: 'Cormorant Garamond', serif;
            font-size: 3rem;
            font-weight: 700;
            color: #e8d5b0;
            line-height: 1;
            margin-bottom: 0.4rem;
        }
        .hab-tipo-label {
            font-size: 0.68rem;
            font-weight: 700;
            color: #8a7a6a;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-bottom: 0.75rem;
        }
        .hab-precio {
            font-size: 1.5rem;
            font-weight: 700;
            line-height: 1;
        }
        .hab-precio.walkin { color: #6fcf97; }
        .hab-precio.taxi   { color: #b39ddb; }
        .hab-precio.horas  { color: #f6c90e; }
        .hab-precio-label {
            font-size: 0.68rem;
            color: #8a7a6a;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-top: 2px;
        }
        .disponible-badge {
            position: absolute;
            top: 0.75rem;
            right: 0.75rem;
            width: 8px; height: 8px;
            border-radius: 50%;
            background: #6fcf97;
            box-shadow: 0 0 6px #6fcf9788;
        }

        /* Tarjeta no disponible */
        .hab-no-disponible {
            background: #1a1410;
            border: 1.5px solid #2a2118;
            border-radius: 14px;
            padding: 1.5rem 1.25rem;
            opacity: 0.45;
            position: relative;
        }
        .hab-no-disponible .hab-numero { color: #5a4a3a; }
        .hab-no-disponible .hab-tipo-label { color: #4a3a2a; }
        .estado-badge {
            display: inline-block;
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            padding: 2px 8px;
            border-radius: 999px;
            background: #2a1a10;
            color: #8a6a5a;
            margin-top: 0.5rem;
        }

        /* Footer */
        .kiosco-footer {
            padding: 0.75rem 2.5rem;
            border-top: 1px solid #2a1f10;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .kiosco-footer .reloj {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.5rem;
            color: #8a7a6a;
            letter-spacing: 0.05em;
        }
        .kiosco-footer .refresh-note {
            font-size: 0.7rem;
            color: #4a3a2a;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }

        /* No hay disponibles */
        .empty-state {
            grid-column: 1 / -1;
            text-align: center;
            padding: 4rem 2rem;
        }
        .empty-state p {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.5rem;
            color: #4a3a2a;
        }
    </style>
</head>
<body>

@php
    $tipoLabels = [
        'walkin' => 'Walk-in',
        'taxi'   => 'Taxi',
        'horas'  => 'Por horas',
    ];
    $tipoLabel = $tipoLabels[$tipo] ?? 'Walk-in';

    $precioField = match($tipo) {
        'taxi'  => 'precio_taxi',
        'horas' => 'precio_hora',
        default => 'precio_noche',
    };

    $disponibles   = $habitaciones->where('estado', 'disponible');
    $noDisponibles = $habitaciones->where('estado', '!=', 'disponible');

    $estadoLabels = [
        'ocupada'       => 'Ocupada',
        'mantenimiento' => 'Mantenimiento',
        'limpieza'      => 'Limpieza',
    ];
@endphp

{{-- Header --}}
<div class="kiosco-header">
    <div>
        <h1>Mi Hostal Hostel</h1>
        <div class="subtitle">Habitaciones disponibles</div>
    </div>
    <div style="text-align:right">
        <div style="font-family:'Cormorant Garamond',serif;font-size:1.8rem;color:#e8d5b0" id="reloj">--:--</div>
        <div style="font-size:0.7rem;color:#8a7a6a;text-transform:uppercase;letter-spacing:0.06em">Hora local</div>
    </div>
</div>

{{-- Leyenda --}}
<div class="leyenda">
    <div class="leyenda-item">
        <div class="leyenda-dot" style="background:#6fcf97;box-shadow:0 0 5px #6fcf9766"></div>
        Disponible
    </div>
    <div class="leyenda-item">
        <div class="leyenda-dot" style="background:#3a2a1a"></div>
        No disponible
    </div>
</div>

{{-- Grid de habitaciones --}}
<div class="grid-wrapper">

    @if($disponibles->isEmpty() && $noDisponibles->isEmpty())
        <div class="empty-state">
            <p>No hay habitaciones registradas.</p>
        </div>
    @else

        {{-- Disponibles --}}
        @foreach($disponibles as $h)
        @php $precio = $h->{$precioField}; @endphp
        <div class="hab-disponible {{ $tipo }}">
            <div class="disponible-badge"></div>
            <div class="hab-numero">{{ $h->numero }}</div>
            <div class="hab-tipo-label">{{ ucwords(str_replace('_', ' ', $h->tipo)) }}</div>

            @if(Auth::check() && Auth::user()->rol === 'admin' && ($h->tipo_cama || !empty($h->streaming)))
            @php
                $streamLabels = [
                    'youtube' => 'YouTube',
                    'netflix' => 'Netflix',
                    'amazon'  => 'Prime',
                    'disney'  => 'Disney+',
                    'max'     => 'Max',
                    'hbo'     => 'HBO',
                ];
                $streamColors = [
                    'youtube' => '#c0392b',
                    'netflix' => '#c0392b',
                    'amazon'  => '#1a6fa8',
                    'disney'  => '#1a3bbf',
                    'max'     => '#1a2fbf',
                    'hbo'     => '#5b1fa8',
                ];
            @endphp
            <div style="border-top:1px solid #2a3d30;margin:0.85rem 0;padding-top:0.85rem;display:flex;flex-direction:column;gap:0.6rem">
                @if($h->tipo_cama)
                <div style="display:flex;align-items:center;gap:7px">
                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="#6a9a82" stroke-width="1.5" style="flex-shrink:0">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v8.25m19.5 0H2.25m19.5 0a2.25 2.25 0 0 1-2.25 2.25H4.5a2.25 2.25 0 0 1-2.25-2.25m19.5 0v.75A2.25 2.25 0 0 1 19.5 21H4.5a2.25 2.25 0 0 1-2.25-2.25v-.75"/>
                    </svg>
                    <span style="font-size:0.75rem;color:#a0b8a8;font-weight:500">{{ $h->tipo_cama }}</span>
                </div>
                @endif
                @if(!empty($h->streaming))
                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap">
                    <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="#6a9a82" stroke-width="1.5" style="flex-shrink:0">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 20.25h12m-7.5-3v3m-4.875-3h17.25c.621 0 1.125-.504 1.125-1.125V4.875C21.75 4.254 21.246 3.75 20.625 3.75H3.375c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125Z"/>
                    </svg>
                    @foreach($h->streaming as $s)
                        @if(isset($streamLabels[$s]))
                        <span style="font-size:0.65rem;font-weight:700;padding:2px 8px;border-radius:999px;background:{{ $streamColors[$s] ?? '#333' }}22;color:{{ $streamColors[$s] ?? '#aaa' }};border:1px solid {{ $streamColors[$s] ?? '#555' }}44;letter-spacing:0.03em">
                            {{ $streamLabels[$s] }}
                        </span>
                        @endif
                    @endforeach
                </div>
                @endif
            </div>
            @else
            <div style="margin-bottom:0.5rem"></div>
            @endif

            @if($precio)
                <div class="hab-precio {{ $tipo }}">S/ {{ number_format($precio, 0) }}</div>
                <div class="hab-precio-label">
                    @if($tipo === 'horas') por 3 horas @else por noche @endif
                </div>
                @if($tipo === 'taxi' && $h->precio_taxi_segunda)
                <div style="margin-top:8px;padding-top:8px;border-top:1px solid #2e4035">
                    <div style="font-size:0.95rem;font-weight:700;color:#b39ddb;line-height:1">
                        S/ {{ number_format($h->precio_taxi_segunda, 0) }}
                    </div>
                    <div style="font-size:0.6rem;color:#7a6a8a;text-transform:uppercase;letter-spacing:0.07em;margin-top:2px">2da noche en adelante</div>
                </div>
                @endif
            @else
                <div class="hab-precio-label" style="color:#6a5a4a;font-size:0.75rem;margin-top:0.5rem">Consultar precio</div>
            @endif
        </div>
        @endforeach

        {{-- No disponibles --}}
        @foreach($noDisponibles as $h)
        <div class="hab-no-disponible">
            <div class="hab-numero">{{ $h->numero }}</div>
            <div class="hab-tipo-label">{{ ucwords(str_replace('_', ' ', $h->tipo)) }}</div>
            <div class="estado-badge">{{ $estadoLabels[$h->estado] ?? ucfirst($h->estado) }}</div>
        </div>
        @endforeach

        @if($disponibles->isEmpty())
        <div class="empty-state">
            <p>Sin habitaciones disponibles en este momento.</p>
        </div>
        @endif

    @endif

</div>

{{-- Footer --}}
<div class="kiosco-footer">
    <div class="reloj" id="reloj-footer">--:--</div>
    <div class="refresh-note">Se actualiza automáticamente cada 30 segundos</div>
</div>

<script>
    function actualizarReloj() {
        const ahora = new Date();
        const h = String(ahora.getHours()).padStart(2, '0');
        const m = String(ahora.getMinutes()).padStart(2, '0');
        const s = String(ahora.getSeconds()).padStart(2, '0');
        const el = document.getElementById('reloj-footer');
        if (el) el.textContent = h + ':' + m + ':' + s;
    }
    actualizarReloj();
    setInterval(actualizarReloj, 1000);

    // Polling: vuelve al tarifario en ~3s cuando el recepcionista lo activa o expira el tiempo
    const tipoActual = '{{ $tipo }}';
    setInterval(function() {
        fetch('/kiosco/estado')
            .then(r => r.json())
            .then(data => { if (data.tipo !== tipoActual) location.reload(); })
            .catch(function(){});
    }, 3000);
</script>

</body>
</html>

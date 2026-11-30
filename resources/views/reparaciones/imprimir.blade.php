<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reparaciones pendientes — Mi Hostal Hostel</title>
    <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0 }
        body { font-family: 'DM Sans', Arial, sans-serif; background: #f0f0f0; color: #000; font-size: 12px }

        .page { background: #fff; max-width: 820px; margin: 0 auto; padding: 16px }

        .print-bar { display: flex; align-items: center; gap: 10px; justify-content: space-between; margin-bottom: 16px; padding: 12px 16px; background: #6F7D5C; border-radius: 8px }
        .print-bar a { color: rgba(255,255,255,0.8); text-decoration: none; font-size: 13px; font-weight: 500 }
        .print-bar a:hover { color: #fff }
        .btn-print { background: #fff; color: #1E1407; border: none; border-radius: 6px; padding: 8px 20px; font-size: 13px; font-weight: 700; cursor: pointer; font-family: 'DM Sans', sans-serif }

        @media print {
            body { background: #fff }
            .print-bar { display: none }
            .page { padding: 0; max-width: 100% }
            @page { margin: 12mm }
        }

        .header { border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 14px }
        .header h1 { font-size: 16px; font-weight: 700 }
        .header .meta { font-size: 10px; color: #555; margin-top: 3px }

        .badge-alta  { background: #fce4ec; color: #8c2240; border: 1px solid #f48fb1; padding: 1px 7px; border-radius: 999px; font-size: 9px; font-weight: 700; text-transform: uppercase; white-space: nowrap }
        .badge-media { background: #fef4cc; color: #7a5800; border: 1px solid #f5d878; padding: 1px 7px; border-radius: 999px; font-size: 9px; font-weight: 700; text-transform: uppercase; white-space: nowrap }
        .badge-baja  { background: #d6f0e2; color: #1e5c38; border: 1px solid #6fcf97; padding: 1px 7px; border-radius: 999px; font-size: 9px; font-weight: 700; text-transform: uppercase; white-space: nowrap }

        .item { border: 1px solid #ccc; border-radius: 6px; margin-bottom: 8px; padding: 10px 12px; display: flex; gap: 12px; align-items: flex-start; break-inside: avoid }
        .item-check { flex-shrink: 0; width: 18px; height: 18px; border: 1.5px solid #555; border-radius: 3px; margin-top: 2px }
        .item-body { flex: 1 }
        .item-top { display: flex; align-items: center; gap: 8px; margin-bottom: 4px; flex-wrap: wrap }
        .item-hab { font-size: 14px; font-weight: 700 }
        .item-desc { font-size: 12px; color: #222; line-height: 1.4 }
        .item-meta { font-size: 10px; color: #777; margin-top: 4px }

        .item-alta  { border-left: 4px solid #8c2240 }
        .item-media { border-left: 4px solid #7a5800 }
        .item-baja  { border-left: 4px solid #1e5c38 }

        .empty { text-align: center; padding: 40px; color: #777; font-style: italic }

        .section-group { margin-bottom: 16px }
        .section-group-title { font-size: 10px; font-weight: 700; color: #777; text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 6px; padding-bottom: 3px; border-bottom: 1px solid #ddd }

        .firma { margin-top: 32px; display: grid; grid-template-columns: 1fr 1fr; gap: 24px }
        .firma-box { border-top: 1px solid #000; padding-top: 4px; font-size: 10px; color: #555 }
    </style>
</head>
<body>

<div class="print-bar">
    <a href="{{ route('reparaciones.index') }}">← Volver a Reparaciones</a>
    <span style="color:rgba(255,255,255,0.7);font-size:12px">{{ $pendientes->count() }} {{ $pendientes->count() === 1 ? 'incidencia pendiente' : 'incidencias pendientes' }} · ordenadas por habitación</span>
    <button class="btn-print" onclick="window.print()">🖨️ Imprimir / Guardar PDF</button>
</div>

<div class="page">

    <div class="header">
        <h1>Mi Hostal Hostel — Incidencias pendientes de mantenimiento</h1>
        <div class="meta">
            Generado el {{ now()->locale('es')->isoFormat('dddd D [de] MMMM YYYY [a las] H:mm') }}
            · {{ $pendientes->count() }} {{ $pendientes->count() === 1 ? 'tarea pendiente' : 'tareas pendientes' }}
            · Ordenado por número de habitación
        </div>
    </div>

    @if($pendientes->isEmpty())
        <div class="empty">Sin incidencias pendientes. ¡Todo en orden! 🎉</div>
    @else
        @php
            $porHab = $pendientes->groupBy(fn($r) => $r->habitacion ? 'Hab. '.$r->habitacion->numero : 'General');
        @endphp

        @foreach($porHab as $label => $items)
        <div class="section-group">
            <div class="section-group-title">{{ $label }}</div>
            @foreach($items as $r)
            @php $p = \App\Models\Reparacion::$prioridades[$r->prioridad] ?? \App\Models\Reparacion::$prioridades['media']; @endphp
            <div class="item item-{{ $r->prioridad }}">
                <div class="item-check"></div>
                <div class="item-body">
                    <div class="item-top">
                        <span class="item-hab">{{ $r->habitacion ? 'Hab. '.$r->habitacion->numero : 'General' }}</span>
                        <span class="badge-{{ $r->prioridad }}">{{ $p['label'] }}</span>
                    </div>
                    <div class="item-desc">{{ $r->descripcion }}</div>
                    <div class="item-meta">
                        Reportado por {{ $r->reportadoPor?->nombre ?? '—' }}
                        · {{ $r->created_at->locale('es')->isoFormat('D MMM YYYY [a las] H:mm') }}
                        ({{ $r->created_at->diffForHumans() }})
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        @endforeach

        <div class="firma">
            <div class="firma-box">Responsable de mantenimiento</div>
            <div class="firma-box">Fecha de entrega</div>
        </div>
    @endif

</div>
</body>
</html>

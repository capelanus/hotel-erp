<x-app-layout>
<x-slot name="header">Historial de la habitación</x-slot>

@php
    $tiposLlegada = ['walkin' => 'Walk-in', 'booking' => 'Booking', 'taxi' => 'Taxi', 'horas' => 'Horas', 'cambio_hab' => 'Cambio de hab.'];
    $estadosHab   = [
        'disponible'    => ['Disponible', '#d6f0e2', '#1e5c38'],
        'ocupada'       => ['Ocupada', '#d4e6f7', '#1a3d6e'],
        'mantenimiento' => ['En limpieza', '#fef4cc', '#7a5800'],
        'no_disponible' => ['Fuera de servicio', '#fce4ec', '#8c2240'],
    ];
    $est = $estadosHab[$habitacion->estado] ?? [ucfirst($habitacion->estado), '#EDE3D4', '#4A3728'];
    $f   = fn ($d) => $d->toDateString();
    $hoy = \Carbon\Carbon::today();
    $atajos = [
        'Hoy'        => [$hoy, $hoy],
        '7 días'     => [$hoy->copy()->subDays(6), $hoy],
        '30 días'    => [$hoy->copy()->subDays(29), $hoy],
        'Este mes'   => [$hoy->copy()->startOfMonth(), $hoy],
        'Mes pasado' => [$hoy->copy()->subMonthNoOverflow()->startOfMonth(), $hoy->copy()->subMonthNoOverflow()->endOfMonth()],
    ];
    $porDia = $eventos->groupBy(fn ($e) => $e['fecha']->toDateString());
    $conteo = $eventos->countBy('categoria');
@endphp

<style>
.hh-card { background:#FDFAF5;border:1px solid #EDE3D4;border-radius:12px }
.hh-in { padding:8px 11px;border:1.5px solid #DDD0C0;border-radius:8px;background:#fff;font-family:'DM Sans',sans-serif;font-size:0.85rem;color:#1E1407 }
.hh-lbl { font-size:0.66rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#9B8C7A }
.hh-atajo { padding:6px 11px;border:1.5px solid #DDD0C0;border-radius:999px;background:#fff;color:#4A3728;font-size:0.76rem;font-weight:600;text-decoration:none;white-space:nowrap }
.hh-atajo:hover, .hh-atajo.activo { background:#EDE3D4;border-color:#B8935A;color:#1E1407 }
.hh-kpi { flex:1;min-width:140px;padding:0.85rem 1rem }
.hh-kpi-n { font-family:'Cormorant Garamond',Georgia,serif;font-size:1.65rem;font-weight:700;color:#1E1407;line-height:1.1 }
.hh-kpi-l { font-size:0.66rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#9B8C7A;margin-top:3px }
.hh-th { text-align:left;padding:8px 12px;font-size:0.66rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#9B8C7A;border-bottom:1.5px solid #EDE3D4;white-space:nowrap }
.hh-td { padding:9px 12px;border-bottom:1px solid #F3ECE1;font-size:0.84rem;color:#4A3728;vertical-align:top }
.hh-chip { display:inline-flex;align-items:center;gap:5px;padding:6px 12px;border:1.5px solid #DDD0C0;border-radius:999px;background:#fff;font-size:0.78rem;font-weight:600;color:#4A3728;cursor:pointer;font-family:'DM Sans',sans-serif }
.hh-chip.activo { background:#1E1407;border-color:#1E1407;color:#fff }
.hh-chip span { font-size:0.68rem;opacity:.75 }
.hh-dia { position:sticky;top:0;background:#F5EFE6;padding:8px 2px;font-size:0.8rem;font-weight:700;color:#6B5744;z-index:1 }
.hh-ev { display:grid;grid-template-columns:52px 200px 1fr auto;gap:12px;align-items:start;padding:10px 14px;border-bottom:1px solid #F3ECE1 }
.hh-ev:last-child { border-bottom:none }
.hh-hora { font-size:0.82rem;font-weight:700;color:#1E1407;font-variant-numeric:tabular-nums }
.hh-tag { display:inline-flex;align-items:center;gap:5px;padding:3px 9px;border-radius:999px;border:1px solid;font-size:0.72rem;font-weight:700;white-space:nowrap }
.hh-det { font-size:0.84rem;color:#1E1407;line-height:1.45 }
.hh-quien { font-size:0.74rem;color:#9B8C7A;white-space:nowrap;text-align:right }
@media (max-width: 760px) {
    .hh-ev { grid-template-columns:48px 1fr; }
    .hh-ev .hh-tag-wrap { grid-column:2 }
    .hh-ev .hh-det { grid-column:2 }
    .hh-ev .hh-quien { grid-column:2;text-align:left }
}
</style>

<div style="display:flex;align-items:flex-end;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin-bottom:1rem">
    <div>
        <div class="hh-lbl">Historial de la habitación</div>
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2.1rem;font-weight:700;color:#1E1407;line-height:1.1;margin-top:2px">
            Hab. {{ $habitacion->numero }}
            <span style="font-family:'DM Sans',sans-serif;font-size:0.85rem;font-weight:500;color:#9B8C7A;text-transform:capitalize">{{ str_replace('_', ' ', $habitacion->tipo) }}</span>
            <span style="font-family:'DM Sans',sans-serif;font-size:0.68rem;font-weight:700;padding:3px 10px;border-radius:999px;background:{{ $est[1] }};color:{{ $est[2] }};vertical-align:middle">{{ $est[0] }}</span>
        </h1>
        <p style="font-size:0.82rem;color:#9B8C7A;margin-top:4px">
            Del {{ $desde->locale('es')->isoFormat('D [de] MMMM') }} al {{ $hasta->locale('es')->isoFormat('D [de] MMMM [de] YYYY') }}
        </p>
    </div>
</div>

@if($errors->any())
    <div class="flash-error">{{ $errors->first() }}</div>
@endif

{{-- Filtros --}}
<form method="GET" id="hh-form" action="{{ route('habitaciones.historial', $habitacion) }}" class="hh-card"
      style="display:flex;flex-wrap:wrap;align-items:flex-end;gap:0.75rem;padding:0.9rem 1.1rem;margin-bottom:1rem">
    <label style="display:flex;flex-direction:column;gap:4px">
        <span class="hh-lbl">Habitación</span>
        <select class="hh-in" onchange="cambiarHabitacion(this.value)" style="min-width:140px">
            @foreach($habitaciones as $h)
                <option value="{{ route('habitaciones.historial', $h) }}" {{ $h->id === $habitacion->id ? 'selected' : '' }}>
                    Hab. {{ $h->numero }} · {{ str_replace('_', ' ', $h->tipo) }}
                </option>
            @endforeach
        </select>
    </label>
    <label style="display:flex;flex-direction:column;gap:4px">
        <span class="hh-lbl">Desde</span>
        <input type="date" name="desde" class="hh-in" value="{{ $f($desde) }}" max="{{ $f($hoy) }}">
    </label>
    <label style="display:flex;flex-direction:column;gap:4px">
        <span class="hh-lbl">Hasta</span>
        <input type="date" name="hasta" class="hh-in" value="{{ $f($hasta) }}" max="{{ $f($hoy) }}">
    </label>
    <button type="submit" class="hh-in" style="background:#3E7155;border-color:#3E7155;color:#fff;font-weight:700;cursor:pointer;padding:9px 18px">Ver</button>
    <div style="display:flex;gap:6px;flex-wrap:wrap;margin-left:auto">
        @foreach($atajos as $nombre => [$a, $b])
            <a class="hh-atajo {{ $f($a) === $f($desde) && $f($b) === $f($hasta) ? 'activo' : '' }}"
               href="{{ route('habitaciones.historial', [$habitacion, 'desde' => $f($a), 'hasta' => $f($b)]) }}">{{ $nombre }}</a>
        @endforeach
    </div>
</form>

{{-- Resumen --}}
<div style="display:flex;gap:0.75rem;flex-wrap:wrap;margin-bottom:1.25rem">
    <div class="hh-card hh-kpi">
        <div class="hh-kpi-n">{{ $resumen['ocupacion'] }}%</div>
        <div class="hh-kpi-l">Ocupación · {{ $resumen['noches_ocupadas'] }} de {{ $resumen['dias'] }} noches</div>
    </div>
    <div class="hh-card hh-kpi">
        <div class="hh-kpi-n">{{ $resumen['estancias']->count() }}</div>
        <div class="hh-kpi-l">Estancias</div>
    </div>
    <div class="hh-card hh-kpi">
        <div class="hh-kpi-n">S/ {{ number_format($resumen['cobrado'], 2) }}</div>
        <div class="hh-kpi-l">Pagado por esas estancias</div>
    </div>
    <div class="hh-card hh-kpi">
        <div class="hh-kpi-n">{{ $resumen['limpiezas'] }}</div>
        <div class="hh-kpi-l">Limpiezas terminadas</div>
    </div>
    <div class="hh-card hh-kpi">
        <div class="hh-kpi-n">{{ $resumen['reparaciones'] }}</div>
        <div class="hh-kpi-l">Reparaciones reportadas</div>
    </div>
    <div class="hh-card hh-kpi">
        <div class="hh-kpi-n">{{ $resumen['pedidos'] }}</div>
        <div class="hh-kpi-l">Pedidos del huésped</div>
    </div>
</div>

{{-- Estancias --}}
<div class="hh-lbl" style="margin-bottom:6px">Estancias en el período</div>
<div class="hh-card" style="overflow-x:auto;margin-bottom:1.5rem">
    @if($resumen['estancias']->isEmpty())
        <p style="padding:1.25rem;font-size:0.85rem;color:#9B8C7A">Nadie se alojó en esta habitación en esas fechas.</p>
    @else
        <table style="width:100%;border-collapse:collapse;min-width:640px">
            <thead><tr>
                <th class="hh-th">Huésped</th><th class="hh-th">Entrada</th><th class="hh-th">Salida</th>
                <th class="hh-th">Tipo</th><th class="hh-th" style="text-align:right">Noches en el rango</th>
                <th class="hh-th" style="text-align:right">Pagado</th><th class="hh-th"></th>
            </tr></thead>
            <tbody>
            @foreach($resumen['estancias'] as $e)
                <tr>
                    <td class="hh-td" style="font-weight:700;color:#1E1407">{{ $e['huesped'] }}</td>
                    <td class="hh-td" style="white-space:nowrap">{{ $e['checkin'] }}</td>
                    <td class="hh-td" style="white-space:nowrap">{{ $e['checkout'] }}
                        @if($e['estado'] === 'ocupada')<span style="font-size:0.68rem;font-weight:700;color:#1a3d6e"> · en casa</span>@endif
                    </td>
                    <td class="hh-td">{{ $tiposLlegada[$e['tipo']] ?? $e['tipo'] }}</td>
                    <td class="hh-td" style="text-align:right">{{ $e['tipo'] === 'horas' ? 'por horas' : $e['noches'] }}</td>
                    <td class="hh-td" style="text-align:right;font-weight:700">S/ {{ number_format($e['cobrado'], 2) }}</td>
                    <td class="hh-td"><a href="{{ $e['url'] }}" style="color:#2D5F8A;font-weight:600;font-size:0.8rem">Ver</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>

{{-- Actividad --}}
<div style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;flex-wrap:wrap;margin-bottom:8px">
    <div class="hh-lbl">Actividad · {{ $eventos->count() }} {{ $eventos->count() === 1 ? 'registro' : 'registros' }}</div>
    @if($eventos->isNotEmpty())
    <div style="display:flex;gap:6px;flex-wrap:wrap" id="hh-filtros">
        <button type="button" class="hh-chip activo" data-cat="">Todo <span>{{ $eventos->count() }}</span></button>
        @foreach($categorias as $clave => $nombre)
            @if(($conteo[$clave] ?? 0) > 0)
                <button type="button" class="hh-chip" data-cat="{{ $clave }}">{{ $nombre }} <span>{{ $conteo[$clave] }}</span></button>
            @endif
        @endforeach
    </div>
    @endif
</div>

@if($eventos->isEmpty())
    <div class="hh-card" style="padding:2rem 1rem;text-align:center;color:#9B8C7A;font-size:0.88rem">
        No hay actividad registrada para esta habitación en esas fechas.
    </div>
@else
    <div id="hh-eventos">
    @foreach($porDia as $dia => $delDia)
        <div class="hh-bloque">
            <div class="hh-dia">{{ \Illuminate\Support\Str::ucfirst(\Carbon\Carbon::parse($dia)->locale('es')->isoFormat('dddd D [de] MMMM')) }}</div>
            <div class="hh-card" style="margin-bottom:0.75rem">
            @foreach($delDia as $ev)
                <div class="hh-ev" data-cat="{{ $ev['categoria'] }}">
                    <div class="hh-hora">{{ $ev['fecha']->format('H:i') }}</div>
                    <div class="hh-tag-wrap">
                        <span class="hh-tag" style="background:{{ $ev['color']['bg'] }};color:{{ $ev['color']['color'] }};border-color:{{ $ev['color']['border'] }}">
                            {{ $ev['icono'] }} {{ $ev['etiqueta'] }}
                        </span>
                    </div>
                    <div class="hh-det">
                        {{ $ev['detalle'] }}
                        @if($ev['url'])<a href="{{ $ev['url'] }}" style="color:#2D5F8A;font-weight:600;font-size:0.78rem;margin-left:4px">Ver</a>@endif
                    </div>
                    <div class="hh-quien">{{ $ev['usuario'] ?? '—' }}</div>
                </div>
            @endforeach
            </div>
        </div>
    @endforeach
    </div>
@endif

<script>
function cambiarHabitacion(url) {
    const f = document.getElementById('hh-form');
    const q = new URLSearchParams({ desde: f.desde.value, hasta: f.hasta.value });
    location.href = url + '?' + q.toString();
}

// Filtro por tipo de actividad: oculta lo demás y los días que quedan vacíos.
document.querySelectorAll('#hh-filtros .hh-chip').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('#hh-filtros .hh-chip').forEach(b => b.classList.toggle('activo', b === btn));
        const cat = btn.dataset.cat;
        document.querySelectorAll('#hh-eventos .hh-ev').forEach(ev => {
            ev.style.display = !cat || ev.dataset.cat === cat ? '' : 'none';
        });
        document.querySelectorAll('#hh-eventos .hh-bloque').forEach(b => {
            b.style.display = [...b.querySelectorAll('.hh-ev')].some(ev => ev.style.display !== 'none') ? '' : 'none';
        });
    });
});
</script>
</x-app-layout>

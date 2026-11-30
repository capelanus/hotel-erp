<x-app-layout>
<x-slot name="header">Calificaciones</x-slot>

@php
    $col  = fn ($v) => $v === null ? '#C9BDA9' : \App\Services\CalificacionTurno::color((float) $v);
    $n    = fn ($v) => $v === null ? '—' : round($v);
    $tLbl = fn ($t) => \App\Services\CalificacionTurno::turnoLabel($t);
@endphp
<style>
    .cf-head { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.75rem; margin-bottom:1.25rem }
    .cf-nav { display:flex; align-items:center; gap:8px }
    .cf-nav a, .cf-nav span { display:inline-flex; align-items:center; justify-content:center; height:38px; padding:0 14px; border:1.5px solid #E3DACB; border-radius:8px; background:#fff; color:#1E1407; font-size:0.85rem; font-weight:600; text-decoration:none }
    .cf-nav span { background:#6F7D5C; color:#fff; border-color:#6F7D5C; min-width:170px }
    .cf-nav a.off { opacity:.4; pointer-events:none }
    .cf-card { background:#fff; border:1px solid #EDE3D4; border-radius:14px; padding:16px 18px; margin-bottom:16px; min-width:0 }
    .cf-card h3 { font-size:0.8rem; font-weight:700; letter-spacing:0.03em; text-transform:uppercase; color:#59694A; margin:0 0 12px }
    .cf-people { display:grid; grid-template-columns:repeat(auto-fill,minmax(250px,1fr)); gap:14px; margin-bottom:16px }
    .cf-p { background:#fff; border:1px solid #EDE3D4; border-radius:14px; padding:14px 16px }
    .cf-bar { height:6px; background:#F1EADF; border-radius:999px; overflow:hidden; margin-top:3px }
    .cf-row { display:flex; justify-content:space-between; font-size:0.76rem; color:#4A3728; margin-top:7px }
    .cf-t { width:100%; border-collapse:collapse; font-size:0.82rem }
    .cf-t th { text-align:left; font-size:0.64rem; font-weight:700; letter-spacing:0.05em; text-transform:uppercase; color:#9B8C7A; padding:6px 8px; border-bottom:1.5px solid #EDE3D4; white-space:nowrap }
    .cf-t td { padding:8px; border-bottom:1px solid #F1EADF; vertical-align:top }
    .cf-wrap { overflow-x:auto; -webkit-overflow-scrolling:touch }
</style>

<div class="cf-head">
    <div>
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Calificaciones de recepción</h1>
        <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">
            Nota de cada turno cerrado: tareas {{ $pesos['tareas'] }}% · puntualidad {{ $pesos['puntualidad'] }}% · caja {{ $pesos['caja'] }}% · registros {{ $pesos['registros'] }}% · cierre {{ $pesos['cierre'] }}%
        </p>
    </div>
    <div class="cf-nav">
        <a href="{{ route('calificaciones.index', ['mes' => $mesAnterior]) }}" title="Mes anterior">←</a>
        <span>{{ $tituloMes }}</span>
        <a href="{{ route('calificaciones.index', ['mes' => $mesSiguiente]) }}" class="{{ $esMesActual ? 'off' : '' }}" title="Mes siguiente">→</a>
    </div>
</div>

@if($turnos->isEmpty())
    <div class="cf-card" style="text-align:center;color:#9B8C7A;font-size:0.85rem;font-style:italic;padding:2rem">
        Todavía no hay turnos calificados en este mes. La nota se calcula cuando el recepcionista cierra su turno.
    </div>
@else
    {{-- Una tarjeta por persona --}}
    <div class="cf-people">
        @foreach($porPersona as $i => $p)
        <div class="cf-p">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem">
                <div>
                    <div style="font-weight:700;color:#1E1407;font-size:0.95rem">{{ $i === 0 && $porPersona->count() > 1 ? '🏆 ' : '' }}{{ $p['nombre'] }}</div>
                    <div style="font-size:0.72rem;color:#9B8C7A">{{ $p['turnos'] }} {{ $p['turnos'] === 1 ? 'turno' : 'turnos' }}</div>
                </div>
                <div style="text-align:right">
                    <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2rem;font-weight:700;line-height:1;color:{{ $col($p['nota']) }}">{{ round($p['nota']) }}</div>
                    <div style="font-size:0.68rem;color:#D4AA6E;letter-spacing:1px">{{ str_repeat('★', (int) floor($p['nota'] / 20 + 0.25)) }}<span style="color:#E3DACB">{{ str_repeat('★', 5 - (int) floor($p['nota'] / 20 + 0.25)) }}</span></div>
                </div>
            </div>
            @foreach(['tareas' => 'Tareas', 'puntualidad' => 'Puntualidad', 'caja' => 'Caja', 'registros' => 'Registros'] as $k => $l)
            <div class="cf-row"><span>{{ $l }}</span><strong style="color:{{ $col($p[$k]) }}">{{ $n($p[$k]) }}</strong></div>
            <div class="cf-bar"><div style="height:100%;width:{{ $p[$k] ?? 0 }}%;background:{{ $col($p[$k]) }}"></div></div>
            @endforeach
            <div style="font-size:0.74rem;color:#4A3728;margin-top:10px;padding-top:8px;border-top:1px dashed #EDE3D4;line-height:1.6">
                @if($p['tardanzas'])
                    <span style="color:#B5473C;font-weight:700">{{ $p['tardanzas'] }} {{ $p['tardanzas'] === 1 ? 'tardanza' : 'tardanzas' }}</span> · {{ $p['min_tarde'] }} min en total · la mayor, {{ $p['peor_tarde'] }} min
                @else
                    <span style="color:#2F7D52;font-weight:700">Siempre a tiempo</span>
                @endif
                @if($p['sin_cierre'])<br><span style="color:#B5473C">{{ $p['sin_cierre'] }} turno(s) sin cerrar ni contar la caja</span>@endif
            </div>
        </div>
        @endforeach
    </div>

    {{-- Turno por turno --}}
    <div class="cf-card">
        <h3>Turno por turno</h3>
        <div class="cf-wrap">
        <table class="cf-t">
            <thead><tr><th>Fecha</th><th>Recepcionista</th><th>Turno</th><th>Entró</th><th>Tareas</th><th>Caja</th><th>Registros</th><th style="text-align:right">Nota</th></tr></thead>
            <tbody>
            @foreach($turnos as $t)
            @php $d = $t->calificacion_detalle['partes'] ?? []; $min = (int) $t->minutos_tarde; @endphp
            <tr>
                <td style="white-space:nowrap">{{ \Carbon\Carbon::parse($t->inicio_turno)->locale('es')->isoFormat('ddd D') }}</td>
                <td style="font-weight:700;white-space:nowrap">{{ $t->usuario?->nombre }}</td>
                <td style="white-space:nowrap">{{ $tLbl($t->turno_tipo) }}</td>
                <td style="white-space:nowrap">
                    {{ \Carbon\Carbon::parse($t->inicio_turno)->format('H:i') }}
                    <div style="font-size:0.68rem;font-weight:700;color:{{ $min > 5 ? '#B5473C' : '#2F7D52' }}">{{ $min > 5 ? $min . ' min tarde' : ($min < 0 ? abs($min) . ' min antes' : 'a tiempo') }}</div>
                </td>
                <td>
                    <span style="font-weight:700;color:{{ $col($d['tareas']['puntos'] ?? null) }}">{{ $d['tareas']['detalle'] ?? '—' }}</span>
                    @if(!empty($d['tareas']['pendientes']))<div style="font-size:0.68rem;color:#9B8C7A;max-width:260px">No hizo: {{ implode(' · ', $d['tareas']['pendientes']) }}</div>@endif
                </td>
                <td style="color:{{ $col($d['caja']['puntos'] ?? null) }};font-weight:600;white-space:nowrap">{{ $d['caja']['detalle'] ?? '—' }}</td>
                <td style="font-size:0.76rem;color:{{ $col($d['registros']['puntos'] ?? null) }}">{{ $d['registros']['detalle'] ?? '—' }}</td>
                <td style="text-align:right;white-space:nowrap">
                    <a href="{{ route('turno.reporte', $t) }}" style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.3rem;font-weight:700;text-decoration:none;color:{{ $col($t->calificacion) }}">{{ round($t->calificacion) }}</a>
                </td>
            </tr>
            @endforeach
            </tbody>
        </table>
        </div>
    </div>
@endif

</x-app-layout>

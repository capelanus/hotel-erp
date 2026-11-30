<x-app-layout>
<x-slot name="header">Sala de Eventos</x-slot>

<style>
    .cl-head { display:flex; align-items:flex-end; justify-content:space-between; flex-wrap:wrap; gap:0.75rem; margin-bottom:1.25rem }
    .cl-kpis { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:20px }
    @media(max-width:860px){ .cl-kpis { grid-template-columns:repeat(2,1fr) } }
    .cl-kpi { background:#fff; border:1px solid #EDE3D4; border-radius:14px; padding:14px 18px }
    .cl-kpi .lbl { font-size:0.68rem; font-weight:700; letter-spacing:0.06em; text-transform:uppercase; color:#9B8C7A }
    .cl-kpi .val { font-family:'Cormorant Garamond',Georgia,serif; font-size:1.9rem; font-weight:700; color:#1E1407; margin-top:3px }
    .cl-kpi .sub { font-size:0.7rem; color:#9B8C7A; margin-top:2px }

    .cl-aviso { background:#FFF3D6; border:1px solid #E9A13B; border-radius:10px; padding:10px 16px; font-size:0.78rem; color:#8a5a10; margin-bottom:1.25rem }

    .cl-sem { display:grid; grid-template-columns:repeat(7,1fr); gap:8px }
    .cl-dia { background:#fff; border:1px solid #EDE3D4; border-radius:10px; padding:8px; min-height:92px; display:flex; flex-direction:column; gap:5px }
    .cl-dia .num .mes { color:#B8935A; font-weight:800 }
    .cl-mesbar { position:sticky; top:0; z-index:5; background:#F5EFE6; padding:8px 0 10px; margin-bottom:6px; display:flex; align-items:center; gap:8px; flex-wrap:wrap }
    .cl-mesbar select { padding:8px 10px; border:1.5px solid #3E7155; border-radius:8px; background:#fff; color:#3E7155; font-weight:700; font-size:0.82rem; font-family:inherit }
    .cl-mesbar .rango { font-size:0.78rem; color:#6B5744; flex:1 1 100%; }
    .cl-prox { display:none }
    @media(max-width:760px){
        .cl-sem { grid-template-columns:1fr; gap:6px }
        .cl-dia { flex-direction:row; align-items:flex-start; min-height:0; padding:8px 10px }
        .cl-dia .num { flex:0 0 64px; flex-direction:column; align-items:flex-start; gap:2px; font-size:0.78rem }
        .cl-dia .num a { font-size:1.2rem; padding:2px 8px; border:1px solid #EDE3D4; border-radius:6px }
        .cl-dia .evs { flex:1; display:flex; flex-direction:column; gap:5px; min-width:0 }
        .cl-dia .evs:empty::before { content:'libre'; font-size:0.7rem; color:#C5B8A4 }
        .cl-ev { font-size:0.78rem; padding:6px 8px }
        .cl-mesbar .btn-cl { padding:9px 12px }
        .cl-table.prox { display:none }
        .cl-prox { display:flex; flex-direction:column; gap:8px; margin-top:10px }
        .cl-prox a { display:block; background:#fff; border:1px solid #EDE3D4; border-radius:10px; padding:10px 12px; text-decoration:none; color:#1E1407 }
    }
    .cl-dia.finde { background:#FAF7F1 }
    .cl-dia.hoy { border-color:#B8935A; box-shadow:0 0 0 2px rgba(184,147,90,.18) }
    .cl-dia .num { font-size:0.7rem; font-weight:700; color:#9B8C7A; display:flex; justify-content:space-between; align-items:center }
    .cl-dia .num a { color:#B8935A; text-decoration:none; font-size:0.95rem; line-height:1 }
    .cl-ev { display:block; font-size:0.68rem; line-height:1.25; padding:4px 6px; border-radius:6px; text-decoration:none; background:#EAF1E4; color:#3E5B2F }
    .cl-ev.solicitada { background:#FFF3D6; color:#8a5a10 }
    .cl-ev.cancelada { background:#F3EEE6; color:#9B8C7A; text-decoration:line-through }
    .cl-ev b { display:block; font-weight:700 }

    .cl-table { width:100%; border-collapse:separate; border-spacing:0; border:1px solid #EDE3D4; border-radius:12px; overflow:hidden; background:#fff; margin-top:22px }
    .cl-table thead th { background:#6F7D5C; color:#fff; font-size:10.5px; font-weight:700; letter-spacing:0.05em; text-transform:uppercase; padding:9px 12px; text-align:left }
    .cl-table tbody td { padding:10px 12px; font-size:0.82rem; border-top:1px solid #EDE3D4; vertical-align:middle }
    .cl-table tbody tr:nth-child(even) td { background:#FAF7F1 }

    .pill { display:inline-block; font-size:0.68rem; font-weight:700; padding:3px 10px; border-radius:999px }
    .pill-confirmada { background:#E6F4EC; color:#2F7D52 }
    .pill-solicitada { background:#FFF3D6; color:#8a5a10 }
    .pill-realizada { background:#EDE9F6; color:#55439B }
    .pill-cancelada { background:#F3EEE6; color:#9B8C7A }

    .btn-cl { display:inline-block; padding:8px 16px; border-radius:8px; font-size:0.78rem; font-weight:700; text-decoration:none; background:#3E7155; color:#fff }
    .btn-cl.sec { background:#fff; color:#3E7155; border:1.5px solid #3E7155 }
</style>

<div class="cl-head">
    <div>
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Sala de Eventos</h1>
        <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">
            Agenda del salón de eventos · 38 m², hasta 50 personas · abierto de
            {{ substr(config('casallama.horario.apertura'),0,5) }} a {{ substr(config('casallama.horario.cierre'),0,5) }}
        </p>
    </div>
</div>

@include('casallama.partials.nav')

@if(session('success'))
<div style="background:#E6F4EC;border:1px solid #2F7D52;border-radius:10px;padding:10px 16px;font-size:0.82rem;color:#1E4D33;margin-bottom:1.25rem">
    {{ session('success') }}
</div>
@endif

@unless($beneficioActivo)
<div class="cl-aviso">
    ⚠️ <strong>El beneficio del facilitador está apagado.</strong> Se enciende con
    <code>CASALLAMA_BENEFICIO_ACTIVO=true</code> en el servidor. Antes conviene juntar dos o tres
    meses de agenda: si la sala ya está llena en la banda de día, regalar horas sería perder
    ingresos en vez de aprovechar horas muertas. Los números de abajo son los que lo dicen.
</div>
@endunless

@php
    $oc = $ociosidad;
    $libres = max(0, $oc['horas_abiertas'] - $oc['horas_ocupadas']);
@endphp
<div class="cl-kpis">
    <div class="cl-kpi">
        <div class="lbl">Ocupación · 30 días</div>
        <div class="val">{{ $oc['ocupacion_pct'] }}%</div>
        <div class="sub">{{ $oc['horas_ocupadas'] }} h de {{ $oc['horas_abiertas'] }} abiertas</div>
    </div>
    <div class="cl-kpi">
        <div class="lbl">Horas sin vender</div>
        <div class="val">{{ $libres }}</div>
        <div class="sub">es de aquí de donde saldría el beneficio</div>
    </div>
    <div class="cl-kpi">
        <div class="lbl">Reservas · 30 días</div>
        <div class="val">{{ $oc['reservas'] }}</div>
        <div class="sub">incluye huéspedes y cortesías</div>
    </div>
    <div class="cl-kpi">
        <div class="lbl">Ingresos · 30 días</div>
        <div class="val" style="font-size:1.5rem">S/ {{ number_format($oc['ingresos'], 2) }}</div>
        <div class="sub">solo la sala, sin habitaciones</div>
    </div>
</div>

<h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.3rem;color:#1E1407;margin:0 0 6px">Agenda</h2>
<div class="cl-mesbar">
    <a class="btn-cl sec" href="{{ route('casallama.index', ['desde' => $anterior]) }}" title="Dos semanas antes">←</a>
    <select onchange="location.href='{{ route('casallama.index') }}?desde=' + this.value" aria-label="Mes en pantalla">
        @foreach($meses as $m)
            <option value="{{ $m['valor'] }}" @selected($m['activo'])>{{ $m['label'] }}</option>
        @endforeach
    </select>
    <a class="btn-cl sec" href="{{ route('casallama.index') }}">Hoy</a>
    <a class="btn-cl sec" href="{{ route('casallama.index', ['desde' => $siguiente]) }}" title="Dos semanas después">→</a>
    <span class="rango">
        En pantalla: <strong>{{ $desde->locale('es')->isoFormat('D [de] MMMM') }} – {{ $hasta->locale('es')->isoFormat('D [de] MMMM [de] YYYY') }}</strong>
    </span>
</div>

<div class="cl-sem">
    @foreach($fechas as $f)
        @php $d = \Carbon\Carbon::parse($f); $dia = $dias[$f]; @endphp
        <div class="cl-dia {{ $d->isWeekend() ? 'finde' : '' }} {{ $f === $hoy ? 'hoy' : '' }}">
            <div class="num">
                <span>{{ $d->locale('es')->isoFormat('ddd D') }}
                    @if($loop->first || $d->day === 1)<span class="mes">{{ $d->locale('es')->isoFormat('MMM') }}</span>@endif
                </span>
                <a href="{{ route('casallama.create', ['fecha' => $f]) }}" title="Reservar este día">+</a>
            </div>
            <div class="evs">
            @foreach($dia['reservas'] as $r)
                <a class="cl-ev {{ $r['estado'] }}" href="{{ route('casallama.edit', $r['id']) }}"
                   title="{{ $r['estado_lbl'] }} · {{ $r['horas'] }} h · S/ {{ number_format($r['total'],2) }}">
                    <b>{{ $r['franja'] }}</b>{{ \Illuminate\Support\Str::limit($r['titulo'], 28) }}
                </a>
            @endforeach
            </div>
        </div>
    @endforeach
</div>

<h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.3rem;color:#1E1407;margin:28px 0 0">Próximas reservas</h2>
@if($proximas->isEmpty())
    <p style="font-size:0.82rem;color:#9B8C7A;margin-top:8px">No hay nada agendado todavía.</p>
@else
<div class="cl-prox">
    @foreach($proximas as $r)
        <a href="{{ route('casallama.edit', $r) }}">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
                <strong style="text-transform:capitalize">{{ $r->fecha->locale('es')->isoFormat('ddd D MMM') }} · {{ $r->franja() }}</strong>
                <span class="pill pill-{{ $r->estado }}">{{ $r->estadoLabel() }}</span>
            </div>
            <div style="font-size:0.85rem;margin-top:3px">{{ $r->titulo }}</div>
            <div style="font-size:0.72rem;color:#9B8C7A;margin-top:2px">{{ $r->tipoEventoLabel() }} · {{ $r->facilitador }} · {{ rtrim(rtrim(number_format((float) $r->horas, 1), '0'), '.') }} h · <strong style="color:#1E1407">S/ {{ number_format((float) $r->total, 2) }}</strong></div>
        </a>
    @endforeach
</div>
<table class="cl-table prox">
    <thead>
        <tr>
            <th>Fecha</th><th>Horario</th><th>Evento</th><th>Quién reserva</th>
            <th>Horas</th><th>Total</th><th>Estado</th><th></th>
        </tr>
    </thead>
    <tbody>
    @foreach($proximas as $r)
        <tr>
            <td>{{ $r->fecha->locale('es')->isoFormat('ddd D MMM') }}</td>
            <td style="font-variant-numeric:tabular-nums">{{ $r->franja() }}</td>
            <td>{{ $r->titulo }}<br><span style="font-size:0.7rem;color:#9B8C7A">{{ $r->tipoEventoLabel() }} · {{ $r->modalidadLabel() }}</span></td>
            <td>{{ $r->facilitador }}</td>
            <td style="font-variant-numeric:tabular-nums">
                {{ rtrim(rtrim(number_format((float) $r->horas, 1), '0'), '.') }}
                @if((float) $r->horas_bonificadas > 0)
                    <br><span style="font-size:0.68rem;color:#2F7D52">−{{ rtrim(rtrim(number_format((float) $r->horas_bonificadas,1),'0'),'.') }} h bonif.</span>
                @endif
            </td>
            <td style="font-variant-numeric:tabular-nums">S/ {{ number_format((float) $r->total, 2) }}</td>
            <td><span class="pill pill-{{ $r->estado }}">{{ $r->estadoLabel() }}</span></td>
            <td><a class="btn-cl sec" style="padding:5px 12px" href="{{ route('casallama.edit', $r) }}">Abrir</a></td>
        </tr>
    @endforeach
    </tbody>
</table>
@endif

</x-app-layout>

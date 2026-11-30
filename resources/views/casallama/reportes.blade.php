<x-app-layout>
<x-slot name="header">Reportes · Sala de Eventos</x-slot>

<style>
    .cl-kpis { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:20px }
    @media(max-width:860px){ .cl-kpis { grid-template-columns:repeat(2,1fr) } }
    .cl-kpi { background:#fff; border:1px solid #EDE3D4; border-radius:14px; padding:14px 18px }
    .cl-kpi .lbl { font-size:0.68rem; font-weight:700; letter-spacing:0.06em; text-transform:uppercase; color:#9B8C7A }
    .cl-kpi .val { font-family:'Cormorant Garamond',Georgia,serif; font-size:1.7rem; font-weight:700; color:#1E1407; margin-top:3px }
    .cl-kpi .sub { font-size:0.7rem; color:#9B8C7A; margin-top:2px }
    .cl-card { background:#fff; border:1px solid #EDE3D4; border-radius:14px; padding:16px 18px }
    .cl-two { display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:14px }
    @media(max-width:860px){ .cl-two { grid-template-columns:1fr } }
    .cl-t { width:100%; border-collapse:collapse; font-size:0.82rem }
    .cl-t th { text-align:left; font-size:0.66rem; text-transform:uppercase; letter-spacing:.05em; color:#9B8C7A; padding:5px 6px; border-bottom:1px solid #EDE3D4 }
    .cl-t td { padding:7px 6px; border-bottom:1px solid #F3EEE6 }
    .num { font-variant-numeric:tabular-nums; text-align:right }
    h2.cl-h { font-family:'Cormorant Garamond',Georgia,serif; font-size:1.2rem; color:#1E1407; margin:0 0 10px }
    .btn-cl { display:inline-block; padding:7px 14px; border-radius:8px; font-size:0.76rem; font-weight:700; text-decoration:none; background:#fff; color:#3E7155; border:1.5px solid #3E7155 }
    .bar { height:10px; border-radius:5px; background:#EAF1E4; overflow:hidden } .bar > i { display:block; height:100%; background:#3E7155 }
</style>

@include('casallama.partials.nav')

@php
    $delta = fn ($a, $b) => $b > 0 ? round(100 * ($a - $b) / $b) : null;
    $fmtDelta = function ($a, $b) use ($delta) {
        $d = $delta($a, $b);
        if ($d === null) return '<span style="color:#9B8C7A">sin mes anterior</span>';
        $c = $d >= 0 ? '#2F7D52' : '#8a2318';
        return '<span style="color:' . $c . '">' . ($d >= 0 ? '▲' : '▼') . ' ' . abs($d) . ' % vs mes anterior</span>';
    };
    $dias = ['Dom','Lun','Mar','Mié','Jue','Vie','Sáb'];
    $maxSerie = max(1, collect($serie)->max('facturado'));
@endphp

<div style="display:flex;align-items:center;gap:10px;margin-bottom:1rem;flex-wrap:wrap">
    <a class="btn-cl" href="{{ route('casallama.reportes', ['mes' => $mesAnterior]) }}">←</a>
    <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.7rem;font-weight:600;color:#1E1407;text-transform:capitalize">{{ $mes->locale('es')->isoFormat('MMMM YYYY') }}</h1>
    <a class="btn-cl" href="{{ route('casallama.reportes', ['mes' => $mesSiguiente]) }}">→</a>
</div>

<div class="cl-kpis">
    <div class="cl-kpi"><div class="lbl">Facturado</div><div class="val">S/ {{ number_format($actual['facturado'], 2) }}</div><div class="sub">{!! $fmtDelta($actual['facturado'], $anterior['facturado']) !!}</div></div>
    <div class="cl-kpi"><div class="lbl">Cobrado en el mes</div><div class="val">S/ {{ number_format($actual['cobrado'], 2) }}</div><div class="sub">{!! $fmtDelta($actual['cobrado'], $anterior['cobrado']) !!}</div></div>
    <div class="cl-kpi"><div class="lbl">Eventos</div><div class="val">{{ $actual['eventos'] }}</div><div class="sub">{{ $actual['horas'] }} h de sala · {{ $actual['personas'] }} asistentes</div></div>
    <div class="cl-kpi"><div class="lbl">Ocupación de la sala</div><div class="val">{{ $ocupacion['ocupacion_pct'] }}%</div><div class="sub">{{ $ocupacion['horas_ocupadas'] }} h de {{ $ocupacion['horas_abiertas'] }} abiertas</div></div>
</div>

<div class="cl-two">
    <div class="cl-card">
        <h2 class="cl-h">Últimos 6 meses</h2>
        @foreach($serie as $m)
            <div style="display:grid;grid-template-columns:56px 1fr 90px 60px;gap:8px;align-items:center;font-size:0.8rem;padding:4px 0">
                <span style="color:#9B8C7A;text-transform:capitalize">{{ $m['mes'] }}</span>
                <div class="bar"><i style="width:{{ round(100 * $m['facturado'] / $maxSerie) }}%"></i></div>
                <span class="num">S/ {{ number_format($m['facturado'], 0) }}</span>
                <span class="num" style="color:#9B8C7A">{{ $m['eventos'] }} ev.</span>
            </div>
        @endforeach
    </div>
    <div class="cl-card">
        <h2 class="cl-h">De dónde sale el dinero</h2>
        <table class="cl-t">
            <tr><td>Sala</td><td class="num">S/ {{ number_format($actual['sala'], 2) }}</td></tr>
            <tr><td>Coffee break</td><td class="num">S/ {{ number_format($actual['coffee'], 2) }}</td></tr>
            <tr><td><strong>Total facturado</strong></td><td class="num"><strong>S/ {{ number_format($actual['facturado'], 2) }}</strong></td></tr>
        </table>
        <h2 class="cl-h" style="margin-top:16px">Cobros por método</h2>
        @if($porMetodo->isEmpty())<p style="font-size:0.8rem;color:#9B8C7A">Sin cobros este mes.</p>@else
        <table class="cl-t">
            @foreach($porMetodo as $m => $v)<tr><td>{{ \App\Models\CasaLlamaPago::METODOS[$m] ?? $m }}</td><td class="num">S/ {{ number_format($v, 2) }}</td></tr>@endforeach
        </table>
        @endif
    </div>
</div>

<div class="cl-two">
    <div class="cl-card">
        <h2 class="cl-h">Por tipo de evento</h2>
        @if($porTipo->isEmpty())<p style="font-size:0.8rem;color:#9B8C7A">Sin eventos este mes.</p>@else
        <table class="cl-t">
            @foreach($porTipo as $k => $m)<tr><td>{{ config('casallama.tipos_evento')[$k] ?? $k }}</td><td class="num">{{ $m['n'] }}</td><td class="num">S/ {{ number_format($m['total'], 2) }}</td></tr>@endforeach
        </table>
        @endif
        <h2 class="cl-h" style="margin-top:16px">Por modalidad</h2>
        @if($porModalidad->isEmpty())<p style="font-size:0.8rem;color:#9B8C7A">Sin eventos este mes.</p>@else
        <table class="cl-t">
            <thead><tr><th>Modalidad</th><th class="num">Eventos</th><th class="num">Horas</th><th class="num">Total</th></tr></thead>
            @foreach($porModalidad as $k => $m)
                <tr><td>{{ config('casallama.modalidades')[$k] ?? $k }}</td><td class="num">{{ $m['n'] }}</td><td class="num">{{ $m['horas'] }}</td><td class="num">S/ {{ number_format($m['total'], 2) }}</td></tr>
            @endforeach
        </table>
        @endif
        <h2 class="cl-h" style="margin-top:16px">Días con más eventos</h2>
        <div style="display:grid;grid-template-columns:repeat(7,1fr);gap:6px;text-align:center">
            @php $maxDia = max(1, $porDia->max() ?? 0); @endphp
            @foreach([1,2,3,4,5,6,0] as $d)
                @php $n = $porDia[$d] ?? 0; @endphp
                <div style="background:rgba(62,113,85,{{ 0.08 + 0.8 * $n / $maxDia }});border-radius:8px;padding:8px 0;font-size:0.72rem;color:{{ $n / $maxDia > 0.5 ? '#fff' : '#1E1407' }}"><b>{{ $dias[$d] }}</b><br>{{ $n }}</div>
            @endforeach
        </div>
    </div>
    <div class="cl-card">
        <h2 class="cl-h">Clientes del mes</h2>
        @if($facilitadores->isEmpty())<p style="font-size:0.8rem;color:#9B8C7A">Sin eventos este mes.</p>@else
        <table class="cl-t">
            <thead><tr><th>Cliente</th><th class="num">Eventos</th><th class="num">Total</th></tr></thead>
            @foreach($facilitadores as $f)<tr><td>{{ $f['nombre'] }}</td><td class="num">{{ $f['n'] }}</td><td class="num">S/ {{ number_format($f['total'], 2) }}</td></tr>@endforeach
        </table>
        @endif
        <h2 class="cl-h" style="margin-top:16px">Saldos pendientes del mes</h2>
        @if($saldos->isEmpty())<p style="font-size:0.8rem;color:#9B8C7A">Todo cobrado.</p>@else
        <table class="cl-t">
            @foreach($saldos as $r)
                <tr><td>{{ $r->fecha->format('d/m') }} · <a href="{{ route('casallama.edit', $r) }}" style="color:#3E7155;text-decoration:none">{{ $r->titulo }}</a></td><td class="num" style="color:#8a2318;font-weight:700">S/ {{ number_format($r->saldo(), 2) }}</td></tr>
            @endforeach
        </table>
        @endif
    </div>
</div>

</x-app-layout>

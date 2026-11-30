<x-app-layout>
<x-slot name="header">Cobros · Sala de Eventos</x-slot>

<style>
    .cl-kpis { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; margin-bottom:20px }
    @media(max-width:760px){ .cl-kpis { grid-template-columns:1fr } }
    .cl-kpi { background:#fff; border:1px solid #EDE3D4; border-radius:14px; padding:14px 18px }
    .cl-kpi .lbl { font-size:0.68rem; font-weight:700; letter-spacing:0.06em; text-transform:uppercase; color:#9B8C7A }
    .cl-kpi .val { font-family:'Cormorant Garamond',Georgia,serif; font-size:1.7rem; font-weight:700; color:#1E1407; margin-top:3px }
    .cl-table { width:100%; border-collapse:separate; border-spacing:0; border:1px solid #EDE3D4; border-radius:12px; overflow:hidden; background:#fff; margin-bottom:26px }
    .cl-table thead th { background:#6F7D5C; color:#fff; font-size:10.5px; font-weight:700; letter-spacing:0.05em; text-transform:uppercase; padding:9px 12px; text-align:left }
    .cl-table tbody td { padding:10px 12px; font-size:0.82rem; border-top:1px solid #EDE3D4; vertical-align:middle }
    .cl-table tbody tr:nth-child(even) td { background:#FAF7F1 }
    .num { font-variant-numeric:tabular-nums; text-align:right }
    h2.cl-h { font-family:'Cormorant Garamond',Georgia,serif; font-size:1.3rem; color:#1E1407; margin:0 0 10px }
    .btn-cl { display:inline-block; padding:5px 12px; border-radius:8px; font-size:0.74rem; font-weight:700; text-decoration:none; background:#fff; color:#3E7155; border:1.5px solid #3E7155 }
</style>

@include('casallama.partials.nav')

@php $totalVencido = $vencidos->sum(fn ($r) => $r->saldo()); $totalPorCobrar = $porCobrar->sum(fn ($r) => $r->saldo()); @endphp
<div class="cl-kpis">
    <div class="cl-kpi"><div class="lbl">Cobrado este mes</div><div class="val">S/ {{ number_format($mesCobrado, 2) }}</div></div>
    <div class="cl-kpi"><div class="lbl">Por cobrar · eventos próximos</div><div class="val">S/ {{ number_format($totalPorCobrar, 2) }}</div></div>
    <div class="cl-kpi" style="{{ $totalVencido > 0 ? 'border-color:#B5473C' : '' }}"><div class="lbl">Saldos de eventos ya pasados</div><div class="val" style="{{ $totalVencido > 0 ? 'color:#8a2318' : '' }}">S/ {{ number_format($totalVencido, 2) }}</div></div>
</div>

@if($vencidos->isNotEmpty())
<h2 class="cl-h" style="color:#8a2318">Eventos realizados con saldo pendiente</h2>
<table class="cl-table">
    <thead><tr><th>Fecha</th><th>Evento</th><th>Cliente</th><th class="num">Total</th><th class="num">Pagado</th><th class="num">Saldo</th><th></th></tr></thead>
    <tbody>
    @foreach($vencidos as $r)
        <tr>
            <td>{{ $r->fecha->format('d/m/Y') }}<br><span style="font-size:0.7rem;color:#9B8C7A">{{ $r->franja() }}</span></td>
            <td>{{ $r->titulo }}</td>
            <td>{{ $r->facilitador }}@if($r->telefono)<br><span style="font-size:0.7rem;color:#9B8C7A">{{ $r->telefono }}</span>@endif</td>
            <td class="num">S/ {{ number_format((float) $r->total, 2) }}</td>
            <td class="num">S/ {{ number_format((float) $r->adelanto, 2) }}</td>
            <td class="num" style="font-weight:700;color:#8a2318">S/ {{ number_format($r->saldo(), 2) }}</td>
            <td><a class="btn-cl" href="{{ route('casallama.edit', $r) }}#cobros">Cobrar</a></td>
        </tr>
    @endforeach
    </tbody>
</table>
@endif

<h2 class="cl-h">Próximos eventos con saldo</h2>
@if($porCobrar->isEmpty())
    <p style="font-size:0.82rem;color:#9B8C7A;margin-bottom:26px">No hay saldos pendientes en los próximos eventos.</p>
@else
<table class="cl-table">
    <thead><tr><th>Fecha</th><th>Evento</th><th>Cliente</th><th>Estado</th><th class="num">Total</th><th class="num">Pagado</th><th class="num">Saldo</th><th></th></tr></thead>
    <tbody>
    @foreach($porCobrar as $r)
        <tr>
            <td>{{ $r->fecha->locale('es')->isoFormat('ddd D MMM') }}<br><span style="font-size:0.7rem;color:#9B8C7A">{{ $r->franja() }}</span></td>
            <td>{{ $r->titulo }}</td>
            <td>{{ $r->facilitador }}</td>
            <td>{{ $r->estadoLabel() }}{{ $r->estado === 'solicitada' ? ' · sin adelanto' : '' }}</td>
            <td class="num">S/ {{ number_format((float) $r->total, 2) }}</td>
            <td class="num">S/ {{ number_format((float) $r->adelanto, 2) }}</td>
            <td class="num" style="font-weight:700">S/ {{ number_format($r->saldo(), 2) }}</td>
            <td><a class="btn-cl" href="{{ route('casallama.edit', $r) }}#cobros">Cobrar</a></td>
        </tr>
    @endforeach
    </tbody>
</table>
@endif

<h2 class="cl-h">Últimos cobros</h2>
@if($recientes->isEmpty())
    <p style="font-size:0.82rem;color:#9B8C7A">Todavía no hay cobros registrados.</p>
@else
<table class="cl-table">
    <thead><tr><th>Fecha</th><th>Evento</th><th>Concepto</th><th>Método</th><th>Referencia</th><th>Registró</th><th class="num">Monto</th></tr></thead>
    <tbody>
    @foreach($recientes as $p)
        <tr>
            <td>{{ $p->fecha->format('d/m/Y') }}</td>
            <td>@if($p->reserva)<a href="{{ route('casallama.edit', $p->reserva) }}" style="color:#3E7155;text-decoration:none;font-weight:600">{{ $p->reserva->titulo }}</a><br><span style="font-size:0.7rem;color:#9B8C7A">{{ $p->reserva->fecha->format('d/m') }} · {{ $p->reserva->facilitador }}</span>@else — @endif</td>
            <td>{{ $p->conceptoLabel() }}</td>
            <td>{{ $p->metodoLabel() }}</td>
            <td>{{ $p->referencia ?: '—' }}</td>
            <td>{{ $p->usuario?->nombre ?? '—' }}</td>
            <td class="num" style="font-weight:700">S/ {{ number_format((float) $p->monto, 2) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
@endif

</x-app-layout>

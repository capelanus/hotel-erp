<x-app-layout>
<x-slot name="header">Sala de Eventos · eventos</x-slot>

<style>
    .cl-sem { display:grid; grid-template-columns:repeat(7,1fr); gap:8px }
    @media(max-width:760px){ .cl-sem { grid-template-columns:repeat(2,1fr) } }
    .cl-dia { background:#fff; border:1px solid #EDE3D4; border-radius:10px; padding:8px; min-height:84px; display:flex; flex-direction:column; gap:5px }
    .cl-dia.finde { background:#FAF7F1 }
    .cl-dia.hoy { border-color:#B8935A; box-shadow:0 0 0 2px rgba(184,147,90,.18) }
    .cl-dia.con-evento { border-color:#3E7155 }
    .cl-dia .num { font-size:0.7rem; font-weight:700; color:#9B8C7A }
    .cl-ev { display:block; font-size:0.7rem; line-height:1.25; padding:4px 6px; border-radius:6px; background:#EAF1E4; color:#3E5B2F }
    .cl-ev.solicitada { background:#FFF3D6; color:#8a5a10 }
    .cl-ev b { display:block; font-weight:700 }
    .btn-cl { display:inline-block; padding:8px 16px; border-radius:8px; font-size:0.78rem; font-weight:700; text-decoration:none; background:#fff; color:#3E7155; border:1.5px solid #3E7155 }
</style>

<div style="margin-bottom:1.25rem">
    <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Sala de Eventos</h1>
    <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">
        Días y horarios con evento en el salón. Las reservas, cotizaciones y cobros los lleva la administración de Sala de Eventos
        (WhatsApp {{ \App\Services\CasaLlamaMensajes::WHATSAPP }}).
    </p>
</div>

<div style="background:{{ $deHoy ? '#E6F4EC' : '#fff' }};border:1px solid {{ $deHoy ? '#2F7D52' : '#EDE3D4' }};border-radius:12px;padding:12px 16px;margin-bottom:1.25rem;font-size:0.85rem;color:#1E1407">
    @if($deHoy)
        <strong>Hoy hay evento en la sala:</strong>
        @foreach($deHoy as $e)
            <span style="display:inline-block;margin-left:8px">🕒 {{ $e['franja'] }} · {{ $e['titulo'] }}</span>
        @endforeach
    @else
        Hoy la sala está libre.
    @endif
</div>

<div style="display:flex;gap:8px;margin-bottom:12px">
    <a class="btn-cl" href="{{ route('casallama.index', ['desde' => $anterior]) }}">← Antes</a>
    <a class="btn-cl" href="{{ route('casallama.index') }}">Hoy</a>
    <a class="btn-cl" href="{{ route('casallama.index', ['desde' => $siguiente]) }}">Después →</a>
</div>

<div class="cl-sem">
    @foreach($fechas as $f)
        @php $d = \Carbon\Carbon::parse($f); $evs = $dias[$f]; @endphp
        <div class="cl-dia {{ $d->isWeekend() ? 'finde' : '' }} {{ $f === $hoy ? 'hoy' : '' }} {{ $evs ? 'con-evento' : '' }}">
            <div class="num">{{ $d->locale('es')->isoFormat('ddd D MMM') }}</div>
            @foreach($evs as $e)
                <span class="cl-ev {{ $e['estado'] }}"><b>{{ $e['franja'] }} · {{ $e['tipo'] }}</b>{{ \Illuminate\Support\Str::limit($e['titulo'], 28) }}{{ $e['estado'] === 'solicitada' ? ' (por confirmar)' : '' }}</span>
            @endforeach
        </div>
    @endforeach
</div>

</x-app-layout>

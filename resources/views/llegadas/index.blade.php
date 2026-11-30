<x-app-layout>
<x-slot name="header">Cómo llegaron</x-slot>

<style>
    .lt-head { display:flex; align-items:flex-end; justify-content:space-between; flex-wrap:wrap; gap:0.75rem; margin-bottom:1.25rem }
    .lt-card { background:#fff; border:1px solid #EDE3D4; border-radius:14px; padding:20px; margin-bottom:20px }
    .lt-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:14px }
    .lt-card label { display:block; font-size:0.68rem; font-weight:700; letter-spacing:0.05em; text-transform:uppercase; color:#9B8C7A; margin-bottom:5px }
    .lt-card input, .lt-card select, .lt-card textarea {
        width:100%; padding:9px 12px; border:1.5px solid #DDD0C0; border-radius:8px;
        font-size:0.88rem; font-family:inherit; background:#fff; color:#1E1407 }
    .lt-card input:focus, .lt-card select:focus { outline:none; border-color:#B8935A }
    .btn-lt { display:inline-block; padding:10px 20px; border:0; border-radius:8px; font-size:0.8rem;
        font-weight:700; text-decoration:none; background:#3E7155; color:#fff; cursor:pointer; font-family:inherit }
    .btn-lt.sec { background:#fff; color:#3E7155; border:1.5px solid #3E7155 }

    .lt-table { width:100%; border-collapse:separate; border-spacing:0; border:1px solid #EDE3D4;
        border-radius:12px; overflow:hidden; background:#fff }
    .lt-table thead th { background:#6F7D5C; color:#fff; font-size:10.5px; font-weight:700; letter-spacing:0.05em;
        text-transform:uppercase; padding:9px 12px; text-align:left }
    .lt-table tbody td { padding:9px 12px; font-size:0.82rem; border-top:1px solid #EDE3D4; vertical-align:middle }
    .lt-table tbody tr:nth-child(even) td { background:#FAF7F1 }
    .num { font-variant-numeric:tabular-nums; text-align:right }
    .flojo { color:#9B8C7A; font-size:0.72rem }
    .listo { color:#2F7D52; font-weight:700 }
</style>

<div class="lt-head">
    <div>
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Cómo llegaron</h1>
        <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">
            Lo que pagan los huéspedes por venir del aeropuerto — de aquí saldrán los rangos reales de
            <a href="https://mihostal.example.com/aeropuerto/" target="_blank" rel="noopener" style="color:#B8935A">la página del aeropuerto</a>
        </p>
    </div>
</div>

@if(session('success'))
<div style="background:#E6F4EC;border:1px solid #2F7D52;border-radius:10px;padding:10px 16px;font-size:0.82rem;color:#1E4D33;margin-bottom:1.25rem">
    {{ session('success') }}
</div>
@endif
@if($errors->any())
<div style="background:#FBEDEB;border:1px solid #B5473C;border-radius:10px;padding:10px 16px;font-size:0.82rem;color:#8a2318;margin-bottom:1.25rem">
    <ul style="margin:0 0 0 18px">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

{{-- ── Anotar ───────────────────────────────────────────────────── --}}
<form class="lt-card" method="POST" action="{{ route('llegadas.store') }}">
    @csrf
    <p style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.2rem;color:#1E1407;margin:0 0 14px">
        Anotar una llegada
    </p>
    <div class="lt-grid">
        <div>
            <label for="fecha">Fecha</label>
            <input type="date" id="fecha" name="fecha" required max="{{ date('Y-m-d') }}" value="{{ old('fecha', date('Y-m-d')) }}">
        </div>
        <div>
            <label for="hora">Hora de llegada</label>
            <input type="time" id="hora" name="hora" value="{{ old('hora') }}">
        </div>
        <div>
            <label for="medio">¿Cómo vino?</label>
            <select id="medio" name="medio" required>
                @foreach(App\Models\LlegadaTransporte::MEDIOS as $k => $v)
                    <option value="{{ $k }}" {{ old('medio') === $k ? 'selected' : '' }}>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="monto">¿Cuánto pagó? (S/)</label>
            <input type="number" id="monto" name="monto" step="0.50" min="0" max="1000" value="{{ old('monto') }}">
            <p class="flojo" style="margin-top:4px">Déjalo vacío si no lo sabe o no pagó.</p>
        </div>
        <div style="grid-column:1/-1">
            <label for="notas">Notas</label>
            <input type="text" id="notas" name="notas" maxlength="300" value="{{ old('notas') }}"
                   placeholder="Le cobraron de más, hubo cola en el E1, vino con escala…">
        </div>
    </div>
    <button type="submit" class="btn-lt" style="margin-top:14px">Anotar</button>
</form>

{{-- ── Resumen ──────────────────────────────────────────────────── --}}
<h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.3rem;color:#1E1407;margin:0 0 4px">
    Lo que se paga, por medio
</h2>
<p style="font-size:0.78rem;color:#9B8C7A;margin:0 0 12px">
    Del {{ \Carbon\Carbon::parse($desde)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($hasta)->format('d/m/Y') }} ·
    {{ $total }} llegada{{ $total == 1 ? '' : 's' }} anotadas.
    Se muestra la <strong>mediana</strong>, no la media: un solo cobro abusivo desvía la media y da
    una imagen falsa de lo que paga la gente.
</p>

@if($resumen === [])
    <div class="lt-card" style="color:#9B8C7A;font-size:0.85rem">
        Todavía no hay nada anotado con importe. En cuanto recepción empiece a preguntarlo en el
        check-in, aquí aparecen los rangos.
    </div>
@else
<table class="lt-table" style="margin-bottom:26px">
    <thead>
        <tr><th>Medio</th><th class="num">Casos</th><th class="num">Mínimo</th><th class="num">Mediana</th><th class="num">Máximo</th><th>¿Publicable?</th></tr>
    </thead>
    <tbody>
    @foreach($resumen as $r)
        <tr>
            <td>{{ $r['label'] }}</td>
            <td class="num">{{ $r['n'] }}</td>
            <td class="num">S/ {{ number_format($r['min'], 2) }}</td>
            <td class="num"><strong>S/ {{ number_format($r['mediana'], 2) }}</strong></td>
            <td class="num">S/ {{ number_format($r['max'], 2) }}</td>
            <td>
                @if($r['n'] >= $muestraMinima)
                    <span class="listo">Sí</span>
                @else
                    <span class="flojo">Faltan {{ $muestraMinima - $r['n'] }} casos</span>
                @endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
@endif

{{-- ── Últimas ──────────────────────────────────────────────────── --}}
<h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.3rem;color:#1E1407;margin:0 0 12px">Últimas llegadas</h2>
@if($llegadas->isEmpty())
    <p style="font-size:0.82rem;color:#9B8C7A">Nada anotado todavía.</p>
@else
<table class="lt-table">
    <thead><tr><th>Fecha</th><th>Hora</th><th>Medio</th><th class="num">Pagó</th><th>Notas</th><th></th></tr></thead>
    <tbody>
    @foreach($llegadas as $l)
        <tr>
            <td>{{ $l->fecha->format('d/m/Y') }}</td>
            <td>{{ $l->hora ? substr($l->hora, 0, 5) : '—' }}</td>
            <td>{{ $l->medioLabel() }}</td>
            <td class="num">{{ $l->monto ? 'S/ ' . number_format((float) $l->monto, 2) : '—' }}</td>
            <td class="flojo">{{ \Illuminate\Support\Str::limit($l->notas, 60) ?: '—' }}</td>
            <td>
                <form method="POST" action="{{ route('llegadas.destroy', $l) }}"
                      onsubmit="return confirm('¿Borrar este registro?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn-lt sec" style="padding:4px 10px;font-size:0.7rem">Borrar</button>
                </form>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
@endif

</x-app-layout>

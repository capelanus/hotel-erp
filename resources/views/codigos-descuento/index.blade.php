<x-app-layout>
<x-slot name="header">Códigos de descuento</x-slot>

@php
    $estados = [
        \App\Models\CodigoDescuento::DISPONIBLE => ['Disponible', '#1e5c38', '#d6f0e2'],
        \App\Models\CodigoDescuento::USADO      => ['Usado',      '#1a3d6e', '#d4e6f7'],
        \App\Models\CodigoDescuento::VENCIDO    => ['Vencido',    '#7a5800', '#fef4cc'],
        \App\Models\CodigoDescuento::ANULADO    => ['Anulado',    '#8c2240', '#fce4ec'],
    ];
@endphp

<style>
.cd-in  { padding:8px 11px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-family:'DM Sans',sans-serif;font-size:0.88rem;color:#1E1407;width:100%;box-sizing:border-box }
.cd-lbl { display:block;font-size:0.66rem;font-weight:700;letter-spacing:0.05em;text-transform:uppercase;color:#9B8C7A;margin-bottom:4px }
.cd-tab { display:inline-flex;align-items:center;gap:6px;padding:8px 12px;font-size:0.8rem;font-weight:600;color:#9B8C7A;text-decoration:none;border-bottom:2px solid transparent;white-space:nowrap }
.cd-tab.activo { color:#1E1407;border-bottom-color:#1E1407;font-weight:700 }
.cd-n { font-size:0.66rem;font-weight:700;padding:1px 7px;border-radius:999px;background:#EDE3D4;color:#4A3728 }
.cd-fila { display:grid;grid-template-columns:150px 70px 1fr 150px 110px;gap:0.75rem;align-items:center;padding:0.7rem 1rem;border-bottom:1px solid #F0E8DC;font-size:0.84rem;color:#4A3728 }
.cd-codigo { font-family:ui-monospace,Menlo,monospace;font-weight:700;color:#1E1407;letter-spacing:0.03em }
.cd-copiar { font-size:0.7rem;font-weight:700;padding:3px 8px;border-radius:6px;border:1.5px solid #DDD0C0;background:#fff;color:#4A3728;cursor:pointer;font-family:'DM Sans',sans-serif }
@media (max-width: 760px) {
    .cd-form { grid-template-columns:1fr 1fr !important }
    .cd-form > .cd-nota, .cd-form > .cd-boton { grid-column:1 / -1 }
    .cd-fila { grid-template-columns:1fr auto; gap:0.35rem 0.75rem }
    .cd-fila > .cd-col-nota, .cd-fila > .cd-col-uso { grid-column:1 / -1 }
    .cd-cab { display:none !important }
}
</style>

<div style="max-width:980px">
    <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Códigos de descuento</h1>
    <p style="font-size:0.82rem;color:#9B8C7A;margin:3px 0 1.25rem">
        Cada código sirve <strong>una sola vez</strong>, en una reserva hecha desde la web
        (mihostal.example.com → Reservar). El descuento se aplica sobre el total de la estadía.
    </p>

    @if(session('success'))<div class="flash-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="flash-error">{{ session('error') }}</div>@endif
    @if($errors->any())
        <div class="flash-error">@foreach($errors->all() as $e){{ $e }}@if(!$loop->last)<br>@endif @endforeach</div>
    @endif

    {{-- Generar --}}
    <form method="POST" action="{{ route('codigos-descuento.store') }}"
          style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.875rem;padding:1rem 1.1rem;margin-bottom:1.25rem">
        @csrf
        <div style="font-size:0.66rem;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#9B8C7A;margin-bottom:0.75rem">Generar códigos</div>
        <div class="cd-form" style="display:grid;grid-template-columns:110px 100px 1fr 160px auto;gap:0.75rem;align-items:end">
            <div>
                <label class="cd-lbl" for="cd-pct">Descuento %</label>
                <input id="cd-pct" class="cd-in" type="number" name="porcentaje" min="1" max="100" step="0.5"
                       value="{{ old('porcentaje', 10) }}" required>
            </div>
            <div>
                <label class="cd-lbl" for="cd-cant">Cantidad</label>
                <input id="cd-cant" class="cd-in" type="number" name="cantidad" min="1" max="50"
                       value="{{ old('cantidad', 1) }}" required>
            </div>
            <div class="cd-nota">
                <label class="cd-lbl" for="cd-nota">Para quién / motivo (opcional)</label>
                <input id="cd-nota" class="cd-in" type="text" name="nota" maxlength="150"
                       value="{{ old('nota') }}" placeholder="Ej.: huésped frecuente, sorteo Instagram">
            </div>
            <div>
                <label class="cd-lbl" for="cd-vence">Vence el (opcional)</label>
                <input id="cd-vence" class="cd-in" type="date" name="vence_el" min="{{ now('America/Lima')->toDateString() }}"
                       value="{{ old('vence_el') }}">
            </div>
            <div class="cd-boton">
                <button type="submit" style="width:100%;padding:9px 18px;background:#3E7155;color:#fff;border:none;border-radius:7px;font-weight:700;font-size:0.85rem;cursor:pointer;font-family:'DM Sans',sans-serif;white-space:nowrap">
                    Generar
                </button>
            </div>
        </div>
    </form>

    {{-- Recién creados: listos para copiar --}}
    @if(!empty($nuevos))
        <div style="background:#e8f7ef;border:1.5px solid #3E7155;border-radius:0.875rem;padding:0.9rem 1.1rem;margin-bottom:1.25rem">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;margin-bottom:0.5rem">
                <strong style="font-size:0.85rem;color:#1e5c38">Códigos nuevos</strong>
                <button type="button" class="cd-copiar" onclick="copiar(@js(implode("\n", $nuevos)), this)">Copiar todos</button>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:6px">
                @foreach($nuevos as $n)
                    <span class="cd-codigo" style="background:#fff;border:1px solid #b0ddc4;border-radius:6px;padding:4px 9px;font-size:0.9rem">{{ $n }}</span>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Filtro por estado --}}
    <div style="display:flex;gap:2px;border-bottom:1.5px solid #EDE3D4;margin-bottom:0.25rem;overflow-x:auto">
        @foreach(['todos' => 'Todos'] + collect($estados)->map(fn ($e) => $e[0])->all() as $clave => $lbl)
            <a href="{{ route('codigos-descuento.index', $clave === 'todos' ? [] : ['estado' => $clave]) }}"
               class="cd-tab {{ $filtro === $clave ? 'activo' : '' }}">
                {{ $lbl }}
                <span class="cd-n">{{ $clave === 'todos' ? $conteo->sum() : ($conteo[$clave] ?? 0) }}</span>
            </a>
        @endforeach
    </div>

    <div style="background:#fff;border:1.5px solid #DDD0C0;border-radius:0.875rem;overflow:hidden">
        <div class="cd-fila cd-cab" style="font-size:0.64rem;font-weight:700;letter-spacing:0.05em;text-transform:uppercase;color:#9B8C7A;background:#FDFAF5">
            <div>Código</div><div>Desc.</div><div>Nota</div><div>Estado</div><div></div>
        </div>
        @forelse($codigos as $c)
            @php [$lbl, $color, $bg] = $estados[$c->estado()]; @endphp
            <div class="cd-fila">
                <div style="display:flex;align-items:center;gap:6px">
                    <span class="cd-codigo">{{ $c->codigo }}</span>
                </div>
                <div style="font-weight:700;color:#1E1407">{{ $c->porcentajeTexto() }}</div>
                <div class="cd-col-nota" style="font-size:0.78rem">
                    {{ $c->nota ?: '—' }}
                    <div style="font-size:0.7rem;color:#9B8C7A;margin-top:1px">
                        Creado {{ $c->created_at->format('d/m/Y') }}{{ $c->creadoPor ? ' por ' . $c->creadoPor->nombre : '' }}{{ $c->vence_el ? ' · vence ' . $c->vence_el->format('d/m/Y') : '' }}
                    </div>
                </div>
                <div class="cd-col-uso">
                    <span style="font-size:0.7rem;font-weight:700;padding:2px 9px;border-radius:999px;background:{{ $bg }};color:{{ $color }}">{{ $lbl }}</span>
                    @if($c->reserva)
                        <a href="{{ route('reservas.show', $c->reserva) }}" style="display:block;font-size:0.72rem;color:#1a3d6e;margin-top:3px;text-decoration:none">
                            {{ $c->reserva->nombre_huesped }} · {{ $c->usado_at?->format('d/m H:i') }} ›
                        </a>
                    @endif
                </div>
                <div style="display:flex;gap:6px;justify-content:flex-end">
                    @if($c->estado() === \App\Models\CodigoDescuento::DISPONIBLE)
                        <button type="button" class="cd-copiar" onclick="copiar(@js($c->codigo), this)">Copiar</button>
                        <form method="POST" action="{{ route('codigos-descuento.anular', $c) }}"
                              onsubmit="return confirm('¿Anular el código {{ $c->codigo }}? Ya no se podrá usar.')">
                            @csrf
                            <button type="submit" class="cd-copiar" style="color:#8c2240">Anular</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <p style="padding:2rem;text-align:center;font-size:0.85rem;color:#9B8C7A;font-style:italic">No hay códigos {{ $filtro === 'todos' ? 'todavía' : 'en este estado' }}.</p>
        @endforelse
    </div>
</div>

<script>
function copiar(texto, boton) {
    const listo = () => { const t = boton.textContent; boton.textContent = 'Copiado ✓'; setTimeout(() => boton.textContent = t, 1500); };
    if (navigator.clipboard) {
        navigator.clipboard.writeText(texto).then(listo).catch(() => prompt('Copia el código:', texto));
    } else {
        prompt('Copia el código:', texto);
    }
}
</script>
</x-app-layout>

<x-app-layout>
<x-slot name="header">Calendario</x-slot>

@php
    $diasCorto = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];
    $meses     = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    $estados   = [
        'disponible'       => ['Disponible', '#d6f0e2', '#1e5c38', '#b0ddc4'],
        'agotada'          => ['Agotada',    '#fce4ec', '#8c2240', '#f0b3c7'],
        'sobreventa'       => ['Sobreventa', '#8c2240', '#ffffff', '#8c2240'],
        'sin_habitaciones' => ['Sin hab.',   '#EDE3D4', '#9B8C7A', '#DDD0C0'],
    ];
    $fechasC = collect($fechas)->map(fn ($f) => \Carbon\Carbon::parse($f));
@endphp

<style>
.cal-wrap { background:#fff;border:1px solid #EDE3D4;border-radius:12px;overflow:auto;max-height:calc(100vh - 270px) }
.cal { border-collapse:separate;border-spacing:0;font-family:'DM Sans',sans-serif;font-size:0.8rem;min-width:max-content }
.cal th, .cal td { border-bottom:1px solid #F0E8DC;border-right:1px solid #F5EFE6;text-align:center;padding:0;height:34px;min-width:58px;width:58px }
.cal .lbl { position:sticky;left:0;z-index:2;background:#FDFAF5;text-align:left;padding:0 12px;box-sizing:border-box;min-width:214px;width:214px;border-right:1.5px solid #DDD0C0;color:#4A3728;font-weight:600;font-size:0.76rem }
.cal thead th { position:sticky;top:0;z-index:3;background:#FDFAF5;color:#6B5744;font-weight:600 }
.cal thead tr.mes th { top:0;height:26px;font-size:0.7rem;text-transform:uppercase;letter-spacing:.06em;color:#9B8C7A;text-align:left;padding-left:6px }
.cal thead tr.dia th { top:26px;height:44px;line-height:1.15 }
.cal thead th.lbl { z-index:4 }
.cal .finde { background:#FBF8F2 }
.cal thead .finde { background:#F5EFE6 }
.cal .hoy { box-shadow:inset 2px 0 0 #B8935A, inset -2px 0 0 #B8935A }
.cal thead .hoy { background:#FEF4CC;color:#7a5800 }
.cal .dnum { font-size:0.95rem;font-weight:700;color:#1E1407 }
.cal tr.tipo td { background:#F5EFE6;height:40px;border-bottom:1.5px solid #DDD0C0 }
.cal tr.tipo td.lbl { background:#F5EFE6;font-family:'Cormorant Garamond',Georgia,serif;font-size:1.12rem;font-weight:700;color:#1E1407 }
.chip { display:inline-block;font-size:0.63rem;font-weight:700;padding:3px 0;width:52px;border-radius:999px;border:1px solid;white-space:nowrap;overflow:hidden }
.cal td.tramo { padding:5px 3px;text-align:left;border-right:none;min-width:0;width:auto }
.barra { height:24px;border:1px solid;border-radius:6px;display:flex;align-items:center;overflow:hidden;white-space:nowrap }
/* Texto una sola vez, al comienzo del tramo, como en el extranet de Booking.
   En los tramos de un día no entra completo: se corta con «…» y el nombre
   entero queda en el title de la barra. */
.barra-txt { padding:0 9px;font-size:0.72rem;font-weight:700;overflow:hidden;text-overflow:ellipsis }
.pill { display:inline-flex;align-items:center;justify-content:center;min-width:30px;height:22px;padding:0 8px;border-radius:999px;background:#6B5744;color:#fff;font-weight:700;font-size:0.75rem;cursor:pointer;border:none;font-family:inherit }
.pill:hover { background:#1E1407 }
.pill.web { background:#2D5F8A }
.venta { font-weight:700;font-size:0.92rem;color:#1E1407 }
.venta.cero { color:#C5B8A4 }
.precio { font-size:0.74rem;color:#4A3728 }
.precio small { display:block;font-size:0.6rem;color:#9B8C7A }
/* Precios por día (temporadas) */
.cal td.temporada { background:#FEF4CC }
.precio small.tag-temporada { color:#7a5800;font-weight:700 }
.precio-btn { background:none;border:1px dashed transparent;border-radius:6px;padding:3px 2px;width:54px;cursor:pointer;font-family:inherit;line-height:1.2 }
.precio-btn:hover, .precio-btn:focus-visible { border-color:#B8935A;background:#fff;outline:none }
.precio-input { width:54px;padding:4px 3px;border:1.5px solid #2D5F8A;border-radius:6px;font-size:0.8rem;font-family:inherit;text-align:center;color:#1E1407 }
.lbl-link { display:block;background:none;border:none;padding:0;margin-top:1px;color:#2D5F8A;font-size:0.68rem;font-weight:600;cursor:pointer;text-decoration:underline;font-family:inherit }
.bq-campo { display:flex;flex-direction:column;gap:4px;font-size:0.72rem;font-weight:700;color:#6B5744;text-transform:uppercase;letter-spacing:.05em }
.bq-campo input[type=date], .bq-campo input[type=number] { padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:8px;font-family:'DM Sans',sans-serif;font-size:0.9rem;color:#1E1407;text-transform:none;letter-spacing:0;font-weight:500 }
.bq-chip { display:inline-flex;align-items:center;gap:5px;padding:6px 10px;border:1.5px solid #DDD0C0;border-radius:999px;font-size:0.78rem;font-weight:600;color:#4A3728;cursor:pointer;text-transform:none;letter-spacing:0;user-select:none }
.bq-chip:has(input:checked) { background:#EDE3D4;border-color:#B8935A;color:#1E1407 }
.bq-chip input { accent-color:#6B5744 }
.bq-btn { padding:10px 16px;border-radius:8px;font-family:'DM Sans',sans-serif;font-size:0.85rem;font-weight:700;cursor:pointer;border:1.5px solid #DDD0C0;background:#fff;color:#4A3728 }
.bq-btn.primario { background:#3E7155;border-color:#3E7155;color:#fff }
.cal-nav a, .cal-nav button { display:inline-flex;align-items:center;gap:4px;padding:7px 12px;border:1.5px solid #DDD0C0;border-radius:8px;background:#fff;color:#4A3728;font-size:0.8rem;font-weight:700;text-decoration:none;font-family:'DM Sans',sans-serif;cursor:pointer }
.cal-nav a:hover { background:#F5EFE6 }
.cal-modal { display:none;position:fixed;inset:0;background:rgba(30,20,7,0.45);z-index:90;align-items:center;justify-content:center;padding:1rem }
.cal-modal.open { display:flex }
.cal-card { background:#fff;border-radius:12px;padding:1.25rem 1.4rem;max-width:520px;width:100%;max-height:85vh;overflow:auto }
.cal-item { display:flex;justify-content:space-between;gap:10px;padding:9px 0;border-bottom:1px solid #F0E8DC;font-size:0.82rem;color:#4A3728 }
.cal-item a { color:#1E1407;font-weight:700;text-decoration:none }
.cal-tag { font-size:0.64rem;font-weight:700;padding:2px 8px;border-radius:999px;background:#EDE3D4;color:#4A3728;white-space:nowrap }
.cal-tag.web { background:#d4e6f7;color:#1a3d6e }
.cal-tag.booking { background:#e8f1fa;color:#2D5F8A }
</style>

<div style="display:flex;align-items:flex-end;justify-content:space-between;gap:0.75rem;flex-wrap:wrap;margin-bottom:1rem">
    <div>
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Calendario</h1>
        <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">
            Disponibilidad por tipo y noche. «A la venta» es lo mismo que ofrece la web; se actualiza solo con cada reserva.
        </p>
    </div>
    <div class="cal-nav" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">
        <a href="{{ route('calendario.index', ['desde' => $anterior]) }}">‹ 2 semanas</a>
        @unless($esHoy)
            <a href="{{ route('calendario.index') }}">Hoy</a>
        @endunless
        <a href="{{ route('calendario.index', ['desde' => $siguiente]) }}">2 semanas ›</a>
        <form method="GET" action="{{ route('calendario.index') }}" style="display:flex;gap:6px">
            <input type="date" name="desde" value="{{ $desde->toDateString() }}" onchange="this.form.submit()"
                   style="padding:6px 10px;border:1.5px solid #DDD0C0;border-radius:8px;font-family:'DM Sans',sans-serif;font-size:0.8rem;color:#1E1407">
        </form>
    </div>
</div>

<div class="cal-wrap">
    <table class="cal">
        <thead>
            <tr class="mes">
                <th class="lbl"></th>
                @foreach($fechasC as $i => $d)
                    <th class="{{ $d->isWeekend() ? 'finde' : '' }}">
                        @if($i === 0 || $d->day === 1){{ $meses[$d->month - 1] }} {{ $d->year }}@endif
                    </th>
                @endforeach
            </tr>
            <tr class="dia">
                <th class="lbl"></th>
                @foreach($fechasC as $d)
                    <th class="{{ $d->isWeekend() ? 'finde' : '' }} {{ $d->toDateString() === $hoy ? 'hoy' : '' }}">
                        <div style="font-size:0.66rem;text-transform:lowercase">{{ $diasCorto[$d->dayOfWeek] }}</div>
                        <div class="dnum">{{ str_pad($d->day, 2, '0', STR_PAD_LEFT) }}</div>
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
        @foreach($tipos as $t)
            <tr class="tipo">
                <td class="lbl">
                    {{ $t['label'] }}
                    <span style="font-family:'DM Sans',sans-serif;font-size:0.7rem;font-weight:500;color:#9B8C7A">
                        · {{ $t['habitaciones'] - $t['fuera'] }} hab.
                        @if($t['fuera']) <span title="Fuera de servicio (no disponible)">+{{ $t['fuera'] }} fuera</span> @endif
                    </span>
                    @if($t['oculta_web'])
                        <span style="font-family:'DM Sans',sans-serif;font-size:0.6rem;font-weight:700;background:#fce4ec;color:#8c2240;padding:2px 7px;border-radius:999px;margin-left:4px"
                              title="Oculta manualmente en la web de marketing">Oculta en web</span>
                    @endif
                </td>
                @foreach($fechasC as $d)
                    <td class="{{ $d->isWeekend() ? 'finde' : '' }} {{ $d->toDateString() === $hoy ? 'hoy' : '' }}"></td>
                @endforeach
            </tr>

            {{-- Estado: una barra por tramo de noches seguidas con el mismo estado --}}
            <tr>
                <td class="lbl">Estado</td>
                @foreach($t['tramos'] as $tr)
                    @php
                        [$txt, $bg, $fg, $bd] = $estados[$tr['estado']];
                        $rango = \Carbon\Carbon::parse($tr['desde'])->format('d/m')
                            . ($tr['dias'] > 1 ? ' – ' . \Carbon\Carbon::parse($tr['hasta'])->format('d/m') : '');
                    @endphp
                    <td colspan="{{ $tr['dias'] }}" class="tramo">
                        <div class="barra" style="background:{{ $bg }};color:{{ $fg }};border-color:{{ $bd }}"
                             title="{{ $txt }} · {{ $rango }}"><span class="barra-txt">{{ $txt }}</span></div>
                    </td>
                @endforeach
            </tr>

            {{-- A la venta --}}
            <tr>
                <td class="lbl">A la venta <span style="font-weight:400;color:#9B8C7A">(web y recepción)</span></td>
                @foreach($fechasC as $d)
                    @php $c = $t['dias'][$d->toDateString()]; @endphp
                    <td class="{{ $d->isWeekend() ? 'finde' : '' }} {{ $d->toDateString() === $hoy ? 'hoy' : '' }}"
                        title="{{ $c['libres'] }} de {{ $c['capacidad'] }} @if($c['no_listas']) · {{ $c['no_listas'] }} por limpiar o sin liberar @endif">
                        <span class="venta {{ $c['libres'] === 0 ? 'cero' : '' }}">{{ $c['libres'] }}</span>
                    </td>
                @endforeach
            </tr>

            {{-- Ventana a la calle: habitaciones de este tipo que dan a la
                 calle y se venden con recargo desde la web. Informativa: no es
                 un tipo aparte, su cupo ya va contado en «A la venta». --}}
            @if($t['ventana_num'] !== [])
            <tr>
                <td class="lbl">
                    Ventana a la calle
                    <span style="font-weight:400;color:#9B8C7A">({{ implode(', ', $t['ventana_num']) }})</span>
                </td>
                @foreach($fechasC as $d)
                    @php $v = $t['ventana'][$d->toDateString()] ?? ['libres' => 0, 'numeros' => []]; @endphp
                    <td class="{{ $d->isWeekend() ? 'finde' : '' }} {{ $d->toDateString() === $hoy ? 'hoy' : '' }}"
                        title="{{ $v['libres'] ? 'Libre: ' . implode(', ', $v['numeros']) : 'Sin ventana a la calle libre esa noche' }}">
                        <span class="venta {{ $v['libres'] === 0 ? 'cero' : '' }}">{{ $v['libres'] }}</span>
                    </td>
                @endforeach
            </tr>
            @endif

            {{-- Reservado --}}
            <tr>
                <td class="lbl">Reservado <span style="font-weight:400;color:#9B8C7A">(reservas + alojados)</span></td>
                @foreach($fechasC as $d)
                    @php
                        $c = $t['dias'][$d->toDateString()];
                        $n = count($c['reservas']) + count($c['alojados']);
                        $hayWeb = collect($c['reservas'])->contains(fn ($id) => ($reservas[$id]['origen'] ?? null) === 'web');
                    @endphp
                    <td class="{{ $d->isWeekend() ? 'finde' : '' }} {{ $d->toDateString() === $hoy ? 'hoy' : '' }}">
                        @if($n > 0)
                            <button type="button" class="pill {{ $hayWeb ? 'web' : '' }}"
                                    onclick='calDetalle(@json($t['label']), @json($d->toDateString()), @json($c['reservas']), @json($c['alojados']))'
                                    title="{{ count($c['reservas']) }} reserva(s) · {{ count($c['alojados']) }} alojado(s)">{{ $n }}</button>
                        @endif
                    </td>
                @endforeach
            </tr>

            {{-- Tarifa --}}
            <tr>
                <td class="lbl" style="border-bottom:1.5px solid #DDD0C0">
                    Tarifa por noche
                    @if($puedeEditarPrecios)
                        <button type="button" class="lbl-link" onclick='abrirBloque(@json($t['tipo']))'>Editar en bloque</button>
                    @endif
                </td>
                @foreach($fechasC as $d)
                    @php
                        $f = $d->toDateString();
                        $c = $t['dias'][$f];
                        $editable = $puedeEditarPrecios && $c['precio'] !== null && $f >= $hoy;
                    @endphp
                    <td class="{{ $d->isWeekend() ? 'finde' : '' }} {{ $f === $hoy ? 'hoy' : '' }} {{ $c['temporada'] ? 'temporada' : '' }}"
                        style="border-bottom:1.5px solid #DDD0C0"
                        data-tipo="{{ $t['tipo'] }}" data-fecha="{{ $f }}" data-precio="{{ $c['precio'] }}">
                        @if($c['precio'] !== null)
                            @if($editable)
                                <button type="button" class="precio precio-btn" onclick="editarPrecio(this)"
                                        title="{{ $c['temporada'] ? 'Precio de temporada · clic para cambiarlo' : 'Tarifa base · clic para poner precio de temporada' }}">
                            @else
                                <span class="precio" @if($c['temporada']) title="Precio de temporada" @endif>
                            @endif
                                S/ {{ number_format($c['precio'], 0) }}
                                @if($c['temporada'])<small class="tag-temporada">temporada</small>
                                @elseif($c['precio_1ra'] && $c['precio_1ra'] != $c['precio'])<small>1ª {{ number_format($c['precio_1ra'], 0) }}</small>@endif
                            {!! $editable ? '</button>' : '</span>' !!}
                        @endif
                    </td>
                @endforeach
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<div style="display:flex;gap:14px;flex-wrap:wrap;margin-top:0.75rem;font-size:0.72rem;color:#9B8C7A;align-items:center">
    @foreach(['disponible', 'agotada', 'sobreventa'] as $e)
        @php [$txt, $bg, $fg, $bd] = $estados[$e]; @endphp
        <span><span class="chip" style="background:{{ $bg }};color:{{ $fg }};border-color:{{ $bd }};width:auto;padding:2px 8px">{{ $txt }}</span></span>
    @endforeach
    <span><span class="pill" style="cursor:default">2</span> reservado</span>
    <span><span class="pill web" style="cursor:default">2</span> incluye una reserva web</span>
    <span><span style="background:#FEF4CC;border:1px solid #D4AA6E;border-radius:4px;padding:1px 6px;color:#7a5800;font-weight:700">S/ 150</span> precio de temporada</span>
    <span>Hoy no se vende lo que está por limpiar ni ocupado sin check-out; desde mañana sí.</span>
    @if($puedeEditarPrecios)
        <span>Para cambiar un precio, tócalo: <strong>Enter</strong> guarda, <strong>Esc</strong> cancela y vacío vuelve a la tarifa base.</span>
    @endif
</div>

{{-- Detalle de un día --}}
<div class="cal-modal" id="cal-modal" onclick="if(event.target===this)calCerrar()">
    <div class="cal-card">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;margin-bottom:0.5rem">
            <div>
                <div id="cal-titulo" style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.35rem;font-weight:700;color:#1E1407"></div>
                <div id="cal-sub" style="font-size:0.78rem;color:#9B8C7A"></div>
            </div>
            <button type="button" onclick="calCerrar()" style="background:none;border:none;font-size:1.4rem;color:#9B8C7A;cursor:pointer;line-height:1">×</button>
        </div>
        <div id="cal-lista"></div>
    </div>
</div>

{{-- Editar precios en bloque (temporadas) --}}
@if($puedeEditarPrecios)
<div class="cal-modal" id="bq-modal" onclick="if(event.target===this)cerrarBloque()">
    <div class="cal-card" style="max-width:560px">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;margin-bottom:0.25rem">
            <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.4rem;font-weight:700;color:#1E1407">Editar precios en bloque</div>
            <button type="button" onclick="cerrarBloque()" style="background:none;border:none;font-size:1.4rem;color:#9B8C7A;cursor:pointer;line-height:1">×</button>
        </div>
        <p style="font-size:0.8rem;color:#9B8C7A;margin-bottom:1rem">
            Para temporadas: el precio vale para cada noche del rango, también como primera noche.
            La web y recepción lo usan al cotizar.
        </p>
        <form id="bq-form" onsubmit="event.preventDefault();guardarBloque(false)" style="display:flex;flex-direction:column;gap:0.9rem">
            <div class="bq-campo">Tipos de habitación
                <div style="display:flex;gap:6px;flex-wrap:wrap">
                    @foreach($tipos as $tt)
                        <label class="bq-chip"><input type="checkbox" name="tipos" value="{{ $tt['tipo'] }}"> {{ $tt['label'] }}</label>
                    @endforeach
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem">
                <label class="bq-campo">Desde<input type="date" name="desde" min="{{ $hoy }}" required></label>
                <label class="bq-campo">Hasta (incluido)<input type="date" name="hasta" min="{{ $hoy }}" required></label>
            </div>
            <div class="bq-campo">Días de la semana
                <div style="display:flex;gap:5px;flex-wrap:wrap">
                    @foreach([1 => 'lun', 2 => 'mar', 3 => 'mié', 4 => 'jue', 5 => 'vie', 6 => 'sáb', 0 => 'dom'] as $n => $dl)
                        <label class="bq-chip"><input type="checkbox" name="dias" value="{{ $n }}" checked> {{ $dl }}</label>
                    @endforeach
                </div>
            </div>
            <label class="bq-campo" style="max-width:200px">Precio por noche (S/)<input type="number" name="precio" min="1" max="2000" step="1" placeholder="ej. 120"></label>
            <div id="bq-error" style="display:none;background:#fce4ec;border:1px solid #f0b3c7;color:#8c2240;border-radius:8px;padding:8px 12px;font-size:0.82rem"></div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end;margin-top:0.25rem">
                <button type="button" class="bq-btn" onclick="guardarBloque(true)" title="Quita los precios de temporada del rango">Volver a tarifa base</button>
                <button type="submit" class="bq-btn primario">Aplicar precio</button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
const CAL_RESERVAS  = @json($reservas);
const CAL_ESTANCIAS = @json($estancias);

function esc(s) { const d = document.createElement('div'); d.textContent = s ?? ''; return d.innerHTML; }

function calDetalle(tipo, fecha, resIds, estIds) {
    const [a, m, d] = fecha.split('-');
    document.getElementById('cal-titulo').textContent = tipo + ' · noche del ' + d + '/' + m;
    document.getElementById('cal-sub').textContent =
        resIds.length + ' reserva' + (resIds.length === 1 ? '' : 's') + ' · ' +
        estIds.length + ' alojado' + (estIds.length === 1 ? '' : 's');

    let html = '';
    if (resIds.length) {
        html += '<div style="font-size:0.66rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#9B8C7A;margin-top:0.5rem">Reservas</div>';
        resIds.forEach(id => {
            const r = CAL_RESERVAS[id]; if (!r) return;
            const clase = r.origen === 'web' ? 'web' : (r.origen === 'booking' ? 'booking' : '');
            html += `<div class="cal-item">
                <div>
                    <a href="${esc(r.url)}">${esc(r.nombre)}</a>
                    <div style="font-size:0.72rem;color:#9B8C7A">${esc(r.codigo || '')} · ${esc(r.llegada)} ${esc(r.hora)} → ${esc(r.salida)} · ${r.noches} noche${r.noches === 1 ? '' : 's'} · ${r.pax} pax${r.habitacion ? ' · hab. ' + esc(r.habitacion) : ' · sin habitación'}</div>
                    <div style="font-size:0.72rem;color:#9B8C7A">${esc(r.estado_lbl)} · abonado S/ ${Number(r.abonado).toFixed(2)} de S/ ${Number(r.total).toFixed(2)}</div>
                </div>
                <span class="cal-tag ${clase}">${esc(r.origen_lbl)}</span>
            </div>`;
        });
    }
    if (estIds.length) {
        html += '<div style="font-size:0.66rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#9B8C7A;margin-top:0.75rem">Alojados</div>';
        estIds.forEach(id => {
            const e = CAL_ESTANCIAS[id]; if (!e) return;
            html += `<div class="cal-item">
                <div>
                    <a href="${esc(e.url)}">${esc(e.nombre)}</a>
                    <div style="font-size:0.72rem;color:#9B8C7A">hab. ${esc(e.habitacion)} · sale ${esc(e.salida)}</div>
                </div>
                <span class="cal-tag">En casa</span>
            </div>`;
        });
    }
    document.getElementById('cal-lista').innerHTML = html;
    document.getElementById('cal-modal').classList.add('open');
}

function calCerrar() { document.getElementById('cal-modal').classList.remove('open'); }

// Se recalcula en vivo en cada carga: refresca solo cada 2 minutos mientras
// la pestaña está a la vista y no hay un detalle abierto.
setInterval(() => {
    if (document.visibilityState === 'visible'
        && !document.querySelector('.cal-modal.open')
        && !document.querySelector('.precio-input')) {
        location.reload();
    }
}, 120000);

// Si hoy cae dentro de la ventana pero no es el primer día, lo deja como
// primera columna visible, justo después de la de nombres.
document.addEventListener('DOMContentLoaded', () => {
    const hoy  = document.querySelector('.cal thead tr.dia th.hoy');
    const wrap = document.querySelector('.cal-wrap');
    const etiq = document.querySelector('.cal thead tr.dia th.lbl');
    if (!hoy || !wrap || !etiq) return;
    const desplazar = hoy.getBoundingClientRect().left - etiq.getBoundingClientRect().right;
    if (desplazar > 0) wrap.scrollLeft += desplazar;
});
@if($puedeEditarPrecios)
/* ── Precios por día ──────────────────────────────────────────── */
const URL_TARIFA_DIA    = @json(route('tarifas.dia'));
const URL_TARIFA_BLOQUE = @json(route('tarifas.bloque'));
const CSRF_TOKEN        = @json(csrf_token());

async function postTarifa(url, datos) {
    const r = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
        body: JSON.stringify(datos),
    });
    const j = await r.json().catch(() => ({}));
    if (!r.ok) {
        const msg = j.errors ? Object.values(j.errors).flat()[0] : (j.message || 'No se pudo guardar el precio.');
        throw new Error(msg);
    }
    return j;
}

function pintarPrecio(td, precio, temporada) {
    td.dataset.precio = precio;
    td.classList.toggle('temporada', temporada);
    td.innerHTML = `<button type="button" class="precio precio-btn" onclick="editarPrecio(this)"
        title="${temporada ? 'Precio de temporada · clic para cambiarlo' : 'Tarifa base · clic para poner precio de temporada'}">
        S/ ${Math.round(precio)}${temporada ? '<small class="tag-temporada">temporada</small>' : ''}</button>`;
}

function editarPrecio(btn) {
    const td = btn.closest('td');
    const original = td.innerHTML;
    const actual = Math.round(parseFloat(td.dataset.precio));
    const eraTemporada = td.classList.contains('temporada');

    td.innerHTML = `<input type="number" class="precio-input" min="1" max="2000" step="1" value="${actual}"
        title="Enter guarda · Esc cancela · vacío vuelve a la tarifa base">`;
    const inp = td.querySelector('input');
    inp.focus(); inp.select();

    let cerrado = false;
    const terminar = async (guardar) => {
        if (cerrado) return;
        cerrado = true;
        const valor = inp.value.trim();
        const sinCambio = valor !== '' && Math.round(parseFloat(valor)) === actual;
        if (!guardar || (sinCambio && eraTemporada) || (sinCambio && !eraTemporada)) {
            td.innerHTML = original;
            return;
        }
        inp.disabled = true;
        try {
            const j = await postTarifa(URL_TARIFA_DIA, {
                tipo: td.dataset.tipo, fecha: td.dataset.fecha,
                precio: valor === '' ? null : parseFloat(valor),
            });
            pintarPrecio(td, j.precio, j.temporada);
        } catch (e) {
            td.innerHTML = original;
            alert(e.message);
        }
    };
    inp.addEventListener('keydown', e => {
        if (e.key === 'Enter') { e.preventDefault(); terminar(true); }
        if (e.key === 'Escape') { e.preventDefault(); terminar(false); }
    });
    inp.addEventListener('blur', () => terminar(true));
}

function abrirBloque(tipo) {
    const f = document.getElementById('bq-form');
    f.reset();
    f.querySelectorAll('input[name=tipos]').forEach(c => c.checked = c.value === tipo);
    f.querySelectorAll('input[name=dias]').forEach(c => c.checked = true);
    f.desde.value = @json($fechas[0] >= $hoy ? $fechas[0] : $hoy);
    document.getElementById('bq-error').style.display = 'none';
    document.getElementById('bq-modal').classList.add('open');
}

function cerrarBloque() { document.getElementById('bq-modal').classList.remove('open'); }

async function guardarBloque(volverABase) {
    const f = document.getElementById('bq-form');
    const err = document.getElementById('bq-error');
    const tipos = [...f.querySelectorAll('input[name=tipos]:checked')].map(c => c.value);
    const dias  = [...f.querySelectorAll('input[name=dias]:checked')].map(c => parseInt(c.value));
    const mostrar = m => { err.textContent = m; err.style.display = 'block'; };

    if (!tipos.length) return mostrar('Elige al menos un tipo de habitación.');
    if (!f.desde.value || !f.hasta.value) return mostrar('Indica desde y hasta qué fecha.');
    if (!dias.length) return mostrar('Elige al menos un día de la semana.');
    if (!volverABase && !f.precio.value) return mostrar('Escribe el precio por noche.');

    try {
        const j = await postTarifa(URL_TARIFA_BLOQUE, {
            tipos, desde: f.desde.value, hasta: f.hasta.value,
            dias: dias.length === 7 ? null : dias,
            precio: volverABase ? null : parseFloat(f.precio.value),
        });
        cerrarBloque();
        location.reload();
    } catch (e) {
        mostrar(e.message);
    }
}
@endif
</script>
</x-app-layout>

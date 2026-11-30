<x-app-layout>
<x-slot name="header">Cotizar · Sala de Eventos</x-slot>

<style>
    .cl-form { background:#fff; border:1px solid #EDE3D4; border-radius:14px; padding:22px }
    .cl-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px }
    @media(max-width:700px){ .cl-grid { grid-template-columns:1fr } }
    .cl-form label { display:block; font-size:0.7rem; font-weight:700; letter-spacing:0.05em; text-transform:uppercase; color:#9B8C7A; margin-bottom:5px }
    .cl-form input, .cl-form select { width:100%; padding:9px 12px; border:1.5px solid #DDD0C0; border-radius:8px; font-size:0.88rem; font-family:inherit; background:#fff; color:#1E1407 }
    .cl-nota { font-size:0.74rem; color:#9B8C7A; margin-top:4px }
    .btn-cl { display:inline-block; padding:10px 20px; border:0; border-radius:8px; font-size:0.82rem; font-weight:700; text-decoration:none; background:#3E7155; color:#fff; cursor:pointer; font-family:inherit }
    .btn-cl.sec { background:#fff; color:#3E7155; border:1.5px solid #3E7155 }
    .cot { background:#FAF7F1; border:1px solid #EDE3D4; border-radius:12px; padding:16px 18px }
    .cot .fila { display:flex; justify-content:space-between; padding:6px 0; border-bottom:1px solid #EDE3D4; font-size:0.85rem }
    .cot .total { font-family:'Cormorant Garamond',Georgia,serif; font-size:1.9rem; font-weight:700; color:#1E1407 }
    .cl-aviso { border-radius:10px; padding:10px 14px; font-size:0.8rem; margin-top:10px }
    .cl-tarifa { font-size:0.78rem; color:#4A3728; background:#F4F7FA; border:1px solid #D7E0E8; border-radius:10px; padding:11px 14px }
</style>

@include('casallama.partials.nav')

<div style="margin-bottom:1rem">
    <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Cotizador</h1>
    <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">El precio sale solo de las tarifas vigentes y avisa si la sala ya está ocupada en esa franja.</p>
</div>

<div style="display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,1fr);gap:18px;align-items:start" class="cot-wrap">
<style>@media(max-width:900px){ .cot-wrap { grid-template-columns:1fr !important } }</style>

    <form class="cl-form" id="cot-form" onsubmit="return false">
        <div class="cl-grid">
            <div>
                <label for="fecha">Fecha</label>
                <input type="date" id="fecha" name="fecha" value="{{ $hoy }}" min="{{ $hoy }}">
            </div>
            <div>
                <label for="tipo_evento">Tipo de evento</label>
                <select id="tipo_evento" name="tipo_evento">
                    @foreach(config('casallama.tipos_evento') as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="modalidad">Modalidad</label>
                <select id="modalidad" name="modalidad">
                    @foreach(config('casallama.modalidades') as $k => $v)
                        <option value="{{ $k }}">{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            @include('casallama.partials.horario', ['inicio' => '15:00', 'fin' => '18:00', 'required' => false])
            <div>
                <label for="personas">Personas</label>
                <input type="number" id="personas" name="personas" min="0" max="50" value="10">
            </div>
            <div>
                <label for="coffee_break">Coffee break</label>
                <select id="coffee_break" name="coffee_break">
                    <option value="">Sin coffee break</option>
                    @foreach(config('casallama.coffee') as $k => $cb)
                        <option value="{{ $k }}">{{ $cb['label'] }} · S/ {{ $cb['precio'] }} p/p{{ $cb['activa_descuento'] ? ' · baja la hora' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="nombre">Nombre del cliente (para el mensaje)</label>
                <input type="text" id="nombre" name="nombre" maxlength="120" placeholder="Opcional">
            </div>
            <div>
                <label for="telefono">WhatsApp</label>
                <input type="text" id="telefono" name="telefono" maxlength="32" placeholder="+51 999 999 999">
            </div>
        </div>

        @php $t = config('casallama.tarifas'); @endphp
        <div class="cl-tarifa" style="margin-top:16px">
            <strong>Tarifas 2026:</strong> hora S/ {{ $t['hora'] }} (S/ {{ $t['hora_con_coffee'] }} con Dulce y Salado para {{ $t['coffee_minimo_pax'] }}+)
            · medio día S/ {{ $t['medio_dia_semana'] }} / S/ {{ $t['medio_dia_finde'] }} finde
            · día completo S/ {{ $t['dia_completo'] }} · bono {{ $t['bono_horas'] }} h S/ {{ $t['bono_precio'] }}
            · mínimo {{ config('casallama.minimo_horas') }} h · extras: montaje S/ {{ config('casallama.extras.hora_montaje') }}/h,
            tabla de chorizo S/ {{ config('casallama.extras.tabla_chorizo') }}, refresco S/ {{ config('casallama.extras.refresco_persona') }} p/p.
        </div>
    </form>

    <div>
        <div class="cot" id="cot-res">
            <div style="font-size:0.7rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#9B8C7A">Cotización</div>
            <div class="total" id="cot-total">—</div>
            <div id="cot-detalle" style="font-size:0.8rem;color:#4A3728;margin-bottom:8px"></div>
            <div class="fila"><span>Sala</span><strong id="cot-sala">—</strong></div>
            <div class="fila"><span>Coffee break</span><strong id="cot-coffee">—</strong></div>
            <div class="fila" style="border:0"><span>Adelanto para reservar (50 %)</span><strong id="cot-adelanto">—</strong></div>
            <div id="cot-avisos"></div>
            <div style="display:flex;gap:10px;margin-top:14px;flex-wrap:wrap">
                <a class="btn-cl" id="cot-crear" href="#">Crear la reserva</a>
                <button type="button" class="btn-cl sec" onclick="copiar(this)">Copiar mensaje</button>
                <a class="btn-cl sec" id="cot-wa" href="#" target="_blank" rel="noopener" style="display:none">Abrir en WhatsApp</a>
            </div>
        </div>
        <textarea id="cot-texto" rows="14" readonly
                  style="width:100%;margin-top:12px;padding:10px 12px;border:1.5px solid #DDD0C0;border-radius:8px;font-size:0.78rem;font-family:inherit;background:#fff"></textarea>
    </div>
</div>

<script>
const URL_COT   = @json(route('casallama.cotizacion'));
const URL_CREAR = @json(route('casallama.create'));
const campos = ['fecha','tipo_evento','modalidad','hora_inicio','hora_fin','personas','coffee_break','nombre','telefono'];
let timer = null;
const S = n => 'S/ ' + Number(n).toLocaleString('es-PE', {minimumFractionDigits: 2, maximumFractionDigits: 2});

function datos() {
    const d = {};
    campos.forEach(c => d[c] = document.getElementById(c).value);
    return d;
}
function cotizar() {
    clearTimeout(timer);
    timer = setTimeout(async () => {
        const d = datos();
        if (!d.fecha || !d.hora_inicio || !d.hora_fin || d.hora_fin <= d.hora_inicio) return;
        const q = new URLSearchParams(d); q.delete('telefono'); q.delete('tipo_evento');
        const r = await fetch(URL_COT + '?' + q.toString(), {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}});
        if (!r.ok) return;
        const j = await r.json();
        document.getElementById('cot-total').textContent   = S(j.cuota.total);
        document.getElementById('cot-detalle').textContent = j.cuota.horas + ' h · ' + j.cuota.detalle + (j.cuota.precio_hora > 0 ? ' · ' + S(j.cuota.precio_hora) + '/h' : '');
        document.getElementById('cot-sala').textContent    = S(j.cuota.sala);
        document.getElementById('cot-coffee').textContent  = j.cuota.coffee > 0 ? S(j.cuota.coffee) : '—';
        document.getElementById('cot-adelanto').textContent = S(j.cuota.total / 2);
        document.getElementById('cot-texto').value = j.texto;

        let avisos = '';
        if (j.ocupada) avisos += '<div class="cl-aviso" style="background:#FBEDEB;border:1px solid #B5473C;color:#8a2318">⛔ La sala ya está ocupada ese día: «' + j.ocupada.titulo + '» de ' + j.ocupada.franja + ' (' + j.ocupada.estado + ').</div>';
        if (j.minimo)  avisos += '<div class="cl-aviso" style="background:#FFF3D6;border:1px solid #E9A13B;color:#8a5a10">La reserva mínima es de {{ config('casallama.minimo_horas') }} horas.</div>';
        if (j.cuota.descuento_coffee) avisos += '<div class="cl-aviso" style="background:#E6F4EC;border:1px solid #2F7D52;color:#1E4D33">✓ Con el coffee break la hora de sala baja a ' + S(j.cuota.precio_hora) + '.</div>';
        document.getElementById('cot-avisos').innerHTML = avisos;

        const p = new URLSearchParams({fecha: d.fecha, hora_inicio: d.hora_inicio, hora_fin: d.hora_fin, modalidad: d.modalidad,
            personas: d.personas, coffee_break: d.coffee_break, facilitador: d.nombre, telefono: d.telefono, tipo_evento: d.tipo_evento});
        document.getElementById('cot-crear').href = URL_CREAR + '?' + p.toString();

        const tel = d.telefono.replace(/\D/g, '');
        const wa  = document.getElementById('cot-wa');
        if (tel.length >= 9) {
            wa.href = 'https://wa.me/' + (tel.length === 9 ? '51' + tel : tel) + '?text=' + encodeURIComponent(j.texto);
            wa.style.display = 'inline-block';
        } else { wa.style.display = 'none'; }
    }, 250);
}
function copiar(btn) {
    navigator.clipboard.writeText(document.getElementById('cot-texto').value).then(() => { btn.textContent = 'Copiado ✓'; setTimeout(() => btn.textContent = 'Copiar mensaje', 2000); });
}
campos.forEach(c => document.getElementById(c).addEventListener('input', cotizar));
cotizar();
</script>

</x-app-layout>

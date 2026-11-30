<x-app-layout>
<x-slot name="header">Nueva Reserva</x-slot>

<style>
.form-row { display:grid;grid-template-columns:1fr 1fr;gap:1.25rem }
@media(max-width:640px){ .form-row { grid-template-columns:1fr } }
.form-group { display:flex;flex-direction:column;gap:5px }
.form-label { font-size:0.72rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.08em }
.form-input { border:1.5px solid #DDD0C0;border-radius:8px;padding:10px 12px;font-size:0.9rem;color:#1E1407;background:#fff;font-family:'DM Sans',sans-serif;transition:border-color 0.15s }
.form-input:focus { outline:none;border-color:#B8935A;box-shadow:0 0 0 3px rgba(184,147,90,0.1) }
.form-select { appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' fill='none'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%239B8C7A' stroke-width='1.5' stroke-linecap='round'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center }
.summary-row { display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #EDE3D4 }
.summary-row:last-child { border-bottom:none }
.hint { font-size:0.68rem;color:#9B8C7A;margin-top:3px }
.warn-box { background:#FEF9EC;border:1.5px solid #E8D5A0;border-radius:8px;padding:0.875rem 1rem;margin-bottom:1.25rem;font-size:0.85rem;color:#4A3728 }
.warn-box label { display:flex;align-items:center;gap:8px;font-weight:700;margin-top:0.5rem;cursor:pointer }
</style>

@php
    $reqFecha = session('confirmar_fecha_requerida');
    $reqDup   = session('confirmar_duplicado_requerido');
    $reqCupo  = session('confirmar_overbooking_requerido');
    $dups     = session('duplicados', []);
@endphp

<div style="max-width:760px">
    <div style="margin-bottom:1.5rem">
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Nueva reserva</h1>
        <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Completa los datos del huésped y la estadía</p>
    </div>

    @if($errors->any())
        <div style="background:#fce4ec;border:1px solid #f0b3c7;color:#8c2240;padding:0.75rem 1rem;border-radius:8px;margin-bottom:1.25rem;font-size:0.875rem">
            @foreach($errors->all() as $e) <div>• {{ $e }}</div> @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('reservas.store') }}" id="form-reserva">
        @csrf

        @if($reqFecha)
        <div class="warn-box">
            ⚠️ La fecha de llegada está fuera del rango normal (de ayer a un año). Si es correcta, confírmalo para guardar.
            <label><input type="checkbox" name="confirmar_fecha" value="1"> Sí, la fecha {{ old('fecha_llegada') }} es correcta</label>
        </div>
        @endif

        @if($reqDup)
        <div class="warn-box">
            ⚠️ Este huésped ya tiene una reserva activa en fechas que se cruzan:
            <ul style="margin:6px 0 0 1.1rem;padding:0">
                @foreach($dups as $d)
                    <li><a href="{{ $d['url'] }}" target="_blank" style="color:#3E7155;font-weight:600">#{{ $d['id'] }} {{ $d['nombre'] }}</a> · llega {{ $d['llegada'] }} · {{ $d['noches'] }} noche{{ $d['noches'] == 1 ? '' : 's' }} · {{ $d['estado'] }}</li>
                @endforeach
            </ul>
            <label><input type="checkbox" name="confirmar_duplicado" value="1"> Es otra reserva distinta, crearla igual</label>
        </div>
        @endif

        @if($reqCupo)
        <div class="warn-box" style="background:#FDF0F4;border-color:#f0b3c7">
            ⛔ <strong>No queda ninguna habitación libre de ese tipo en esas fechas.</strong>
            Si aun así hay que registrarla (sobreventa autorizada), explica por qué; quedará anotado en la reserva y en el historial.
            <input type="text" name="override_motivo" maxlength="255" class="form-input" style="margin-top:8px"
                   placeholder="Ej: se libera la 305 porque el huésped adelanta su salida"
                   value="{{ old('override_motivo') }}">
        </div>
        @endif

        {{-- Datos del huésped --}}
        <div class="g-card" style="padding:1.25rem;margin-bottom:1.25rem">
            <div style="font-size:0.72rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.1em;margin-bottom:1rem">Datos del huésped</div>

            <div class="form-row" style="margin-bottom:1rem">
                <div class="form-group">
                    <label class="form-label">DNI / Documento</label>
                    <div style="display:flex;gap:0.625rem;align-items:center">
                        <input type="text" name="documento_huesped" id="documento_huesped" maxlength="30"
                               class="form-input" placeholder="Ej: 12345678" style="flex:1"
                               value="{{ old('documento_huesped') }}" oninput="buscarPorDni(this.value)">
                    </div>
                    <div id="dni-status" class="hint"></div>
                </div>
                <div class="form-group">
                    <label class="form-label">Origen de la reserva *</label>
                    <select name="origen" id="origen" class="form-input form-select" required>
                        <option value="">— ¿Por dónde llegó? —</option>
                        @foreach($origenes as $val => $lbl)
                            <option value="{{ $val }}" {{ old('origen') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="form-row" style="margin-bottom:1rem">
                <div class="form-group">
                    <label class="form-label">Nombre completo *</label>
                    <input type="text" name="nombre_huesped" id="nombre_huesped" class="form-input" value="{{ old('nombre_huesped') }}" placeholder="Ej: Inés Navarro" required>
                </div>
                <div class="form-group">
                    <label class="form-label">N.° de pax *</label>
                    <input type="number" name="num_pax" class="form-input" value="{{ old('num_pax', 1) }}" min="1" max="20" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">WhatsApp / Teléfono *</label>
                    <input type="tel" name="telefono_huesped" id="telefono_huesped" class="form-input"
                           value="{{ old('telefono_huesped') }}" placeholder="+51 999 888 777" required
                           oninput="previsualizarTelefono(this.value)">
                    <div id="tel-preview" class="hint">Se guardará con código de país (+51 por defecto)</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email_huesped" id="email_huesped" class="form-input" value="{{ old('email_huesped') }}" placeholder="correo@ejemplo.com">
                </div>
            </div>
            <div class="form-row" style="margin-top:1rem">
                <div class="form-group">
                    <label class="form-label">Nacionalidad</label>
                    <select name="nacionalidad_huesped" id="nacionalidad_huesped" class="form-input form-select">
                        <option value="">— Por confirmar —</option>
                        @foreach(\App\Support\Nacionalidades::LISTA as $nac)
                            <option value="{{ $nac }}" {{ old('nacionalidad_huesped') === $nac ? 'selected' : '' }}>{{ $nac }}</option>
                        @endforeach
                    </select>
                    <div class="hint">Se completa sola si el huésped ya estuvo antes.</div>
                </div>
                <div class="form-group"></div>
            </div>
        </div>

        {{-- Detalles de la estadía --}}
        <div class="g-card" style="padding:1.25rem;margin-bottom:1.25rem">
            <div style="font-size:0.72rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.1em;margin-bottom:1rem">Detalles de la estadía</div>
            <div class="form-row" style="margin-bottom:1rem">
                <div class="form-group">
                    <label class="form-label">Fecha de llegada *</label>
                    <input type="date" name="fecha_llegada" id="fecha_llegada" class="form-input"
                           value="{{ old('fecha_llegada', today()->addDay()->format('Y-m-d')) }}" required
                           oninput="avisarRangoFecha()">
                    <div id="fecha-warning" class="hint" style="display:none;color:#7a2600"></div>
                </div>
                <div class="form-group">
                    <label class="form-label">Hora de llegada *</label>
                    <input type="time" name="hora_llegada" id="hora_llegada" class="form-input"
                           value="{{ old('hora_llegada', '13:00') }}" required
                           oninput="calcularEarlyCheckin()">
                    <div id="early-warning" style="display:none;font-size:0.72rem;color:#7a2600;background:#ffeee8;border:1px solid #f0a68a;border-radius:6px;padding:5px 8px;margin-top:4px"></div>
                </div>
            </div>
            <div class="form-row" style="margin-bottom:1rem">
                <div class="form-group">
                    <label class="form-label">N.° de noches *</label>
                    <input type="number" name="noches" id="noches" class="form-input"
                           value="{{ old('noches', 1) }}" min="1" max="365" required oninput="calcularTotal()">
                </div>
                <div class="form-group">
                    <label class="form-label">Tipo de habitación *</label>
                    <select name="tipo_habitacion" id="tipo_habitacion" class="form-input form-select" onchange="autoFillPrecio()" required>
                        <option value="">— Elegir tipo —</option>
                        @foreach($tiposHabitacion as $t)
                            <option value="{{ $t->tipo }}"
                                    data-precio="{{ $t->precio_base }}"
                                    data-primera="{{ $t->precio_primera ?? '' }}"
                                    {{ old('tipo_habitacion') === $t->tipo ? 'selected' : '' }}>
                                {{ $t->label }} — S/ {{ number_format($t->precio_base, 2) }}{{ $t->precio_primera ? ' (1ª noche S/ ' . number_format($t->precio_primera, 2) . ')' : '' }} · hasta {{ $t->pax }} pax
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Precio por noche (S/) *</label>
                    <input type="number" name="precio_noche" id="precio_noche" class="form-input"
                           value="{{ old('precio_noche') }}" step="0.01" min="0" required oninput="calcularTotal()">
                    <input type="hidden" name="precio_primera_noche" id="precio_primera_noche" value="{{ old('precio_primera_noche') }}">
                    <div id="primera-nota" class="hint"></div>
                </div>
                <div class="form-group">
                    <label class="form-label">Total acordado (S/) *</label>
                    <input type="number" name="total" id="total-negociado" class="form-input"
                           value="{{ old('total') }}" step="0.01" min="0" required
                           oninput="calcularDesdeTotal()"
                           style="font-weight:700;color:#3E7155">
                    <div class="hint">Se calcula automático o escribe el monto negociado</div>
                </div>
            </div>
        </div>

        {{-- Adelanto --}}
        <div class="g-card" style="padding:1.25rem;margin-bottom:1.25rem">
            <div style="margin-bottom:1rem">
                <div style="font-size:0.72rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.1em">Adelanto recibido</div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Monto del adelanto (S/)</label>
                    <input type="number" name="adelanto" id="adelanto" class="form-input"
                           value="{{ old('adelanto', 0) }}" step="0.01" min="0" oninput="actualizarResumen()">
                </div>
                <div class="form-group">
                    <label class="form-label">Método de pago</label>
                    <select name="metodo_adelanto" id="metodo_adelanto" class="form-input form-select">
                        <option value="">— Sin adelanto —</option>
                        <option value="yape" {{ old('metodo_adelanto') === 'yape' ? 'selected' : '' }}>Yape</option>
                        <option value="plin" {{ old('metodo_adelanto') === 'plin' ? 'selected' : '' }}>Plin</option>
                        <option value="transferencia" {{ old('metodo_adelanto') === 'transferencia' ? 'selected' : '' }}>Transferencia bancaria</option>
                        <option value="efectivo" {{ old('metodo_adelanto') === 'efectivo' ? 'selected' : '' }}>Efectivo</option>
                    </select>
                </div>
            </div>
            <div class="form-row" id="limite-wrap" style="margin-top:1rem">
                <div class="form-group">
                    <label class="form-label">Fecha límite para el adelanto</label>
                    <input type="datetime-local" name="fecha_limite_adelanto" id="fecha_limite_adelanto" class="form-input"
                           value="{{ old('fecha_limite_adelanto', now()->addHours($limiteHoras)->format('Y-m-d\TH:i')) }}">
                    <div class="hint">Si no llega el adelanto antes, la reserva aparecerá en la bandeja "Sin adelanto"</div>
                </div>
            </div>

            {{-- Resumen --}}
            <div id="resumen-wrap" style="margin-top:1.25rem;background:#F5EFE6;border-radius:8px;padding:0.875rem 1rem">
                <div class="summary-row">
                    <span style="font-size:0.82rem;color:#4A3728">Total</span>
                    <span id="res-total" style="font-size:0.88rem;font-weight:700;color:#1E1407">S/ 0.00</span>
                </div>
                <div class="summary-row">
                    <span style="font-size:0.82rem;color:#4A3728">Adelanto</span>
                    <span id="res-adelanto" style="font-size:0.88rem;font-weight:700;color:#3E7155">S/ 0.00</span>
                </div>
                <div class="summary-row" style="border-top:1.5px solid #DDD0C0;margin-top:4px;padding-top:10px">
                    <span style="font-size:0.85rem;font-weight:700;color:#1E1407">Por pagar</span>
                    <span id="res-porpagar" style="font-size:1rem;font-weight:800;color:#8c2240">S/ 0.00</span>
                </div>
            </div>
        </div>

        {{-- Notas --}}
        <div class="g-card" style="padding:1.25rem;margin-bottom:1.5rem">
            <div style="font-size:0.72rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.1em;margin-bottom:0.75rem">Notas / pedidos del huésped</div>
            <textarea name="notas_huesped" class="form-input" rows="3"
                      placeholder="Ej: cama extra, piso alto, llegada tarde..."
                      style="width:100%;resize:vertical;box-sizing:border-box">{{ old('notas_huesped') }}</textarea>
        </div>

        <div style="display:flex;gap:0.75rem">
            <a href="{{ route('reservas.index') }}"
               style="flex:1;text-align:center;background:#F5EFE6;color:#4A3728;font-size:0.875rem;font-weight:600;padding:13px;border-radius:8px;text-decoration:none;border:1.5px solid #DDD0C0;font-family:'DM Sans',sans-serif"
               onmouseover="this.style.background='#EDE3D4'" onmouseout="this.style.background='#F5EFE6'">
                Cancelar
            </a>
            <button type="submit"
                    style="flex:2;background:#3E7155;color:#fff;font-size:0.9rem;font-weight:700;padding:13px;border-radius:8px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif"
                    onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
                Crear reserva
            </button>
        </div>
    </form>
</div>

<script>
var FECHA_MIN = '{{ $fechaMin }}';
document.addEventListener('DOMContentLoaded', function () {
    var f = document.getElementById('fecha_llegada');
    if (f) f.addEventListener('change', calcularTotal);
});
var FECHA_MAX = '{{ $fechaMax }}';

function precioPrimeraActual() {
    var v = parseFloat(document.getElementById('precio_primera_noche').value);
    return isNaN(v) ? null : v;
}

// Total = 1ª noche (si el tipo la tiene) + (noches-1) × precio/noche
function calcularTotal() {
    var noches  = parseInt(document.getElementById('noches').value) || 0;
    var precio  = parseFloat(document.getElementById('precio_noche').value) || 0;
    var primera = precioPrimeraActual();
    var total   = primera !== null && noches > 0 ? primera + Math.max(0, noches - 1) * precio : noches * precio;
    if (total > 0) document.getElementById('total-negociado').value = total.toFixed(2);
    var nota = document.getElementById('primera-nota');
    nota.textContent = (primera !== null && noches > 1) ? '1ª noche S/ ' + primera.toFixed(2) + ' + ' + (noches - 1) + ' × S/ ' + precio.toFixed(2) : (primera !== null ? '1ª noche S/ ' + primera.toFixed(2) : '');
    actualizarResumen();
    cotizarTemporada();
}

/* Precios de temporada (calendario): si alguna noche de la estadía tiene
   precio propio, el total que se propone es el del calendario, el mismo
   que cobraría la web. Solo cuando el precio por noche es el de lista: si
   recepción escribió un precio negociado, se respeta. */
var _cotSeq = 0;
function cotizarTemporada() {
    var sel    = document.getElementById('tipo_habitacion');
    var opt    = sel.options[sel.selectedIndex];
    var tipo   = sel.value;
    var fecha  = document.getElementById('fecha_llegada').value;
    var noches = parseInt(document.getElementById('noches').value) || 0;
    if (!tipo || !fecha || noches < 1 || !opt) return;

    var precioLista  = parseFloat(opt.getAttribute('data-precio'));
    var primeraLista = opt.getAttribute('data-primera') ? parseFloat(opt.getAttribute('data-primera')) : null;
    var precioActual = parseFloat(document.getElementById('precio_noche').value);
    if (precioActual !== precioLista || precioPrimeraActual() !== primeraLista) return;

    var seq = ++_cotSeq;
    var url = @json(route('tarifas.cotizar')) + '?' + new URLSearchParams({ tipo: tipo, llegada: fecha, noches: noches });
    fetch(url, { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (c) {
            if (!c || seq !== _cotSeq || !c.con_temporada) return;
            document.getElementById('total-negociado').value = Number(c.total).toFixed(2);
            var temporadas = c.noches.filter(function (n) { return n.temporada; })
                .map(function (n) { var p = n.fecha.split('-'); return p[2] + '/' + p[1] + ' S/ ' + Number(n.precio).toFixed(0); });
            document.getElementById('primera-nota').textContent =
                'Incluye precio de temporada: ' + temporadas.join(', ') + ' · total S/ ' + Number(c.total).toFixed(2);
            actualizarResumen();
        })
        .catch(function () {});
}

// Si el recepcionista escribe un total negociado, se respeta tal cual
function calcularDesdeTotal() {
    actualizarResumen();
}

function actualizarResumen() {
    var total    = parseFloat(document.getElementById('total-negociado').value) || 0;
    var adelanto = parseFloat(document.getElementById('adelanto').value) || 0;
    var porPagar = Math.max(0, total - adelanto);

    document.getElementById('res-total').textContent     = 'S/ ' + total.toFixed(2);
    document.getElementById('res-adelanto').textContent  = 'S/ ' + adelanto.toFixed(2);
    document.getElementById('res-porpagar').textContent  = 'S/ ' + porPagar.toFixed(2);
    document.getElementById('res-porpagar').style.color  = porPagar > 0 ? '#8c2240' : '#1e5c38';
    document.getElementById('limite-wrap').style.display = adelanto > 0 ? 'none' : 'grid';
    var metodo = document.getElementById('metodo_adelanto');
    metodo.required = adelanto > 0;
}

function autoFillPrecio() {
    var sel     = document.getElementById('tipo_habitacion');
    var opt     = sel.options[sel.selectedIndex];
    var precio  = opt.getAttribute('data-precio');
    var primera = opt.getAttribute('data-primera');
    document.getElementById('precio_primera_noche').value = primera || '';
    if (precio) {
        document.getElementById('precio_noche').value = precio;
        var adelantoInput = document.getElementById('adelanto');
        if (!adelantoInput.value || parseFloat(adelantoInput.value) === 0) {
            adelantoInput.value = parseFloat(primera || precio).toFixed(2);
        }
        calcularTotal();
    }
}

function calcularEarlyCheckin() {
    var horaInput = document.getElementById('hora_llegada').value;
    if (!horaInput) return;
    var parts = horaInput.split(':').map(Number);
    var h = parts[0], m = parts[1];
    var warn = document.getElementById('early-warning');
    if (h < 13) {
        var horas = Math.ceil(13 - h - m/60);
        warn.style.display = 'block';
        warn.textContent = '⏰ Early check-in: +S/ ' + (horas * 5).toFixed(0) + ' (' + horas + 'h antes de la 1:00 PM)';
    } else {
        warn.style.display = 'none';
    }
}

function avisarRangoFecha() {
    var v = document.getElementById('fecha_llegada').value;
    var w = document.getElementById('fecha-warning');
    if (v && (v < FECHA_MIN || v > FECHA_MAX)) {
        w.style.display = 'block';
        w.textContent = '⚠️ Fecha fuera del rango normal (' + FECHA_MIN + ' a ' + FECHA_MAX + '). Se pedirá confirmación al guardar.';
    } else {
        w.style.display = 'none';
    }
}

function previsualizarTelefono(v) {
    var d = v.replace(/\D/g, '');
    var p = document.getElementById('tel-preview');
    if (!d) { p.textContent = 'Se guardará con código de país (+51 por defecto)'; return; }
    var e164 = v.trim().startsWith('+') ? '+' + d : (d.length === 9 && d[0] === '9' ? '+51' + d : (d.length === 11 && d.startsWith('51') ? '+' + d : '+' + d));
    p.textContent = 'Se guardará como ' + e164;
}

// Autocompletado por documento: trae lo que ya sabemos del huésped por
// visitas anteriores (nombre, teléfono, email y nacionalidad).
var dniTimer = null, dniAuto = {};
function ponerSiVacio(id, valor) {
    var el = document.getElementById(id);
    // Se rellena si está vacío o si lo que hay lo puso una búsqueda anterior.
    if (!valor || (el.value && el.value !== dniAuto[id])) return false;
    el.value = valor; dniAuto[id] = el.value;
    return el.value === valor;
}
function buscarPorDni(val) {
    clearTimeout(dniTimer);
    var status = document.getElementById('dni-status');
    var doc = val.trim().toUpperCase();
    if (doc.length < 6) { status.textContent = ''; return; }
    status.textContent = 'Buscando…';
    dniTimer = setTimeout(function() {
        fetch('{{ route('clientes.buscarDni') }}?dni=' + encodeURIComponent(doc), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.encontrado) {
                var c = data.cliente;
                ponerSiVacio('nombre_huesped', c.nombre);
                if (ponerSiVacio('telefono_huesped', c.whatsapp || c.telefono)) {
                    previsualizarTelefono(document.getElementById('telefono_huesped').value);
                }
                ponerSiVacio('email_huesped', c.email);
                ponerSiVacio('nacionalidad_huesped', c.nacionalidad);
                var visitas = data.visitas ? ' · ' + data.visitas + ' visita' + (data.visitas == 1 ? '' : 's') : '';
                status.innerHTML = '<span style="color:#1e5c38;font-weight:700">✓ Huésped conocido' + visitas + ' — datos rellenados</span>';
            } else {
                // Un documento de 8 dígitos es un DNI peruano.
                if (/^\d{8}$/.test(doc)) ponerSiVacio('nacionalidad_huesped', 'Peruana');
                status.innerHTML = '<span style="color:#9B8C7A">Huésped nuevo — ingresa los datos manualmente</span>';
            }
        })
        .catch(function () { status.textContent = ''; });
    }, 400);
}

document.addEventListener('DOMContentLoaded', function () {
    var sel = document.getElementById('tipo_habitacion');
    if (sel.value && !document.getElementById('precio_noche').value) autoFillPrecio();
    calcularTotal();
    calcularEarlyCheckin();
    avisarRangoFecha();
    previsualizarTelefono(document.getElementById('telefono_huesped').value);
});
</script>

</x-app-layout>

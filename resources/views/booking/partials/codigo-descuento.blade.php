{{-- Código de descuento de un solo uso (los genera el administrador).
     El campo viaja con el formulario; "Aplicar" solo lo comprueba y muestra
     el total con descuento. El código se consume al confirmar la reserva. --}}
<div class="cod-desc" style="margin-top:18px">
    <label class="lab" for="cod-input">¿Tienes un código de descuento?</label>
    <div style="display:flex;gap:8px;align-items:stretch">
        <input type="text" id="cod-input" name="codigo_descuento" class="inp" maxlength="30"
               placeholder="DESC-XXXXXX" autocomplete="off" spellcheck="false"
               value="{{ old('codigo_descuento') }}"
               style="text-transform:uppercase;flex:1;min-width:0"
               oninput="codigoEditado()" onkeydown="if(event.key==='Enter'){event.preventDefault();aplicarCodigo();}">
        <button type="button" id="cod-btn" onclick="aplicarCodigo()"
                style="padding:0 18px;border-radius:var(--rad, 10px);border:1.5px solid var(--ink, #1E1407);background:#fff;color:var(--ink, #1E1407);font-weight:700;font-size:.85rem;cursor:pointer;white-space:nowrap">
            Aplicar
        </button>
    </div>
    <div id="cod-msg" style="font-size:.82rem;margin-top:6px;min-height:1em">
        @error('codigo_descuento')<span style="color:#b3261e">{{ $message }}</span>@enderror
    </div>
</div>

<script>
let descuentoPct = 0;

function codigoEditado() {
    // Si cambia el texto, el descuento mostrado ya no corresponde.
    if (descuentoPct) {
        descuentoPct = 0;
        document.getElementById('cod-msg').textContent = '';
        pintarDescuento();
    }
}

async function aplicarCodigo() {
    const input = document.getElementById('cod-input');
    const msg   = document.getElementById('cod-msg');
    const texto = input.value.trim();
    if (!texto) { msg.textContent = ''; return; }

    msg.style.color = 'inherit';
    msg.textContent = 'Comprobando…';
    try {
        const resp = await fetch(@json(route('booking.codigo')), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({ codigo: texto }),
        });
        const data = await resp.json().catch(() => ({}));
        if (resp.ok && data.ok) {
            descuentoPct = data.porcentaje;
            input.value  = data.codigo;
            msg.style.color = '#1e5c38';
            msg.textContent = '✓ ' + data.mensaje;
        } else {
            descuentoPct = 0;
            msg.style.color = '#b3261e';
            msg.textContent = resp.status === 429
                ? 'Demasiados intentos. Espera un minuto e inténtalo otra vez.'
                : (data.mensaje || 'No pudimos comprobar el código.');
        }
    } catch (e) {
        descuentoPct = 0;
        msg.style.color = '#b3261e';
        msg.textContent = 'No pudimos comprobar el código. Revisa tu conexión.';
    }
    pintarDescuento();
}

/* Total del resumen con el descuento aplicado (mismo redondeo que el servidor). */
function pintarDescuento() {
    const el = document.getElementById('summ-total');
    if (!el || typeof calcularTotal !== 'function' || !selectedPrecio) return;
    const total = calcularTotal(selectedPrecio, selectedPrecioPrimera, noches);
    if (!descuentoPct) {
        el.textContent = 'S/ ' + total.toFixed(2);
        return;
    }
    const desc = Math.round(total * descuentoPct) / 100;
    el.innerHTML = '<s style="opacity:.55;font-size:.8em;margin-right:6px">S/ ' + total.toFixed(2) + '</s>S/ ' + (total - desc).toFixed(2);
}

document.addEventListener('DOMContentLoaded', function () {
    // El resumen se vuelve a pintar al elegir habitación: se añade el descuento.
    if (typeof window.actualizarSummary === 'function') {
        const original = window.actualizarSummary;
        window.actualizarSummary = function (label) { original(label); pintarDescuento(); };
    }
    if (document.getElementById('cod-input').value.trim()) aplicarCodigo();
});
</script>

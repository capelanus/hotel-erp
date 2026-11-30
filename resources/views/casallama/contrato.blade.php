<x-app-layout>
<x-slot name="header">Contrato · Sala de Eventos</x-slot>

<style>
    .ct-wrap { max-width:860px }
    .ct-card { background:#fff; border:1px solid #EDE3D4; border-radius:14px; padding:18px }
    .ct-txt { white-space:pre-wrap; font-size:0.86rem; line-height:1.5; color:#2b2117; background:#FAF7F1; border:1px solid #EDE3D4; border-radius:10px; padding:14px 16px }
    .ct-acc { display:flex; gap:10px; flex-wrap:wrap; margin:12px 0 }
    .btn-cl { display:inline-block; padding:10px 16px; border-radius:8px; font-size:0.8rem; font-weight:700; text-decoration:none; background:#3E7155; color:#fff; border:1.5px solid #3E7155; cursor:pointer; font-family:inherit }
    .btn-cl.sec { background:#fff; color:#3E7155 }
    .btn-cl.wa { background:#25D366; border-color:#25D366 }
    @media print { .no-print, nav, aside, header { display:none !important } .ct-txt { border:none; background:#fff; font-size:11pt } }
</style>

<div class="ct-wrap">
    <div class="no-print">
        @include('casallama.partials.nav')
        <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:10px;flex-wrap:wrap;margin-bottom:12px">
            <div>
                <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.7rem;font-weight:600;color:#1E1407;line-height:1.15">Contrato · {{ $reserva->titulo }}</h1>
                <p style="font-size:0.8rem;color:#9B8C7A;margin-top:3px">{{ $reserva->fecha->locale('es')->isoFormat('dddd D [de] MMMM') }} · {{ $reserva->franja() }} · {{ $reserva->facilitador }}</p>
            </div>
            <a class="btn-cl sec" href="{{ route('casallama.edit', $reserva) }}">← Volver a la reserva</a>
        </div>
        @unless($reserva->documento_cliente)
        <div style="background:#FFF3D6;border:1px solid #E9A13B;border-radius:10px;padding:10px 14px;font-size:0.8rem;color:#8a5a10;margin-bottom:12px">
            Falta el documento del cliente: el contrato sale con una línea en blanco. Puedes <a href="{{ route('casallama.edit', $reserva) }}#documento_cliente" style="color:#8a5a10">añadirlo en la reserva</a> y volver a generar.
        </div>
        @endunless
    </div>

    <div class="ct-card">
        <div class="ct-acc no-print">
            <button type="button" class="btn-cl" onclick="copiarCt(this)">📋 Copiar contrato</button>
            @if($waUrl)
                <a class="btn-cl wa" target="_blank" rel="noopener" href="{{ $waUrl }}?text={{ rawurlencode($texto) }}">Enviar por WhatsApp</a>
            @else
                <a class="btn-cl wa" target="_blank" rel="noopener" href="https://wa.me/?text={{ rawurlencode($texto) }}">WhatsApp (elegir contacto)</a>
            @endif
            <button type="button" class="btn-cl sec" onclick="window.print()">🖨 Imprimir / PDF</button>
        </div>
        <div class="ct-txt" id="ct-texto">{{ $texto }}</div>
        <p class="no-print" style="font-size:0.72rem;color:#9B8C7A;margin:10px 0 0">
            Los asteriscos y guiones bajos son formato de WhatsApp (negrita y cursiva). Si el cliente responde «Acepto» o paga el adelanto, guarda esa respuesta como constancia.
        </p>
    </div>
</div>

<script>
function copiarCt(btn) {
    var t = document.getElementById('ct-texto').textContent;
    var ok = function () { btn.textContent = '✓ Copiado'; setTimeout(function () { btn.textContent = '📋 Copiar contrato'; }, 1800); };
    if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(t).then(ok); }
    else { var ta = document.createElement('textarea'); ta.value = t; document.body.appendChild(ta); ta.select(); try { document.execCommand('copy'); ok(); } catch (e) {} document.body.removeChild(ta); }
}
</script>
</x-app-layout>

<x-app-layout>
<x-slot name="header">Respuestas · Sala de Eventos</x-slot>

<style>
    .rs-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(340px, 1fr)); gap:14px }
    @media(max-width:700px){ .rs-grid { grid-template-columns:1fr } }
    .rs-card { background:#fff; border:1px solid #EDE3D4; border-radius:14px; padding:14px 16px; display:flex; flex-direction:column; gap:8px }
    .rs-card h2 { font-family:'Cormorant Garamond',Georgia,serif; font-size:1.2rem; color:#1E1407; margin:0; display:flex; justify-content:space-between; align-items:center; gap:8px }
    .rs-card .editado { font-size:0.62rem; font-weight:700; color:#8a5a10; background:#FFF3D6; padding:2px 8px; border-radius:999px; font-family:'DM Sans',sans-serif }
    .rs-texto { white-space:pre-wrap; font-size:0.84rem; line-height:1.45; color:#2b2117; background:#FAF7F1; border:1px solid #EDE3D4; border-radius:10px; padding:10px 12px; max-height:220px; overflow:auto }
    .rs-acc { display:flex; gap:8px; flex-wrap:wrap }
    .rs-btn { flex:1; text-align:center; padding:10px 12px; border-radius:8px; font-size:0.8rem; font-weight:700; text-decoration:none; cursor:pointer; border:1.5px solid #3E7155; background:#3E7155; color:#fff; font-family:inherit }
    .rs-btn.sec { background:#fff; color:#3E7155 }
    .rs-btn.wa { background:#25D366; border-color:#25D366; color:#fff }
    .rs-edit { display:none; flex-direction:column; gap:8px }
    .rs-edit textarea { width:100%; box-sizing:border-box; min-height:200px; padding:10px; border:1.5px solid #DDD0C0; border-radius:8px; font-size:0.84rem; font-family:inherit; line-height:1.45 }
</style>

@include('casallama.partials.nav')

<div style="margin-bottom:1rem">
    <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Respuestas para WhatsApp</h1>
    <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">
        Toca <strong>Copiar</strong> y pégalo en el chat, o <strong>WhatsApp</strong> para abrirlo con el texto ya puesto.
        Los precios salen del tarifario del sistema; si editas una respuesta, queda tu versión hasta que la restaures.
    </p>
</div>

@if(session('success'))
<div style="background:#E6F4EC;border:1px solid #2F7D52;border-radius:10px;padding:10px 16px;font-size:0.82rem;color:#1E4D33;margin-bottom:1rem">{{ session('success') }}</div>
@endif

<div class="rs-grid">
@foreach($respuestas as $clave => $r)
    <div class="rs-card" id="r-{{ $clave }}">
        <h2>{{ $r['titulo'] }} @if($r['editado'])<span class="editado">editada</span>@endif</h2>
        <div class="rs-texto" id="rs-t-{{ $clave }}">{{ $r['texto'] }}</div>
        <div class="rs-acc">
            <button type="button" class="rs-btn" onclick="copiarRs('{{ $clave }}', this)">📋 Copiar</button>
            <a class="rs-btn wa" target="_blank" rel="noopener" href="https://wa.me/?text={{ rawurlencode($r['texto']) }}">WhatsApp</a>
            <button type="button" class="rs-btn sec" style="flex:0 0 auto" onclick="var e=document.getElementById('rs-e-{{ $clave }}');e.style.display=e.style.display==='flex'?'none':'flex'">✏️</button>
        </div>
        <form class="rs-edit" id="rs-e-{{ $clave }}" method="POST" action="{{ route('casallama.respuestas.guardar', $clave) }}">
            @csrf
            <textarea name="texto" maxlength="4000">{{ $r['texto'] }}</textarea>
            <div class="rs-acc">
                <button type="submit" class="rs-btn">Guardar</button>
                @if($r['editado'])
                <button type="submit" name="restaurar" value="1" class="rs-btn sec" onclick="return confirm('¿Volver al texto por defecto?')">Restaurar</button>
                @endif
            </div>
        </form>
    </div>
@endforeach
</div>

<script>
function copiarRs(clave, btn) {
    var texto = document.getElementById('rs-t-' + clave).textContent;
    var ok = function () { btn.textContent = '✓ Copiado'; setTimeout(function () { btn.textContent = '📋 Copiar'; }, 1800); };
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(texto).then(ok);
    } else {
        var ta = document.createElement('textarea'); ta.value = texto; document.body.appendChild(ta); ta.select();
        try { document.execCommand('copy'); ok(); } catch (e) {}
        document.body.removeChild(ta);
    }
}
</script>
</x-app-layout>

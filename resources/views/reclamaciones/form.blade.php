@extends('layouts.booking')
@section('title', 'Libro de Reclamaciones')

@section('head')
<style>
    .lr{ max-width:760px; margin:0 auto; padding:clamp(28px,5vw,56px) 0 80px; }
    .lr__h1{ font-family:var(--disp); font-size:clamp(1.9rem,4vw,2.8rem); line-height:1.08;
             letter-spacing:-.02em; margin:.1em 0 .45em; color:var(--ink); }
    .lr__lede{ color:var(--ink-3); line-height:1.6; margin:0 0 1.4em; }
    .lr__prov{ background:var(--bone-2); border-radius:var(--rad); padding:16px 20px;
               font-size:.86rem; color:var(--ink-3); margin-bottom:28px; }
    .lr__prov b{ color:var(--ink); }
    .lr fieldset{ border:0; padding:0; margin:0 0 30px; }
    .lr legend{ font-family:var(--mono); font-size:.7rem; letter-spacing:.1em; text-transform:uppercase;
                color:var(--clay); padding:0 0 12px; border-bottom:1px solid var(--hair);
                width:100%; margin-bottom:18px; }
    .lr__grid{ display:grid; grid-template-columns:1fr 1fr; gap:16px 18px; }
    .lr__grid .full{ grid-column:1/-1; }
    @media(max-width:620px){ .lr__grid{ grid-template-columns:1fr; } }
    .lab{ display:block; font-size:.78rem; font-weight:700; color:var(--ink);
          margin-bottom:6px; letter-spacing:.01em; }
    .lab span{ font-weight:400; color:var(--slate); }
    .inp{ width:100%; box-sizing:border-box; padding:11px 13px; border:1px solid var(--hair);
          border-radius:6px; background:#fff; font-family:var(--body); font-size:.95rem;
          color:var(--ink); }
    .inp:focus{ outline:2px solid var(--clay); outline-offset:1px; border-color:transparent; }
    textarea.inp{ resize:vertical; min-height:96px; }
    .lr__radios{ display:flex; gap:10px; flex-wrap:wrap; }
    .lr__radio{ flex:1; min-width:200px; display:flex; gap:10px; align-items:flex-start;
                border:1px solid var(--hair); border-radius:var(--rad); padding:14px 16px;
                background:#fff; cursor:pointer; }
    .lr__radio:has(input:checked){ border-color:var(--clay); background:#fff6f3; }
    .lr__radio input{ margin:3px 0 0; flex:none; }
    .lr__radio b{ display:block; font-size:.92rem; }
    .lr__radio small{ color:var(--slate); font-size:.82rem; line-height:1.45; display:block; margin-top:2px; }
    .lr__check{ display:flex; gap:11px; align-items:flex-start; background:var(--bone-2);
                border-radius:var(--rad); padding:16px 18px; font-size:.9rem; line-height:1.55; }
    .lr__check input{ margin:3px 0 0; flex:none; }
    .lr__err{ background:#fdecea; border-left:3px solid var(--clay); border-radius:0 6px 6px 0;
              padding:14px 18px; margin-bottom:26px; color:#8d2415; font-size:.9rem; }
    .lr__err ul{ margin:.4em 0 0; padding-left:1.1em; }
    .lr__nota{ font-size:.82rem; color:var(--slate); line-height:1.55; margin-top:14px; }
    .lr__nota a{ color:var(--clay); }
    #bloque-menor[hidden]{ display:none; }
</style>
@endsection

@section('content')
<div class="wrap">
  <div class="lr">
    <h1 class="lr__h1">Libro de Reclamaciones</h1>
    <p class="lr__lede">
      Conforme al Código de Protección y Defensa del Consumidor (Ley 29571). Deja
      aquí tu reclamo o tu queja y te respondemos por escrito dentro del plazo de ley.
      Al enviar verás tu Hoja de Reclamación con su número, lista para imprimir o guardar.
    </p>

    <div class="lr__prov">
      <b>{{ $proveedor['razon_social'] }}</b> · RUC {{ $proveedor['ruc'] }}<br>
      {{ $proveedor['direccion'] }}
    </div>

    @if ($errors->any())
      <div class="lr__err" role="alert">
        <b>Revisa estos campos antes de enviar:</b>
        <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
      </div>
    @endif

    <form method="POST" action="{{ route('reclamaciones.store') }}" novalidate>
      @csrf

      <fieldset>
        <legend>01 · Qué estás presentando</legend>
        <div class="lr__radios">
          <label class="lr__radio">
            <input type="radio" name="tipo" value="reclamo" @checked(old('tipo','reclamo')==='reclamo')>
            <span><b>Reclamo</b><small>No estás conforme con el servicio o el producto que contrataste.</small></span>
          </label>
          <label class="lr__radio">
            <input type="radio" name="tipo" value="queja" @checked(old('tipo')==='queja')>
            <small style="display:none"></small>
            <span><b>Queja</b><small>Tu malestar es por la atención recibida, no por el servicio en sí.</small></span>
          </label>
        </div>
      </fieldset>

      <fieldset>
        <legend>02 · Tus datos</legend>
        <div class="lr__grid">
          <div class="full">
            <label class="lab" for="c-nombre">Nombre completo</label>
            <input class="inp" id="c-nombre" name="consumidor_nombre" maxlength="150" value="{{ old('consumidor_nombre') }}" required>
          </div>
          <div>
            <label class="lab" for="c-doctipo">Tipo de documento</label>
            <select class="inp" id="c-doctipo" name="consumidor_doc_tipo" required>
              @foreach (['DNI','CE','Pasaporte','Otro'] as $t)
                <option value="{{ $t }}" @selected(old('consumidor_doc_tipo')===$t)>{{ $t }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label class="lab" for="c-docnum">Número de documento</label>
            <input class="inp" id="c-docnum" name="consumidor_doc_numero" maxlength="30" value="{{ old('consumidor_doc_numero') }}" required>
          </div>
          <div>
            <label class="lab" for="c-email">Correo electrónico</label>
            <input class="inp" id="c-email" type="email" name="consumidor_email" maxlength="150" value="{{ old('consumidor_email') }}" required>
          </div>
          <div>
            <label class="lab" for="c-tel">Teléfono <span>· opcional</span></label>
            <input class="inp" id="c-tel" name="consumidor_telefono" maxlength="30" value="{{ old('consumidor_telefono') }}">
          </div>
          <div class="full">
            <label class="lab" for="c-dom">Domicilio <span>· opcional</span></label>
            <input class="inp" id="c-dom" name="consumidor_domicilio" maxlength="200" value="{{ old('consumidor_domicilio') }}">
          </div>
          <div class="full">
            <label class="lab" for="c-medio">¿Por dónde quieres que te respondamos?</label>
            <select class="inp" id="c-medio" name="consumidor_medio_respuesta" required>
              <option value="email"     @selected(old('consumidor_medio_respuesta','email')==='email')>Por correo electrónico</option>
              <option value="domicilio" @selected(old('consumidor_medio_respuesta')==='domicilio')>Por carta a mi domicilio</option>
              <option value="ambos"     @selected(old('consumidor_medio_respuesta')==='ambos')>Por ambos</option>
            </select>
          </div>
          <div class="full">
            <label style="display:flex;gap:9px;align-items:center;font-size:.9rem">
              <input type="checkbox" name="menor_de_edad" value="1" id="menor" @checked(old('menor_de_edad'))>
              El consumidor es menor de edad
            </label>
          </div>
        </div>

        <div id="bloque-menor" style="margin-top:18px" @if(!old('menor_de_edad')) hidden @endif>
          <div class="lr__grid">
            <div class="full">
              <label class="lab" for="a-nombre">Nombre del padre, madre o representante</label>
              <input class="inp" id="a-nombre" name="apoderado_nombre" maxlength="150" value="{{ old('apoderado_nombre') }}">
            </div>
            <div>
              <label class="lab" for="a-tel">Su teléfono</label>
              <input class="inp" id="a-tel" name="apoderado_telefono" maxlength="30" value="{{ old('apoderado_telefono') }}">
            </div>
            <div>
              <label class="lab" for="a-email">Su correo</label>
              <input class="inp" id="a-email" type="email" name="apoderado_email" maxlength="150" value="{{ old('apoderado_email') }}">
            </div>
            <div class="full">
              <label class="lab" for="a-dom">Su domicilio</label>
              <input class="inp" id="a-dom" name="apoderado_domicilio" maxlength="200" value="{{ old('apoderado_domicilio') }}">
            </div>
          </div>
        </div>
      </fieldset>

      <fieldset>
        <legend>03 · Qué contrataste</legend>
        <div class="lr__grid">
          <div>
            <label class="lab" for="b-tipo">Producto o servicio</label>
            <select class="inp" id="b-tipo" name="bien_tipo" required>
              <option value="servicio" @selected(old('bien_tipo','servicio')==='servicio')>Servicio</option>
              <option value="producto" @selected(old('bien_tipo')==='producto')>Producto</option>
            </select>
          </div>
          <div>
            <label class="lab" for="b-monto">Monto reclamado en S/ <span>· opcional</span></label>
            <input class="inp" id="b-monto" type="number" step="0.01" min="0" name="bien_monto" value="{{ old('bien_monto') }}">
          </div>
          <div class="full">
            <label class="lab" for="b-desc">Descripción <span>· opcional</span></label>
            <input class="inp" id="b-desc" name="bien_descripcion" maxlength="255" placeholder="Ej: alojamiento del 3 al 5 de octubre" value="{{ old('bien_descripcion') }}">
          </div>
          <div class="full">
            <label class="lab" for="b-res">Código de reserva <span>· opcional, si lo tienes</span></label>
            <input class="inp" id="b-res" name="reserva_codigo" maxlength="30" value="{{ old('reserva_codigo') }}">
          </div>
        </div>
      </fieldset>

      <fieldset>
        <legend>04 · Qué pasó</legend>
        <div class="lr__grid">
          <div class="full">
            <label class="lab" for="detalle">Detalle del reclamo o la queja</label>
            <textarea class="inp" id="detalle" name="detalle" rows="5" maxlength="4000" required>{{ old('detalle') }}</textarea>
          </div>
          <div class="full">
            <label class="lab" for="pedido">Tu pedido concreto <span>· qué quieres que hagamos</span></label>
            <textarea class="inp" id="pedido" name="pedido" rows="3" maxlength="2000">{{ old('pedido') }}</textarea>
          </div>
        </div>
      </fieldset>

      <label class="lr__check">
        <input type="checkbox" name="conformidad" value="1" required>
        <span>Declaro que la información consignada es correcta y estoy conforme con los
        términos de mi reclamo o queja.</span>
      </label>

      <p style="margin-top:24px">
        <button type="submit" class="btn btn--clay">Enviar y generar mi hoja <span aria-hidden="true">→</span></button>
      </p>

      <p class="lr__nota">
        Tus datos se tratan para atender este reclamo y se conservan 2 años, como exige
        el Reglamento del Libro de Reclamaciones. Puedes consultarlos, corregirlos o
        pedir su eliminación escribiendo a contacto@example.com.
        <a href="https://mihostal.example.com/privacidad/">Política de privacidad</a>
      </p>
    </form>
  </div>
</div>

<script>
document.getElementById('menor').addEventListener('change', function () {
    document.getElementById('bloque-menor').hidden = !this.checked;
});
</script>
@endsection

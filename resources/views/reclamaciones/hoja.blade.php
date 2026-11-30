@extends('layouts.booking')
@section('title', 'Hoja de Reclamación ' . $r->correlativo)

@section('head')
<meta name="robots" content="noindex, nofollow">
<style>
    .hj{ max-width:820px; margin:0 auto; padding:clamp(24px,4vw,48px) 0 80px; }
    .hj__ok{ background:#eaf6ee; border-left:3px solid var(--leaf); border-radius:0 6px 6px 0;
             padding:16px 20px; margin-bottom:28px; }
    .hj__ok b{ color:#1d5c3a; }
    .hj__ok p{ margin:.4em 0 0; font-size:.9rem; color:var(--ink-3); line-height:1.55; }
    .hoja{ background:#fff; border:1px solid var(--hair); border-radius:var(--rad); padding:clamp(22px,4vw,40px); }
    .hoja__top{ display:flex; justify-content:space-between; gap:20px; flex-wrap:wrap;
                border-bottom:2px solid var(--ink); padding-bottom:16px; margin-bottom:22px; }
    .hoja__t{ font-family:var(--disp); font-size:1.32rem; line-height:1.2; margin:0; }
    .hoja__n{ font-family:var(--mono); font-size:.86rem; text-align:right; color:var(--ink-3); }
    .hoja__n b{ display:block; font-size:1.18rem; color:var(--clay); letter-spacing:.02em; }
    .hoja h2{ font-family:var(--mono); font-size:.68rem; letter-spacing:.11em; text-transform:uppercase;
              color:var(--clay); margin:26px 0 10px; padding-bottom:7px; border-bottom:1px solid var(--hair); }
    .hoja dl{ display:grid; grid-template-columns:minmax(140px,auto) 1fr; gap:7px 20px; margin:0; font-size:.9rem; }
    .hoja dt{ color:var(--slate); }
    .hoja dd{ margin:0; color:var(--ink); }
    .hoja .larga{ grid-column:1/-1; white-space:pre-wrap; line-height:1.6; background:var(--bone-2);
                  border-radius:6px; padding:12px 14px; margin-top:3px; }
    .hoja__pie{ margin-top:28px; padding-top:16px; border-top:1px solid var(--hair);
                font-size:.78rem; color:var(--slate); line-height:1.6; }
    .hj__acc{ display:flex; gap:11px; flex-wrap:wrap; margin:26px 0 0; }
    @media print{
        .hj__ok, .hj__acc, .nav, .foot, nav, footer{ display:none !important; }
        body{ background:#fff; }
        .hoja{ border:0; padding:0; }
        .hj{ padding:0; }
    }
</style>
@endsection

@section('content')
<div class="wrap">
  <div class="hj">

    @if ($recien)
    <div class="hj__ok" role="status">
      <b>Tu {{ $r->tipo }} quedó registrado con el número {{ $r->correlativo }}.</b>
      <p>
        Esta es tu Hoja de Reclamación. <strong>Imprímela o guárdala ahora</strong> —es tu
        constancia—. Te responderemos por escrito dentro del plazo de ley.
      </p>
    </div>
    @endif

    <article class="hoja">
      <div class="hoja__top">
        <div>
          <h1 class="hoja__t">Hoja de Reclamación</h1>
          <div style="font-size:.86rem;color:var(--ink-3);margin-top:5px">
            {{ $r->proveedor_razon_social }} · RUC {{ $r->proveedor_ruc }}<br>
            {{ $r->proveedor_direccion }}
          </div>
        </div>
        <div class="hoja__n">
          <b>{{ $r->correlativo }}</b>
          {{ $r->codigo_identificacion }}<br>
          {{ $r->presentado_en->format('d/m/Y · H:i') }} h
        </div>
      </div>

      <h2>Consumidor</h2>
      <dl>
        <dt>Nombre</dt><dd>{{ $r->consumidor_nombre }}</dd>
        <dt>Documento</dt><dd>{{ $r->consumidor_doc_tipo }} {{ $r->consumidor_doc_numero }}</dd>
        <dt>Correo</dt><dd>{{ $r->consumidor_email }}</dd>
        @if($r->consumidor_telefono)<dt>Teléfono</dt><dd>{{ $r->consumidor_telefono }}</dd>@endif
        @if($r->consumidor_domicilio)<dt>Domicilio</dt><dd>{{ $r->consumidor_domicilio }}</dd>@endif
        <dt>Respuesta por</dt><dd>{{ ['email'=>'Correo electrónico','domicilio'=>'Carta al domicilio','ambos'=>'Correo y carta'][$r->consumidor_medio_respuesta] }}</dd>
      </dl>

      @if($r->menor_de_edad)
      <h2>Padre, madre o representante</h2>
      <dl>
        <dt>Nombre</dt><dd>{{ $r->apoderado_nombre }}</dd>
        @if($r->apoderado_telefono)<dt>Teléfono</dt><dd>{{ $r->apoderado_telefono }}</dd>@endif
        @if($r->apoderado_email)<dt>Correo</dt><dd>{{ $r->apoderado_email }}</dd>@endif
        @if($r->apoderado_domicilio)<dt>Domicilio</dt><dd>{{ $r->apoderado_domicilio }}</dd>@endif
      </dl>
      @endif

      <h2>Bien contratado</h2>
      <dl>
        <dt>Tipo</dt><dd>{{ ucfirst($r->bien_tipo) }}</dd>
        @if($r->bien_descripcion)<dt>Descripción</dt><dd>{{ $r->bien_descripcion }}</dd>@endif
        @if($r->bien_monto !== null)<dt>Monto reclamado</dt><dd>S/ {{ number_format((float) $r->bien_monto, 2) }}</dd>@endif
        @if($r->reserva_codigo)<dt>Reserva</dt><dd>{{ $r->reserva_codigo }}</dd>@endif
      </dl>

      <h2>Detalle del {{ $r->tipo }}</h2>
      <dl>
        <dt>Tipo</dt>
        <dd>{{ $r->tipo === 'reclamo' ? 'Reclamo — disconformidad con el producto o servicio' : 'Queja — malestar por la atención recibida' }}</dd>
        <div class="larga">{{ $r->detalle }}</div>
        @if($r->pedido)
        <dt style="margin-top:12px">Pedido del consumidor</dt>
        <div class="larga">{{ $r->pedido }}</div>
        @endif
      </dl>

      <h2>Acciones del proveedor</h2>
      <dl>
        @if($r->respuesta)
          <div class="larga">{{ $r->respuesta }}</div>
          <dt>Respondido el</dt><dd>{{ $r->respondido_en?->format('d/m/Y H:i') }}</dd>
        @else
          <dd style="grid-column:1/-1;color:var(--slate)">Pendiente de respuesta. Plazo hasta el {{ $r->vence_en->format('d/m/Y') }}.</dd>
        @endif
      </dl>

      <p class="hoja__pie">
        El consumidor declaró que la información consignada es correcta y que está conforme
        con los términos de su reclamo o queja.<br>
        La formulación del reclamo no impide acudir a otras vías de solución de controversias
        ni constituye requisito previo para denunciar ante el INDECOPI.<br>
        Hoja registrada el {{ $r->presentado_en->format('d/m/Y') }} a las {{ $r->presentado_en->format('H:i') }} h
        (hora de Lima) y conservada por dos años.
      </p>
    </article>

    <div class="hj__acc">
      <button type="button" class="btn btn--clay" onclick="window.print()">Imprimir o guardar en PDF</button>
      <a class="btn" href="https://mihostal.example.com/" style="border:1px solid var(--hair);color:var(--ink)">Volver a la web</a>
    </div>

    <p style="font-size:.82rem;color:var(--slate);line-height:1.55;margin-top:20px">
      Guarda esta dirección si quieres volver a ver tu hoja. Es privada: solo la conoce quien
      tenga el enlace.
    </p>
  </div>
</div>
@endsection

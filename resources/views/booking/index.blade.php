@extends('layouts.booking')

@section('title', 'Reserva tu habitación')

@section('head')
<style>
    /* ═══════ Hero ═══════ */
    .hero{
        position:relative; overflow:hidden; background:var(--bone);
        padding:clamp(48px,7vw,84px) 0 clamp(40px,5vw,60px);
    }
    .hero::before{
        content:""; position:absolute; inset:0; pointer-events:none;
        background:
            radial-gradient(70% 60% at 6% 0%, rgba(233,161,59,.17), transparent 70%),
            radial-gradient(60% 50% at 98% 100%, rgba(199,64,36,.12), transparent 72%);
    }
    .hero__in{ position:relative; max-width:660px; }
    .hero h1{
        font-family:var(--disp); font-weight:600;
        font-size:clamp(2.1rem,5vw,3.4rem);
        font-variation-settings:"SOFT" 34,"WONK" 1,"opsz" 144;
        line-height:1; letter-spacing:-.034em; margin:20px 0 18px;
    }
    .hero h1 em{ font-style:italic; color:var(--clay); }
    .hero__sub{ font-size:1.05rem; color:var(--slate); max-width:46ch; }
    .hero__ticks{ list-style:none; display:flex; gap:8px 26px; flex-wrap:wrap; margin-top:22px; }
    .hero__ticks li{ position:relative; padding-left:26px; font-size:.92rem; font-weight:500; }
    .hero__ticks li::before{
        content:""; position:absolute; left:0; top:.48em; width:14px; height:7px;
        border-left:2px solid var(--leaf); border-bottom:2px solid var(--leaf);
        transform:rotate(-45deg); border-radius:1px;
    }

    /* ═══════ Progreso ═══════ */
    .prog{ display:flex; gap:10px; margin:0 0 6px; }
    .prog__s{ flex:1; display:flex; flex-direction:column; gap:8px; }
    .prog__bar{ height:3px; border-radius:3px; background:var(--bone-3); overflow:hidden; }
    .prog__bar::after{
        content:""; display:block; height:100%; width:0; background:var(--clay);
        transition:width .5s var(--ease);
    }
    .prog__s.is-on .prog__bar::after{ width:100%; }
    .prog__t{
        font-family:var(--mono); font-size:.62rem; letter-spacing:.14em;
        text-transform:uppercase; color:var(--slate);
    }
    .prog__s.is-on .prog__t{ color:var(--clay); }

    /* ═══════ Tarjetas de paso ═══════ */
    .flow{ max-width:920px; margin-inline:auto; padding:0 4vw 3rem; }
    .card{
        background:#fff; border-radius:var(--rad); border:1px solid var(--hair);
        padding:clamp(22px,3vw,34px); margin-top:1.5rem;
        box-shadow:0 24px 54px -34px rgba(27,42,68,.34);
    }
    .card__num{
        font-family:var(--mono); font-size:.66rem; letter-spacing:.16em;
        text-transform:uppercase; color:var(--clay); margin-bottom:8px;
    }
    .card__t{
        font-family:var(--disp); font-weight:600; font-size:1.5rem;
        font-variation-settings:"SOFT" 22,"WONK" 1,"opsz" 40;
        letter-spacing:-.024em; line-height:1.1;
    }
    .card__hint{ font-size:.9rem; color:var(--slate); margin-top:6px; }

    /* ═══════ Campos ═══════ */
    .grid3{ display:grid; grid-template-columns:1.2fr 1fr 1fr; gap:16px; margin-top:24px; }
    @media(max-width:640px){ .grid3{ grid-template-columns:1fr; } }
    .lab{
        display:block; font-family:var(--mono); font-size:.63rem; letter-spacing:.15em;
        text-transform:uppercase; color:var(--slate); margin-bottom:7px;
    }
    .inp{
        width:100%; padding:13px 14px; min-height:50px;
        border:1.5px solid var(--hair); border-radius:6px; background:var(--bone);
        font-family:var(--body); font-size:.95rem; font-weight:500; color:var(--ink);
        transition:border-color .25s var(--ease), background-color .25s var(--ease);
    }
    .inp:focus{ outline:none; border-color:var(--ink); background:#fff; }
    .inp::placeholder{ color:#9aa4b1; font-weight:400; }
    textarea.inp{ resize:vertical; min-height:78px; line-height:1.5; }

    .step{
        display:flex; align-items:center; min-height:50px;
        border:1.5px solid var(--hair); border-radius:6px; background:var(--bone);
        transition:border-color .25s var(--ease), background-color .25s var(--ease);
    }
    .step:focus-within{ border-color:var(--ink); background:#fff; }
    .step__b{
        width:42px; height:46px; flex:none; border:0; background:transparent; cursor:pointer;
        color:var(--slate); font-size:1.25rem; line-height:1; border-radius:6px;
        transition:color .2s var(--ease);
    }
    .step__b:hover{ color:var(--clay); }
    .step__v{ flex:1; text-align:center; font-family:var(--mono); font-size:1rem; font-weight:500; }
    .sub{ font-size:.76rem; color:var(--slate); margin-top:7px; font-family:var(--mono); letter-spacing:.03em; }

    .go{ width:100%; margin-top:26px; min-height:54px; }

    /* ═══════ Habitaciones ═══════ */
    #rooms-section, #guest-section{ display:none; }
    .rooms{ display:grid; grid-template-columns:repeat(auto-fill,minmax(230px,1fr)); gap:18px; margin-top:24px; }
    .room-card{
        position:relative; cursor:pointer; overflow:hidden;
        background:var(--bone); border:1.5px solid var(--hair); border-radius:var(--rad);
        transition:border-color .3s var(--ease), box-shadow .3s var(--ease), transform .3s var(--ease);
        display:flex; flex-direction:column;
    }
    .room-card:hover{ border-color:var(--clay); transform:translateY(-3px); box-shadow:0 20px 40px -24px rgba(27,42,68,.4); }
    .room-card.selected{ border-color:var(--clay); border-width:2px; background:#fff; box-shadow:0 20px 44px -24px rgba(199,64,36,.5); }
    .room-card.unavailable{ opacity:.44; cursor:not-allowed; filter:grayscale(.7); }
    .room-card.unavailable:hover{ border-color:var(--hair); transform:none; box-shadow:none; }

    .room-shot{ position:relative; aspect-ratio:4/3; background:var(--bone-3); overflow:hidden; }
    .room-shot img{ width:100%; height:100%; object-fit:cover; transition:transform .8s var(--ease); }
    .room-card:hover .room-shot img{ transform:scale(1.06); }

    .room-card-check{
        position:absolute; top:12px; right:12px; z-index:2;
        width:28px; height:28px; border-radius:50%; background:var(--clay);
        display:none; align-items:center; justify-content:center;
        box-shadow:0 6px 16px -6px rgba(0,0,0,.55);
    }
    .room-card.selected .room-card-check{ display:flex; }
    .room-tag-unavail{
        position:absolute; top:12px; right:12px; z-index:2;
        font-family:var(--mono); font-size:.6rem; letter-spacing:.1em; text-transform:uppercase;
        color:#fff; background:var(--ink); border-radius:999px; padding:5px 11px;
    }
    .room-tag-last{
        position:absolute; top:12px; left:12px; z-index:2;
        font-family:var(--mono); font-size:.6rem; letter-spacing:.1em; text-transform:uppercase;
        color:#fff; background:var(--clay); border-radius:999px; padding:5px 11px;
    }
    .room-body{ padding:16px 18px 18px; display:flex; flex-direction:column; flex:1; }
    .room-name{
        font-family:var(--disp); font-weight:600; font-size:1.15rem;
        font-variation-settings:"SOFT" 22,"WONK" 1,"opsz" 30;
        letter-spacing:-.02em; line-height:1.15;
    }
    .room-desc{ font-size:.83rem; color:var(--slate); margin-top:6px; line-height:1.45; }
    .room-pax{
        font-family:var(--mono); font-size:.64rem; letter-spacing:.08em; text-transform:uppercase;
        color:var(--ink-3); background:rgba(27,42,68,.06); border-radius:999px;
        padding:4px 10px; margin-top:12px; align-self:flex-start;
    }
    .room-price{ margin-top:auto; padding-top:14px; border-top:1px solid var(--hair); }
    .room-pax + .room-price{ margin-top:16px; }
    .room-price-noche{ font-family:var(--mono); font-size:.6rem; letter-spacing:.16em; text-transform:uppercase; color:var(--slate); }
    .room-price-num{
        font-family:var(--disp); font-weight:700; font-size:1.6rem;
        font-variation-settings:"SOFT" 18,"WONK" 0,"opsz" 40;
        letter-spacing:-.028em; line-height:1.05; color:var(--clay);
    }
    .room-price-total{ font-size:.78rem; color:var(--ink); font-weight:700; margin-top:3px; }

    .empty{
        grid-column:1/-1; text-align:center; padding:2.5rem 1rem;
        border:1.5px dashed var(--hair); border-radius:var(--rad);
    }
    .empty__t{ font-family:var(--disp); font-weight:600; font-size:1.3rem;
        font-variation-settings:"SOFT" 22,"WONK" 1,"opsz" 30; letter-spacing:-.02em; }
    .empty__s{ font-size:.9rem; color:var(--slate); margin:8px auto 20px; max-width:42ch; }

    /* ═══════ Opcion de la habitacion (ventana a la calle) ═══════ */
    #ventana-opt{ display:none; align-items:center; gap:14px; margin-top:20px; cursor:pointer;
        border:1.5px solid var(--hair); border-radius:var(--rad); padding:14px 18px; background:var(--bone-2); }
    #ventana-opt.is-on{ border-color:var(--clay); background:#fff; }
    #ventana-opt input{ width:19px; height:19px; flex:none; accent-color:var(--clay); cursor:pointer; }
    .opt__b{ flex:1 1 auto; min-width:0; }
    .opt__t{ display:block; font-weight:700; font-size:.95rem; }
    .opt__s{ display:block; font-size:.8rem; color:var(--slate); margin-top:2px; }
    .opt__p{ flex:none; font-family:var(--mono); font-size:.72rem; letter-spacing:.06em;
        text-transform:uppercase; color:var(--clay); font-weight:700; }
    @media(max-width:520px){ #ventana-opt{ flex-wrap:wrap; } .opt__p{ width:100%; padding-left:33px; } }

    /* ═══════ Resumen ═══════ */
    #summary-bar{ display:none; margin-top:22px; }
    .summary-row{
        display:flex; align-items:center; flex-wrap:wrap; gap:10px;
        background:var(--bone-2); border-radius:var(--rad); padding:14px 18px;
    }
    .summary-pill{
        font-family:var(--mono); font-size:.68rem; letter-spacing:.08em; text-transform:uppercase;
        background:#fff; border:1px solid var(--hair); border-radius:999px; padding:6px 13px;
    }
    .summary-total{
        margin-left:auto; font-family:var(--disp); font-weight:700; font-size:1.3rem;
        font-variation-settings:"SOFT" 18,"WONK" 0,"opsz" 40;
        letter-spacing:-.026em; color:var(--clay);
    }
    .summary-extra:not(:empty){
        font-family:var(--mono); font-size:.66rem; letter-spacing:.08em; text-transform:uppercase;
        color:var(--slate); padding:8px 18px 0;
    }
    @media(max-width:520px){ .summary-total{ margin-left:0; width:100%; } }

    /* ═══════ Datos del huésped ═══════ */
    .guests{ display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-top:24px; }
    @media(max-width:600px){ .guests{ grid-template-columns:1fr; } }
    .full{ grid-column:1/-1; }

    .trust{
        display:flex; justify-content:center; gap:8px 24px; flex-wrap:wrap; margin-top:16px;
        font-family:var(--mono); font-size:.66rem; letter-spacing:.1em; text-transform:uppercase; color:var(--slate);
    }
    .trust span{ display:flex; align-items:center; gap:6px; }
    .trust svg{ width:13px; height:13px; }

    .spin{
        display:inline-block; width:15px; height:15px; vertical-align:-2px;
        border:2px solid rgba(255,255,255,.35); border-top-color:#fff; border-radius:50%;
        animation:spin .7s linear infinite;
    }
    @keyframes spin{ to{ transform:rotate(360deg); } }

    .alert{
        background:#fff; border:1.5px solid var(--clay); border-left-width:5px;
        border-radius:var(--rad); padding:20px 22px; margin-top:1.5rem;
    }
    .alert__k{
        font-family:var(--mono); font-size:.66rem; letter-spacing:.14em;
        text-transform:uppercase; color:var(--clay); margin-bottom:10px;
    }
    .alert ul{ margin:0 0 16px; padding-left:18px; font-size:.93rem; }
    .alert li{ margin-bottom:4px; }

    /* ═══════ Por qué reservar directo ═══════ */
    .why{ max-width:920px; margin:3.5rem auto 0; padding:0 4vw; }
    .why__grid{
        display:grid; grid-template-columns:repeat(auto-fit,minmax(190px,1fr));
        column-gap:32px; row-gap:0;
    }
    .why__i{ padding:26px 0; border-top:1px solid var(--hair); }
    .why__n{ font-family:var(--mono); font-size:.66rem; letter-spacing:.16em; color:var(--clay); }
    .why__t{
        font-family:var(--disp); font-weight:600; font-size:1.06rem;
        font-variation-settings:"SOFT" 22,"WONK" 1,"opsz" 24;
        letter-spacing:-.018em; margin:10px 0 6px;
    }
    .why__s{ font-size:.87rem; color:var(--slate); }


</style>
@endsection

@section('content')

<section class="hero">
    <div class="wrap hero__in">
        <p class="eyebrow">Reserva directa · Lima, Lima</p>
        <h1>Tu habitación,<br>en <em>tres pasos</em>.</h1>
        <p class="hero__sub">
            Sin intermediarios y sin comisión: aquí siempre pagas menos que en las
            plataformas. Te toma dos minutos.
        </p>
        <ul class="hero__ticks">
            <li>Sin tarjeta de crédito</li>
            <li>Separas tu habitación abonando la 1.ª noche</li>
            <li>Cancelas gratis hasta 24 h antes</li>
        </ul>
    </div>
</section>

<div class="flow">

    <div class="prog" id="prog">
        <div class="prog__s is-on" data-step="1"><div class="prog__bar"></div><div class="prog__t">01 · Fechas</div></div>
        <div class="prog__s" data-step="2"><div class="prog__bar"></div><div class="prog__t">02 · Habitación</div></div>
        <div class="prog__s" data-step="3"><div class="prog__bar"></div><div class="prog__t">03 · Tus datos</div></div>
    </div>

    @if($errors->any())
    <div class="alert" role="alert">
        <div class="alert__k">No pudimos guardar la reserva</div>
        <ul>
            @foreach($errors->all() as $e)
                <li>{{ $e }}</li>
            @endforeach
        </ul>
        <a class="btn btn--wa btn--sm" target="_blank" rel="noopener"
           href="https://wa.me/51999999999?text={{ urlencode('Hola, intenté reservar por la web y no había cupo. ¿Me ayudan a encontrar fechas?') }}">
            Escribirnos por WhatsApp
        </a>
    </div>
    @endif

    <form id="booking-form" method="POST" action="{{ route('booking.store') }}">
        @csrf
        <input type="hidden" name="tipo_habitacion" id="tipo-input">
        <input type="hidden" name="fecha_llegada"   id="fecha-input">
        <input type="hidden" name="noches"          id="noches-input">
        <input type="hidden" name="num_pax"         id="pax-input">

        {{-- ═══ Paso 1 ═══ --}}
        <div class="card">
            <div class="card__num">Paso 1 de 3</div>
            <div class="card__t">¿Cuándo llegas?</div>
            <p class="card__hint">Entrada desde las 13:00 · salida hasta las 12:00.</p>

            <div class="grid3">
                <div>
                    <label class="lab" for="fecha-llegada">Fecha de llegada</label>
                    <input type="date" id="fecha-llegada" class="inp"
                           min="{{ date('Y-m-d') }}"
                           value="{{ $prefFecha }}" required>
                </div>
                <div>
                    <span class="lab">Noches</span>
                    <div class="step">
                        <button type="button" class="step__b" onclick="cambiarNoches(-1)" aria-label="Quitar una noche">−</button>
                        <span class="step__v" id="noches-display">{{ $prefNoches }}</span>
                        <button type="button" class="step__b" onclick="cambiarNoches(+1)" aria-label="Añadir una noche">+</button>
                    </div>
                    <div class="sub" id="fecha-salida-label"></div>
                </div>
                <div>
                    <span class="lab">Huéspedes</span>
                    <div class="step">
                        <button type="button" class="step__b" onclick="cambiarPax(-1)" aria-label="Quitar un huésped">−</button>
                        <span class="step__v" id="pax-display">{{ $prefPax }}</span>
                        <button type="button" class="step__b" onclick="cambiarPax(+1)" aria-label="Añadir un huésped">+</button>
                    </div>
                </div>
            </div>

            <button type="button" class="btn btn--clay go" id="btn-check" onclick="verificarDisponibilidad()">
                Ver habitaciones disponibles
            </button>
        </div>

        {{-- ═══ Paso 2 ═══ --}}
        <div class="card" id="rooms-section">
            <div class="card__num">Paso 2 de 3</div>
            <div class="card__t">Elige tu habitación</div>
            <p class="card__hint">Todas privadas, con baño propio, agua caliente y mural pintado a mano.</p>
            <div class="rooms" id="rooms-grid"></div>

            {{-- Solo aparece si queda libre una habitación con ventana a la
                 calle del tipo elegido: el recargo se cobra por noche. --}}
            <label id="ventana-opt" for="ventana-check">
                <input type="checkbox" name="ventana_calle" id="ventana-check" value="1">
                <span class="opt__b">
                    <span class="opt__t">Habitación con ventana a la calle</span>
                    <span class="opt__s" id="ventana-sub"></span>
                </span>
                <span class="opt__p" id="ventana-precio"></span>
            </label>
        </div>

        {{-- ═══ Paso 3 ═══ --}}
        <div class="card" id="guest-section">
            <div class="card__num">Paso 3 de 3</div>
            <div class="card__t">Tus datos</div>

            <div id="summary-bar">
                <div class="summary-row">
                    <span class="summary-pill" id="summ-tipo"></span>
                    <span class="summary-pill" id="summ-fechas"></span>
                    <span class="summary-pill" id="summ-pax"></span>
                    <span class="summary-total" id="summ-total"></span>
                </div>
                <div class="summary-extra" id="summ-extra"></div>
            </div>

            @include('booking.partials.codigo-descuento')

            <div class="guests">
                <div class="full">
                    <label class="lab" for="g-nombre">Nombre completo *</label>
                    <input type="text" id="g-nombre" name="nombre_huesped" class="inp"
                           placeholder="Como aparece en tu documento" required maxlength="200">
                </div>
                <div>
                    <label class="lab" for="g-tel">Teléfono / WhatsApp *</label>
                    <input type="tel" id="g-tel" name="telefono_huesped" class="inp"
                           placeholder="+51 999 999 999" maxlength="30" required>
                </div>
                <div>
                    <label class="lab" for="g-mail">Correo electrónico</label>
                    <input type="email" id="g-mail" name="email_huesped" class="inp"
                           placeholder="Para enviarte la confirmación" maxlength="200">
                </div>
                <div>
                    <label class="lab" for="g-hora">Hora estimada de llegada</label>
                    <select name="hora_llegada" id="g-hora" class="inp">
                        {{-- El cobro sale de App\Support\EarlyCheckin: el mismo que registra la reserva --}}
                        <option value="10:00">10:00 (early check-in {{ \App\Support\EarlyCheckin::etiqueta('10:00') }})</option>
                        <option value="12:00">12:00 (early check-in {{ \App\Support\EarlyCheckin::etiqueta('12:00') }})</option>
                        <option value="14:00" selected>14:00 (check-in estándar)</option>
                        <option value="15:00">15:00</option>
                        <option value="16:00">16:00</option>
                        <option value="17:00">17:00</option>
                        <option value="18:00">18:00</option>
                        <option value="19:00">19:00</option>
                        <option value="20:00">20:00</option>
                        <option value="21:00">21:00 o más tarde</option>
                    </select>
                    <div class="sub" style="margin-top:4px">
                        Check-in desde las 13:00. Si llegas antes, se pagan S/&nbsp;{{ number_format(\App\Support\EarlyCheckin::POR_HORA, 0) }} por cada hora adelantada, al llegar.
                    </div>
                </div>
                <div>
                    <label class="lab" for="doc-input">Número de documento</label>
                    <input type="text" id="doc-input" name="documento_huesped" class="inp"
                           placeholder="DNI, pasaporte o CE" maxlength="30"
                           autocomplete="off" value="{{ old('documento_huesped') }}">
                </div>
                <div class="full">
                    <label class="lab" for="notas-input">Notas adicionales (opcional)</label>
                    <textarea name="notas_huesped" id="notas-input" class="inp" rows="2"
                              placeholder="Llegada de madrugada, cama extra, alergias, traslado desde el aeropuerto…"
                              maxlength="500"></textarea>
                </div>
            </div>

            {{-- Aviso de abono: sin la primera noche abonada, el check-in queda sujeto a disponibilidad --}}
            <div style="margin:18px 0 0;padding:14px 16px;border:1.5px solid #D4AA6E;background:#FEF7E6;border-radius:12px;font-size:.9rem;line-height:1.5;color:#5a4000">
                <strong>Para separar tu habitación</strong> debes abonar el precio de la <strong>primera noche</strong>
                comunicándote con recepción por WhatsApp. Al confirmar te mostramos el monto exacto.
                Si no abonas, tu check-in queda <strong>sujeto a disponibilidad</strong>.
            </div>

            <button type="submit" class="btn btn--clay go" id="btn-reservar">
                Confirmar reserva
            </button>

            <div class="trust">
                <span>
                    <svg fill="none" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>
                    Separas con la 1.ª noche
                </span>
                <span>
                    <svg fill="none" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Confirmación inmediata
                </span>
                <span>
                    <svg fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2"/><path d="M12 8v4l3 3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    Cancelas gratis 24 h antes
                </span>
            </div>
        </div>

    </form>
</div>

<div class="why">
    <div class="why__grid">
        <div class="why__i">
            <div class="why__n">01</div>
            <div class="why__t">Baño privado siempre</div>
            <div class="why__s">Ninguna habitación es compartida. Agua caliente las 24 horas.</div>
        </div>
        <div class="why__i">
            <div class="why__n">02</div>
            <div class="why__t">A 100 m del Metropolitano</div>
            <div class="why__s">Estación Pardo de Zela, un minuto a pie. Y al lado de la comisaría.</div>
        </div>
        <div class="why__i">
            <div class="why__n">03</div>
            <div class="why__t">Sala Sala de Eventos</div>
            <div class="why__s">1 hora gratis al día, bajo reserva, con wifi de fibra.</div>
        </div>
        <div class="why__i">
            <div class="why__n">04</div>
            <div class="why__t">Pagas como quieras</div>
            <div class="why__s">Efectivo, tarjeta, Yape o Plin. Separas con la primera noche; el resto, al llegar.</div>
        </div>
    </div>
</div>

<script>
let noches = {{ $prefNoches }};
let numPax = {{ $prefPax }};
let selectedTipo = null;
let selectedPrecio = 0;
let selectedPrecioPrimera = null; // recargo de primera noche; en el canal web es siempre null
let roomsData = {};
let selectedLabel = '';
let ventanaInfo = null;   // {libres, recargo} del tipo elegido, o null si no hay

const tiposServer = @json($tipos);

/* Mismo calculo que TarifarioService::totalEstadia() en el backend.
   En el canal web precioPrimera llega siempre null (tarifa plana desde la
   primera noche), asi que esto es precioNoche x noches. Se conserva la
   formula porque el backend la comparte con recepcion, donde si hay recargo. */
function calcularTotal(precioNoche, precioPrimera, n) {
    n = Math.max(1, n);
    const primera = (precioPrimera !== null && precioPrimera !== undefined) ? precioPrimera : precioNoche;
    return Math.round((primera + precioNoche * (n - 1)) * 100) / 100;
}

/* Fotos reales de cada tipo, servidas desde la web principal */
const FOTOS = {
    estandar:  'https://mihostal.example.com/assets/img/mural-rosa-sm.webp',
    doble_2_1: 'https://mihostal.example.com/assets/img/twin-vista-sm.webp',
    doble_2_2: 'https://mihostal.example.com/assets/img/doble-twin-sm.webp',
};

function marcarPaso(n) {
    document.querySelectorAll('.prog__s').forEach(s => {
        s.classList.toggle('is-on', parseInt(s.dataset.step, 10) <= n);
    });
}

function actualizarFechaSalida() {
    const llegada = document.getElementById('fecha-llegada').value;
    if (!llegada) return;
    const d = new Date(llegada + 'T00:00:00');
    d.setDate(d.getDate() + noches);
    const opts = { weekday:'short', day:'numeric', month:'short' };
    document.getElementById('fecha-salida-label').textContent =
        'Salida: ' + d.toLocaleDateString('es-PE', opts);
}

function cambiarNoches(delta) {
    noches = Math.max(1, Math.min(30, noches + delta));
    document.getElementById('noches-display').textContent = noches;
    actualizarFechaSalida();
    resetRooms();
}

function cambiarPax(delta) {
    numPax = Math.max(1, Math.min(10, numPax + delta));
    document.getElementById('pax-display').textContent = numPax;
    resetRooms();
}

function resetRooms() {
    selectedTipo = null;
    selectedPrecio = 0;
    ocultarVentana();
    document.getElementById('rooms-section').style.display = 'none';
    document.getElementById('guest-section').style.display = 'none';
    document.getElementById('summary-bar').style.display = 'none';
    marcarPaso(1);
}

async function verificarDisponibilidad() {
    const fecha = document.getElementById('fecha-llegada').value;
    if (!fecha) { alert('Elige primero la fecha de llegada.'); return; }

    const btn = document.getElementById('btn-check');
    btn.disabled = true;
    btn.innerHTML = '<span class="spin"></span> Buscando habitaciones…';

    try {
        const resp = await fetch('{{ route("booking.disponibilidad") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
            },
            body: JSON.stringify({ fecha_llegada: fecha, noches: noches, pax: numPax }),
        });

        if (!resp.ok) throw new Error('Error al verificar disponibilidad');
        roomsData = await resp.json();
        renderRooms(fecha);
    } catch (e) {
        alert('Ocurrió un error. Vuelve a intentarlo o escríbenos por WhatsApp.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = 'Ver habitaciones disponibles';
    }
}

function renderRooms(fecha) {
    const grid = document.getElementById('rooms-grid');
    grid.innerHTML = '';

    /* El servidor devuelve exactamente los tipos que el hotel tiene en
       inventario vendible, con su disponibilidad real para estas fechas. */
    const merged = {};
    for (const k in roomsData) {
        merged[k] = { ...(tiposServer[k] || {}), ...roomsData[k] };
    }

    let any = false;
    for (const [tipo, info] of Object.entries(merged)) {
        const precio = info.precio_min || 0;
        const precioPrimeraReal  = (info.precio_primera_noche !== undefined && info.precio_primera_noche !== null) ? info.precio_primera_noche : null;
        const precioPrimera = precioPrimeraReal;
        const total  = calcularTotal(precio, precioPrimera, noches);
        const avail  = info.disponible;
        const quedan = info.disponibles || 0;
        if (avail) any = true;

        const card = document.createElement('div');
        card.className = 'room-card' + (avail ? '' : ' unavailable');
        card.dataset.tipo   = tipo;
        card.dataset.precio = precio;

        const foto = FOTOS[tipo];
        const precioMostrado = precioPrimera !== null ? precioPrimera : precio;
        card.innerHTML = `
            <div class="room-card-check">
                <svg width="13" height="13" fill="none" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7" stroke="#fff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
            ${!avail ? `<div class="room-tag-unavail">${info.motivo || 'No disponible'}</div>` : ''}
            ${avail && quedan === 1 ? '<div class="room-tag-last">Última</div>' : ''}
            ${avail && quedan > 1 && quedan <= 3 ? `<div class="room-tag-last">Quedan ${quedan}</div>` : ''}
            ${foto ? `<div class="room-shot">
                <img src="${foto}" alt="${info.label}" loading="lazy" decoding="async">
            </div>` : ''}
            <div class="room-body">
                <div class="room-name">${info.label}</div>
                <div class="room-desc">${info.desc}</div>
                <div class="room-pax">Hasta ${info.pax} persona${info.pax > 1 ? 's' : ''}</div>
                <div class="room-price">
                    <div class="room-price-num">S/ ${precioMostrado.toFixed(2)}</div>
                    <div class="room-price-noche">por noche</div>
                    ${noches > 1 ? `<div class="room-price-total">S/ ${total.toFixed(2)} por ${noches} noches</div>` : ''}
                </div>
            </div>
        `;

        if (avail) {
            card.addEventListener('click', () => selectRoom(tipo, precio, info.label, precioPrimera));
        }
        grid.appendChild(card);
    }

    if (!any) {
        grid.innerHTML = `<div class="empty">
            <div class="empty__t">No nos queda nada para esas fechas</div>
            <div class="empty__s">Prueba moviendo la llegada uno o dos días, o escríbenos: a veces se libera algo antes de que el sistema lo registre.</div>
            <a class="btn btn--wa btn--sm" target="_blank" rel="noopener"
               href="https://wa.me/51999999999?text=${encodeURIComponent('Hola, busco habitación para el ' + fecha + ' (' + noches + ' noche' + (noches>1?'s':'') + ', ' + numPax + ' huésped' + (numPax>1?'es':'') + '). ¿Tienen algo disponible?')}">
               Preguntar por WhatsApp
            </a>
        </div>`;
    }

    marcarPaso(2);
    document.getElementById('rooms-section').style.display = 'block';
    document.getElementById('rooms-section').scrollIntoView({ behavior:'smooth', block:'start' });
}

/* Recargo total de la estadia por la ventana a la calle (por noche x noches).
   Mismo calculo que BookingController::store(). */
function recargoVentana() {
    const marcado = document.getElementById('ventana-check').checked;
    if (!marcado || !ventanaInfo) return 0;
    return Math.round(ventanaInfo.recargo * Math.max(1, noches) * 100) / 100;
}

/* La opcion se desmarca al ocultarla: si no, al cambiar de habitacion
   viajaria marcada para un tipo que no tiene ventana. El backend la
   rechazaria igual, pero el huesped no tiene por que ver ese error. */
function ocultarVentana() {
    ventanaInfo = null;
    const opt = document.getElementById('ventana-opt');
    const chk = document.getElementById('ventana-check');
    chk.checked = false;
    opt.classList.remove('is-on');
    opt.style.display = 'none';
}

function mostrarVentana(info) {
    ventanaInfo = info;
    const opt = document.getElementById('ventana-opt');
    document.getElementById('ventana-precio').textContent =
        '+ S/ ' + info.recargo.toFixed(2) + ' por noche';
    document.getElementById('ventana-sub').textContent =
        info.libres === 1
            ? 'Queda una, y es la única con ventana a la calle. Más luz natural y vista al pasaje.'
            : 'Más luz natural y vista al pasaje. Quedan ' + info.libres + ' para estas fechas.';
    opt.style.display = 'flex';
}

function selectRoom(tipo, precio, label, precioPrimera) {
    selectedTipo          = tipo;
    selectedPrecio         = precio;
    selectedPrecioPrimera  = (precioPrimera !== undefined) ? precioPrimera : null;

    document.querySelectorAll('.room-card').forEach(c => c.classList.remove('selected'));
    const card = document.querySelector(`.room-card[data-tipo="${tipo}"]`);
    if (card) card.classList.add('selected');

    document.getElementById('tipo-input').value   = tipo;
    document.getElementById('fecha-input').value  = document.getElementById('fecha-llegada').value;
    document.getElementById('noches-input').value = noches;
    document.getElementById('pax-input').value    = numPax;

    /* La ventana a la calle es una opcion del tipo elegido, no un tipo
       aparte: el servidor la manda dentro de la ficha del tipo que la
       tiene, y viene null en los demas. */
    const ventana = (roomsData[tipo] || {}).ventana_calle;
    if (ventana && ventana.libres > 0 && ventana.recargo > 0) {
        mostrarVentana(ventana);
    } else {
        ocultarVentana();
    }

    actualizarSummary(label);
    marcarPaso(3);
    document.getElementById('guest-section').style.display = 'block';
    document.getElementById('guest-section').scrollIntoView({ behavior:'smooth', block:'start' });
}

function actualizarSummary(label) {
    if (label !== undefined) selectedLabel = label;
    const llegada = new Date(document.getElementById('fecha-llegada').value + 'T00:00:00');
    const salida  = new Date(llegada); salida.setDate(salida.getDate() + noches);
    const fmt = d => d.toLocaleDateString('es-PE', { day:'numeric', month:'short' });

    document.getElementById('summ-tipo').textContent   = selectedLabel;
    document.getElementById('summ-fechas').textContent = fmt(llegada) + ' → ' + fmt(salida);
    document.getElementById('summ-pax').textContent    = numPax + ' huésped' + (numPax > 1 ? 'es' : '');
    const extra = recargoVentana();
    const total = calcularTotal(selectedPrecio, selectedPrecioPrimera, noches) + extra;

    document.getElementById('summ-total').textContent  = 'S/ ' + total.toFixed(2);
    document.getElementById('summ-extra').textContent  = extra > 0
        ? 'Incluye S/ ' + extra.toFixed(2) + ' por la ventana a la calle' : '';
    document.getElementById('summary-bar').style.display = 'block';
}

/* Marcar la opcion cambia el total del resumen al instante */
document.getElementById('ventana-check').addEventListener('change', function () {
    document.getElementById('ventana-opt').classList.toggle('is-on', this.checked);
    if (selectedTipo) actualizarSummary();
});

/* El numero de documento viaja en su propio campo (documento_huesped).
   Antes se anteponia al textarea de notas, lo que lo acababa publicando
   en la pagina de confirmacion. Corregido el 23-09-2026. */

/* Init */
actualizarFechaSalida();
document.getElementById('fecha-llegada').addEventListener('change', function () {
    actualizarFechaSalida();
    resetRooms();
});

/* Si llega con fechas en la URL, busca disponibilidad solo */
@if($prefAuto)
window.addEventListener('load', () => verificarDisponibilidad());
@endif

</script>
@endsection

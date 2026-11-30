@extends('layouts.booking')

@section('title', 'Reserva recibida')

@section('head')
<style>
    .conf{ max-width:660px; margin:clamp(40px,6vw,72px) auto 0; padding:0 4vw 3rem; }

    .conf__top{ text-align:center; }
    .tick{
        width:74px; height:74px; border-radius:50%; background:var(--leaf);
        display:flex; align-items:center; justify-content:center; margin:0 auto 26px;
        box-shadow:0 18px 38px -18px rgba(47,125,82,.75);
        animation:pop .55s var(--ease) both;
    }
    @keyframes pop{ from{ transform:scale(.5); opacity:0; } }
    .conf__h{
        font-family:var(--disp); font-weight:600;
        font-size:clamp(2rem,4.6vw,3rem);
        font-variation-settings:"SOFT" 34,"WONK" 1,"opsz" 96;
        line-height:1.02; letter-spacing:-.032em; margin-bottom:14px;
    }
    .conf__sub{ color:var(--slate); font-size:1.02rem; max-width:46ch; margin-inline:auto; }

    .code{
        background:var(--ink); color:var(--bone); border-radius:var(--rad);
        padding:28px 24px; margin:30px 0; text-align:center;
        box-shadow:0 26px 54px -30px rgba(27,42,68,.7);
        background-image:repeating-linear-gradient(90deg, rgba(251,246,236,.04) 0 1px, transparent 1px 11px);
    }
    .code__k{
        font-family:var(--mono); font-size:.64rem; letter-spacing:.22em;
        text-transform:uppercase; color:var(--sun); margin-bottom:10px;
    }
    .code__v{
        font-family:var(--mono); font-weight:500; font-size:clamp(1.9rem,6vw,2.6rem);
        letter-spacing:.18em; line-height:1;
    }

    .detail{
        background:#fff; border:1px solid var(--hair); border-radius:var(--rad);
        padding:clamp(20px,2.6vw,30px); margin-bottom:18px;
    }
    .row{
        display:flex; justify-content:space-between; align-items:baseline; gap:16px;
        padding:11px 0; border-bottom:1px solid var(--hair);
    }
    .row:last-child{ border-bottom:none; }
    .row__k{
        font-family:var(--mono); font-size:.63rem; letter-spacing:.14em;
        text-transform:uppercase; color:var(--slate); flex:none;
    }
    .row__v{ font-size:.95rem; font-weight:600; text-align:right; }
    .row--total .row__v{
        font-family:var(--disp); font-weight:700; font-size:1.4rem;
        font-variation-settings:"SOFT" 18,"WONK" 0,"opsz" 40;
        letter-spacing:-.026em; color:var(--clay);
    }

    .next{ background:var(--bone-2); border-radius:var(--rad); padding:clamp(22px,2.6vw,30px); margin-bottom:18px; }
    .next__k{
        font-family:var(--mono); font-size:.64rem; letter-spacing:.16em;
        text-transform:uppercase; color:var(--clay); margin-bottom:18px;
    }
    .next__i{ display:flex; gap:14px; padding:11px 0; }
    .next__n{
        font-family:var(--mono); font-size:.72rem; color:var(--clay);
        flex:none; width:22px; padding-top:2px;
    }
    .next__t{ font-size:.93rem; line-height:1.5; }

    .conf__btns{ display:flex; gap:12px; flex-wrap:wrap; justify-content:center; margin-top:28px; }

    .print-only{ display:none; }
    @media print{
        .nav, .foot, .conf__btns, .grain, .next{ display:none !important; }
        body{ background:#fff; }
        .code{ box-shadow:none; background:#fff; color:#000; border:2px solid #000; }
        .code__k{ color:#000; }
    }
</style>
@endsection

@section('content')
<div class="conf">

    <div class="conf__top">
        <div class="tick">
            <svg width="34" height="34" fill="none" viewBox="0 0 24 24">
                <path d="M5 13l4 4L19 7" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>

        <h1 class="conf__h">Reserva recibida</h1>
        <p class="conf__sub">
            Ya la tenemos. Nuestro equipo la confirma en breve por WhatsApp o correo.
            Guarda este código: te lo pediremos al llegar.
        </p>
    </div>

    <div class="code">
        <div class="code__k">Código de reserva</div>
        <div class="code__v">{{ $reserva->token_confirmacion }}</div>
    </div>

    {{-- Falta un paso: abonar la primera noche para separar la habitación --}}
    @php
        $abonoPrimera = \App\Support\AdelantoWeb::primeraNoche($reserva);
        $yaAbonado    = (float) $reserva->total_abonado;
    @endphp
    @if($yaAbonado < $abonoPrimera)
    <div style="border:2px solid #D4AA6E;background:#FEF7E6;border-radius:var(--rad, 14px);padding:18px 20px;margin-bottom:18px;color:#5a4000">
        <div style="font-family:var(--mono);font-size:.72rem;letter-spacing:.12em;text-transform:uppercase;color:#a0661a;margin-bottom:6px">Falta un paso</div>
        <div style="font-size:1.05rem;font-weight:700;line-height:1.35;margin-bottom:6px">
            Separa tu habitación abonando S/ {{ number_format($abonoPrimera - $yaAbonado, 2) }} (la primera noche)
        </div>
        <div style="font-size:.9rem;line-height:1.5">
            Comunícate con recepción por WhatsApp para hacer el abono. Si no abonas,
            <strong>tu check-in queda sujeto a disponibilidad</strong>. El resto lo pagas al llegar.
        </div>
        <a href="{{ \App\Support\AdelantoWeb::whatsapp($reserva, $abonoPrimera - $yaAbonado) }}" target="_blank" rel="noopener"
           style="display:inline-block;margin-top:12px;background:#25D366;color:#fff;font-weight:700;padding:10px 18px;border-radius:999px;text-decoration:none">
            Abonar por WhatsApp
        </a>
    </div>
    @endif

    <div class="detail">
        <div class="row">
            <span class="row__k">Huésped</span>
            <span class="row__v">{{ $reserva->nombre_huesped }}</span>
        </div>
        @if($reserva->email_huesped)
        <div class="row">
            <span class="row__k">Correo</span>
            <span class="row__v">{{ $reserva->email_huesped }}</span>
        </div>
        @endif
        @if($reserva->telefono_huesped)
        <div class="row">
            <span class="row__k">Teléfono</span>
            <span class="row__v">{{ $reserva->telefono_huesped }}</span>
        </div>
        @endif
        <div class="row">
            <span class="row__k">Habitación</span>
            <span class="row__v">{{ $meta['label'] ?? $reserva->tipo_habitacion }}</span>
        </div>
        <div class="row">
            <span class="row__k">Llegada</span>
            <span class="row__v">
                {{ \Carbon\Carbon::parse($reserva->fecha_llegada)->locale('es')->isoFormat('dddd D [de] MMMM, YYYY') }}
            </span>
        </div>
        <div class="row">
            <span class="row__k">Salida</span>
            <span class="row__v">
                {{ \Carbon\Carbon::parse($reserva->fecha_llegada)->addDays($reserva->noches)->locale('es')->isoFormat('dddd D [de] MMMM, YYYY') }}
            </span>
        </div>
        <div class="row">
            <span class="row__k">Noches</span>
            <span class="row__v">{{ $reserva->noches }}</span>
        </div>
        <div class="row">
            <span class="row__k">Hora de llegada</span>
            <span class="row__v">{{ \Carbon\Carbon::parse($reserva->hora_llegada)->format('H:i') }}@if($reserva->early_checkin_cobro > 0) · early check-in + S/ {{ number_format($reserva->early_checkin_cobro, 2) }}, se paga al llegar @endif</span>
        </div>
        @if($reserva->descuento_monto > 0)
        <div class="row">
            <span class="row__k">Descuento ({{ rtrim(rtrim(number_format($reserva->descuento_porcentaje, 2), '0'), '.') }} %)</span>
            <span class="row__v">− S/ {{ number_format($reserva->descuento_monto, 2) }}</span>
        </div>
        @endif
        @if($reserva->recargo_ventana > 0)
        <div class="row">
            <span class="row__k">Ventana a la calle</span>
            <span class="row__v">+ S/ {{ number_format($reserva->recargo_ventana, 2) }}</span>
        </div>
        @endif
        @if($reserva->total > 0)
        <div class="row row--total">
            <span class="row__k">Total estimado</span>
            <span class="row__v">S/ {{ number_format($reserva->total, 2) }}</span>
        </div>
        @endif
    </div>

    @if($reserva->notas_huesped)
    <div class="detail">
        <div class="row__k" style="display:block;margin-bottom:8px">Tus notas</div>
        <div style="font-size:.93rem;line-height:1.55">{{ $reserva->notas_huesped }}</div>
    </div>
    @endif

    <div class="next">
        <div class="next__k">Qué sigue</div>
        <div class="next__i">
            <div class="next__n">01</div>
            <div class="next__t">Te confirmamos por WhatsApp o correo, normalmente el mismo día.</div>
        </div>
        <div class="next__i">
            <div class="next__n">02</div>
            <div class="next__t">Al llegar, muestra tu código <strong>{{ $reserva->token_confirmacion }}</strong> y tu documento.</div>
        </div>
        <div class="next__i">
            <div class="next__n">03</div>
            <div class="next__t">Para separar la habitación abonas la primera noche con recepción (efectivo, Yape, Plin o transferencia). El resto lo pagas al llegar.</div>
        </div>
        <div class="next__i">
            <div class="next__n">04</div>
            <div class="next__t">Cancelas gratis hasta 24 horas antes del check-in: avísanos por WhatsApp y listo. Pasado ese plazo no se devuelve el dinero abonado.</div>
        </div>
    </div>

    <div class="conf__btns">
        <a class="btn btn--wa" target="_blank" rel="noopener"
           href="https://wa.me/51999999999?text={{ urlencode('Hola, acabo de reservar en Mi Hostal. Mi código es ' . $reserva->token_confirmacion . '.') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38a9.9 9.9 0 0 0 4.79 1.22h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2Zm0 18.15h-.01a8.2 8.2 0 0 1-4.19-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.19 8.19 0 0 1-1.26-4.38c0-4.54 3.7-8.23 8.25-8.23a8.2 8.2 0 0 1 8.24 8.24c0 4.54-3.7 8.23-8.24 8.23Zm4.52-6.16c-.25-.13-1.47-.72-1.69-.81-.23-.08-.39-.12-.56.13-.16.24-.64.8-.78.97-.15.16-.29.18-.53.06-.25-.13-1.05-.39-1.99-1.23-.74-.66-1.24-1.47-1.38-1.71-.15-.25-.02-.38.11-.5.11-.11.25-.29.37-.44.13-.15.17-.25.25-.41.09-.17.04-.31-.02-.44-.06-.12-.56-1.35-.77-1.84-.2-.49-.4-.42-.55-.43h-.47c-.16 0-.43.06-.65.31-.22.24-.85.83-.85 2.03s.87 2.35.99 2.51c.12.16 1.71 2.61 4.14 3.66.58.25 1.03.4 1.38.51.58.19 1.11.16 1.53.1.47-.07 1.47-.6 1.67-1.18.21-.58.21-1.07.15-1.18-.06-.11-.22-.17-.47-.29Z"/></svg>
            Escribirnos
        </a>
        <a class="btn btn--line" href="https://mihostal.example.com/">Volver a la web</a>
    </div>

</div>
@endsection

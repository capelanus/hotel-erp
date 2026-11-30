<!DOCTYPE html>
<html lang="es-PE">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Reservar') — Mi Hostal Hostel</title>
    <meta name="description" content="Reserva directa en Mi Hostal Hostel, Lima. Habitación privada con baño propio desde S/ 80. Sin tarjeta, pagas al llegar.">
    <meta name="theme-color" content="#FBF6EC">
    <meta name="robots" content="noindex, follow">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght,SOFT,WONK@0,9..144,300..900,0..100,0..1;1,9..144,300..900,0..100,0..1&family=Karla:ital,wght@0,300..800;1,400..600&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="icon" href="https://mihostal.example.com/assets/img/favicon-32.png" sizes="32x32">
    <link rel="apple-touch-icon" href="https://mihostal.example.com/assets/img/favicon-180.png">

    <style>
        /* ═══════ Sistema de diseño — mismo que mihostal.example.com ═══════ */
        :root{
            --bone:#FBF6EC; --bone-2:#F4ECDC; --bone-3:#EADFC9;
            --clay:#C74024; --clay-d:#A5301A;
            --ink:#1B2A44; --ink-2:#101B2E; --ink-3:#26374F;
            --slate:#616E80; --leaf:#2F7D52; --sun:#E9A13B;
            --hair:rgba(27,42,68,.14);
            --disp:"Fraunces","Iowan Old Style",Georgia,serif;
            --body:"Karla",ui-sans-serif,system-ui,sans-serif;
            --mono:"DM Mono",ui-monospace,monospace;
            --rad:8px;
            --ease:cubic-bezier(.22,.68,.24,1);
        }
        *,*::before,*::after{ box-sizing:border-box; margin:0; padding:0; }
        html{ scroll-behavior:smooth; -webkit-text-size-adjust:100%; }
        body{
            font-family:var(--body); background:var(--bone); color:var(--ink);
            font-size:16px; line-height:1.62; min-height:100vh;
            font-optical-sizing:auto; -webkit-font-smoothing:antialiased;
        }
        a{ color:inherit; text-decoration:none; }
        img{ max-width:100%; height:auto; display:block; }
        ::selection{ background:var(--clay); color:var(--bone); }
        :focus-visible{ outline:2.5px solid var(--clay); outline-offset:3px; border-radius:2px; }

        .grain{
            position:fixed; inset:0; z-index:900; pointer-events:none;
            opacity:.30; mix-blend-mode:multiply;
            background-image:url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='180' height='180'><filter id='n'><feTurbulence type='fractalNoise' baseFrequency='.86' numOctaves='4' stitchTiles='stitch'/><feColorMatrix type='saturate' values='0'/></filter><rect width='180' height='180' filter='url(%23n)' opacity='.5'/></svg>");
        }

        .wrap{ width:min(1000px,92vw); margin-inline:auto; }

        /* ── Nav ── */
        .nav{
            position:sticky; top:0; z-index:50;
            background:rgba(251,246,236,.92);
            backdrop-filter:saturate(150%) blur(14px);
            -webkit-backdrop-filter:saturate(150%) blur(14px);
            border-bottom:1px solid var(--hair);
        }
        .nav__in{ display:flex; align-items:center; gap:20px; height:68px; }
        .nav__logo{ display:flex; align-items:center; gap:11px; }
        .nav__llama{ width:19px; height:23px; fill:var(--clay); flex:none; }
        .nav__word{
            font-family:var(--disp); font-weight:700; font-size:1.12rem;
            font-variation-settings:"SOFT" 20,"WONK" 1,"opsz" 30;
            letter-spacing:-.022em; line-height:1;
            display:flex; flex-direction:column; gap:3px;
        }
        .nav__word i{
            font-family:var(--mono); font-style:normal; font-weight:400;
            font-size:.56rem; letter-spacing:.19em; text-transform:uppercase; color:var(--slate);
        }
        .nav__back{
            margin-left:auto; font-family:var(--mono); font-size:.72rem;
            letter-spacing:.1em; text-transform:uppercase; color:var(--slate);
            border-bottom:1px solid transparent; padding-bottom:2px;
            transition:color .25s var(--ease), border-color .25s var(--ease);
        }
        .nav__back:hover{ color:var(--clay); border-bottom-color:var(--clay); }
        @media(max-width:560px){ .nav__word i{ display:none; } .nav__back{ font-size:.66rem; } }

        /* ── Botones ── */
        .btn{
            --bg:var(--clay); --fg:#fff;
            display:inline-flex; align-items:center; justify-content:center; gap:10px;
            padding:16px 30px; border:0; border-radius:100px;
            background:var(--bg); color:var(--fg);
            font-family:var(--body); font-weight:700; font-size:.97rem;
            cursor:pointer; white-space:nowrap;
            transition:transform .3s var(--ease), background-color .3s var(--ease), color .3s var(--ease);
        }
        .btn:hover{ transform:translateY(-2px); }
        .btn:active{ transform:translateY(0); }
        .btn:disabled{ background:var(--bone-3); color:var(--slate); cursor:not-allowed; transform:none; }
        .btn--clay:hover:not(:disabled){ --bg:var(--clay-d); }
        .btn--ink{ --bg:var(--ink); --fg:var(--bone); }
        .btn--ink:hover:not(:disabled){ --bg:var(--clay); }
        .btn--line{ --bg:transparent; --fg:var(--ink); box-shadow:inset 0 0 0 1.5px var(--ink); }
        .btn--line:hover{ --bg:var(--ink); --fg:var(--bone); }
        .btn--wa{ --bg:var(--leaf); --fg:#fff; }
        .btn--wa:hover{ --bg:#255c3d; }
        .btn--sm{ padding:11px 20px; font-size:.87rem; }
        .btn svg{ width:17px; height:17px; fill:currentColor; flex:none; }

        /* ── Tipografía ── */
        .eyebrow{
            display:flex; align-items:center; gap:12px;
            font-family:var(--mono); font-size:.7rem; font-weight:500;
            letter-spacing:.18em; text-transform:uppercase; color:var(--clay);
        }
        .eyebrow::before{ content:""; width:26px; height:1.5px; background:currentColor; flex:none; }

        /* ── Footer ── */
        .foot{ background:var(--ink); color:rgba(251,246,236,.72); margin-top:5rem; padding:3rem 0 2.4rem; font-size:.9rem; }
        .foot__in{ display:flex; gap:32px; flex-wrap:wrap; align-items:flex-start; }
        .foot__brand{ font-family:var(--disp); font-style:italic; font-size:1.15rem;
            font-variation-settings:"SOFT" 30,"WONK" 1,"opsz" 24; color:var(--bone); line-height:1.35; }
        .foot__k{ font-family:var(--mono); font-size:.62rem; letter-spacing:.16em;
            text-transform:uppercase; color:var(--sun); margin-bottom:10px; }
        .foot a:hover{ color:var(--sun); }
        .foot__legal{ margin-top:2.2rem; padding-top:1.2rem; border-top:1px solid rgba(251,246,236,.16);
            font-size:.76rem; color:rgba(251,246,236,.48); display:flex; justify-content:space-between; gap:14px; flex-wrap:wrap; }

        @media (prefers-reduced-motion:reduce){
            html{ scroll-behavior:auto; }
            .btn:hover{ transform:none; }
        }
    </style>

    @yield('head')
</head>
<body>

<div class="grain" aria-hidden="true"></div>

<header class="nav">
    <div class="wrap nav__in">
        <a class="nav__logo" href="https://mihostal.example.com/" aria-label="Mi Hostal Hostel">
            <svg class="nav__llama" viewBox="0 0 44 52" aria-hidden="true">
                <path d="M13.3 0h2.1l1.1 5 .9 5.5v12.8L43.6 24v15.4l-1 .2L39.7 52h-2.5l-2.2-12.1H15.9L13.6 52h-2.4L8.9 39.9H6.1V23.6l6.8-12.2-3.7-1.1H0V7.7l4.2-1.5 4-1.2 3.6-1.6 1.2-.8Z"/>
            </svg>
            <span class="nav__word">Mi&nbsp;Hostal<i>Hostel · Lima</i></span>
        </a>
        <a class="nav__back" href="https://mihostal.example.com/">← Volver a la web</a>
    </div>
</header>

@yield('content')

<footer class="foot">
    <div class="wrap">
        <div class="foot__in">
            <div style="flex:1 1 260px">
                <p class="foot__brand">No es solo dormir…<br>es descansar distinto.</p>
            </div>
            <div style="flex:0 1 200px">
                <p class="foot__k">Dónde</p>
                <p>Av. Ejemplo 123<br>Lima · Perú</p>
            </div>
            <div style="flex:0 1 200px">
                <p class="foot__k">Contacto</p>
                <p><a href="https://wa.me/51999999999" target="_blank" rel="noopener">+51 999 999 999</a></p>
                <p><a href="mailto:contacto@example.com">contacto@example.com</a></p>
            </div>
            <div style="flex:0 1 190px">
                <p class="foot__k">Horarios</p>
                <p>Recepción 24 horas<br>Entrada 13:00 · Salida 12:00</p>
            </div>
            {{-- La Ley 32495 (11-11-2025) metió a las plataformas de comercio
                 electrónico en la obligación del art. 150 del Código del
                 Consumidor: hay que exhibir el enlace al Libro de
                 Reclamaciones de forma permanente, visible y accesible. Este
                 motor ES el canal de venta en línea, así que el enlace tiene
                 que estar AQUÍ, no solo en la web de marketing. --}}
            <div style="flex:0 1 190px">
                <p class="foot__k">Libro de Reclamaciones</p>
                <p>
                    <a href="{{ route('reclamaciones.create') }}">Presentar un reclamo o queja →</a>
                </p>
                <p><a href="https://mihostal.example.com/libro-de-reclamaciones/" target="_blank" rel="noopener">Cómo funciona ↗</a></p>
            </div>
        </div>
        <div class="foot__legal">
            <span>© {{ date('Y') }} Mi Hostal Hostel</span>
            <a href="https://mihostal.example.com/condiciones/" target="_blank" rel="noopener">Condiciones de reserva ↗</a>
            <a href="https://mihostal.example.com/privacidad/" target="_blank" rel="noopener">Privacidad ↗</a>
            <span>Reserva directa · sin comisión de plataformas</span>
        </div>
    </div>
</footer>

</body>
</html>

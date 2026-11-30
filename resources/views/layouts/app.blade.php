<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Mi Hostal') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=cormorant-garamond:400,400i,500i,600,600i,700i&display=swap" rel="stylesheet">
    <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700&display=swap" rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/luxon@3.3.0/build/global/luxon.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-luxon@1.1.0/dist/chartjs-adapter-luxon.min.js"></script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
    /* ═══ Barra superior (estilo extranet de Booking) ═══ */
    #menu-superior { flex-shrink:0; background:#6F7D5C; color:#fff; position:relative; z-index:60; box-shadow:0 1px 0 rgba(0,0,0,0.08) }
    .ms-fila1 { display:flex; align-items:center; justify-content:space-between; gap:1rem; height:50px; padding:0 1.25rem; background:rgba(0,0,0,0.10) }
    .ms-marca { font-family:'Cormorant Garamond',Georgia,serif; font-size:1.45rem; font-style:italic; font-weight:700; color:#fff; text-decoration:none; line-height:1; white-space:nowrap }
    .ms-marca span { font-family:'DM Sans',sans-serif; font-style:normal; font-size:0.58rem; font-weight:600; letter-spacing:0.14em; text-transform:uppercase; color:rgba(255,255,255,0.55); margin-left:6px; vertical-align:middle }
    .ms-derecha { display:flex; align-items:center; gap:0.6rem; flex-shrink:0 }
    .ms-fecha { font-size:0.75rem; color:rgba(255,255,255,0.7); font-weight:500; margin-right:0.25rem; white-space:nowrap }
    .ms-icono-btn { position:relative; display:flex; align-items:center; justify-content:center; width:36px; height:36px; border:none; background:transparent; border-radius:999px; cursor:pointer; color:#fff }
    .ms-icono-btn:hover { background:rgba(255,255,255,0.12) }
    .ms-hamb { display:none; align-items:center; justify-content:center; width:36px; height:36px; border:none; background:transparent; color:#fff; border-radius:8px; cursor:pointer }
    .ms-hamb:hover { background:rgba(255,255,255,0.12) }

    .ms-usuario-btn { display:flex; align-items:center; gap:8px; border:none; background:transparent; color:#fff; cursor:pointer; padding:4px 8px 4px 4px; border-radius:999px; font-family:'DM Sans',sans-serif }
    .ms-usuario-btn:hover { background:rgba(255,255,255,0.12) }
    .ms-avatar { width:30px; height:30px; border-radius:999px; background:#F5EFE6; color:#4A3728; display:flex; align-items:center; justify-content:center; font-size:0.72rem; font-weight:800 }
    .ms-usuario-nombre { font-size:0.8rem; font-weight:600; max-width:140px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap }

    .ms-nav { display:flex; justify-content:center; align-items:stretch; gap:2px; height:62px; padding:0 1rem; overflow:visible }
    .ms-item { position:relative; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:4px; padding:0 14px; color:rgba(255,255,255,0.86); text-decoration:none; font-family:'DM Sans',sans-serif; font-size:0.8rem; font-weight:600; white-space:nowrap; background:none; border:none; border-bottom:3px solid transparent; cursor:pointer; transition:background .15s, color .15s }
    .ms-item:hover { background:rgba(255,255,255,0.09); color:#fff }
    .ms-item.activo { color:#fff; background:rgba(255,255,255,0.12); border-bottom-color:#F5EFE6 }
    .ms-item > svg { width:22px; height:22px; flex-shrink:0 }
    .ms-label { display:flex; align-items:center; gap:2px }
    .ms-caret { width:14px; height:14px; opacity:.8 }
    .ms-alerta { position:absolute; top:5px; left:calc(50% + 4px); min-width:17px; height:17px; padding:0 4px; border-radius:999px; background:#C0392B; color:#fff; font-size:0.6rem; font-weight:800; display:flex; align-items:center; justify-content:center; border:2px solid #6F7D5C }

    .ms-grupo { position:relative; display:flex }
    .ms-drop { display:none; position:absolute; top:calc(100% + 4px); left:50%; transform:translateX(-50%); min-width:230px; background:#FDFAF5; border:1px solid #DDD0C0; border-radius:10px; box-shadow:0 14px 36px rgba(30,20,7,0.18); padding:6px; z-index:80 }
    .ms-drop-derecha { left:auto; right:0; transform:none; min-width:210px }
    .ms-grupo.abierto > .ms-drop { display:block }
    .ms-grupo.abierto > .ms-item { background:rgba(255,255,255,0.14); color:#fff }
    .ms-drop a, .ms-drop-btn { display:flex; align-items:center; justify-content:space-between; gap:10px; width:100%; padding:9px 12px; border-radius:7px; color:#1E1407; font-family:'DM Sans',sans-serif; font-size:0.86rem; font-weight:500; text-decoration:none; background:none; border:none; cursor:pointer; text-align:left }
    .ms-drop-btn { justify-content:flex-start; color:#8c2240 }
    .ms-drop a:hover, .ms-drop-btn:hover { background:#F5EFE6 }
    .ms-drop a.activo { background:#EDE3D4; font-weight:700 }
    .ms-badge { font-size:0.68rem; font-weight:700; padding:1px 7px; border-radius:999px; background:#EDE3D4; color:#4A3728 }
    .ms-badge.alerta { background:#C0392B; color:#fff }

    /* Pantallas angostas: los apartados pasan a un panel desplegable con
       todos los enlaces a la vista, sin submenús flotantes. */
    @media (max-width: 1099px) {
        .ms-hamb { display:flex }
        .ms-fecha, .ms-usuario-nombre { display:none }
        .ms-nav { display:none; position:absolute; top:50px; left:0; right:0; height:auto; max-height:calc(100vh - 50px); overflow-y:auto; flex-direction:column; justify-content:flex-start; padding:8px 12px 18px; background:#6F7D5C; box-shadow:0 18px 30px rgba(0,0,0,0.25) }
        #menu-superior.menu-abierto .ms-nav { display:flex }
        .ms-nav .ms-item { flex-direction:row; justify-content:flex-start; gap:10px; width:100%; padding:11px 8px; border-bottom:none; border-radius:8px; cursor:default }
        .ms-nav a.ms-item { cursor:pointer }
        .ms-nav .ms-caret { display:none }
        .ms-nav .ms-alerta { position:static; margin-left:auto; border:none }
        .ms-nav .ms-grupo { display:block }
        .ms-nav .ms-grupo > .ms-drop { display:block; position:static; transform:none; min-width:0; background:transparent; border:none; box-shadow:none; padding:0 0 6px 32px }
        .ms-nav .ms-drop a { color:rgba(255,255,255,0.9); padding:8px 10px }
        .ms-nav .ms-drop a:hover, .ms-nav .ms-drop a.activo { background:rgba(255,255,255,0.12); color:#fff }
        .ms-nav .ms-badge { background:rgba(255,255,255,0.18); color:#fff }
        .ms-nav .ms-badge.alerta { background:#C0392B }
        /* Una tabla más ancha que la pantalla se desliza dentro de su tarjeta
           en vez de quedar cortada (muchas tarjetas traen overflow:hidden). */
        .g-card { overflow-x:auto !important; -webkit-overflow-scrolling:touch }
    }
    @media (max-width: 640px) {
        .ms-marca span { display:none }
        main { padding:1.25rem 1rem !important }
    }
    </style>
</head>
<body style="background-color:#F5EFE6;font-family:'DM Sans',sans-serif">
<div style="display:flex;flex-direction:column;height:100vh;overflow:hidden">

    @include('layouts.partials.menu-superior')


        <style>
        .notif-item { padding:0.75rem 1rem;border-bottom:1px solid #EDE3D4;display:flex;gap:0.625rem;align-items:flex-start }
        .notif-item:last-child { border-bottom:none }
        .notif-item.unread { background:#FEF9EC }
        .notif-dot { width:7px;height:7px;border-radius:50%;background:#C0542A;flex-shrink:0;margin-top:5px }
        .notif-dot.read { background:#DDD0C0 }
        .notif-msg { font-size:0.78rem;color:#1E1407;line-height:1.4 }
        .notif-time { font-size:0.65rem;color:#9B8C7A;margin-top:2px }
        </style>

        <script>
        var notifOpen = false;
        var _csrfToken = '{{ csrf_token() }}';
        var _notifApiUrl = '{{ route("notificaciones.api") }}';
        var _notifLeerUrl = '{{ route("notificaciones.leerTodas") }}';

        function toggleNotifDropdown() {
            notifOpen = !notifOpen;
            document.getElementById('notif-dropdown').style.display = notifOpen ? 'block' : 'none';
            if (notifOpen) fetchNotifs();
        }

        document.addEventListener('click', function(e) {
            var wrap = document.getElementById('notif-wrap');
            if (wrap && !wrap.contains(e.target)) {
                notifOpen = false;
                document.getElementById('notif-dropdown').style.display = 'none';
            }
        });

        function fetchNotifs() {
            fetch(_notifApiUrl)
                .then(r => r.json())
                .then(data => {
                    updateBadge(data.no_leidas);
                    renderList(data.notificaciones);
                })
                .catch(() => {});
        }

        function updateBadge(count) {
            var badge = document.getElementById('notif-badge');
            if (!badge) return;
            if (count > 0) {
                badge.style.display = 'block';
                badge.textContent = count > 99 ? '99+' : count;
            } else {
                badge.style.display = 'none';
            }
        }

        function renderList(notifs) {
            var list = document.getElementById('notif-list');
            if (!notifs || notifs.length === 0) {
                list.innerHTML = '<div style="padding:1.5rem;text-align:center;color:#9B8C7A;font-size:0.82rem">Sin notificaciones</div>';
                return;
            }
            list.innerHTML = notifs.map(n => {
                var icon;
                if (n.tipo === 'reserva_web') {
                    icon = '<div style="width:22px;height:22px;border-radius:50%;background:' + (n.leida ? '#EDE3D4' : '#D4AA6E') + ';display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:1px">' +
                           '<svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="' + (n.leida ? '#9B8C7A' : '#fff') + '" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 9v7.5"/></svg>' +
                           '</div>';
                } else {
                    icon = n.leida
                        ? '<div class="notif-dot read"></div>'
                        : '<div class="notif-dot"></div>';
                }
                var badgeWeb = n.tipo === 'reserva_web'
                    ? '<span style="display:inline-block;background:#FEF4CC;color:#8a5a10;font-size:0.58rem;font-weight:800;letter-spacing:0.04em;padding:1px 6px;border-radius:999px;margin-bottom:3px">RESERVA WEB</span><br>'
                    : '';
                var time = new Date(n.created_at).toLocaleTimeString('es', {hour:'2-digit',minute:'2-digit'}) +
                           ', ' + new Date(n.created_at).toLocaleDateString('es', {day:'2-digit',month:'short'});
                return '<div class="notif-item ' + (n.leida ? '' : 'unread') + '">' +
                       icon +
                       '<div>' + badgeWeb + '<div class="notif-msg">' + n.mensaje + '</div><div class="notif-time">' + time + '</div></div>' +
                       '</div>';
            }).join('');
        }

        function marcarLeidas() {
            fetch(_notifLeerUrl, {
                method: 'POST',
                headers: {'X-CSRF-TOKEN': _csrfToken, 'Content-Type': 'application/json'}
            }).then(() => {
                updateBadge(0);
                fetchNotifs();
            });
        }

        // ═══ Aviso vistoso de reservas web (toast + sonido) ═══
        var _notifMaxIdVisto = null; // null = aun no inicializado (primera carga no debe disparar avisos viejos)

        function sonarCampanita() {
            try {
                var Ctx = window.AudioContext || window.webkitAudioContext;
                if (!Ctx) return;
                var ctx = new Ctx();
                [880, 1318.5].forEach(function(freq, i) {
                    var osc = ctx.createOscillator();
                    var gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.value = freq;
                    var t0 = ctx.currentTime + i * 0.14;
                    gain.gain.setValueAtTime(0, t0);
                    gain.gain.linearRampToValueAtTime(0.18, t0 + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.001, t0 + 0.5);
                    osc.connect(gain).connect(ctx.destination);
                    osc.start(t0);
                    osc.stop(t0 + 0.55);
                });
            } catch (e) {}
        }

        function mostrarAvisoReservaWeb(n) {
            var cont = document.getElementById('web-toast-container');
            if (!cont) return;
            var el = document.createElement('div');
            el.className = 'web-toast';
            el.innerHTML =
                '<div class="web-toast-icon">🎉</div>' +
                '<div class="web-toast-body">' +
                    '<div class="web-toast-title">¡Nueva reserva por la web!</div>' +
                    '<div class="web-toast-msg">' + n.mensaje + '</div>' +
                '</div>' +
                '<button class="web-toast-close" onclick="this.parentElement.remove()">&times;</button>' +
                '<div class="web-toast-bar"></div>';
            el.onclick = function(e) {
                if (e.target.classList.contains('web-toast-close')) return;
                window.location.href = '{{ route('reservas.index') }}';
            };
            cont.prepend(el);
            sonarCampanita();
            setTimeout(function() {
                el.classList.add('web-toast-out');
                setTimeout(function() { el.remove(); }, 400);
            }, 9000);
        }

        function revisarNuevasReservasWeb(data) {
            var notifs = data.notificaciones || [];
            var maxId = notifs.reduce(function(m, n) { return Math.max(m, n.id); }, 0);

            if (_notifMaxIdVisto === null) {
                // Primera carga de la página: solo fijamos la marca de agua,
                // no reproducimos avisos de reservas ya existentes.
                _notifMaxIdVisto = maxId;
                return;
            }

            var nuevas = notifs.filter(function(n) {
                return n.id > _notifMaxIdVisto && n.tipo === 'reserva_web';
            }).sort(function(a, b) { return a.id - b.id; });

            nuevas.forEach(mostrarAvisoReservaWeb);
            if (maxId > _notifMaxIdVisto) _notifMaxIdVisto = maxId;
        }

        function pollNotificaciones() {
            fetch(_notifApiUrl)
                .then(r => r.json())
                .then(data => {
                    updateBadge(data.no_leidas);
                    revisarNuevasReservasWeb(data);
                    if (notifOpen) renderList(data.notificaciones);
                })
                .catch(() => {});
        }

        // Poll every 15 segundos: lo bastante seguido para que recepción
        // vea una reserva nueva casi al instante, sin ser agresivo.
        setInterval(pollNotificaciones, 15000);
        pollNotificaciones();
        </script>

        {{-- ═══ Toasts de reservas web ═══ --}}
        <div id="web-toast-container" style="position:fixed;top:1.25rem;right:1.25rem;z-index:1000;display:flex;flex-direction:column;gap:10px;max-width:360px"></div>

        <style>
        .web-toast {
            position:relative;overflow:hidden;background:linear-gradient(135deg,#fff,#FFFBEF);
            border:1.5px solid #D4AA6E;border-radius:0.875rem;box-shadow:0 12px 32px rgba(30,20,7,0.18);
            padding:0.875rem 2rem 0.875rem 0.875rem;display:flex;gap:0.7rem;align-items:flex-start;
            cursor:pointer;animation:web-toast-in 0.35s cubic-bezier(0.34,1.56,0.64,1);
        }
        .web-toast-out { animation:web-toast-out 0.4s ease forwards; }
        @keyframes web-toast-in { from { transform:translateX(120%); opacity:0 } to { transform:translateX(0); opacity:1 } }
        @keyframes web-toast-out { to { transform:translateX(120%); opacity:0 } }
        .web-toast-icon { font-size:1.5rem;line-height:1;flex-shrink:0;animation:web-toast-bounce 0.7s ease 0.35s 2 }
        @keyframes web-toast-bounce { 0%,100% { transform:translateY(0) } 50% { transform:translateY(-4px) } }
        .web-toast-title { font-size:0.85rem;font-weight:800;color:#1E1407;margin-bottom:2px }
        .web-toast-msg { font-size:0.78rem;color:#5c4a30;line-height:1.4 }
        .web-toast-close {
            position:absolute;top:6px;right:8px;background:none;border:none;color:#B8935A;
            font-size:1.1rem;line-height:1;cursor:pointer;padding:2px 4px;
        }
        .web-toast-bar { position:absolute;bottom:0;left:0;height:3px;background:#D4AA6E;width:100%;animation:web-toast-shrink 9s linear forwards }
        @keyframes web-toast-shrink { from { width:100% } to { width:0% } }
        </style>

        {{-- Main --}}
        <main style="flex:1;overflow-y:auto;padding:1.75rem 2rem">

            @if(Auth::check() && Auth::user()->rol === 'limpieza')
            @php
                $turnoLimpieza = \App\Models\Turno::where('usuario_id', Auth::id())
                    ->where('estado', 'abierto')
                    ->whereNull('fin_turno')
                    ->first();
                $minsTurno = $turnoLimpieza
                    ? \Carbon\Carbon::parse($turnoLimpieza->inicio_turno)->diffInMinutes(now())
                    : 0;
                $hTurno = floor($minsTurno / 60);
                $mTurno = $minsTurno % 60;
            @endphp
            @if($turnoLimpieza)
            {{-- Turno activo --}}
            <div style="background:#E8F4EE;border:2px solid #3E7155;border-radius:0.875rem;padding:1rem 1.25rem;margin-bottom:1.5rem;display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap">
                <div style="display:flex;align-items:center;gap:0.875rem">
                    <span style="width:10px;height:10px;border-radius:50%;background:#3E7155;display:inline-block;box-shadow:0 0 0 3px #b0ddc4;animation:pulse-green 1.5s infinite"></span>
                    <div>
                        <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#1E5C38">Turno en curso</div>
                        <div style="font-size:0.9rem;font-weight:600;color:#1E1407;margin-top:1px">
                            Inicio: {{ \Carbon\Carbon::parse($turnoLimpieza->inicio_turno)->setTimezone('America/Lima')->format('H:i') }}
                            &nbsp;·&nbsp;
                            <span style="color:#3E7155">{{ $hTurno }}h {{ str_pad($mTurno,2,'0',STR_PAD_LEFT) }}m trabajados</span>
                        </div>
                    </div>
                </div>
                <form method="POST" action="{{ route('turno.terminar') }}" onsubmit="return confirm('¿Terminar turno ahora?')">
                    @csrf
                    <button type="submit"
                            style="background:#A6375A;color:#fff;font-weight:700;font-size:0.85rem;padding:10px 22px;border-radius:8px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif"
                            onmouseover="this.style.background='#8c2240'" onmouseout="this.style.background='#A6375A'">
                        Terminar turno
                    </button>
                </form>
            </div>
            @else
            {{-- Sin turno --}}
            <div style="background:#fff;border:2px dashed #3E7155;border-radius:0.875rem;padding:1rem 1.25rem;margin-bottom:1.5rem;display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap">
                <div>
                    <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#9B8C7A">Sin turno activo</div>
                    <div style="font-size:0.85rem;color:#4A3728;margin-top:1px">Presiona el botón para registrar tu hora de entrada</div>
                </div>
                <form method="POST" action="{{ route('turno.iniciar') }}">
                    @csrf
                    <button type="submit"
                            style="background:#3E7155;color:#fff;font-weight:700;font-size:0.9rem;padding:12px 28px;border-radius:8px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif;letter-spacing:0.02em"
                            onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
                        ▶ Empezar turno
                    </button>
                </form>
            </div>
            @endif
            <style>
            @keyframes pulse-green {
                0%,100% { box-shadow: 0 0 0 3px #b0ddc4; }
                50%      { box-shadow: 0 0 0 6px #d6f0e6; }
            }
            </style>
            @endif

            {{ $slot }}
        </main>
    </div>

<script>
/* Desplegables de la barra superior: se abren con clic (como en Booking),
   uno a la vez, y se cierran al hacer clic fuera o con Escape. En pantallas
   angostas los apartados del menú ya se muestran abiertos en el panel. */
(function () {
    var movil = window.matchMedia('(max-width: 1099px)');

    function cerrarTodo(excepto) {
        document.querySelectorAll('[data-desplegable].abierto').forEach(function (g) {
            if (g === excepto) return;
            g.classList.remove('abierto');
            var b = g.querySelector(':scope > button');
            if (b) b.setAttribute('aria-expanded', 'false');
        });
    }

    document.querySelectorAll('[data-desplegable] > button').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            var grupo = btn.parentElement;
            if (grupo.hasAttribute('data-nav') && movil.matches) return;
            e.stopPropagation();
            var abrir = !grupo.classList.contains('abierto');
            cerrarTodo(grupo);
            grupo.classList.toggle('abierto', abrir);
            btn.setAttribute('aria-expanded', abrir ? 'true' : 'false');
        });
    });

    document.addEventListener('click', function (e) {
        if (!e.target.closest('[data-desplegable]')) cerrarTodo();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            cerrarTodo();
            document.getElementById('menu-superior').classList.remove('menu-abierto');
        }
    });
    movil.addEventListener('change', function () {
        cerrarTodo();
        document.getElementById('menu-superior').classList.remove('menu-abierto');
    });
})();

function msMenuMovil() {
    var h = document.getElementById('menu-superior');
    var abierto = h.classList.toggle('menu-abierto');
    var b = h.querySelector('.ms-hamb');
    if (b) b.setAttribute('aria-expanded', abierto ? 'true' : 'false');
}
</script>
</body>
</html>

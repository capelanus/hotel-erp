<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1E1407">
    <title>Solicitudes · Recepción</title>
    <link href="https://fonts.bunny.net/css?family=cormorant-garamond:500,600,700&family=dm-sans:400,500,600,700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #111009;
            color: #F5EFE6;
            height: 100dvh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            user-select: none;
        }

        /* ── Header ── */
        header {
            background: #1E1407;
            border-bottom: 1px solid #2e2318;
            padding: 14px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
        }
        .header-left { display: flex; align-items: center; gap: 14px; }
        .hotel-dot { width: 10px; height: 10px; background: #6F7D5C; border-radius: 50%; animation: pulse 2s infinite; }
        @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.4} }
        .hotel-name { font-family: 'Cormorant Garamond', serif; font-size: 1.2rem; font-weight: 600; color: #F5EFE6; }
        .header-title { font-size: 0.78rem; color: #9B8C7A; margin-top: 1px; }
        .header-right { text-align: right; }
        #clock { font-family: 'Cormorant Garamond', serif; font-size: 1.8rem; font-weight: 600; color: #F5EFE6; line-height: 1; }
        #fecha { font-size: 0.7rem; color: #9B8C7A; text-transform: capitalize; }

        /* ── Badge contador ── */
        .badge-count {
            display: inline-flex; align-items: center; justify-content: center;
            background: #A6375A; color: white;
            border-radius: 999px; font-size: 0.8rem; font-weight: 700;
            padding: 3px 11px; min-width: 32px;
            transition: transform 0.2s;
        }
        .badge-count.bump { transform: scale(1.4); }
        .badge-zero { background: #2e2318; color: #9B8C7A; }

        /* ── Grid de solicitudes ── */
        #solicitudes-grid {
            flex: 1;
            overflow-y: auto;
            padding: 20px 24px;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 16px;
            align-content: start;
        }

        /* ── Tarjeta solicitud ── */
        .sol-card {
            background: #1E1407;
            border: 1.5px solid #2e2318;
            border-radius: 16px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            animation: slideIn 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .sol-card.urgente { border-color: #A6375A; }
        .sol-card.urgente::before {
            content: '';
            position: absolute; top: 0; left: 0; right: 0; height: 3px;
            background: #A6375A;
        }
        @keyframes slideIn { from { opacity: 0; transform: translateY(-12px); } to { opacity: 1; transform: translateY(0); } }

        .card-top { display: flex; align-items: flex-start; justify-content: space-between; }
        .room-num {
            font-family: 'Cormorant Garamond', serif;
            font-size: 3.5rem; font-weight: 700; color: #F5EFE6; line-height: 1;
        }
        .card-meta { text-align: right; }
        .card-hora { font-size: 0.75rem; color: #9B8C7A; }
        .card-min {
            font-size: 1.1rem; font-weight: 700; color: #9B8C7A; margin-top: 2px;
        }
        .card-min.urgente { color: #f5bfcc; }

        .tipo-pill {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 8px 14px; border-radius: 10px;
            font-size: 0.9rem; font-weight: 700;
            width: fit-content;
        }
        .tipo-icon { width: 24px; height: 24px; border-radius: 6px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }

        .card-guest { font-size: 0.78rem; color: #9B8C7A; }
        .card-notas {
            font-size: 0.82rem; color: #C5B8A4;
            background: #2e2318; border-radius: 8px;
            padding: 8px 12px; line-height: 1.5;
        }

        .btn-atender {
            width: 100%;
            padding: 14px;
            background: #3E7155;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            font-family: 'DM Sans', sans-serif;
            letter-spacing: 0.02em;
            transition: background 0.15s, transform 0.1s;
            display: flex; align-items: center; justify-content: center; gap: 8px;
        }
        .btn-atender:active { background: #2e5540; transform: scale(0.98); }
        .btn-atender.done { background: #1a6b3a; pointer-events: none; }

        /* ── Estado vacío ── */
        #idle-screen {
            display: none;
            flex: 1;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 12px;
            color: #2e2318;
        }
        #idle-screen.visible { display: flex; }
        .idle-icon { font-size: 5rem; }
        .idle-text { font-family: 'Cormorant Garamond', serif; font-size: 1.8rem; font-weight: 600; color: #3a2e20; }
        .idle-sub { font-size: 0.82rem; color: #4a3a28; }

        /* ── Notif banner ── */
        #notif-banner {
            position: fixed; top: 0; left: 0; right: 0;
            background: #A6375A; color: white;
            text-align: center; padding: 10px;
            font-size: 0.88rem; font-weight: 700;
            transform: translateY(-100%);
            transition: transform 0.3s;
            z-index: 100;
        }
        #notif-banner.show { transform: translateY(0); }

        /* ── Scrollbar ── */
        #solicitudes-grid::-webkit-scrollbar { width: 6px; }
        #solicitudes-grid::-webkit-scrollbar-track { background: transparent; }
        #solicitudes-grid::-webkit-scrollbar-thumb { background: #2e2318; border-radius: 3px; }
    </style>
</head>
<body>

<div id="notif-banner">🔔 Nueva solicitud recibida</div>

<header>
    <div class="header-left">
        <div class="hotel-dot"></div>
        <div>
            <div class="hotel-name">{{ $empresa->nombre }}</div>
            <div class="header-title">Panel de solicitudes · Recepción</div>
        </div>
        <div id="badge-wrap" style="margin-left:8px">
            <span class="badge-count badge-zero" id="badge">0</span>
        </div>
    </div>
    <div style="display:flex;align-items:center;gap:16px">
        <div class="header-right">
            <div id="clock">--:--</div>
            <div id="fecha"></div>
        </div>
        <a href="{{ route('huesped.tabletLogout', $token) }}"
           onclick="return confirm('¿Cerrar sesión de la tablet?')"
           style="font-size:0.68rem;color:#3a2e20;text-decoration:none;border:1px solid #2e2318;border-radius:8px;padding:7px 12px;display:flex;align-items:center;gap:5px">
            <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75"/></svg>
            Salir
        </a>
    </div>
</header>

<div id="solicitudes-grid"></div>
<div id="idle-screen">
    <div class="idle-icon">✓</div>
    <div class="idle-text">Sin solicitudes pendientes</div>
    <div class="idle-sub">El panel se actualiza automáticamente</div>
</div>

<script>
const TOKEN       = '{{ $token }}';
const JSON_URL    = '{{ route('huesped.tabletJson', $token) }}';
const ATENDER_URL = (id) => `/huesped/tablet/${TOKEN}/atender/${id}`;
const CSRF        = document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1];

// ── Iconos SVG embebidos ────────────────────────────────────────────────────
const ICONS = {
    limpieza:     `<svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`,
    toallas:      `<svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6h12M6 6v12a2 2 0 002 2h8a2 2 0 002-2V6M6 6a2 2 0 012-2h8a2 2 0 012 2"/></svg>`,
    almohadas:    `<svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="7" width="18" height="10" rx="5"/><path d="M12 7v10M3 12h6M15 12h6"/></svg>`,
    room_service: `<svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>`,
    taxi:         `<svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/></svg>`,
    despertador:  `<svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`,
    recepcion:    `<svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>`,
    otro:         `<svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg>`,
};

// ── Reloj ───────────────────────────────────────────────────────────────────
function updateClock() {
    const now  = new Date();
    const hm   = now.toLocaleTimeString('es-PE', { hour: '2-digit', minute: '2-digit' });
    const dia  = now.toLocaleDateString('es-PE', { weekday: 'long', day: 'numeric', month: 'long' });
    document.getElementById('clock').textContent = hm;
    document.getElementById('fecha').textContent  = dia;
}
setInterval(updateClock, 1000);
updateClock();

// ── Sonido (Web Audio API — sin archivos externos) ──────────────────────────
function playDing() {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        [0, 150, 300].forEach((delay, i) => {
            const osc  = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.connect(gain); gain.connect(ctx.destination);
            osc.type = 'sine';
            osc.frequency.value = [880, 1046, 1318][i];
            gain.gain.setValueAtTime(0.35, ctx.currentTime + delay / 1000);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + delay / 1000 + 0.6);
            osc.start(ctx.currentTime + delay / 1000);
            osc.stop(ctx.currentTime + delay / 1000 + 0.7);
        });
    } catch(e) {}
}

// ── Estado ──────────────────────────────────────────────────────────────────
let knownIds = new Set();
let firstLoad = true;

// ── Render de una tarjeta ───────────────────────────────────────────────────
function renderCard(s) {
    const urgente = s.minutos >= 10;
    const div = document.createElement('div');
    div.className = 'sol-card' + (urgente ? ' urgente' : '');
    div.id = 'card-' + s.id;
    div.innerHTML = `
        <div class="card-top">
            <div class="room-num">${s.hab}</div>
            <div class="card-meta">
                <div class="card-hora">${s.hora}</div>
                <div class="card-min ${urgente ? 'urgente' : ''}">${s.minutos}min</div>
            </div>
        </div>
        <div class="tipo-pill" style="background:${s.color}22;color:${s.color_icon}">
            <span class="tipo-icon" style="background:${s.color_icon}22;color:${s.color_icon}">
                ${ICONS[s.tipo] || ICONS.otro}
            </span>
            ${s.label}
        </div>
        <div class="card-guest">Huésped: ${s.cliente}</div>
        ${s.descripcion ? `<div class="card-notas">${s.descripcion}</div>` : ''}
        <button class="btn-atender" onclick="atender(${s.id}, this)">
            <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            Atendido
        </button>
    `;
    return div;
}

// ── Actualizar vista ────────────────────────────────────────────────────────
function actualizarVista(data) {
    const pendientes = data.pendientes;
    const grid  = document.getElementById('solicitudes-grid');
    const idle  = document.getElementById('idle-screen');
    const badge = document.getElementById('badge');

    // Detectar nuevas solicitudes
    const incoming = pendientes.filter(s => !knownIds.has(s.id));
    if (!firstLoad && incoming.length > 0) {
        playDing();
        mostrarBanner(`🔔 ${incoming.length === 1 ? 'Nueva solicitud en hab. ' + incoming[0].hab : incoming.length + ' solicitudes nuevas'}`);
        badge.classList.add('bump');
        setTimeout(() => badge.classList.remove('bump'), 400);
    }

    // Eliminar tarjetas que ya no están pendientes
    const activeIds = new Set(pendientes.map(s => s.id));
    knownIds.forEach(id => {
        if (!activeIds.has(id)) {
            document.getElementById('card-' + id)?.remove();
        }
    });

    // Agregar nuevas tarjetas al frente
    incoming.forEach(s => {
        const card = renderCard(s);
        grid.prepend(card);
    });

    // Actualizar minutos de las existentes
    pendientes.forEach(s => {
        const minEl = document.querySelector(`#card-${s.id} .card-min`);
        if (minEl) {
            minEl.textContent = s.minutos + 'min';
            minEl.className   = 'card-min' + (s.minutos >= 10 ? ' urgente' : '');
            const card = document.getElementById('card-' + s.id);
            if (card) {
                card.className = 'sol-card' + (s.minutos >= 10 ? ' urgente' : '');
            }
        }
    });

    knownIds = activeIds;

    // Badge y estado vacío
    badge.textContent  = pendientes.length;
    badge.className    = 'badge-count' + (pendientes.length === 0 ? ' badge-zero' : '');

    if (pendientes.length === 0) {
        grid.style.display = 'none';
        idle.classList.add('visible');
    } else {
        grid.style.display = 'grid';
        idle.classList.remove('visible');
    }

    firstLoad = false;
}

// ── Banner de notificación ──────────────────────────────────────────────────
function mostrarBanner(msg) {
    const b = document.getElementById('notif-banner');
    b.textContent = msg;
    b.classList.add('show');
    setTimeout(() => b.classList.remove('show'), 3500);
}

// ── Marcar atendido ─────────────────────────────────────────────────────────
function atender(id, btn) {
    btn.disabled = true;
    btn.classList.add('done');
    btn.innerHTML = `<svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg> Listo`;

    fetch(ATENDER_URL(id), {
        method: 'POST',
        headers: {
            'X-XSRF-TOKEN': decodeURIComponent(CSRF || ''),
            'Content-Type': 'application/json',
            'Accept': 'application/json',
        },
    }).then(() => {
        setTimeout(() => {
            const card = document.getElementById('card-' + id);
            if (card) {
                card.style.transition = 'opacity 0.4s, transform 0.4s';
                card.style.opacity = '0';
                card.style.transform = 'scale(0.9)';
                setTimeout(() => card.remove(), 400);
            }
            knownIds.delete(id);
            if (knownIds.size === 0) {
                document.getElementById('solicitudes-grid').style.display = 'none';
                document.getElementById('idle-screen').classList.add('visible');
                document.getElementById('badge').textContent = '0';
                document.getElementById('badge').className = 'badge-count badge-zero';
            } else {
                document.getElementById('badge').textContent = knownIds.size;
            }
        }, 600);
    });
}

// ── Polling ─────────────────────────────────────────────────────────────────
function poll() {
    fetch(JSON_URL)
        .then(r => r.json())
        .then(actualizarVista)
        .catch(() => {});
}

poll();
setInterval(poll, 12000);
</script>

</body>
</html>

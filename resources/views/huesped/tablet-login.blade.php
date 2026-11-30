<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta name="theme-color" content="#111009">
    <title>Acceso Tablet · {{ $empresa->nombre }}</title>
    <link href="https://fonts.bunny.net/css?family=cormorant-garamond:500,600,700&family=dm-sans:400,600,700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #111009;
            color: #F5EFE6;
            height: 100dvh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0;
            overflow: hidden;
            user-select: none;
            -webkit-tap-highlight-color: transparent;
        }

        /* ── Logo / hotel ── */
        .brand {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            margin-bottom: 36px;
        }
        .brand-icon {
            width: 56px; height: 56px;
            background: #6F7D5C;
            border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
        }
        .brand-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.5rem; font-weight: 600; color: #F5EFE6;
        }
        .brand-sub { font-size: 0.72rem; color: #9B8C7A; }

        /* ── Indicador de dígitos ── */
        .dots {
            display: flex; gap: 14px;
            margin-bottom: 32px;
        }
        .dot {
            width: 16px; height: 16px;
            border-radius: 50%;
            border: 2px solid #3a2e20;
            background: transparent;
            transition: background 0.15s, border-color 0.15s, transform 0.1s;
        }
        .dot.filled {
            background: #F5EFE6;
            border-color: #F5EFE6;
            transform: scale(1.1);
        }

        /* ── Teclado numérico ── */
        .keypad {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            width: min(320px, 90vw);
        }
        .key {
            height: 72px;
            background: #1E1407;
            border: 1.5px solid #2e2318;
            border-radius: 14px;
            font-size: 1.6rem;
            font-weight: 600;
            color: #F5EFE6;
            cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            transition: background 0.1s, transform 0.1s;
            -webkit-tap-highlight-color: transparent;
        }
        .key:active, .key.pressed {
            background: #2e2318;
            transform: scale(0.94);
        }
        .key.key-del {
            color: #9B8C7A;
            font-size: 1.2rem;
        }
        .key.key-empty {
            background: transparent;
            border-color: transparent;
            cursor: default;
            pointer-events: none;
        }

        /* ── Error shake ── */
        @keyframes shake {
            0%,100% { transform: translateX(0); }
            20%      { transform: translateX(-10px); }
            40%      { transform: translateX(10px); }
            60%      { transform: translateX(-8px); }
            80%      { transform: translateX(8px); }
        }
        .dots.shake { animation: shake 0.4s ease; }
        .dot.error { background: #A6375A !important; border-color: #A6375A !important; }

        /* ── Mensaje error ── */
        .error-msg {
            height: 20px;
            font-size: 0.75rem;
            color: #A6375A;
            font-weight: 600;
            margin-bottom: 16px;
            text-align: center;
            opacity: 0;
            transition: opacity 0.2s;
        }
        .error-msg.show { opacity: 1; }
    </style>
</head>
<body>

<div class="brand">
    <div class="brand-icon">
        <svg width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="1.6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
        </svg>
    </div>
    <div class="brand-name">{{ $empresa->nombre }}</div>
    <div class="brand-sub">Panel de recepción · Ingresa el PIN</div>
</div>

<div class="dots" id="dots">
    <div class="dot" id="d0"></div>
    <div class="dot" id="d1"></div>
    <div class="dot" id="d2"></div>
    <div class="dot" id="d3"></div>
</div>

<div class="error-msg" id="error-msg">PIN incorrecto</div>

<div class="keypad" id="keypad">
    <div class="key" onclick="presionar('1')">1</div>
    <div class="key" onclick="presionar('2')">2</div>
    <div class="key" onclick="presionar('3')">3</div>
    <div class="key" onclick="presionar('4')">4</div>
    <div class="key" onclick="presionar('5')">5</div>
    <div class="key" onclick="presionar('6')">6</div>
    <div class="key" onclick="presionar('7')">7</div>
    <div class="key" onclick="presionar('8')">8</div>
    <div class="key" onclick="presionar('9')">9</div>
    <div class="key key-empty"></div>
    <div class="key" onclick="presionar('0')">0</div>
    <div class="key key-del" onclick="borrar()">
        <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9.75L14.25 12m0 0l2.25 2.25M14.25 12l2.25-2.25M14.25 12L12 14.25m-2.58 4.92l-6.374-6.375a1.125 1.125 0 010-1.59L9.42 4.83c.21-.211.497-.33.795-.33H19.5a2.25 2.25 0 012.25 2.25v10.5a2.25 2.25 0 01-2.25 2.25h-9.284c-.298 0-.585-.119-.795-.33z"/>
        </svg>
    </div>
</div>

<script>
const LOGIN_URL = '{{ route('huesped.tabletLogin', $token) }}';
const CSRF_TOKEN = '{{ csrf_token() }}';
let pin = '';

function actualizarDots() {
    for (let i = 0; i < 4; i++) {
        document.getElementById('d' + i).classList.toggle('filled', i < pin.length);
    }
}

function presionar(digit) {
    if (pin.length >= 4) return;

    // Feedback táctil visual
    event?.currentTarget?.classList.add('pressed');
    setTimeout(() => event?.currentTarget?.classList.remove('pressed'), 100);

    pin += digit;
    actualizarDots();

    if (pin.length === 4) {
        setTimeout(enviar, 120);
    }
}

function borrar() {
    pin = pin.slice(0, -1);
    actualizarDots();
    ocultarError();
}

function enviar() {
    document.getElementById('keypad').style.pointerEvents = 'none';

    fetch(LOGIN_URL, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': CSRF_TOKEN,
            'Accept': 'application/json',
        },
        body: JSON.stringify({ pin }),
    })
    .then(r => r.json())
    .then(data => {
        if (data.ok) {
            document.body.style.transition = 'opacity 0.3s';
            document.body.style.opacity = '0';
            setTimeout(() => location.reload(), 300);
        } else {
            mostrarError();
        }
    })
    .catch(() => mostrarError())
    .finally(() => {
        document.getElementById('keypad').style.pointerEvents = '';
    });
}

function mostrarError() {
    const dots = document.getElementById('dots');
    document.querySelectorAll('.dot').forEach(d => d.classList.add('error'));
    dots.classList.add('shake');

    document.getElementById('error-msg').classList.add('show');

    setTimeout(() => {
        dots.classList.remove('shake');
        document.querySelectorAll('.dot').forEach(d => d.classList.remove('error'));
        pin = '';
        actualizarDots();
        ocultarError();
    }, 900);
}

function ocultarError() {
    document.getElementById('error-msg').classList.remove('show');
}

// Soporte teclado físico (PC/Mac de prueba)
document.addEventListener('keydown', e => {
    if (e.key >= '0' && e.key <= '9') presionar(e.key);
    if (e.key === 'Backspace') borrar();
});
</script>

</body>
</html>

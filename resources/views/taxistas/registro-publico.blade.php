<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de taxista — {{ $empresa->nombre }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'DM Sans', sans-serif;
            background: #F5EFE6;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 1.5rem 1rem 3rem;
        }
        .card {
            background: white;
            border: 1.5px solid #DDD0C0;
            border-radius: 1rem;
            padding: 2rem 1.5rem;
            width: 100%;
            max-width: 440px;
            box-shadow: 0 4px 24px rgba(30,20,7,0.07);
        }
        .logo-area {
            text-align: center;
            margin-bottom: 1.75rem;
        }
        .hotel-icon {
            width: 56px; height: 56px;
            background: #6F7D5C;
            border-radius: 14px;
            display: inline-flex; align-items: center; justify-content: center;
            margin-bottom: 0.75rem;
        }
        .hotel-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.5rem; font-weight: 700; color: #1E1407;
            line-height: 1.1;
        }
        .subtitle {
            font-size: 0.78rem; color: #9B8C7A; margin-top: 0.25rem;
        }
        .divider {
            border: none; border-top: 1.5px solid #EDE3D4; margin: 1.25rem 0;
        }
        .section-label {
            font-size: 0.62rem; font-weight: 700; color: #9B8C7A;
            text-transform: uppercase; letter-spacing: 0.08em;
            margin-bottom: 1rem;
        }
        .field { margin-bottom: 1rem; }
        label {
            display: block;
            font-size: 0.72rem; font-weight: 700; color: #4A3728;
            text-transform: uppercase; letter-spacing: 0.06em;
            margin-bottom: 5px;
        }
        label .req { color: #A6375A; }
        input[type="text"], input[type="tel"] {
            width: 100%;
            padding: 11px 13px;
            border: 1.5px solid #DDD0C0;
            border-radius: 8px;
            font-size: 0.9rem;
            font-family: 'DM Sans', sans-serif;
            color: #1E1407;
            background: #FDFAF5;
            outline: none;
            transition: border-color 0.15s;
        }
        input:focus { border-color: #B8935A; box-shadow: 0 0 0 3px rgba(184,147,90,0.12); background: white; }
        input::placeholder { color: #C5B8A4; }
        .hint { font-size: 0.68rem; color: #9B8C7A; margin-top: 4px; }
        .btn-submit {
            width: 100%;
            padding: 13px;
            background: #6F7D5C;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 700;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
            margin-top: 0.5rem;
            transition: background 0.15s;
        }
        .btn-submit:active { background: #5a6849; }

        /* Estados */
        .alert {
            padding: 1rem 1.25rem;
            border-radius: 10px;
            margin-bottom: 1.25rem;
            font-size: 0.85rem;
            line-height: 1.5;
        }
        .alert-success {
            background: #E8F4EE;
            border: 1.5px solid #3E7155;
            color: #1e5c38;
        }
        .alert-warning {
            background: #FEF9E7;
            border: 1.5px solid #D4AA6E;
            color: #7a5800;
        }
        .alert-icon { font-size: 1.5rem; display: block; margin-bottom: 0.4rem; }
        .alert strong { display: block; font-size: 1rem; margin-bottom: 0.2rem; }

        /* Éxito pantalla completa */
        .success-screen {
            text-align: center;
            padding: 1rem 0;
        }
        .success-check {
            width: 72px; height: 72px;
            background: #E8F4EE;
            border: 2px solid #3E7155;
            border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 2rem;
            margin-bottom: 1rem;
        }
        .success-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.5rem; font-weight: 700; color: #1E1407;
            margin-bottom: 0.5rem;
        }
        .success-msg { font-size: 0.85rem; color: #6B5E52; line-height: 1.6; }
        .back-link {
            display: inline-block;
            margin-top: 1.5rem;
            font-size: 0.78rem; color: #9B8C7A; text-decoration: underline; cursor: pointer;
            background: none; border: none; font-family: 'DM Sans', sans-serif;
        }
        .required-note { font-size: 0.7rem; color: #9B8C7A; margin-bottom: 1.25rem; }
        .required-note span { color: #A6375A; }
    </style>
</head>
<body>

<div class="card">
    {{-- Header --}}
    <div class="logo-area">
        <div class="hotel-icon">
            <svg width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
            </svg>
        </div>
        <div class="hotel-name">{{ $empresa->nombre }}</div>
        <div class="subtitle">Registro de taxista colaborador</div>
    </div>

    @if(session('exito'))
    {{-- Pantalla de éxito --}}
    <div class="success-screen">
        <div class="success-check">✓</div>
        <div class="success-title">¡Registro exitoso!</div>
        <p class="success-msg">
            Tus datos han sido guardados correctamente.<br>
            Ya puedes consultar las habitaciones disponibles y avisar tu llegada desde tu portal personal.
        </p>
        @if(session('portal_token'))
        <div style="margin-top:1.25rem;background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:10px;padding:1rem">
            <div style="font-size:0.62rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#9B8C7A;margin-bottom:0.5rem">Tu enlace personal</div>
            <a href="{{ route('taxistas.portal', session('portal_token')) }}"
               style="display:block;padding:11px 14px;background:#6F7D5C;color:white;border-radius:8px;font-size:0.85rem;font-weight:700;text-decoration:none;text-align:center">
                Ir a mi portal de reservas
            </a>
            <div style="font-size:0.68rem;color:#9B8C7A;margin-top:0.6rem;line-height:1.5">
                Guarda este enlace en tus favoritos — es tu acceso personal para consultar disponibilidad y avisar tu llegada.
            </div>
        </div>
        @endif
        <button class="back-link" onclick="location.reload()">
            Registrar otro taxista
        </button>
    </div>

    @elseif(session('ya_registrado'))
    {{-- Ya existía --}}
    <div class="alert alert-warning">
        <span class="alert-icon">ℹ️</span>
        <strong>Ya estás en nuestro sistema</strong>
        {{ session('ya_registrado') }}, ya tienes un registro activo en {{ $empresa->nombre }}. No es necesario registrarte nuevamente.
    </div>
    <div style="text-align:center">
        <button class="back-link" onclick="history.back()">← Volver</button>
    </div>

    @else
    {{-- Formulario --}}
    <div class="section-label">Tus datos</div>
    <p class="required-note"><span>*</span> campos obligatorios</p>

    <form action="{{ route('taxistas.guardarRegistroPublico', $empresa) }}" method="POST">
        @csrf

        @if($errors->any())
        <div class="alert alert-warning" style="margin-bottom:1rem">
            @foreach($errors->all() as $error)
            <div>• {{ $error }}</div>
            @endforeach
        </div>
        @endif

        <div class="field">
            <label>Nombre completo <span class="req">*</span></label>
            <input type="text" name="nombre" value="{{ old('nombre') }}"
                   placeholder="Ej: Juan Pérez Ríos"
                   autocomplete="name" required maxlength="100">
        </div>

        <div class="field">
            <label>DNI <span class="req">*</span></label>
            <input type="tel" name="dni" value="{{ old('dni') }}"
                   placeholder="12345678"
                   inputmode="numeric" maxlength="20" required>
        </div>

        <div class="field">
            <label>Placa del vehículo</label>
            <input type="text" name="placa" value="{{ old('placa') }}"
                   placeholder="Ej: ABC-123"
                   maxlength="20" style="text-transform:uppercase">
            <div class="hint">Placa de tu taxi o mototaxi</div>
        </div>

        <hr class="divider">
        <div class="section-label">Contacto (opcional)</div>

        <div class="field">
            <label>WhatsApp</label>
            <input type="tel" name="whatsapp" value="{{ old('whatsapp') }}"
                   placeholder="+51 999 000 000"
                   inputmode="tel" maxlength="30">
        </div>

        <div class="field">
            <label>Número Yape</label>
            <input type="tel" name="yape" value="{{ old('yape') }}"
                   placeholder="+51 999 000 000"
                   inputmode="tel" maxlength="30">
        </div>

        <button type="submit" class="btn-submit">
            Registrarme
        </button>
    </form>
    @endif
</div>

<div style="margin-top:1.5rem;font-size:0.68rem;color:#9B8C7A;text-align:center">
    Sistema de gestión · {{ $empresa->nombre }}
</div>

</body>
</html>

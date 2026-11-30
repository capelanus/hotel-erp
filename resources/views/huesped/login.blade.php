<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>Portal Huésped · {{ $empresa->nombre }}</title>
    <link href="https://fonts.bunny.net/css?family=cormorant-garamond:500,600,700&family=dm-sans:400,500,600,700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'DM Sans', sans-serif;
            background: #1E1407;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 1.5rem 1rem;
        }
        .card {
            background: #F5EFE6;
            border-radius: 22px;
            padding: 2.25rem 1.75rem 2.5rem;
            width: 100%;
            max-width: 380px;
        }
        .logo-wrap {
            text-align: center;
            margin-bottom: 2rem;
        }
        .logo-icon {
            width: 60px; height: 60px;
            background: #6F7D5C;
            border-radius: 16px;
            display: inline-flex; align-items: center; justify-content: center;
            margin-bottom: 0.875rem;
        }
        .hotel-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.6rem; font-weight: 700; color: #1E1407;
            line-height: 1.1;
        }
        .hotel-sub { font-size: 0.78rem; color: #9B8C7A; margin-top: 4px; }
        .divider { border: none; border-top: 1.5px solid #DDD0C0; margin: 0 0 1.75rem; }
        .field-label {
            display: block;
            font-size: 0.65rem; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.08em;
            color: #4A3728; margin-bottom: 6px;
        }
        .field-input {
            width: 100%;
            padding: 15px 14px;
            border: 2px solid #DDD0C0;
            border-radius: 11px;
            font-size: 1.25rem;
            font-family: 'DM Sans', sans-serif;
            color: #1E1407;
            background: white;
            outline: none;
            letter-spacing: 0.1em;
            text-align: center;
        }
        .field-input:focus { border-color: #6F7D5C; box-shadow: 0 0 0 3px rgba(111,125,92,0.12); }
        .field-hint {
            font-size: 0.7rem; color: #9B8C7A;
            text-align: center; margin-top: 8px; line-height: 1.5;
        }
        .btn-submit {
            width: 100%; padding: 15px;
            background: #1E1407; color: white;
            border: none; border-radius: 11px;
            font-size: 0.95rem; font-weight: 700;
            cursor: pointer; font-family: 'DM Sans', sans-serif;
            margin-top: 1.75rem;
            letter-spacing: 0.02em;
        }
        .btn-submit:active { opacity: 0.85; }
        .error {
            background: #FEF2F2; border: 1.5px solid #fca5a5;
            color: #9B1C1C; border-radius: 9px;
            padding: 11px 14px; font-size: 0.82rem;
            margin-bottom: 1.25rem; line-height: 1.5;
        }
        .steps {
            display: flex; flex-direction: column; gap: 8px;
            margin-bottom: 1.75rem;
        }
        .step {
            display: flex; align-items: flex-start; gap: 10px;
            font-size: 0.78rem; color: #6B5E52; line-height: 1.4;
        }
        .step-num {
            width: 20px; height: 20px; border-radius: 50%;
            background: #6F7D5C; color: white;
            font-size: 0.65rem; font-weight: 700;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0; margin-top: 1px;
        }
    </style>
</head>
<body>

<div class="card">
    <div class="logo-wrap">
        <div class="logo-icon">
            <svg width="30" height="30" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="1.6">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
            </svg>
        </div>
        <div class="hotel-name">{{ $empresa->nombre }}</div>
        <div class="hotel-sub">Portal de huéspedes</div>
    </div>

    <div class="steps">
        <div class="step"><span class="step-num">1</span>Haz check-in en recepción</div>
        <div class="step"><span class="step-num">2</span>Ingresa tu DNI aquí para acceder</div>
        <div class="step"><span class="step-num">3</span>Solicita servicios desde tu celular</div>
    </div>

    <hr class="divider">

    @if($errors->any())
    <div class="error">{{ $errors->first() }}</div>
    @endif

    <form action="{{ route('huesped.login', $empresa) }}" method="POST">
        @csrf
        <label class="field-label" for="dni">Tu número de DNI</label>
        <input class="field-input" type="tel" name="numero_documento" id="dni"
               placeholder="12345678" inputmode="numeric" autofocus maxlength="20"
               value="{{ old('numero_documento') }}">
        <div class="field-hint">El mismo DNI con el que hiciste check-in</div>
        <button type="submit" class="btn-submit">Ingresar</button>
    </form>
</div>

</body>
</html>

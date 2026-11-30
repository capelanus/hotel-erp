<x-guest-layout>
    <x-auth-session-status class="flash-info" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div style="margin-bottom:1.25rem">
            <label for="email" style="display:block;font-size:0.78rem;font-weight:600;color:#4A3728;margin-bottom:6px;letter-spacing:0.02em">
                Correo electrónico
            </label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   required autofocus autocomplete="username"
                   style="width:100%;border:1.5px solid #DDD0C0;border-radius:0.625rem;padding:0.75rem 1rem;font-size:0.9rem;background:#FDFAF5;color:#1E1407;font-family:'DM Sans',sans-serif;box-sizing:border-box;transition:border-color 0.15s,box-shadow 0.15s"
                   onfocus="this.style.borderColor='#6F7D5C';this.style.boxShadow='0 0 0 3px rgba(111,125,92,0.12)'"
                   onblur="this.style.borderColor='#DDD0C0';this.style.boxShadow='none'"
                   placeholder="correo@hotel.com">
            @error('email')
                <p style="font-size:0.78rem;color:#8c2240;margin-top:5px">{{ $message }}</p>
            @enderror
        </div>

        <div style="margin-bottom:1.5rem">
            <label for="password" style="display:block;font-size:0.78rem;font-weight:600;color:#4A3728;margin-bottom:6px;letter-spacing:0.02em">
                Contraseña
            </label>
            <div style="position:relative">
                <input id="password" type="password" name="password"
                       required autocomplete="current-password"
                       style="width:100%;border:1.5px solid #DDD0C0;border-radius:0.625rem;padding:0.75rem 3rem 0.75rem 1rem;font-size:0.9rem;background:#FDFAF5;color:#1E1407;font-family:'DM Sans',sans-serif;box-sizing:border-box;transition:border-color 0.15s,box-shadow 0.15s"
                       onfocus="this.style.borderColor='#6F7D5C';this.style.boxShadow='0 0 0 3px rgba(111,125,92,0.12)'"
                       onblur="this.style.borderColor='#DDD0C0';this.style.boxShadow='none'"
                       placeholder="••••••••">
                {{-- Ojo: muestra u oculta la contraseña sin enviar el formulario --}}
                <button type="button" id="ver-password" aria-label="Mostrar contraseña" aria-pressed="false" title="Mostrar contraseña"
                        style="position:absolute;top:0;right:0;height:100%;width:2.9rem;display:flex;align-items:center;justify-content:center;background:none;border:none;padding:0;cursor:pointer;color:#8A7A68;border-radius:0 0.625rem 0.625rem 0">
                    <svg id="ojo-abierto" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>
                    </svg>
                    <svg id="ojo-tachado" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:none">
                        <path d="M10.6 5.1A10.9 10.9 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.1M6.5 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7c1.9 0 3.6-.6 5-1.4"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="M3 3l18 18"/>
                    </svg>
                </button>
            </div>
            @error('password')
                <p style="font-size:0.78rem;color:#8c2240;margin-top:5px">{{ $message }}</p>
            @enderror
        </div>

        {{-- Siempre recordar: el token persiste en cookie independiente de la sesión --}}
        <input type="hidden" name="remember" value="1">
        <div style="margin-bottom:1.5rem"></div>

        <button type="submit"
                style="width:100%;padding:0.8rem;background:#6F7D5C;color:#fff;border:none;border-radius:0.625rem;font-size:0.9rem;font-weight:600;font-family:'DM Sans',sans-serif;cursor:pointer;transition:background 0.15s;letter-spacing:0.01em"
                onmouseover="this.style.background='#556248'"
                onmouseout="this.style.background='#6F7D5C'">
            Ingresar al sistema
        </button>
    </form>

    <script>
        (function () {
            var boton = document.getElementById('ver-password');
            var campo = document.getElementById('password');
            if (!boton || !campo) return;
            boton.addEventListener('click', function () {
                var visible = campo.type === 'password';
                campo.type = visible ? 'text' : 'password';
                document.getElementById('ojo-abierto').style.display = visible ? 'none' : '';
                document.getElementById('ojo-tachado').style.display = visible ? '' : 'none';
                var texto = visible ? 'Ocultar contraseña' : 'Mostrar contraseña';
                boton.setAttribute('aria-label', texto);
                boton.setAttribute('aria-pressed', visible ? 'true' : 'false');
                boton.title = texto;
                campo.focus();
            });
            // Nunca enviar ni dejar guardado el campo en modo visible
            campo.form.addEventListener('submit', function () { campo.type = 'password'; });
        })();
    </script>
</x-guest-layout>

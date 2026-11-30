<x-app-layout>

    <div style="max-width:420px;margin:4rem auto">
        <div class="g-card" style="padding:2rem">

            <div style="text-align:center;margin-bottom:1.75rem">
                <div style="width:52px;height:52px;background:#F5EFE6;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 0.875rem">
                    <svg style="width:24px;height:24px;color:#B8935A" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/>
                    </svg>
                </div>
                <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.5rem;font-weight:600;color:#1E1407;margin-bottom:4px">Zona restringida</h2>
                <p style="font-size:0.82rem;color:#9B8C7A">Introduce la contraseña del administrador para acceder a los reportes de check-ins.</p>
            </div>

            @if($errors->has('password'))
                <div style="background:#fce4ec;border:1px solid #f48fb1;border-radius:7px;padding:10px 14px;margin-bottom:1rem;font-size:0.82rem;color:#8c2240;font-weight:600">
                    {{ $errors->first('password') }}
                </div>
            @endif

            <form method="POST" action="{{ route('estancias.checkinsAcceso') }}">
                @csrf
                @if($intended ?? null)
                    <input type="hidden" name="intended" value="{{ $intended }}">
                @endif

                <div style="margin-bottom:1.25rem">
                    <label style="display:block;font-size:0.68rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:6px">Contraseña</label>
                    <input type="password" name="password" required autofocus
                           style="width:100%;padding:10px 12px;border:1.5px solid #DDD0C0;border-radius:8px;font-size:0.9rem;font-family:'DM Sans',sans-serif;color:#1E1407;background:#fff;box-sizing:border-box;outline:none"
                           onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                </div>

                <button type="submit"
                        style="width:100%;padding:11px;background:#3E7155;color:#fff;border:none;border-radius:8px;font-size:0.88rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif"
                        onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
                    Acceder
                </button>
            </form>

        </div>
    </div>

</x-app-layout>
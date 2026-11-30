<x-app-layout>
<x-slot name="header">WEB</x-slot>

<style>
    .web-table { width:100%; border-collapse:collapse; margin-top:1rem }
    .web-table th, .web-table td { text-align:left; padding:10px 14px; border-bottom:1px solid #E7E1D3 }
    .web-table th { font-size:.72rem; text-transform:uppercase; letter-spacing:.06em; color:#8A8270 }
    .web-badge { display:inline-block; padding:3px 10px; border-radius:100px; font-size:.72rem; font-weight:600 }
    .web-badge--ok { background:#E6F2EA; color:#2F7D52 }
    .web-badge--off { background:#F5E6E1; color:#B5473C }
    .web-badge--manual { background:#F0EAD6; color:#8A6D1F }
    .web-anomalia { color:#B5473C; font-size:.82rem }
    .web-toggle-btn {
        font-size:.78rem; font-weight:600; padding:5px 12px; border-radius:6px;
        border:1px solid #D8CFBA; background:#fff; color:#4A4433; cursor:pointer;
    }
    .web-toggle-btn:hover { background:#F5F1E6 }
    .web-toggle-btn--activo { border-color:#B5473C; color:#B5473C }
    .web-status {
        background:#E6F2EA; color:#2F7D52; padding:10px 14px; border-radius:8px;
        font-size:.85rem; margin-bottom:1rem;
    }
    .web-link-btn {
        display:inline-flex; align-items:center; gap:6px; flex-shrink:0;
        font-size:.78rem; font-weight:600; padding:7px 14px; border-radius:8px;
        border:1.5px solid #D8CFBA; background:#fff; color:#4A4433;
        text-decoration:none; white-space:nowrap;
    }
    .web-link-btn:hover { background:#F5F1E6; border-color:#B5473C; color:#B5473C; }
    .ical-section { margin-top:2.5rem }
    .ical-section h2 {
        font-family:'Cormorant Garamond',Georgia,serif; font-size:1.4rem; font-weight:600;
        color:#1E1407; margin-bottom:4px;
    }
    .ical-table { width:100%; border-collapse:collapse; margin-top:.75rem }
    .ical-table th, .ical-table td { text-align:left; padding:10px 14px; border-bottom:1px solid #E7E1D3; vertical-align:top }
    .ical-table th { font-size:.72rem; text-transform:uppercase; letter-spacing:.06em; color:#8A8270 }
    .ical-url-input {
        width:100%; min-width:260px; font-size:.82rem; padding:6px 10px;
        border:1px solid #D8CFBA; border-radius:6px; font-family:var(--mono, monospace);
    }
    .ical-meta { font-size:.75rem; color:#8A8270; margin-top:4px }
    .ical-error { font-size:.75rem; color:#B5473C; margin-top:4px }
    .ical-row-actions { display:flex; gap:8px; flex-wrap:wrap; margin-top:8px }
    .ical-check-label { display:inline-flex; align-items:center; gap:5px; font-size:.75rem; color:#4A4433 }
</style>

<div class="p-4">
    @if (session('status'))
    <p class="web-status">{{ session('status') }}</p>
    @endif

    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin-bottom:1rem">
        <p style="color:#8A8270;margin:0">
            Esto es lo que el público está viendo en
            <a href="https://mihostal.example.com/#habitaciones" target="_blank" rel="noopener">mihostal.example.com</a>,
            actualizado cada minuto (misma caché de 60s que usa la web).
            El precio se edita en <a href="{{ route('habitaciones.index') }}">Habitaciones</a>.
            Ocultar o mostrar un tipo aquí es instantáneo, sin importar el stock.
        </p>
        <a href="https://mihostal.example.com/" target="_blank" rel="noopener" class="web-link-btn">
            Ir a la web <span aria-hidden="true">↗</span>
        </a>
    </div>
    @if(isset($generadoEn))
    <p style="color:#B0A794;font-size:.78rem;margin-top:-0.5rem;margin-bottom:1rem">
        Snapshot generado: {{ $generadoEn }} UTC
    </p>
    @endif

    <table class="web-table">
        <thead>
            <tr>
                <th>Tipo</th>
                <th>En la web</th>
                <th>Precio desde</th>
                <th>Disponibles ahora</th>
                <th>Aviso</th>
                <th></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($filas as $f)
            <tr>
                <td>{{ $f['label'] }}</td>
                <td>
                    <span class="web-badge {{ $f['visible_web'] ? 'web-badge--ok' : ($f['oculto_manual'] ? 'web-badge--manual' : 'web-badge--off') }}">
                        {{ $f['visible_web'] ? 'Visible' : 'Oculto' }}
                    </span>
                </td>
                <td>{{ $f['precio_desde'] !== null ? 'S/ ' . number_format($f['precio_desde'], 0) : '—' }}</td>
                <td>{{ $f['disponibles'] }}</td>
                <td>
                    @if ($f['anomalia'])
                        <span class="web-anomalia">⚠ {{ $f['anomalia'] }}</span>
                    @endif
                </td>
                <td>
                    <form method="POST" action="{{ route('web.tipos.toggle', $f['tipo']) }}"
                          onsubmit="return confirm('{{ $f['oculto_manual'] ? '¿Mostrar de nuevo' : '¿Ocultar' }} \'{{ $f['label'] }}\' en la web?');">
                        @csrf
                        <button type="submit" class="web-toggle-btn {{ $f['oculto_manual'] ? 'web-toggle-btn--activo' : '' }}">
                            {{ $f['oculto_manual'] ? 'Mostrar en la web' : 'Ocultar de la web' }}
                        </button>
                    </form>
                </td>
                <td>
                    <a href="{{ route('habitaciones.index', ['tipo' => $f['tipo']]) }}">Ver habitaciones →</a>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="ical-section">
        <h2>Entra de Booking.com (importar)</h2>
        <p style="color:#8A8270;font-size:.85rem">
            Pega aquí el link de "Sincronizar calendarios" (iCal) de cada tipo desde el
            <em>Extranet de Booking.com → Calendario → Sincronizar calendarios</em>.
            Se sincroniza solo cada 15 minutos; usa "Sincronizar ahora" para probar un link nuevo.
            Cada evento del calendario entra como una <strong>reserva de verdad</strong> (origen Booking), así que se
            ve en Hoy, en Reservas y en el calendario de Ocupación, y descuenta disponibilidad como cualquier otra.
            Si una sincronización falla, lo ya importado se mantiene — nunca se abre disponibilidad por un error de red.
        </p>

        @php $hayDesactualizado = collect($feeds)->contains(fn ($f) => $f['desactualizado']); @endphp
        @if ($hayDesactualizado)
            <div style="background:#FDF0F4;border:1.5px solid #f0b3c7;color:#8c2240;padding:.75rem 1rem;border-radius:8px;margin:.75rem 0;font-size:.85rem">
                ⚠ Hay calendarios con más de una hora sin sincronizar bien. Mientras tanto se opera con el último estado conocido:
                revisa la URL o pulsa "Sincronizar ahora".
            </div>
        @endif

        <table class="ical-table">
            <thead>
                <tr>
                    <th>Tipo</th>
                    <th>URL del calendario (iCal)</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($feeds as $f)
                <tr>
                    <td>{{ $f['label'] }}</td>
                    <td>
                        <form method="POST" action="{{ route('web.ical.guardar', $f['tipo']) }}">
                            @csrf
                            <input type="url" name="url" class="ical-url-input" placeholder="https://admin.booking.com/hotel/.../ical..."
                                   value="{{ old('url', $f['url']) }}">
                            <div class="ical-row-actions">
                                <label class="ical-check-label">
                                    <input type="checkbox" name="activo" value="1" {{ $f['activo'] ? 'checked' : '' }}>
                                    Activo
                                </label>
                                <button type="submit" class="web-toggle-btn">Guardar</button>
                            </div>
                        </form>
                    </td>
                    <td>
                        @if ($f['url'] === '')
                            <span class="ical-meta">Sin configurar</span>
                        @else
                            <span class="ical-meta">
                                {{ $f['reservas_importadas'] }} reserva(s) activa(s) importada(s)
                                @if ($f['bloqueos_activos'] !== $f['reservas_importadas'])
                                    · {{ $f['bloqueos_activos'] }} evento(s) en el feed
                                @endif
                            </span><br>
                            <span class="ical-meta" style="{{ $f['desactualizado'] ? 'color:#B5473C;font-weight:700' : '' }}">
                                Última sync OK:
                                {{ $f['ultima_sync_ok_at'] ? $f['ultima_sync_ok_at']->diffForHumans() : 'nunca' }}
                                @if ($f['desactualizado']) ⚠ @endif
                            </span>
                            @if ($f['ultimo_error'])
                                <div class="ical-error">⚠ {{ $f['ultimo_error'] }}</div>
                            @endif
                        @endif
                    </td>
                    <td>
                        @if ($f['url'] !== '')
                        <form method="POST" action="{{ route('web.ical.sincronizar', $f['tipo']) }}">
                            @csrf
                            <button type="submit" class="web-toggle-btn">Sincronizar ahora</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="ical-section">
        <h2>Sale hacia Booking.com (exportar)</h2>
        <p style="color:#8A8270;font-size:.85rem">
            Copia la URL de cada tipo y pégala en el <em>Extranet de Booking.com → Calendario → Sincronizar calendarios →
            Añadir calendario</em>. Con eso Booking deja de vender las fechas en las que ya <strong>no queda ninguna
            habitación libre</strong> de ese tipo (por reservas de la web, de recepción o huéspedes alojados).
            Booking solo entiende "cerrado / abierto" por tipo, así que se exportan únicamente los días con cero disponibilidad.
        </p>

        <table class="ical-table">
            <thead>
                <tr><th>Tipo</th><th>URL para pegar en Booking.com</th><th></th></tr>
            </thead>
            <tbody>
                @foreach ($feeds as $f)
                <tr>
                    <td>{{ $f['label'] }}</td>
                    <td>
                        <input type="text" class="ical-url-input" readonly id="exp-{{ $f['tipo'] }}"
                               value="{{ $f['export_url'] }}" onclick="this.select()">
                    </td>
                    <td>
                        <button type="button" class="web-toggle-btn"
                                onclick="navigator.clipboard.writeText(document.getElementById('exp-{{ $f['tipo'] }}').value).then(() => { this.textContent='✓ Copiada'; setTimeout(() => this.textContent='Copiar', 1800); })">
                            Copiar
                        </button>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <form method="POST" action="{{ route('web.ical.token') }}" style="margin-top:1rem"
              onsubmit="return confirm('Las URLs actuales dejarán de funcionar y habrá que volver a pegarlas en Booking.com. ¿Continuar?')">
            @csrf
            <button type="submit" class="web-toggle-btn">Regenerar token de las URLs</button>
            <span class="ical-meta" style="margin-left:8px">Úsalo solo si la URL se filtró a alguien de fuera.</span>
        </form>
    </div>
</div>
</x-app-layout>

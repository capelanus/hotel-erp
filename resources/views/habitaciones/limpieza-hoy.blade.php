<x-app-layout>

@php
    $diasSem = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
    $meses   = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
    $hoy = \Carbon\Carbon::today('America/Lima');
    $fechaLabel = $diasSem[$hoy->dayOfWeek] . ', ' . $hoy->day . ' de ' . $meses[$hoy->month - 1];
@endphp

<style>
.hab-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 1rem;
}
@media (max-width: 768px) {
    .hab-grid { grid-template-columns: 1fr; }
    body > div > div > main { padding: 1rem !important; }
}
</style>

<div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.75rem;flex-wrap:wrap;gap:0.75rem">
    <div>
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Hoy</h1>
        <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px;text-transform:capitalize">{{ $fechaLabel }}</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <span style="font-size:0.72rem;font-weight:700;background:#d6f0e2;color:#1e5c38;padding:4px 12px;border-radius:999px;border:1px solid #b0ddc4">
            {{ $limpiezasHoy->count() }} completada{{ $limpiezasHoy->count() !== 1 ? 's' : '' }}
        </span>
        @if($pendientes->isNotEmpty())
        <span style="font-size:0.72rem;font-weight:700;background:#fef4cc;color:#7a5800;padding:4px 12px;border-radius:999px;border:1px solid #D4AA6E">
            {{ $pendientes->count() }} pendiente{{ $pendientes->count() !== 1 ? 's' : '' }}
        </span>
        @endif
    </div>
</div>

{{-- PENDIENTES / EN CURSO --}}
@if($pendientes->isNotEmpty())
<div style="margin-bottom:2rem">
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:1rem">
        <div style="width:10px;height:10px;background:#B8935A;border-radius:50%;box-shadow:0 0 0 3px #fde8c0;animation:pulse-amber 1.5s infinite"></div>
        <h2 style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;color:#9B8C7A">En curso / pendientes</h2>
    </div>
    <div class="hab-grid">
        @foreach($pendientes as $r)
        @php
            $enCurso = $r->estado === 'en_curso';
            $minsEspera = $r->created_at
                ? (int) \Carbon\Carbon::parse($r->created_at)->diffInMinutes(now())
                : null;
        @endphp
        <div style="background:#FDFAF5;border:1.5px solid #E8D5A0;border-top:4px solid #B8935A;border-radius:0.875rem;padding:1rem 1.25rem">
            <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:0.625rem">
                <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.75rem;font-weight:700;color:#1E1407;line-height:1">
                    Hab. {{ $r->habitacion->numero ?? '—' }}
                </div>
                <span style="font-size:0.65rem;font-weight:700;border-radius:999px;padding:3px 10px;border:1px solid;
                    {{ $enCurso ? 'background:#d6f0e2;color:#1e5c38;border-color:#b0ddc4' : 'background:#fef4cc;color:#7a5800;border-color:#D4AA6E' }}">
                    {{ $enCurso ? 'En curso' : 'Pendiente' }}
                </span>
            </div>
            <div style="font-size:0.75rem;color:#9B8C7A;text-transform:capitalize;margin-bottom:6px">
                {{ str_replace('_', ' ', $r->habitacion->tipo ?? '') }}
                · {{ $r->tipo === 'mantenimiento' ? 'Mantenimiento' : 'Limpieza' }}
            </div>
            @if($minsEspera !== null)
            <div style="font-size:0.75rem;color:#B8935A;font-weight:600">
                Hace {{ $minsEspera }} min
            </div>
            @endif
            @if($r->iniciadoPor)
            <div style="font-size:0.75rem;color:#9B8C7A;margin-top:3px">
                {{ $r->iniciadoPor->nombre }}
            </div>
            @endif
        </div>
        @endforeach
    </div>
</div>
@endif

{{-- COMPLETADAS --}}
<div>
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:1rem">
        <div style="width:10px;height:10px;background:#3E7155;border-radius:50%"></div>
        <h2 style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;color:#9B8C7A">Completadas hoy</h2>
    </div>

    @if($limpiezasHoy->isEmpty())
        <div style="background:#FDFAF5;border:1px dashed #DDD0C0;border-radius:0.875rem;padding:2.5rem;text-align:center">
            <svg style="width:36px;height:36px;margin:0 auto 0.75rem;opacity:0.3;display:block" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z"/>
            </svg>
            <p style="font-size:0.875rem;color:#C5B8A4;margin:0;font-style:italic">Aún no se ha completado ninguna limpieza hoy</p>
        </div>
    @else
        <div class="hab-grid">
            @foreach($limpiezasHoy as $r)
            @php
                $duracion = ($r->iniciado_at && $r->completado_at)
                    ? (int) \Carbon\Carbon::parse($r->iniciado_at)->diffInMinutes($r->completado_at)
                    : null;
                $limpiador = $r->limpiadoPor?->nombre ?? $r->iniciadoPor?->nombre ?? '—';
                $hora = \Carbon\Carbon::parse($r->completado_at)->setTimezone('America/Lima')->format('H:i');
                $esMantenimiento = $r->tipo === 'mantenimiento';
            @endphp
            <div style="background:#FDFAF5;border:1.5px solid {{ $esMantenimiento ? '#E8D5A0' : '#b0ddc4' }};border-top:4px solid {{ $esMantenimiento ? '#B8935A' : '#3E7155' }};border-radius:0.875rem;padding:1rem 1.25rem">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:0.625rem">
                    <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.75rem;font-weight:700;color:#1E1407;line-height:1">
                        Hab. {{ $r->habitacion->numero ?? '—' }}
                    </div>
                    <span style="font-size:0.65rem;font-weight:700;border-radius:999px;padding:3px 10px;border:1px solid;
                        {{ $esMantenimiento ? 'background:#fef4cc;color:#7a5800;border-color:#D4AA6E' : 'background:#d6f0e2;color:#1e5c38;border-color:#b0ddc4' }}">
                        ✓ {{ $esMantenimiento ? 'Mantenimiento' : 'Limpieza' }}
                    </span>
                </div>
                <div style="font-size:0.75rem;color:#9B8C7A;text-transform:capitalize;margin-bottom:8px">
                    {{ str_replace('_', ' ', $r->habitacion->tipo ?? '') }}
                </div>
                <div style="display:flex;flex-direction:column;gap:5px">
                    <div style="display:flex;align-items:center;gap:6px">
                        <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="#9B8C7A" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                        </svg>
                        <span style="font-size:0.78rem;color:#4A3728">Terminó a las <strong>{{ $hora }}</strong></span>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px">
                        <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="#9B8C7A" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/>
                        </svg>
                        <span style="font-size:0.78rem;color:#4A3728"><strong>{{ $limpiador }}</strong></span>
                    </div>
                    @if($duracion !== null)
                    <div style="font-size:0.75rem;color:#9B8C7A">{{ $duracion }} min</div>
                    @endif
                    @if($r->observaciones)
                    <div style="font-size:0.72rem;color:#9B8C7A;margin-top:3px;font-style:italic;border-top:1px solid #EDE8E0;padding-top:5px">
                        "{{ $r->observaciones }}"
                    </div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    @endif
</div>

<style>
@keyframes pulse-amber {
    0%,100% { box-shadow: 0 0 0 3px #fde8c0; }
    50%      { box-shadow: 0 0 0 6px #fef4cc; }
}
</style>

</x-app-layout>

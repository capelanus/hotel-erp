<x-app-layout>
<x-slot name="header">Limpieza</x-slot>

<style>
@media (max-width: 768px) {
    body > div > div > main { padding: 1rem !important; }
}
.hab-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 1.25rem;
}
@media (max-width: 768px) {
    .hab-grid { grid-template-columns: 1fr; gap: 1rem; }
}
.foto-preview {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 8px;
}
.foto-preview img {
    width: 72px;
    height: 72px;
    object-fit: cover;
    border-radius: 8px;
    border: 1.5px solid #DDD0C0;
}
@media (max-width: 768px) { .foto-preview img { width: 80px; height: 80px; } }
</style>

<div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.5rem">
    <div>
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Limpieza</h1>
        <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">
            Estado de limpieza y mantenimiento de habitaciones
        </p>
    </div>
    @if(!$habitaciones->isEmpty())
        <span style="font-size:0.78rem;font-weight:600;background:#fef4cc;color:#7a5800;padding:5px 14px;border-radius:999px;border:1px solid #D4AA6E">
            {{ $habitaciones->count() }} pendiente{{ $habitaciones->count() > 1 ? 's' : '' }}
        </span>
    @endif
</div>

@if(session('success'))
    <div class="flash-success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div style="background:#fce4ec;border:1px solid #f0b3c7;color:#8c2240;padding:0.75rem 1rem;border-radius:8px;margin-bottom:1rem;font-size:0.875rem">
        {{ session('error') }}
    </div>
@endif

@include('habitaciones.partials.por-horas', ['horas' => $horas])

@if($habitaciones->isEmpty())
    <div style="text-align:center;padding:4rem 1rem;background:#FDFAF5;border:1px dashed #DDD0C0;border-radius:0.875rem">
        <div style="width:64px;height:64px;background:#d6f0e2;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem">
            <svg width="30" height="30" fill="none" viewBox="0 0 24 24" stroke="#1e5c38" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
            </svg>
        </div>
        <p style="font-size:1.1rem;font-weight:600;color:#1e5c38;font-family:'Cormorant Garamond',Georgia,serif">Todo en orden</p>
        <p style="font-size:0.85rem;color:#9B8C7A;margin-top:4px">No hay habitaciones pendientes de limpieza</p>
    </div>
@else
    <div class="hab-grid">
        @foreach($habitaciones as $hab)
        @php
            $reporte      = $hab->reportePendiente;
            $esMantenimiento = $reporte?->tipo === 'mantenimiento';
            $estadoReporte   = $reporte?->estado ?? 'pendiente';
            $tiempoEspera    = $reporte ? $reporte->created_at->diffForHumans() : null;
            $fotosGuardadas  = $reporte?->fotos ?? [];
            $enCurso         = $estadoReporte === 'en_curso';

            // top border color: orange for mantenimiento, gold for limpieza
            $accentColor = $esMantenimiento ? '#C0542A' : '#B8935A';
        @endphp

        <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-top:4px solid {{ $accentColor }};border-radius:0.875rem;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.06)">

            {{-- Cabecera --}}
            <div style="padding:1.1rem 1.25rem 0.875rem;display:flex;align-items:flex-start;justify-content:space-between;border-bottom:1px solid #EDE3D4">
                <div>
                    <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2rem;font-weight:700;color:#1E1407;line-height:1">
                        Hab. {{ $hab->numero }}
                    </div>
                    <div style="font-size:0.78rem;color:#9B8C7A;text-transform:capitalize;margin-top:2px">{{ str_replace('_', ' ', $hab->tipo) }}</div>
                </div>
                <div style="text-align:right;display:flex;flex-direction:column;align-items:flex-end;gap:5px">
                    {{-- Tipo badge --}}
                    @if($esMantenimiento)
                        <span style="display:inline-block;font-size:0.65rem;font-weight:700;color:#7a2600;background:#ffeee8;border:1px solid #f0a68a;border-radius:999px;padding:3px 9px;text-transform:uppercase;letter-spacing:0.05em">
                            Mant. Huésped
                        </span>
                    @else
                        <span style="display:inline-block;font-size:0.65rem;font-weight:700;color:#7a5800;background:#fef4cc;border:1px solid #D4AA6E;border-radius:999px;padding:3px 9px;text-transform:uppercase;letter-spacing:0.05em">
                            Limpieza
                        </span>
                    @endif
                    {{-- Estado badge --}}
                    @if($enCurso)
                        <span style="display:inline-block;font-size:0.65rem;font-weight:700;color:#1a3d6e;background:#d4e6f7;border:1px solid #8bb8e8;border-radius:999px;padding:3px 9px;text-transform:uppercase;letter-spacing:0.05em">
                            En curso
                        </span>
                    @else
                        <span style="display:inline-block;font-size:0.65rem;font-weight:700;color:#7a5800;background:#fef4cc;border:1px solid #D4AA6E;border-radius:999px;padding:3px 9px;text-transform:uppercase;letter-spacing:0.05em">
                            Pendiente
                        </span>
                    @endif
                    @if($tiempoEspera)
                        <div style="font-size:0.68rem;color:#9B8C7A">{{ $tiempoEspera }}</div>
                    @endif
                </div>
            </div>

            {{-- Quién la mandó y cuándo: sin esto no se podía saber qué recepcionista
                 dejó la habitación en limpieza con el huésped todavía dentro. --}}
            @if($reporte)
                <div style="padding:0.5rem 1.25rem;background:#F8F3EA;border-bottom:1px solid #EDE3D4;font-size:0.72rem;color:#6B5744">
                    Enviada por <strong>{{ $reporte->iniciadoPor?->nombre ?? '—' }}</strong>
                    · {{ $reporte->created_at->format('d/m H:i') }}
                    @if(! $esMantenimiento && isset($ultimaEstanciaPorHab[$hab->id]))
                        · check-out de {{ $ultimaEstanciaPorHab[$hab->id]->cliente?->nombre ?? 'huésped' }}
                    @endif
                    @if(Auth::user()->rol !== 'limpieza')
                        · <a href="{{ route('habitaciones.historial', [$hab, 'desde' => now()->subDays(2)->toDateString()]) }}"
                             style="color:#2D5F8A;font-weight:600">ver historial</a>
                    @endif
                </div>
            @endif

            {{-- PENDIENTE: mostrar botón de iniciar --}}
            @if(!$enCurso)
                <div style="padding:1rem 1.25rem 1.25rem">
                    @if($reporte?->observaciones)
                        <div style="margin-bottom:0.875rem;background:#FEF9EC;border:1px solid #E8D5A0;border-radius:6px;padding:0.625rem 0.75rem">
                            <div style="font-size:0.65rem;font-weight:700;color:#A07820;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:3px">Notas</div>
                            <div style="font-size:0.85rem;color:#4A3728;line-height:1.5">{{ $reporte->observaciones }}</div>
                        </div>
                    @endif

                    @if(in_array(Auth::user()->rol, ['limpieza', 'admin']))
                        <form method="POST" action="{{ route('habitaciones.iniciarLimpieza', $hab) }}">
                            @csrf
                            <button type="submit"
                                    style="width:100%;background:#3E7155;color:#fff;font-size:1rem;font-weight:700;padding:15px;border-radius:8px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif;letter-spacing:0.02em;touch-action:manipulation;display:flex;align-items:center;justify-content:center;gap:8px"
                                    onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
                                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.347a1.125 1.125 0 0 1 0 1.972l-11.54 6.347a1.125 1.125 0 0 1-1.667-.986V5.653Z"/>
                                </svg>
                                {{ $esMantenimiento ? 'Empezar mantenimiento' : 'Empezar limpieza' }}
                            </button>
                        </form>
                    @else
                        <div style="text-align:center;padding:0.5rem 0;font-size:0.82rem;color:#9B8C7A">
                            Esperando inicio de limpieza...
                        </div>
                    @endif
                </div>

            {{-- EN CURSO: mostrar formulario completo --}}
            @else
                {{-- Fotos guardadas --}}
                @if(!empty($fotosGuardadas))
                    <div style="padding:0.75rem 1.25rem 0;border-bottom:1px solid #EDE3D4">
                        <div style="font-size:0.68rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:6px">
                            Fotos ({{ count($fotosGuardadas) }})
                        </div>
                        <div class="foto-preview">
                            @foreach($fotosGuardadas as $foto)
                                <a href="{{ Storage::url($foto) }}" target="_blank">
                                    <img src="{{ Storage::url($foto) }}" alt="Foto limpieza" loading="lazy">
                                </a>
                            @endforeach
                        </div>
                        <div style="padding-bottom:0.75rem"></div>
                    </div>
                @endif

                {{-- Observaciones actuales --}}
                @if($reporte?->observaciones)
                    <div style="margin:0.75rem 1.25rem 0;background:#FEF9EC;border:1px solid #E8D5A0;border-radius:6px;padding:0.625rem 0.75rem">
                        <div style="font-size:0.65rem;font-weight:700;color:#A07820;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:3px">Notas guardadas</div>
                        <div style="font-size:0.85rem;color:#4A3728;line-height:1.5">{{ $reporte->observaciones }}</div>
                    </div>
                @endif

                {{-- Formulario (solo limpieza / admin) --}}
                @if(!in_array(Auth::user()->rol, ['recepcionista']))
                <form method="POST" action="{{ route('habitaciones.completarLimpieza', $hab) }}"
                      enctype="multipart/form-data" style="padding:0.875rem 1.25rem 1.25rem">
                    @csrf

                    <label style="display:block;font-size:0.72rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:5px">
                        Notas / observaciones
                    </label>
                    <textarea name="observaciones" rows="3"
                              placeholder="Ej: Manchas en la pared, falta toalla, todo correcto..."
                              style="width:100%;border:1.5px solid #DDD0C0;border-radius:8px;padding:10px 12px;font-size:16px;resize:vertical;color:#1E1407;background:#fff;font-family:'DM Sans',sans-serif;box-sizing:border-box;line-height:1.5"
                              onfocus="this.style.borderColor='#B8935A';this.style.boxShadow='0 0 0 3px rgba(184,147,90,0.1)'"
                              onblur="this.style.borderColor='#DDD0C0';this.style.boxShadow=''"
                              >{{ $reporte?->observaciones }}</textarea>

                    <div style="margin-top:10px">
                        <label for="fotos_{{ $hab->id }}"
                               style="display:inline-flex;align-items:center;gap:8px;padding:10px 16px;background:#EDE3D4;color:#4A3728;border-radius:8px;font-size:0.85rem;font-weight:600;font-family:'DM Sans',sans-serif;cursor:pointer;border:1.5px solid #DDD0C0;touch-action:manipulation"
                               onmouseover="this.style.background='#DDD0C0'" onmouseout="this.style.background='#EDE3D4'">
                            <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0ZM18.75 10.5h.008v.008h-.008V10.5Z"/>
                            </svg>
                            Añadir fotos
                        </label>
                        <input type="file" id="fotos_{{ $hab->id }}" name="fotos[]"
                               accept="image/*" capture="environment" multiple
                               style="display:none"
                               onchange="previewFotos(this, 'preview_{{ $hab->id }}')">
                        <div class="foto-preview" id="preview_{{ $hab->id }}"></div>
                    </div>

                    <div style="display:flex;flex-direction:column;gap:8px;margin-top:14px">
                        <button type="submit" name="accion" value="guardar"
                                style="width:100%;background:#F5EFE6;color:#4A3728;font-size:0.88rem;font-weight:600;padding:12px;border-radius:8px;border:1.5px solid #DDD0C0;cursor:pointer;font-family:'DM Sans',sans-serif;touch-action:manipulation"
                                onmouseover="this.style.background='#EDE3D4'" onmouseout="this.style.background='#F5EFE6'">
                            Guardar notas y fotos
                        </button>

                        <button type="submit" name="accion" value="completar"
                                onclick="return confirm('¿Confirmar que la Hab. {{ $hab->numero }} está lista?')"
                                style="width:100%;background:#3E7155;color:#fff;font-size:1rem;font-weight:700;padding:15px;border-radius:8px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif;letter-spacing:0.02em;touch-action:manipulation"
                                onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
                            ✓ {{ $esMantenimiento ? 'Mantenimiento completado' : 'Habitación lista' }}
                        </button>
                    </div>
                </form>
                @else
                {{-- Recepcionista: solo lectura cuando en curso --}}
                <div style="padding:0.875rem 1.25rem 1.25rem;text-align:center;color:#9B8C7A;font-size:0.82rem">
                    En proceso de limpieza...
                </div>
                @endif
            @endif

            {{-- Acciones admin --}}
            @if(Auth::user()->rol === 'admin')
            <div style="padding:0.75rem 1.25rem 1rem;border-top:1px solid #EDE3D4;display:flex;flex-direction:column;gap:6px">

                {{-- Revertir checkout (solo si hay estancia finalizada) --}}
                @php $estanciaRevertible = $ultimaEstanciaPorHab[$hab->id] ?? null; @endphp
                @if($estanciaRevertible)
                <form method="POST" action="{{ route('habitaciones.revertirCheckout', $hab) }}"
                      onsubmit="return confirm('¿Revertir checkout de Hab. {{ $hab->numero }}?\n\nEl huésped {{ $estanciaRevertible->cliente->nombre ?? '' }} volverá a estado ocupado.')">
                    @csrf
                    <button type="submit"
                            style="width:100%;background:#FEF4CC;color:#7a5800;font-size:0.78rem;font-weight:700;padding:9px;border-radius:6px;border:1.5px solid #D4AA6E;cursor:pointer;font-family:'DM Sans',sans-serif;display:flex;align-items:center;justify-content:center;gap:6px"
                            onmouseover="this.style.background='#FDE8A0'" onmouseout="this.style.background='#FEF4CC'">
                        <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3"/>
                        </svg>
                        Revertir checkout · {{ $estanciaRevertible->cliente->nombre ?? '—' }}
                    </button>
                </form>
                @endif

                <form method="POST" action="{{ route('habitaciones.marcarDisponible', $hab) }}"
                      onsubmit="return confirm('Marcar Hab. {{ $hab->numero }} disponible sin reporte?')">
                    @csrf
                    <button type="submit"
                            style="width:100%;background:transparent;color:#9B8C7A;font-size:0.72rem;font-weight:600;padding:7px;border-radius:6px;border:1px dashed #DDD0C0;cursor:pointer;font-family:'DM Sans',sans-serif">
                        Marcar disponible sin reporte
                    </button>
                </form>
            </div>
            @endif

        </div>
        @endforeach
    </div>
@endif
{{-- Fin bloque no-recepcionista --}}

<script>
function previewFotos(input, previewId) {
    const container = document.getElementById(previewId);
    Array.from(input.files).forEach(file => {
        const reader = new FileReader();
        reader.onload = e => {
            const wrap = document.createElement('div');
            wrap.style.cssText = 'position:relative';
            const img = document.createElement('img');
            img.src = e.target.result;
            wrap.appendChild(img);
            container.appendChild(wrap);
        };
        reader.readAsDataURL(file);
    });
}
</script>

{{-- ═══ RESUMEN DIARIO DE LIMPIEZA ═══ --}}
@if($resumenDiario->isNotEmpty())
<div style="margin-top:3rem;border-top:1px solid #EDE3D4;padding-top:2rem">
    <div style="margin-bottom:1.25rem">
        <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.45rem;font-weight:600;color:#1E1407;line-height:1">Resumen por día</h2>
        <p style="font-size:0.78rem;color:#9B8C7A;margin-top:2px">Habitaciones limpiadas por el servicio de limpieza — últimos {{ $resumenDiario->count() }} días</p>
    </div>

    <div class="g-card" style="overflow:hidden">
        <table class="g-table">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th style="text-align:center;color:#1E5C50">Limpiezas</th>
                    <th style="text-align:center;color:#7A5800">Mantenimientos</th>
                    <th style="text-align:center">Tiempo medio</th>
                    <th>Realizado por</th>
                </tr>
            </thead>
            <tbody>
                @foreach($resumenDiario as $dia)
                @php
                    $fechaCarbon = \Carbon\Carbon::parse($dia['fecha']);
                    $esHoy = $fechaCarbon->isToday();
                    $esAyer = $fechaCarbon->isYesterday();
                    $label = $esHoy ? 'Hoy' : ($esAyer ? 'Ayer' : $fechaCarbon->locale('es')->isoFormat('ddd D MMM'));
                @endphp
                <tr style="{{ $esHoy ? 'background:#F0FAF5;' : '' }}">
                    <td style="font-weight:{{ $esHoy ? '700' : '600' }};color:{{ $esHoy ? '#1E5C50' : '#1E1407' }}">
                        {{ $label }}
                        @if($esHoy)
                            <span style="font-size:0.62rem;color:#3AA898;font-weight:700;margin-left:4px">● hoy</span>
                        @endif
                        <div style="font-size:0.68rem;color:#9B8C7A;font-weight:400">{{ $fechaCarbon->format('d/m/Y') }}</div>
                    </td>
                    <td style="text-align:center">
                        @if($dia['limpiezas'] > 0)
                            <span style="display:inline-block;font-family:'Cormorant Garamond',Georgia,serif;font-size:1.5rem;font-weight:700;color:#1E5C50;line-height:1">{{ $dia['limpiezas'] }}</span>
                            <div style="font-size:0.65rem;color:#9B8C7A">hab.</div>
                        @else
                            <span style="color:#DDD0C0">—</span>
                        @endif
                    </td>
                    <td style="text-align:center">
                        @if($dia['mantenimientos'] > 0)
                            <span style="display:inline-block;font-family:'Cormorant Garamond',Georgia,serif;font-size:1.5rem;font-weight:700;color:#7A5800;line-height:1">{{ $dia['mantenimientos'] }}</span>
                        @else
                            <span style="color:#DDD0C0">—</span>
                        @endif
                    </td>
                    <td style="text-align:center">
                        @if($dia['duracion_media'] !== null && $dia['duracion_media'] > 0)
                            <span style="font-weight:600;color:#4A3728">{{ round($dia['duracion_media']) }} min</span>
                        @else
                            <span style="color:#DDD0C0">—</span>
                        @endif
                    </td>
                    <td>
                        <div style="display:flex;flex-wrap:wrap;gap:4px">
                            @foreach($dia['limpiadores'] as $nombre)
                                <span style="font-size:0.72rem;font-weight:600;padding:2px 8px;border-radius:999px;background:#D6F0EB;color:#1E5C50;border:1px solid #7DCCC0">{{ $nombre }}</span>
                            @endforeach
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

{{-- ═══ HISTORIAL ═══ --}}
@if($historial->isNotEmpty())
<div style="margin-top:3rem;border-top:1px solid #EDE3D4;padding-top:2rem">

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem">
        <div>
            <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.45rem;font-weight:600;color:#1E1407;line-height:1">Historial de limpieza</h2>
            <p style="font-size:0.78rem;color:#9B8C7A;margin-top:2px">Últimas {{ $historial->count() }} limpiezas completadas</p>
        </div>
        {{-- Filtro tipo --}}
        <div style="display:flex;gap:6px">
            <button onclick="filtrarHistorial('todos')" id="hfiltro-todos"
                style="padding:4px 14px;border-radius:999px;border:1.5px solid #6F7D5C;background:#6F7D5C;color:#fff;font-size:0.75rem;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif">
                Todos
            </button>
            <button onclick="filtrarHistorial('limpieza')" id="hfiltro-limpieza"
                style="padding:4px 14px;border-radius:999px;border:1.5px solid #DDD0C0;background:#fff;color:#4A3728;font-size:0.75rem;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif">
                Limpieza
            </button>
            <button onclick="filtrarHistorial('mantenimiento')" id="hfiltro-mantenimiento"
                style="padding:4px 14px;border-radius:999px;border:1.5px solid #DDD0C0;background:#fff;color:#4A3728;font-size:0.75rem;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif">
                Mantenimiento
            </button>
        </div>
    </div>

    <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.875rem;overflow:hidden">
        <table style="width:100%;border-collapse:collapse;font-size:0.82rem">
            <thead>
                <tr style="border-bottom:1.5px solid #EDE3D4;background:#F5EFE6">
                    <th style="padding:10px 16px;text-align:left;font-size:0.68rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#9B8C7A">Hab.</th>
                    <th style="padding:10px 16px;text-align:left;font-size:0.68rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#9B8C7A">Tipo</th>
                    <th style="padding:10px 16px;text-align:left;font-size:0.68rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#9B8C7A">Realizado por</th>
                    <th style="padding:10px 16px;text-align:left;font-size:0.68rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#9B8C7A">Inicio</th>
                    <th style="padding:10px 16px;text-align:left;font-size:0.68rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#9B8C7A">Duración</th>
                    <th style="padding:10px 16px;text-align:left;font-size:0.68rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#9B8C7A">Observaciones</th>
                </tr>
            </thead>
            <tbody id="historial-body">
                @foreach($historial as $r)
                @php
                    $duracion = $r->iniciado_at && $r->completado_at
                        ? (int) $r->iniciado_at->diffInMinutes($r->completado_at)
                        : null;
                    $esMant = $r->tipo === 'mantenimiento';
                @endphp
                <tr class="hrow" data-tipo="{{ $r->tipo }}"
                    style="border-bottom:1px solid #F0EAE0;transition:background 0.12s"
                    onmouseover="this.style.background='#FBF7F2'" onmouseout="this.style.background=''">
                    <td style="padding:10px 16px">
                        <span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.15rem;font-weight:700;color:#1E1407">
                            {{ $r->habitacion?->numero ?? '—' }}
                        </span>
                    </td>
                    <td style="padding:10px 16px">
                        @if($esMant)
                        <span style="display:inline-flex;align-items:center;gap:5px;font-size:0.68rem;font-weight:700;padding:2px 9px;border-radius:999px;background:#FEF4CC;color:#7A5800;border:1px solid #E8D5A0">
                            <span style="width:5px;height:5px;border-radius:50%;background:#C0542A;flex-shrink:0"></span>
                            Mantenimiento
                        </span>
                        @else
                        <span style="display:inline-flex;align-items:center;gap:5px;font-size:0.68rem;font-weight:700;padding:2px 9px;border-radius:999px;background:#D6F0EB;color:#1E5C50;border:1px solid #7DCCC0">
                            <span style="width:5px;height:5px;border-radius:50%;background:#3AA898;flex-shrink:0"></span>
                            Limpieza
                        </span>
                        @endif
                    </td>
                    <td style="padding:10px 16px;color:#4A3728;font-weight:500">
                        {{ $r->limpiadoPor?->nombre ?? $r->iniciadoPor?->nombre ?? '—' }}
                    </td>
                    <td style="padding:10px 16px;color:#4A3728">
                        @if($r->iniciado_at)
                            <div style="font-weight:600">{{ $r->iniciado_at->format('d/m/Y') }}</div>
                            <div style="font-size:0.75rem;color:#9B8C7A">{{ $r->iniciado_at->format('H:i') }}</div>
                        @elseif($r->completado_at)
                            <div style="font-weight:600">{{ $r->completado_at->format('d/m/Y') }}</div>
                            <div style="font-size:0.75rem;color:#9B8C7A">{{ $r->completado_at->format('H:i') }}</div>
                        @else
                            <span style="color:#DDD0C0">—</span>
                        @endif
                    </td>
                    <td style="padding:10px 16px">
                        @if($duracion !== null)
                            <span style="color:#4A3728;font-weight:600">{{ $duracion }} min</span>
                        @else
                            <span style="color:#DDD0C0">—</span>
                        @endif
                    </td>
                    <td style="padding:10px 16px;max-width:220px">
                        @if($r->observaciones)
                            <span style="color:#4A3728;font-size:0.8rem">{{ Str::limit($r->observaciones, 60) }}</span>
                        @else
                            <span style="color:#DDD0C0;font-size:0.78rem">Sin notas</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<script>
function filtrarHistorial(tipo) {
    document.querySelectorAll('.hrow').forEach(row => {
        row.style.display = (tipo === 'todos' || row.dataset.tipo === tipo) ? '' : 'none';
    });
    ['todos','limpieza','mantenimiento'].forEach(t => {
        const btn = document.getElementById('hfiltro-' + t);
        if (!btn) return;
        const active = t === tipo;
        btn.style.background   = active ? '#6F7D5C' : '#fff';
        btn.style.color        = active ? '#fff'     : '#4A3728';
        btn.style.borderColor  = active ? '#6F7D5C'  : '#DDD0C0';
    });
}
</script>

</x-app-layout>

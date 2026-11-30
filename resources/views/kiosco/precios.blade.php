<x-app-layout>

    <div style="margin-bottom:1.5rem;display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:0.75rem">
        <div>
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Kiosco</h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">
                Elige qué se muestra en el monitor y ajusta los precios. Los cambios se ven en menos de 30 segundos.
            </p>
        </div>
        <a href="{{ route('kiosco.index') }}" target="_blank"
           style="padding:8px 18px;background:#3E7155;color:#fff;border-radius:7px;font-size:0.8rem;font-weight:700;text-decoration:none;font-family:'DM Sans',sans-serif">
            ↗ Ver kiosco
        </a>
    </div>

    @if(session('success'))
        <div class="flash-success" style="margin-bottom:1rem">{{ session('success') }}</div>
    @endif

    {{-- Selector de tipo activo --}}
    <div class="g-card" style="padding:1.25rem;margin-bottom:1.5rem">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.5rem;margin-bottom:0.875rem">
            <div style="font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.07em">
                Mostrar en el monitor
            </div>
            @if($tipoActivo !== 'tarifario')
            <div style="font-size:0.75rem;color:#B8935A">
                ⏱ Vuelve al tarifario automáticamente en <strong id="countdown">--:--</strong>
            </div>
            @endif
        </div>
        <form action="{{ route('kiosco.setTipo') }}" method="POST">
            @csrf
            <div style="display:flex;gap:0.75rem;flex-wrap:wrap;align-items:center">
                @php
                    $opciones = [
                        'tarifario' => ['label' => 'Tarifario',  'color' => '#4A3728', 'bg' => '#F5EFE6'],
                        'walkin'    => ['label' => 'Walk-in',    'color' => '#3E7155', 'bg' => '#e8f5ee'],
                        'taxi'      => ['label' => 'Taxi',       'color' => '#5c3e8c', 'bg' => '#f0eaf9'],
                        'horas'     => ['label' => 'Por horas',  'color' => '#8a6000', 'bg' => '#fef9e7'],
                    ];
                @endphp
                @foreach($opciones as $val => $cfg)
                <button type="submit" name="tipo" value="{{ $val }}"
                        style="padding:10px 24px;border-radius:8px;font-size:0.88rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;transition:all 0.15s;
                               {{ $tipoActivo === $val
                                   ? 'background:'.$cfg['color'].';color:#fff;border:2px solid '.$cfg['color']
                                   : 'background:'.$cfg['bg'].';color:'.$cfg['color'].';border:2px solid '.$cfg['color'].'44' }}">
                    @if($val === 'tarifario') ← @endif
                    {{ $cfg['label'] }}
                    @if($tipoActivo === $val)
                        <span style="margin-left:6px;font-size:0.72rem;opacity:0.85">● activo</span>
                    @endif
                </button>
                @endforeach
            </div>
        </form>
    </div>

    @if($tipoActivo !== 'tarifario')
    <script>
        let segundos = {{ $segundosRestantes }};
        function actualizarContador() {
            if (segundos <= 0) { document.getElementById('countdown').textContent = '0:00'; return; }
            const m = Math.floor(segundos / 60);
            const s = segundos % 60;
            document.getElementById('countdown').textContent = m + ':' + String(s).padStart(2,'0');
            segundos--;
        }
        actualizarContador();
        setInterval(actualizarContador, 1000);
    </script>
    @endif

    {{-- Precio destacado en el tarifario --}}
    <div class="g-card" style="padding:1.25rem;margin-bottom:1.5rem">
        <div style="font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.07em;margin-bottom:0.5rem">
            Precio destacado en el tarifario <span style="font-weight:400;font-size:0.7rem">(badge "1ra noche")</span>
        </div>
        <p style="font-size:0.75rem;color:#9B8C7A;margin-bottom:0.75rem">Se guarda junto con los precios al hacer clic en "Guardar precios".</p>
        <div style="display:flex;align-items:center;gap:6px">
            <span style="font-size:0.88rem;color:#4A3728;font-weight:700">S/</span>
            <input type="number" name="precio_primera_noche" form="form-precios"
                   value="{{ old('precio_primera_noche', $precioPrimeraNoche) }}"
                   min="0" step="1" placeholder="Ej: 100"
                   style="width:120px;padding:8px 12px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:1rem;font-family:'DM Sans',sans-serif;color:#1E1407;text-align:center;background:#fff"
                   onfocus="this.style.borderColor='#3E7155'" onblur="this.style.borderColor='#DDD0C0'">
            <span style="font-size:0.78rem;color:#9B8C7A">— vacío oculta el badge</span>
        </div>
    </div>

    {{-- Precios por tipo --}}
    <form id="form-precios" action="{{ route('kiosco.guardarPrecios') }}" method="POST">
        @csrf
        <input type="hidden" name="tipo_activo" value="{{ $tipoActivo }}">

        <div class="g-card" style="overflow:hidden;margin-bottom:1.5rem">
            <div style="padding:1rem 1.25rem 0.5rem;font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.07em">
                Precios por tipo de habitación
            </div>
            <table class="g-table">
                <thead>
                    <tr>
                        <th style="width:28px"></th>
                        <th style="width:40px;text-align:center" title="Visible en tarifario">Tarifario</th>
                        <th style="width:200px">Tipo de habitación</th>
                        <th style="text-align:center">
                            <span style="display:inline-flex;align-items:center;gap:5px">
                                <span style="width:8px;height:8px;border-radius:50%;background:#3E7155;display:inline-block"></span>
                                Walk-in (S/ noche)
                            </span>
                        </th>
                        <th style="text-align:center">
                            <span style="display:inline-flex;align-items:center;gap:5px">
                                <span style="width:8px;height:8px;border-radius:50%;background:#7c5cbf;display:inline-block"></span>
                                Taxi 1ra noche
                            </span>
                        </th>
                        <th style="text-align:center">
                            <span style="display:inline-flex;align-items:center;gap:5px">
                                <span style="width:8px;height:8px;border-radius:50%;background:#A6375A;display:inline-block"></span>
                                Comisión taxi
                            </span>
                        </th>
                        <th style="text-align:center">
                            <span style="display:inline-flex;align-items:center;gap:5px">
                                <span style="width:8px;height:8px;border-radius:50%;background:#9b7fd4;display:inline-block"></span>
                                Taxi 2da noche
                            </span>
                        </th>
                        <th style="text-align:center">
                            <span style="display:inline-flex;align-items:center;gap:5px">
                                <span style="width:8px;height:8px;border-radius:50%;background:#b8860b;display:inline-block"></span>
                                Por horas (S/ 3h)
                            </span>
                        </th>
                        <th style="text-align:center">
                            <span style="display:inline-flex;align-items:center;gap:5px">
                                <span style="width:10px;height:10px;border-radius:50%;background:#1a3d6e;display:inline-block"></span>
                                Horas noche (19–7h)
                            </span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tipos as $t)
                    <tr class="tipo-row" data-tipo="{{ $t->tipo }}">
                        <td style="text-align:center;cursor:grab;color:#C4B49A;user-select:none" class="drag-handle" title="Arrastrar para reordenar">
                            <input type="hidden" name="orden_tipos[]" value="{{ $t->tipo }}">
                            <svg width="14" height="14" viewBox="0 0 14 14" fill="currentColor">
                                <circle cx="4" cy="3" r="1.2"/><circle cx="10" cy="3" r="1.2"/>
                                <circle cx="4" cy="7" r="1.2"/><circle cx="10" cy="7" r="1.2"/>
                                <circle cx="4" cy="11" r="1.2"/><circle cx="10" cy="11" r="1.2"/>
                            </svg>
                        </td>
                        <td style="text-align:center">
                            <input type="checkbox" name="tipos_visibles[]" value="{{ $t->tipo }}"
                                   {{ !in_array($t->tipo, $tiposOcultos) ? 'checked' : '' }}
                                   style="width:16px;height:16px;accent-color:#3E7155;cursor:pointer">
                        </td>
                        <td>
                            <span style="font-family:'Cormorant Garamond',serif;font-size:1rem;font-weight:700;color:#1E1407">
                                {{ ucwords(str_replace('_', ' ', $t->tipo)) }}
                            </span>
                        </td>
                        <td style="text-align:center">
                            <div style="display:flex;align-items:center;justify-content:center;gap:4px">
                                <span style="font-size:0.78rem;color:#9B8C7A">S/</span>
                                <input type="number" name="precios[{{ $t->tipo }}][precio_noche]"
                                       value="{{ old('precios.'.$t->tipo.'.precio_noche', $t->precio_noche) }}"
                                       min="0" step="1" placeholder="—"
                                       style="width:80px;padding:7px 10px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:0.88rem;font-family:'DM Sans',sans-serif;color:#1E1407;text-align:center;background:#fff"
                                       onfocus="this.style.borderColor='#3E7155'" onblur="this.style.borderColor='#DDD0C0'">
                            </div>
                        </td>
                        <td style="text-align:center">
                            <div style="display:flex;align-items:center;justify-content:center;gap:4px">
                                <span style="font-size:0.78rem;color:#9B8C7A">S/</span>
                                <input type="number" name="precios[{{ $t->tipo }}][precio_taxi]"
                                       value="{{ old('precios.'.$t->tipo.'.precio_taxi', $t->precio_taxi) }}"
                                       min="0" step="1" placeholder="—"
                                       style="width:80px;padding:7px 10px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:0.88rem;font-family:'DM Sans',sans-serif;color:#1E1407;text-align:center;background:#fff"
                                       onfocus="this.style.borderColor='#7c5cbf'" onblur="this.style.borderColor='#DDD0C0'">
                            </div>
                        </td>
                        <td style="text-align:center;background:#fff5f7">
                            <div style="display:flex;align-items:center;justify-content:center;gap:4px">
                                <span style="font-size:0.78rem;color:#9B8C7A">S/</span>
                                <input type="number" name="precios[{{ $t->tipo }}][comision_taxi]"
                                       value="{{ old('precios.'.$t->tipo.'.comision_taxi', $t->comision_taxi) }}"
                                       min="0" step="1" placeholder="—"
                                       style="width:80px;padding:7px 10px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:0.88rem;font-family:'DM Sans',sans-serif;color:#1E1407;text-align:center;background:#fff"
                                       onfocus="this.style.borderColor='#A6375A'" onblur="this.style.borderColor='#DDD0C0'">
                            </div>
                        </td>
                        <td style="text-align:center">
                            <div style="display:flex;align-items:center;justify-content:center;gap:4px">
                                <span style="font-size:0.78rem;color:#9B8C7A">S/</span>
                                <input type="number" name="precios[{{ $t->tipo }}][precio_taxi_segunda]"
                                       value="{{ old('precios.'.$t->tipo.'.precio_taxi_segunda', $t->precio_taxi_segunda) }}"
                                       min="0" step="1" placeholder="—"
                                       style="width:80px;padding:7px 10px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:0.88rem;font-family:'DM Sans',sans-serif;color:#1E1407;text-align:center;background:#fff"
                                       onfocus="this.style.borderColor='#9b7fd4'" onblur="this.style.borderColor='#DDD0C0'">
                            </div>
                        </td>
                        <td style="text-align:center">
                            <div style="display:flex;align-items:center;justify-content:center;gap:4px">
                                <span style="font-size:0.78rem;color:#9B8C7A">S/</span>
                                <input type="number" name="precios[{{ $t->tipo }}][precio_hora]"
                                       value="{{ old('precios.'.$t->tipo.'.precio_hora', $t->precio_hora) }}"
                                       min="0" step="1" placeholder="—"
                                       style="width:80px;padding:7px 10px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:0.88rem;font-family:'DM Sans',sans-serif;color:#1E1407;text-align:center;background:#fff"
                                       onfocus="this.style.borderColor='#b8860b'" onblur="this.style.borderColor='#DDD0C0'">
                            </div>
                        </td>
                        <td style="text-align:center">
                            <div style="display:flex;align-items:center;justify-content:center;gap:4px">
                                <span style="font-size:0.78rem;color:#9B8C7A">S/</span>
                                <input type="number" name="precios[{{ $t->tipo }}][precio_hora_noche]"
                                       value="{{ old('precios.'.$t->tipo.'.precio_hora_noche', $t->precio_hora_noche) }}"
                                       min="0" step="1" placeholder="—"
                                       style="width:80px;padding:7px 10px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:0.88rem;font-family:'DM Sans',sans-serif;color:#1E1407;text-align:center;background:#fff"
                                       onfocus="this.style.borderColor='#1a3d6e'" onblur="this.style.borderColor='#DDD0C0'">
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="display:flex;justify-content:flex-end;align-items:center;gap:1rem">
            <span style="font-size:0.75rem;color:#9B8C7A">Vacío = "Consultar precio" en el kiosco</span>
            <button type="submit"
                    style="padding:10px 28px;background:#3E7155;color:#fff;border:none;border-radius:8px;font-size:0.88rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif"
                    onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
                Guardar precios
            </button>
        </div>
    </form>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script>
    const tbody = document.querySelector('#form-precios .g-table tbody');
    if (tbody) {
        Sortable.create(tbody, {
            handle: '.drag-handle',
            animation: 150,
            ghostClass: 'sortable-ghost',
        });
    }
</script>
<style>
    .drag-handle:active { cursor: grabbing; }
    .sortable-ghost { opacity: 0.4; background: #f5f0e8; }
</style>

</x-app-layout>

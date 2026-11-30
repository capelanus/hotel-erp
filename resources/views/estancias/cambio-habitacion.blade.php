<x-app-layout>
    <x-slot name="header">Cambio de habitación</x-slot>

    <div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.5rem">
        <div>
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Cambio de habitación</h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Selecciona la habitación del huésped que quiere cambiar</p>
        </div>
    </div>

    @if(session('success'))
        <div class="flash-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div style="background:#fce4ec;border:1.5px solid #f0b3c7;color:#8c2240;padding:10px 16px;border-radius:8px;font-size:0.85rem;margin-bottom:1rem">
            {{ session('error') }}
        </div>
    @endif

    @if($habitacionesOcupadas->isEmpty())
        <div style="text-align:center;padding:4rem 1rem;background:#FDFAF5;border:1px dashed #DDD0C0;border-radius:0.875rem">
            <p style="font-size:0.9rem;color:#9B8C7A">No hay habitaciones ocupadas en este momento.</p>
        </div>
    @else

        {{-- Grid de habitaciones ocupadas --}}
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:0.75rem;margin-bottom:1.5rem">
            @foreach($habitacionesOcupadas as $hab)
                @php
                    $estancia = $hab->estanciaActiva;
                    $tipo = $estancia?->tipo_llegada;
                    $colors = [
                        'walkin'  => ['bg'=>'#e8f7ef','border'=>'#3E7155','top'=>'#3E7155','badge_bg'=>'#d6f0e2','badge_c'=>'#1e5c38'],
                        'booking' => ['bg'=>'#e8f1fa','border'=>'#2D5F8A','top'=>'#2D5F8A','badge_bg'=>'#d4e6f7','badge_c'=>'#1a3d6e'],
                        'taxi'    => ['bg'=>'#fbeef3','border'=>'#A6375A','top'=>'#A6375A','badge_bg'=>'#fce4ec','badge_c'=>'#8c2240'],
                        'horas'   => ['bg'=>'#fef9ec','border'=>'#A07820','top'=>'#A07820','badge_bg'=>'#fef4cc','badge_c'=>'#7a5800'],
                    ];
                    $c = $colors[$tipo] ?? ['bg'=>'#FDFAF5','border'=>'#DDD0C0','top'=>'#9B8C7A','badge_bg'=>'#EDE3D4','badge_c'=>'#4A3728'];
                @endphp
                @if($estancia)
                <button type="button"
                        id="card-{{ $hab->id }}"
                        @php
                            $salidaCard = \Carbon\Carbon::parse(substr((string) $estancia->getRawOriginal('checkout_fecha'), 0, 10) . ' ' . ($estancia->getRawOriginal('checkout_hora') ?: '12:00'));
                        @endphp
                        data-salida="{{ $salidaCard->format('d/m H:i') }}"
                        data-vence-hoy="{{ $salidaCard->lte(now()->endOfDay()) ? 1 : 0 }}"
                        onclick="seleccionar({{ $hab->id }}, {{ $estancia->id }}, '{{ $hab->numero }}', '{{ addslashes($estancia->cliente?->nombre ?? '-') }}', '{{ $tipo }}')"
                        style="background:{{ $c['bg'] }};border:1.5px solid {{ $c['border'] }};border-top:4px solid {{ $c['top'] }};border-radius:0.75rem;padding:0.875rem 0.75rem;text-align:left;cursor:pointer;transition:box-shadow 0.15s;width:100%"
                        onmouseover="this.style.boxShadow='0 2px 8px rgba(0,0,0,0.12)'" onmouseout="if(!this.classList.contains('sel'))this.style.boxShadow='none'">
                    <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.6rem;font-weight:700;color:#1E1407;line-height:1;margin-bottom:0.3rem">{{ $hab->numero }}</div>
                    <div style="font-size:0.72rem;font-weight:600;color:#4A3728;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-bottom:0.3rem">
                        {{ $estancia->cliente?->nombre ?? '-' }}
                    </div>
                    <span style="font-size:0.63rem;font-weight:600;background:{{ $c['badge_bg'] }};color:{{ $c['badge_c'] }};padding:2px 7px;border-radius:999px;text-transform:capitalize">{{ $tipo }}</span>
                </button>
                @endif
            @endforeach
        </div>

        {{-- Panel de detalle del cambio --}}
        <div id="detalle-panel" style="display:none;background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.875rem;padding:1.5rem;max-width:480px">

            <div style="margin-bottom:1.25rem">
                <div style="font-size:0.72rem;font-weight:600;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:2px">Cambiando habitación</div>
                <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.35rem;font-weight:700;color:#1E1407" id="panel-origen">—</div>
                <div style="font-size:0.82rem;color:#4A3728;margin-top:2px" id="panel-huesped">—</div>
            </div>

            <form id="cambio-form" method="POST" action="">
                @csrf

                {{-- Selector de habitación destino --}}
                <div style="margin-bottom:1rem">
                    <label style="display:block;font-size:0.78rem;font-weight:600;color:#4A3728;margin-bottom:6px">Nueva habitación</label>
                    @if($habitacionesDisponibles->isEmpty())
                        <p style="font-size:0.82rem;color:#A6375A">No hay habitaciones disponibles en este momento.</p>
                    @else
                        <select name="habitacion_nueva_id" id="hab-select" required
                                onchange="actualizarPrecio(this)"
                                style="width:100%;border:1.5px solid #DDD0C0;border-radius:8px;padding:10px 12px;font-size:0.85rem;font-family:'DM Sans',sans-serif;background:#fff;color:#1E1407;appearance:none;background-image:url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%239B8C7A' stroke-width='2'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E\");background-repeat:no-repeat;background-position:right 12px center;box-sizing:border-box">
                            <option value="">— Seleccionar —</option>
                            @foreach($habitacionesDisponibles as $disp)
                                <option value="{{ $disp->id }}" data-precio="{{ $disp->precio_noche }}">
                                    Hab. {{ $disp->numero }} · {{ ucfirst(str_replace('_', ' ', $disp->tipo)) }} · S/. {{ number_format($disp->precio_noche, 2) }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>

                {{-- Noches que añade (renovación al cambiarse) --}}
                <div style="margin-bottom:1rem">
                    <label style="display:block;font-size:0.78rem;font-weight:600;color:#4A3728;margin-bottom:6px">
                        ¿Se queda más noches? <span style="font-weight:400;color:#9B8C7A">· salida actual <span id="salida-actual">—</span></span>
                    </label>
                    <input type="number" min="0" max="30" name="noches_extra" id="noches-extra" value="0" oninput="actualizarResumenCambio()"
                           style="width:100%;border:1.5px solid #DDD0C0;border-radius:8px;padding:10px 12px;font-size:0.85rem;font-family:'DM Sans',sans-serif;background:#fff;color:#1E1407;box-sizing:border-box">
                    <p style="font-size:0.7rem;color:#9B8C7A;margin-top:4px" id="noches-ayuda">0 = solo se cambia de habitación y mantiene su salida. Si añade noches, cuenta como renovación.</p>
                </div>

                {{-- Monto --}}
                <div style="margin-bottom:1rem">
                    <label style="display:block;font-size:0.78rem;font-weight:600;color:#4A3728;margin-bottom:6px">
                        Monto cobrado (S/.)
                    </label>
                    <input type="number" step="0.01" min="0" name="monto_nueva_noche" id="precio-input" placeholder="0.00" oninput="actualizarResumenCambio()"
                           style="width:100%;border:1.5px solid #DDD0C0;border-radius:8px;padding:10px 12px;font-size:0.85rem;font-family:'DM Sans',sans-serif;background:#fff;color:#1E1407;box-sizing:border-box">
                    <p style="font-size:0.7rem;color:#9B8C7A;margin-top:4px">Precio de la nueva habitación × noches añadidas. Ajusta si cobras diferente (o 0 si no se cobra nada).</p>
                </div>

                {{-- Método de pago: el cobro entra a caja como un pago real --}}
                <div style="margin-bottom:1rem" id="metodo-wrap">
                    <label style="display:block;font-size:0.78rem;font-weight:600;color:#4A3728;margin-bottom:6px">Método de pago</label>
                    <select name="metodo_pago" id="metodo-cambio"
                            style="width:100%;border:1.5px solid #DDD0C0;border-radius:8px;padding:10px 12px;font-size:0.85rem;font-family:'DM Sans',sans-serif;background:#fff;color:#1E1407;box-sizing:border-box">
                        <option value="">— Elegir —</option>
                        <option value="efectivo">Efectivo</option>
                        <option value="yape_plin">Yape / Plin</option>
                        <option value="pos">POS / Tarjeta</option>
                    </select>
                </div>

                {{-- Motivo --}}
                <div style="margin-bottom:1.25rem">
                    <label style="display:block;font-size:0.78rem;font-weight:600;color:#4A3728;margin-bottom:6px">Motivo del cambio</label>
                    <input type="text" name="motivo" placeholder="ej: problema con el aire, solicitud del huésped…"
                           style="width:100%;border:1.5px solid #DDD0C0;border-radius:8px;padding:10px 12px;font-size:0.85rem;font-family:'DM Sans',sans-serif;background:#fff;color:#1E1407;box-sizing:border-box">
                </div>

                <div style="display:flex;gap:8px">
                    <button type="submit"
                            onclick="return confirm('¿Confirmar cambio de habitación?')"
                            style="flex:1;background:#3E7155;color:#fff;font-size:0.85rem;font-weight:700;padding:11px;border-radius:8px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif;transition:background 0.15s"
                            onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
                        Cambiar habitación
                    </button>
                    <button type="button"
                            onclick="cancelar()"
                            style="flex:1;background:#EDE3D4;color:#4A3728;font-size:0.85rem;font-weight:500;padding:11px;border-radius:8px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif">
                        Cancelar
                    </button>
                </div>
            </form>
        </div>

    @endif

    <script>
        const precios = @json($habitacionesDisponibles->pluck('precio_noche', 'id'));

        function seleccionar(habId, estanciaId, numero, huesped, tipo) {
            // Resaltar card seleccionada
            document.querySelectorAll('[id^="card-"]').forEach(c => {
                c.classList.remove('sel');
                c.style.boxShadow = 'none';
                c.style.outline = 'none';
            });
            const card = document.getElementById('card-' + habId);
            card.classList.add('sel');
            card.style.boxShadow = '0 0 0 3px #1E1407';

            // Actualizar panel
            document.getElementById('panel-origen').textContent = 'Hab. ' + numero;
            document.getElementById('panel-huesped').textContent = huesped + ' · ' + tipo;
            document.getElementById('cambio-form').action = '/cambio-habitacion/' + estanciaId;
            document.getElementById('salida-actual').textContent = card.dataset.salida;

            // Si su salida es hoy, lo normal es que se quede una noche más.
            document.getElementById('noches-extra').value = card.dataset.venceHoy === '1' ? 1 : 0;

            // Resetear selects
            document.getElementById('hab-select').value = '';
            document.getElementById('precio-input').value = '';
            document.getElementById('metodo-cambio').value = '';
            actualizarResumenCambio();

            // Mostrar panel
            const panel = document.getElementById('detalle-panel');
            panel.style.display = 'block';
            panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        function actualizarPrecio(select) {
            const opt = select.options[select.selectedIndex];
            const precio = parseFloat(opt.dataset.precio ?? '') || 0;
            const noches = parseInt(document.getElementById('noches-extra').value) || 0;
            document.getElementById('precio-input').value = precio && noches ? (precio * noches).toFixed(2) : '';
            actualizarResumenCambio();
        }

        // El método solo hace falta si se cobra algo.
        function actualizarResumenCambio() {
            const monto = parseFloat(document.getElementById('precio-input').value) || 0;
            const metodo = document.getElementById('metodo-cambio');
            document.getElementById('metodo-wrap').style.display = monto > 0 ? 'block' : 'none';
            metodo.required = monto > 0;
            const n = parseInt(document.getElementById('noches-extra').value) || 0;
            document.getElementById('noches-ayuda').textContent = n > 0
                ? 'Se registra como renovación de ' + n + ' noche(s): sale ' + n + ' día(s) después de su salida actual.'
                : '0 = solo se cambia de habitación y mantiene su salida.';
        }

        function cancelar() {
            document.querySelectorAll('[id^="card-"]').forEach(c => {
                c.classList.remove('sel');
                c.style.boxShadow = 'none';
                c.style.outline = 'none';
            });
            document.getElementById('detalle-panel').style.display = 'none';
        }
    </script>

</x-app-layout>

<x-app-layout>
    <x-slot name="header">Renovaciones</x-slot>

    <div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.5rem">
        <div>
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Renovaciones</h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Clic en una habitación para ampliar la estancia</p>
        </div>
        @if(!$habitaciones->isEmpty())
            <span style="font-size:0.78rem;font-weight:600;background:#d4e6f7;color:#1a3d6e;padding:4px 12px;border-radius:999px;border:1px solid #a8cff0">
                {{ $habitaciones->count() }} {{ $habitaciones->count() === 1 ? 'habitación' : 'habitaciones' }} activas
            </span>
        @endif
    </div>

    @if(session('success'))
        <div class="flash-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="flash-error">
            @foreach($errors->all() as $error)
                {{ $error }}@if(!$loop->last)<br>@endif
            @endforeach
        </div>
    @endif

    @if($habitaciones->isEmpty())
        <div style="text-align:center;padding:4rem 1rem;background:#FDFAF5;border:1px dashed #DDD0C0;border-radius:0.875rem">
            <p style="font-size:0.9rem;color:#9B8C7A">No hay habitaciones ocupadas en este momento.</p>
        </div>
    @else
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(175px,1fr));gap:0.875rem">
            @foreach($habitaciones as $hab)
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
                    // Saldo de noches ya vendidas: el huésped que paga día a día
                    // debe cobrarse aquí, no con una renovación.
                    $debe = ($estancia && $estancia->tipo_deuda === 'cliente_debe') ? (float) $estancia->monto_deuda : 0;
                    $pagadoHasta = $debe > 0 ? $estancia->pagadoHasta() : null;
                    $unaNoche = $estancia ? $estancia->precioNocheReferencia() : 0;
                    $sugerido = ($unaNoche > 0 && $debe > $unaNoche) ? $unaNoche : $debe;
                @endphp

                <div style="background:{{ $c['bg'] }};border:1.5px solid {{ $c['border'] }};border-top:4px solid {{ $c['top'] }};border-radius:0.75rem;overflow:hidden">

                    {{-- Card header (clickable) --}}
                    <button type="button"
                            onclick="toggleForm('form-{{ $hab->id }}')"
                            style="width:100%;padding:1rem;text-align:left;background:none;border:none;cursor:pointer;transition:opacity 0.15s"
                            onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
                        <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.75rem;font-weight:700;color:#1E1407;line-height:1;margin-bottom:0.375rem">
                            {{ $hab->numero }}
                        </div>
                        @if($estancia)
                            @if($tipo === 'horas')
                                <div style="font-size:0.82rem;font-weight:600;color:#4A3728">
                                    S/. {{ number_format($estancia->monto_cancelado ?? 0, 2) }}
                                </div>
                            @else
                                <div style="font-size:0.82rem;font-weight:600;color:#4A3728;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                                    <a href="{{ route('estancias.detalle', $estancia->id) }}" style="color:#4A3728;text-decoration:none" onmouseover="this.style.color='#B8935A'" onmouseout="this.style.color='#4A3728'">{{ $estancia->cliente?->nombre ?? '-' }}</a>
                                </div>
                            @endif
                            <div style="font-size:0.7rem;color:#9B8C7A;margin-top:4px">
                                Sale: {{ $estancia->checkout_fecha ? \Carbon\Carbon::parse($estancia->checkout_fecha)->format('d/m/Y') : '-' }}
                                {{ $estancia->checkout_hora ? ' · '.$estancia->checkout_hora : '' }}
                            </div>
                            <div style="margin-top:6px">
                                <span style="font-size:0.65rem;font-weight:600;background:{{ $c['badge_bg'] }};color:{{ $c['badge_c'] }};padding:2px 8px;border-radius:999px;text-transform:capitalize">
                                    {{ $tipo }}
                                </span>
                            </div>
                            @if($debe > 0)
                                <div style="margin-top:6px;font-size:0.65rem;font-weight:700;color:#7a5800;background:#fef4cc;padding:2px 6px;border-radius:4px;display:inline-block">
                                    Debe S/. {{ number_format($debe, 2) }}{{ $pagadoHasta ? ' · pagado hasta ' . $pagadoHasta->format('d/m') : '' }}
                                </div>
                            @endif
                        @endif
                    </button>

                    {{-- Renovation form (hidden) --}}
                    @if($estancia)
                        <div id="form-{{ $hab->id }}" style="display:none;background:#FDFAF5;border-top:1.5px solid {{ $c['border'] }};padding:0.875rem">
                            @if($debe > 0)
                                {{-- Noches ya reservadas que paga día a día: se cobran, no se renuevan --}}
                                <form method="POST" action="{{ route('estancias.cobrarDeuda', $estancia) }}"
                                      style="background:#fef4cc;border:1.5px solid #D4AA6E;border-radius:8px;padding:0.625rem;margin-bottom:0.875rem">
                                    @csrf
                                    <p style="font-size:0.72rem;color:#7a5800;margin-bottom:0.5rem;line-height:1.35">
                                        <strong>Debe S/. {{ number_format($debe, 2) }}</strong> de noches que ya tiene
                                        @if($pagadoHasta) (pagado hasta el {{ $pagadoHasta->format('d/m') }})@endif.
                                        Si viene a pagar su noche, cóbrala aquí. <strong>Renovar es solo para añadir noches nuevas.</strong>
                                    </p>
                                    <div style="display:flex;gap:4px;margin-bottom:0.4rem">
                                        <input type="number" step="0.01" min="0.01" name="monto" value="{{ number_format($sugerido, 2, '.', '') }}"
                                               style="width:40%;border:1.5px solid #D4AA6E;border-radius:6px;padding:6px 8px;font-size:0.8rem;background:#fff;box-sizing:border-box">
                                        <select name="metodo_pago" style="flex:1;border:1.5px solid #D4AA6E;border-radius:6px;padding:6px;font-size:0.75rem;background:#fff">
                                            <option value="efectivo">Efectivo</option>
                                            <option value="yape_plin">Yape</option>
                                            <option value="pos">POS</option>
                                        </select>
                                    </div>
                                    <button type="submit" style="width:100%;background:#B8935A;color:#fff;font-size:0.75rem;font-weight:700;padding:7px;border-radius:6px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif">
                                        Cobrar
                                    </button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('estancias.renovar', $estancia) }}" onsubmit="return validarRenovar(this)">
                                @csrf
                                <p id="form-error-{{ $hab->id }}" style="display:none;font-size:0.72rem;color:#8c2240;background:#fce4ec;border:1px solid #f0b3c7;border-radius:6px;padding:6px 9px;margin-bottom:0.625rem"></p>

                                <p style="font-size:0.72rem;color:#9B8C7A;margin-bottom:0.75rem">
                                    Salida actual:
                                    <strong style="color:#1E1407">
                                        {{ \Carbon\Carbon::parse($estancia->checkout_fecha)->format('d/m/Y') }}
                                        {{ $estancia->checkout_hora }}
                                    </strong>
                                </p>

                                @if($tipo !== 'horas')
                                    <div style="margin-bottom:0.5rem">
                                        <label style="display:block;font-size:0.72rem;font-weight:600;color:#4A3728;margin-bottom:4px">Añadir días</label>
                                        <input type="number" name="dias" min="1" placeholder="ej: 1"
                                               style="width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:7px 10px;font-size:0.82rem;font-family:'DM Sans',sans-serif;background:#fff;color:#1E1407;box-sizing:border-box"
                                               oninput="calcularNuevaSalidaCombo(this.closest('form'), '{{ $estancia->checkout_fecha }}', '{{ $estancia->checkout_hora }}', 'nueva-salida-{{ $hab->id }}')">
                                    </div>
                                @endif
                                <div style="margin-bottom:0.625rem">
                                    <label style="display:block;font-size:0.72rem;font-weight:600;color:#4A3728;margin-bottom:4px">Añadir horas</label>
                                    <input type="number" name="horas" min="1" placeholder="ej: 2"
                                           style="width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:7px 10px;font-size:0.82rem;font-family:'DM Sans',sans-serif;background:#fff;color:#1E1407;box-sizing:border-box"
                                           oninput="calcularNuevaSalidaCombo(this.closest('form'), '{{ $estancia->checkout_fecha }}', '{{ $estancia->checkout_hora }}', 'nueva-salida-{{ $hab->id }}')">
                                </div>

                                <div style="margin-bottom:0.5rem">
                                    <label style="display:block;font-size:0.72rem;font-weight:600;color:#4A3728;margin-bottom:4px">Monto adicional (S/.)</label>
                                    <input type="number" step="0.01" name="monto_adicional" id="monto-{{ $hab->id }}" placeholder="0.00"
                                           oninput="toggleMetodo{{ $hab->id }}(this.value)"
                                           style="width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:7px 10px;font-size:0.82rem;font-family:'DM Sans',sans-serif;background:#fff;color:#1E1407;box-sizing:border-box">
                                </div>

                                <div id="metodo-{{ $hab->id }}" style="display:none;margin-bottom:0.625rem">
                                    <label style="display:flex;align-items:center;gap:6px;font-size:0.72rem;font-weight:600;color:#7a5800;margin-bottom:6px;cursor:pointer">
                                        <input type="checkbox" name="paga_despues" value="1"
                                               onchange="document.getElementById('metodo-btns-{{ $hab->id }}').style.display = this.checked ? 'none' : 'flex'">
                                        Lo paga después (queda como saldo pendiente)
                                    </label>
                                    <label style="display:block;font-size:0.72rem;font-weight:600;color:#4A3728;margin-bottom:5px">Método de pago</label>
                                    <div id="metodo-btns-{{ $hab->id }}" style="display:flex;gap:4px">
                                        @foreach(['efectivo'=>'Efectivo','yape_plin'=>'Yape','pos'=>'POS'] as $val=>$lab)
                                        <label style="flex:1;text-align:center;cursor:pointer">
                                            <input type="radio" name="metodo_pago" value="{{ $val }}" style="display:none" class="met-radio-{{ $hab->id }}">
                                            <span class="met-btn-{{ $hab->id }}" data-val="{{ $val }}"
                                                  style="display:block;padding:5px 2px;border:1.5px solid #DDD0C0;border-radius:6px;font-size:0.7rem;font-weight:600;color:#4A3728;background:#fff;transition:all 0.1s">{{ $lab }}</span>
                                        </label>
                                        @endforeach
                                    </div>
                                </div>
                                <script>
                                function toggleMetodo{{ $hab->id }}(v) {
                                    document.getElementById('metodo-{{ $hab->id }}').style.display = parseFloat(v) > 0 ? 'block' : 'none';
                                }
                                document.querySelectorAll('.met-btn-{{ $hab->id }}').forEach(btn => {
                                    btn.addEventListener('click', () => {
                                        document.querySelectorAll('.met-btn-{{ $hab->id }}').forEach(b => {
                                            b.style.background = '#fff'; b.style.color = '#4A3728'; b.style.borderColor = '#DDD0C0';
                                        });
                                        btn.style.background = '#3E7155'; btn.style.color = '#fff'; btn.style.borderColor = '#3E7155';
                                        document.querySelector('.met-radio-{{ $hab->id }}[value="'+btn.dataset.val+'"]').checked = true;
                                    });
                                });
                                </script>

                                <div style="margin-bottom:0.625rem">
                                    <label style="display:block;font-size:0.72rem;font-weight:600;color:#4A3728;margin-bottom:5px">Tipo de llegada</label>
                                    <div style="display:flex;gap:4px">
                                        @foreach(['walkin'=>'Walk-in','booking'=>'Booking'] as $val=>$lab)
                                        <label style="flex:1;text-align:center;cursor:pointer">
                                            <input type="radio" name="tipo_llegada" value="{{ $val }}"
                                                   {{ $tipo === $val ? 'checked' : '' }}
                                                   style="display:none" class="tipo-radio-{{ $hab->id }}">
                                            <span class="tipo-btn-{{ $hab->id }}" data-val="{{ $val }}"
                                                  style="display:block;padding:5px 2px;border:1.5px solid {{ $tipo === $val ? $c['border'] : '#DDD0C0' }};border-radius:6px;font-size:0.68rem;font-weight:600;color:{{ $tipo === $val ? $c['top'] : '#4A3728' }};background:{{ $tipo === $val ? $c['badge_bg'] : '#fff' }};transition:all 0.1s">{{ $lab }}</span>
                                        </label>
                                        @endforeach
                                    </div>
                                    <script>
                                    document.querySelectorAll('.tipo-btn-{{ $hab->id }}').forEach(btn => {
                                        btn.addEventListener('click', () => {
                                            document.querySelectorAll('.tipo-btn-{{ $hab->id }}').forEach(b => {
                                                b.style.background = '#fff'; b.style.color = '#4A3728'; b.style.borderColor = '#DDD0C0';
                                            });
                                            btn.style.background = '#EDE3D4'; btn.style.color = '#1E1407'; btn.style.borderColor = '#9B8C7A';
                                            document.querySelector('.tipo-radio-{{ $hab->id }}[value="'+btn.dataset.val+'"]').checked = true;
                                        });
                                    });
                                    </script>
                                </div>

                                <p style="font-size:0.72rem;color:#9B8C7A;margin-bottom:0.75rem">
                                    Nueva salida:
                                    <strong id="nueva-salida-{{ $hab->id }}" style="color:#3E7155">—</strong>
                                </p>

                                <div style="display:flex;gap:6px">
                                    <button type="submit"
                                            style="flex:1;background:#3E7155;color:#fff;font-size:0.78rem;font-weight:600;padding:8px;border-radius:6px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif;transition:background 0.15s"
                                            onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
                                        Renovar
                                    </button>
                                    <button type="button"
                                            onclick="toggleForm('form-{{ $hab->id }}')"
                                            style="flex:1;background:#EDE3D4;color:#4A3728;font-size:0.78rem;font-weight:500;padding:8px;border-radius:6px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif">
                                        Cancelar
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    <script>
        function toggleForm(id) {
            const el = document.getElementById(id);
            el.style.display = el.style.display === 'none' ? 'block' : 'none';
        }

        // Sin días ni horas no hay nada que renovar: el servidor lo rechaza
        // igual, pero avisar aquí evita el viaje redondo y que el formulario
        // se cierre sin explicación.
        function validarRenovar(form) {
            const dias  = parseInt(form.querySelector('[name="dias"]')?.value)  || 0;
            const horas = parseInt(form.querySelector('[name="horas"]')?.value) || 0;
            const errorId = form.closest('[id^="form-"]').id.replace('form-', 'form-error-');
            const errorEl = document.getElementById(errorId);
            if (dias <= 0 && horas <= 0) {
                errorEl.textContent = 'Indica cuántos días u horas vas a añadir.';
                errorEl.style.display = 'block';
                return false;
            }
            const monto = parseFloat(form.querySelector('[name="monto_adicional"]')?.value) || 0;
            const despues = form.querySelector('[name="paga_despues"]')?.checked;
            const metodo = form.querySelector('[name="metodo_pago"]:checked');
            if (monto > 0 && !despues && !metodo) {
                errorEl.textContent = 'Elige cómo paga la renovación, o marca «Lo paga después».';
                errorEl.style.display = 'block';
                return false;
            }
            errorEl.style.display = 'none';
            return true;
        }

        function calcularNuevaSalidaCombo(form, fecha, hora, outputId) {
            const dias  = parseInt(form.querySelector('[name="dias"]')?.value)  || 0;
            const horas = parseInt(form.querySelector('[name="horas"]')?.value) || 0;
            if (dias === 0 && horas === 0) { document.getElementById(outputId).textContent = '—'; return; }
            const [anio, mes, dia] = fecha.split('-').map(Number);
            const [h, m] = hora.split(':').map(Number);
            const dt = new Date(anio, mes - 1, dia, h, m);
            dt.setDate(dt.getDate() + dias);
            dt.setHours(dt.getHours() + horas);
            const pad = n => String(n).padStart(2, '0');
            document.getElementById(outputId).textContent =
                `${pad(dt.getDate())}/${pad(dt.getMonth()+1)}/${dt.getFullYear()} ${pad(dt.getHours())}:${pad(dt.getMinutes())}`;
        }
    </script>

</x-app-layout>

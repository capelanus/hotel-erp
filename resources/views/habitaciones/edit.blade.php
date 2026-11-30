<x-app-layout>

    <div style="max-width:520px">
        <div style="margin-bottom:1.5rem">
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Editar habitación</h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Hab. {{ $habitacion->numero }}</p>
        </div>

        @if($errors->any())
            <div class="flash-error" style="margin-bottom:1rem">
                @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.875rem;padding:1.75rem">
            <form method="POST" action="{{ route('habitaciones.update', $habitacion->id) }}">
                @csrf
                @method('PUT')

                @php
                    $tipos = [
                        'estandar'  => 'Estándar',
                        'doble_2_1' => 'Doble 2+1',
                        'doble_2_2' => 'Doble 2+2',
                    ];
                    $inputStyle = "width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:8px 10px;font-size:0.85rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box";
                    $labelStyle = "display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px";
                @endphp

                <div style="margin-bottom:1rem">
                    <label style="{{ $labelStyle }}">Número</label>
                    <input type="text" name="numero" required value="{{ old('numero', $habitacion->numero) }}"
                           style="{{ $inputStyle }}"
                           onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                </div>

                <div style="margin-bottom:1rem">
                    <label style="{{ $labelStyle }}">Tipo</label>
                    <select name="tipo" required style="{{ $inputStyle }}"
                            onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                        @foreach($tipos as $val => $label)
                            <option value="{{ $val }}" {{ old('tipo', $habitacion->tipo) == $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="margin-bottom:1rem">
                    <label style="{{ $labelStyle }}">Estado</label>
                    <select name="estado" required style="{{ $inputStyle }}"
                            onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                        @foreach(['disponible' => 'Disponible', 'ocupada' => 'Ocupada', 'mantenimiento' => 'Mantenimiento', 'no_disponible' => 'No disponible'] as $val => $label)
                            <option value="{{ $val }}" {{ old('estado', $habitacion->estado) == $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:0.75rem;margin-bottom:0.75rem">
                    <div>
                        <label style="{{ $labelStyle }}">Precio / noche</label>
                        <input type="number" name="precio_noche" step="0.01" required
                               value="{{ old('precio_noche', $habitacion->precio_noche) }}"
                               placeholder="0.00" style="{{ $inputStyle }}"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>
                    <div>
                        <label style="{{ $labelStyle }}">Precio taxi</label>
                        <input type="number" name="precio_taxi" step="0.01"
                               value="{{ old('precio_taxi', $habitacion->precio_taxi) }}"
                               placeholder="0.00" style="{{ $inputStyle }}"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>
                    <div>
                        <label style="{{ $labelStyle }}">Precio / hora</label>
                        <input type="number" name="precio_hora" step="0.01"
                               value="{{ old('precio_hora', $habitacion->precio_hora) }}"
                               placeholder="0.00" style="{{ $inputStyle }}"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:0.75rem;margin-bottom:1.5rem">
                    <div>
                        <label style="{{ $labelStyle }}">Late checkout / h</label>
                        <input type="number" name="precio_late_checkout" step="0.01"
                               value="{{ old('precio_late_checkout', $habitacion->precio_late_checkout) }}"
                               placeholder="0.00" style="{{ $inputStyle }}"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>
                </div>

                {{-- Descripción del kiosco (solo admin) --}}
                @if(Auth::user()->rol === 'admin')
                <div style="border-top:1px solid #EDE3D4;padding-top:1.25rem;margin-top:0.25rem;margin-bottom:1.5rem">
                    <div style="font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:1rem">
                        Descripción del kiosco
                    </div>

                    <div style="margin-bottom:1rem">
                        <label style="{{ $labelStyle }}">Tipo de cama</label>
                        @php
                            $camaOpciones = [
                                '1 cama matrimonial'              => '1 cama matrimonial',
                                '1 cama matrimonial + 1 simple'   => '1 cama matrimonial + 1 cama simple',
                                '2 camas matrimoniales'           => '2 camas matrimoniales',
                                '1 cama queen'                    => '1 cama queen',
                                '1 cama king'                     => '1 cama king',
                                '2 camas simples'                 => '2 camas simples',
                                '1 cama simple'                   => '1 cama simple',
                            ];
                        @endphp
                        <select name="tipo_cama" style="{{ $inputStyle }}"
                                onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                            <option value="">— sin especificar —</option>
                            @foreach($camaOpciones as $val => $label)
                                <option value="{{ $val }}" {{ old('tipo_cama', $habitacion->tipo_cama) === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label style="{{ $labelStyle }}">Ventana a la calle</label>
                        {{-- La web la ofrece como opción con recargo por noche
                             (RESERVAS_RECARGO_VENTANA) y le asigna esta
                             habitación a la reserva. Ver TarifarioService::ventanaCalle(). --}}
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;padding:9px 12px;border:1.5px solid #DDD0C0;border-radius:6px;background:#fff;user-select:none">
                            <input type="hidden" name="ventana_calle" value="0">
                            <input type="checkbox" name="ventana_calle" value="1"
                                   style="width:17px;height:17px;accent-color:#B8935A;cursor:pointer"
                                   {{ old('ventana_calle', $habitacion->ventana_calle) ? 'checked' : '' }}>
                            <span style="font-size:0.85rem;color:#4A3728">Da a la calle — la web la vende con recargo</span>
                        </label>
                    </div>

                    <div>
                        <label style="{{ $labelStyle }}">Plataformas de streaming</label>
                        @php
                            $platforms = [
                                'youtube' => ['label' => 'YouTube',      'color' => '#FF0000', 'bg' => '#fff0f0'],
                                'netflix' => ['label' => 'Netflix',      'color' => '#E50914', 'bg' => '#1a1a2e'],
                                'amazon'  => ['label' => 'Amazon Prime', 'color' => '#00A8E0', 'bg' => '#f0f8ff'],
                                'disney'  => ['label' => 'Disney+',      'color' => '#113CCF', 'bg' => '#f0f4ff'],
                                'max'     => ['label' => 'Max',          'color' => '#002BE0', 'bg' => '#f0f3ff'],
                                'hbo'     => ['label' => 'HBO',          'color' => '#7B2CBF', 'bg' => '#f5f0ff'],
                            ];
                            $streamingActual = old('streaming', $habitacion->streaming ?? []);
                        @endphp
                        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:4px">
                            @foreach($platforms as $key => $p)
                            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;padding:6px 12px;border:1.5px solid #DDD0C0;border-radius:6px;background:#fff;transition:all 0.15s;user-select:none"
                                   onmouseover="this.style.borderColor='#B8935A'" onmouseout="this.style.borderColor=this.querySelector('input').checked?'{{ $p['color'] }}':'#DDD0C0'"
                                   onclick="this.style.borderColor=this.querySelector('input').checked?'#DDD0C0':'{{ $p['color'] }}'">
                                <input type="checkbox" name="streaming[]" value="{{ $key }}"
                                       {{ in_array($key, $streamingActual ?: []) ? 'checked' : '' }}
                                       style="accent-color:{{ $p['color'] }};width:14px;height:14px">
                                <span style="font-size:0.8rem;font-weight:600;color:#1E1407;font-family:'DM Sans',sans-serif">{{ $p['label'] }}</span>
                            </label>
                            @endforeach
                        </div>
                    </div>
                </div>
                @endif

                <div style="display:flex;gap:10px">
                    <a href="{{ route('habitaciones.index') }}"
                       style="flex:1;text-align:center;padding:10px;border:1.5px solid #DDD0C0;border-radius:8px;font-weight:600;color:#9B8C7A;text-decoration:none;font-size:0.82rem;font-family:'DM Sans',sans-serif">
                        Cancelar
                    </a>
                    <button type="submit"
                            style="flex:2;padding:10px;background:#3E7155;color:#fff;border:none;border-radius:8px;font-weight:700;font-size:0.85rem;cursor:pointer;font-family:'DM Sans',sans-serif;transition:background 0.15s"
                            onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
                        Guardar cambios
                    </button>
                </div>
            </form>
        </div>
    </div>

</x-app-layout>

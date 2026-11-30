<x-app-layout>

    <div style="max-width:520px">
        <div style="margin-bottom:1.5rem">
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Nueva habitación</h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Añade una habitación al inventario del hotel</p>
        </div>

        @if($errors->any())
            <div class="flash-error" style="margin-bottom:1rem">
                @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.875rem;padding:1.75rem">
            <form method="POST" action="{{ route('habitaciones.store') }}">
                @csrf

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
                    <input type="text" name="numero" required value="{{ old('numero') }}"
                           style="{{ $inputStyle }}"
                           onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                </div>

                <div style="margin-bottom:1rem">
                    <label style="{{ $labelStyle }}">Tipo</label>
                    <select name="tipo" required style="{{ $inputStyle }}"
                            onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                        @foreach($tipos as $val => $label)
                            <option value="{{ $val }}" {{ old('tipo') == $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="margin-bottom:1rem">
                    <label style="{{ $labelStyle }}">Estado</label>
                    <select name="estado" required style="{{ $inputStyle }}"
                            onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                        @foreach(['disponible' => 'Disponible', 'ocupada' => 'Ocupada', 'mantenimiento' => 'Mantenimiento'] as $val => $label)
                            <option value="{{ $val }}" {{ old('estado', 'disponible') == $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:0.75rem;margin-bottom:1.5rem">
                    <div>
                        <label style="{{ $labelStyle }}">Precio / noche</label>
                        <input type="number" name="precio_noche" step="0.01" required value="{{ old('precio_noche') }}"
                               placeholder="0.00" style="{{ $inputStyle }}"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>
                    <div>
                        <label style="{{ $labelStyle }}">Precio taxi</label>
                        <input type="number" name="precio_taxi" step="0.01" value="{{ old('precio_taxi') }}"
                               placeholder="0.00" style="{{ $inputStyle }}"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>
                    <div>
                        <label style="{{ $labelStyle }}">Precio / hora</label>
                        <input type="number" name="precio_hora" step="0.01" value="{{ old('precio_hora') }}"
                               placeholder="0.00" style="{{ $inputStyle }}"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>
                </div>

                <div style="display:flex;gap:10px">
                    <a href="{{ route('habitaciones.index') }}"
                       style="flex:1;text-align:center;padding:10px;border:1.5px solid #DDD0C0;border-radius:8px;font-weight:600;color:#9B8C7A;text-decoration:none;font-size:0.82rem;font-family:'DM Sans',sans-serif">
                        Cancelar
                    </a>
                    <button type="submit"
                            style="flex:2;padding:10px;background:#3E7155;color:#fff;border:none;border-radius:8px;font-weight:700;font-size:0.85rem;cursor:pointer;font-family:'DM Sans',sans-serif;transition:background 0.15s"
                            onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
                        Guardar habitación
                    </button>
                </div>
            </form>
        </div>
    </div>

</x-app-layout>

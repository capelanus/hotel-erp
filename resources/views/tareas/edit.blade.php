<x-app-layout>

    <div style="max-width:520px">
        <div style="margin-bottom:1.5rem">
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Editar tarea</h1>
        </div>

        @if($errors->any())
            <div class="flash-error" style="margin-bottom:1rem">
                @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
            </div>
        @endif

        @php
            $inputStyle = "width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:8px 10px;font-size:0.85rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box";
            $labelStyle = "display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px";
        @endphp

        <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.875rem;padding:1.75rem">
            <form method="POST" action="{{ route('tareas.update', $tarea->id) }}">
                @csrf @method('PUT')

                <div style="margin-bottom:1rem">
                    <label style="{{ $labelStyle }}">Recepcionista</label>
                    <select name="usuario_id" style="{{ $inputStyle }}"
                            onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                        <option value="">— Todos los recepcionistas —</option>
                        @foreach($recepcionistas as $r)
                            <option value="{{ $r->id }}" {{ old('usuario_id', $tarea->usuario_id) == $r->id ? 'selected' : '' }}>
                                {{ $r->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div style="margin-bottom:1rem">
                    <label style="{{ $labelStyle }}">Momento</label>
                    <select name="tipo" style="{{ $inputStyle }}"
                            onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                        <option value="al_llegar"     {{ old('tipo', $tarea->tipo) === 'al_llegar'     ? 'selected' : '' }}>Al llegar</option>
                        <option value="durante_turno" {{ old('tipo', $tarea->tipo) === 'durante_turno' ? 'selected' : '' }}>Durante el turno</option>
                        <option value="al_cerrar"     {{ old('tipo', $tarea->tipo) === 'al_cerrar'     ? 'selected' : '' }}>Antes de entregar el turno</option>
                    </select>
                </div>

                <div style="margin-bottom:1rem">
                    <label style="{{ $labelStyle }}">Turno</label>
                    <select name="turno" style="{{ $inputStyle }}"
                            onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                        <option value="">Todos los turnos</option>
                        @foreach(\App\Models\HorarioSemana::$turnosRecepcion as $k => $t)
                        <option value="{{ $k }}" {{ old('turno', $tarea->turno) === $k ? 'selected' : '' }}>{{ $t['label'] }} ({{ $t['hora'] }})</option>
                        @endforeach
                    </select>
                </div>

                <div style="margin-bottom:1rem">
                    <label style="{{ $labelStyle }}">Tarea</label>
                    <input type="text" name="titulo" required value="{{ old('titulo', $tarea->titulo) }}"
                           style="{{ $inputStyle }}"
                           onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                </div>

                <div style="margin-bottom:1rem">
                    <label style="{{ $labelStyle }}">Descripción <span style="font-weight:400;text-transform:none;letter-spacing:0">(opcional)</span></label>
                    <textarea name="descripcion" rows="3"
                              style="{{ $inputStyle }}resize:vertical"
                              onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">{{ old('descripcion', $tarea->descripcion) }}</textarea>
                </div>

                <div style="margin-bottom:1.5rem;display:flex;align-items:center;gap:8px">
                    <input type="hidden" name="activa" value="0">
                    <input type="checkbox" name="activa" value="1" id="activa"
                           {{ old('activa', $tarea->activa) ? 'checked' : '' }}
                           style="width:16px;height:16px;accent-color:#3E7155;cursor:pointer">
                    <label for="activa" style="font-size:0.82rem;color:#4A3728;font-weight:600;cursor:pointer">Tarea activa</label>
                </div>

                <div style="display:flex;gap:10px">
                    <a href="{{ route('tareas.index') }}"
                       style="flex:1;text-align:center;padding:10px;border:1.5px solid #DDD0C0;border-radius:8px;font-weight:600;color:#9B8C7A;text-decoration:none;font-size:0.82rem;font-family:'DM Sans',sans-serif">
                        Cancelar
                    </a>
                    <button type="submit"
                            style="flex:2;padding:10px;background:#3E7155;color:#fff;border:none;border-radius:8px;font-weight:700;font-size:0.85rem;cursor:pointer;font-family:'DM Sans',sans-serif"
                            onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
                        Guardar cambios
                    </button>
                </div>
            </form>
        </div>
    </div>

</x-app-layout>

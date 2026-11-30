<x-app-layout>

    <div style="max-width:440px">
        <div style="margin-bottom:1.5rem">
            <a href="{{ route('productos.index') }}"
               style="font-size:0.78rem;color:#9B8C7A;text-decoration:none;display:inline-flex;align-items:center;gap:4px"
               onmouseover="this.style.color='#4A3728'" onmouseout="this.style.color='#9B8C7A'">
                <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
                Productos
            </a>
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15;margin-top:6px">Editar producto</h1>
        </div>

        @if(session('success'))
            <div class="flash-success">{{ session('success') }}</div>
        @endif

        <div class="g-card" style="padding:1.75rem">
            <form action="{{ route('productos.update', $producto) }}" method="POST" enctype="multipart/form-data">
                @csrf @method('PUT')

                <div style="display:flex;flex-direction:column;gap:1.25rem">

                    {{-- Foto --}}
                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:6px">Foto del producto</label>

                        @if($producto->foto)
                            {{-- Foto actual --}}
                            <div id="foto-actual" style="position:relative;margin-bottom:8px;border-radius:10px;overflow:hidden;border:1.5px solid #DDD0C0">
                                <img id="preview-img" src="{{ Storage::url($producto->foto) }}" alt="{{ $producto->nombre }}"
                                     style="width:100%;height:150px;object-fit:cover;display:block">
                                <div style="position:absolute;bottom:0;left:0;right:0;background:linear-gradient(transparent,rgba(30,20,7,0.6));padding:8px 10px;display:flex;justify-content:space-between;align-items:center">
                                    <span style="font-size:0.65rem;color:rgba(255,255,255,0.8)">Foto actual</span>
                                    <label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;font-size:0.68rem;font-weight:700;color:#fff">
                                        <input type="checkbox" id="borrar-foto-check" name="borrar_foto" value="1"
                                               style="width:13px;height:13px;accent-color:#A6375A;cursor:pointer"
                                               onchange="toggleBorrarFoto(this)">
                                        Eliminar foto
                                    </label>
                                </div>
                            </div>
                        @else
                            <div id="foto-actual" style="display:none"></div>
                        @endif

                        {{-- Drop zone (visible cuando no hay foto actual o se quiere reemplazar) --}}
                        <label id="foto-dropzone" for="foto-input"
                               style="display:{{ $producto->foto ? 'none' : 'flex' }};flex-direction:column;align-items:center;justify-content:center;gap:8px;height:110px;border:2px dashed #DDD0C0;border-radius:10px;cursor:pointer;background:#F5EFE6;transition:border-color 0.15s;overflow:hidden;position:relative">
                            <div id="dropzone-placeholder" style="display:flex;flex-direction:column;align-items:center;gap:5px;pointer-events:none">
                                <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="#C5B8A4" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/></svg>
                                <span style="font-size:0.72rem;color:#9B8C7A">{{ $producto->foto ? 'Reemplazar foto' : 'Toca para subir una foto' }}</span>
                                <span style="font-size:0.62rem;color:#C5B8A4">JPG, PNG · máx. 3 MB</span>
                            </div>
                            <img id="dropzone-preview" src="" alt="" style="display:none;position:absolute;inset:0;width:100%;height:100%;object-fit:cover">
                        </label>
                        <input type="file" id="foto-input" name="foto" accept="image/*" style="display:none" onchange="previsualizarFoto(this)">

                        <div id="foto-acciones" style="display:flex;gap:8px;margin-top:6px;align-items:center">
                            @if($producto->foto)
                                <button type="button" onclick="mostrarDropzone()"
                                        style="font-size:0.72rem;color:#4A3728;background:#F5EFE6;border:1.5px solid #DDD0C0;border-radius:6px;padding:4px 10px;cursor:pointer;font-family:'DM Sans',sans-serif">
                                    Cambiar foto
                                </button>
                            @endif
                            <button type="button" id="btn-quitar-nueva" onclick="quitarNueva()" style="display:none;font-size:0.72rem;color:#A6375A;background:none;border:none;cursor:pointer;font-family:'DM Sans',sans-serif">
                                × Quitar selección
                            </button>
                        </div>
                    </div>

                    <div style="display:flex;gap:0.75rem">
                        <div style="flex:0 0 80px">
                            <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Icono</label>
                            <input name="icono" id="icono-input" maxlength="4" value="{{ $producto->icono }}"
                                   style="width:100%;text-align:center;font-size:1.8rem;padding:7px 8px;border:1.5px solid #DDD0C0;border-radius:8px;background:#fff;outline:none"
                                   onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                            <div style="font-size:0.6rem;color:#9B8C7A;margin-top:3px;text-align:center">fallback</div>
                        </div>
                        <div style="flex:1">
                            <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Nombre <span style="color:#A6375A">*</span></label>
                            <input name="nombre" required value="{{ old('nombre', $producto->nombre) }}"
                                   style="width:100%;padding:9px 12px;border:1.5px solid #DDD0C0;border-radius:8px;background:#fff;font-size:0.88rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none"
                                   onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                        </div>
                    </div>

                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Precio (S/.) <span style="color:#A6375A">*</span></label>
                        <input name="precio" type="number" step="0.10" min="0" required value="{{ old('precio', $producto->precio) }}"
                               style="width:100%;padding:9px 12px;border:1.5px solid #DDD0C0;border-radius:8px;background:#fff;font-size:0.88rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>

                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Estado</label>
                        <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer;font-size:0.85rem;color:#4A3728">
                            <input type="checkbox" name="activo" value="1" {{ $producto->activo ? 'checked' : '' }}
                                   style="width:16px;height:16px;accent-color:#3E7155;cursor:pointer">
                            Producto activo (visible en tienda)
                        </label>
                    </div>

                    {{-- Emojis rápidos --}}
                    <div>
                        <p style="font-size:0.68rem;color:#9B8C7A;margin-bottom:5px">Emojis frecuentes</p>
                        <div style="display:flex;flex-wrap:wrap;gap:5px">
                            @foreach(['💧','🥤','🍺','🍻','☕','🧃','🧋','🍵','🥛','🍫','🍿','🥔','🥪','🍎','🍌','🍕','🌮','🍜','🥗','🍦','🍰','🎂','🛎️','🧴','🪥','🧹','🔑'] as $emoji)
                                <button type="button" onclick="document.getElementById('icono-input').value='{{ $emoji }}'"
                                        style="font-size:1.3rem;padding:3px 5px;background:#F5EFE6;border:1px solid #DDD0C0;border-radius:6px;cursor:pointer;line-height:1"
                                        onmouseover="this.style.background='#FEF9EC';this.style.borderColor='#B8935A'" onmouseout="this.style.background='#F5EFE6';this.style.borderColor='#DDD0C0'">{{ $emoji }}</button>
                            @endforeach
                        </div>
                    </div>

                    <div style="display:flex;gap:8px;justify-content:flex-end;padding-top:0.25rem">
                        <a href="{{ route('productos.index') }}"
                           style="padding:9px 18px;font-size:0.82rem;color:#4A3728;background:#F5EFE6;border:1.5px solid #DDD0C0;border-radius:8px;text-decoration:none;font-family:'DM Sans',sans-serif"
                           onmouseover="this.style.borderColor='#B8935A'" onmouseout="this.style.borderColor='#DDD0C0'">
                            Cancelar
                        </a>
                        <button type="submit" class="btn-primary" style="padding:9px 22px;font-size:0.82rem">
                            Guardar cambios
                        </button>
                    </div>

                </div>
            </form>
        </div>
    </div>

    <script>
        function previsualizarFoto(input) {
            if (!input.files?.length) return;
            const reader = new FileReader();
            reader.onload = e => {
                document.getElementById('dropzone-preview').src = e.target.result;
                document.getElementById('dropzone-preview').style.display = 'block';
                document.getElementById('dropzone-placeholder').style.display = 'none';
                document.getElementById('btn-quitar-nueva').style.display = 'inline';
                document.getElementById('foto-dropzone').style.borderStyle = 'solid';
                document.getElementById('foto-dropzone').style.borderColor = '#B8935A';
                // Uncheck "borrar foto" si estaban marcando eliminar
                const chk = document.getElementById('borrar-foto-check');
                if (chk) chk.checked = false;
            };
            reader.readAsDataURL(input.files[0]);
        }

        function quitarNueva() {
            document.getElementById('foto-input').value = '';
            document.getElementById('dropzone-preview').src = '';
            document.getElementById('dropzone-preview').style.display = 'none';
            document.getElementById('dropzone-placeholder').style.display = 'flex';
            document.getElementById('btn-quitar-nueva').style.display = 'none';
            document.getElementById('foto-dropzone').style.borderStyle = 'dashed';
            document.getElementById('foto-dropzone').style.borderColor = '#DDD0C0';
        }

        function mostrarDropzone() {
            document.getElementById('foto-dropzone').style.display = 'flex';
            // Uncheck borrar foto
            const chk = document.getElementById('borrar-foto-check');
            if (chk) chk.checked = false;
        }

        function toggleBorrarFoto(chk) {
            if (chk.checked) {
                // Ocultar dropzone y limpiar selección nueva
                document.getElementById('foto-dropzone').style.display = 'none';
                quitarNueva();
                // Tachar imagen actual
                const img = document.getElementById('preview-img');
                if (img) img.style.opacity = '0.35';
            } else {
                const img = document.getElementById('preview-img');
                if (img) img.style.opacity = '1';
            }
        }
    </script>

</x-app-layout>

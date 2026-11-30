<x-app-layout>

    <div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.5rem">
        <div>
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Productos</h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Catálogo de productos de la tienda</p>
        </div>
        <button onclick="abrirModal()" class="btn-primary" style="display:inline-flex;align-items:center;gap:6px">
            <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
            </svg>
            Nuevo producto
        </button>
    </div>

    @if(session('success'))
        <div class="flash-success">{{ session('success') }}</div>
    @endif

    {{-- Grid de productos --}}
    @if($productos->isEmpty())
        <div style="text-align:center;padding:4rem 1rem;background:#FDFAF5;border:1px dashed #DDD0C0;border-radius:0.875rem">
            <div style="font-size:2.5rem;margin-bottom:0.75rem">📦</div>
            <p style="font-size:1rem;font-weight:600;color:#4A3728">Sin productos</p>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:4px">Añade el primer producto del catálogo</p>
        </div>
    @else
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:0.875rem">
            @foreach($productos as $producto)
                <div style="background:#FDFAF5;border:1.5px solid {{ $producto->activo ? '#DDD0C0' : '#EDE3D4' }};border-radius:0.875rem;overflow:hidden;position:relative;opacity:{{ $producto->activo ? '1' : '0.55' }}">

                    {{-- Imagen o emoji --}}
                    @if($producto->foto)
                        <div style="height:120px;overflow:hidden;background:#EDE3D4">
                            <img src="{{ Storage::url($producto->foto) }}" alt="{{ $producto->nombre }}"
                                 style="width:100%;height:100%;object-fit:cover;display:block">
                        </div>
                    @else
                        <div style="height:88px;display:flex;align-items:center;justify-content:center;background:#F5EFE6">
                            <span style="font-size:2.6rem;line-height:1">{{ $producto->icono }}</span>
                        </div>
                    @endif

                    <div style="padding:0.75rem 0.875rem">
                        <div style="font-weight:700;color:#1E1407;font-size:0.88rem;margin-bottom:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $producto->nombre }}</div>
                        <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.1rem;font-weight:700;color:#B8935A">S/. {{ number_format($producto->precio, 2) }}</div>
                        @if(!$producto->activo)
                            <span style="font-size:0.62rem;font-weight:700;background:#EDE3D4;color:#9B8C7A;border-radius:999px;padding:2px 8px;display:inline-block;margin-top:4px">Inactivo</span>
                        @endif

                        <div style="display:flex;gap:5px;margin-top:0.625rem">
                            <a href="{{ route('productos.edit', $producto) }}"
                               style="flex:1;text-align:center;padding:5px 0;font-size:0.72rem;font-weight:600;color:#4A3728;background:#F5EFE6;border:1.5px solid #DDD0C0;border-radius:6px;text-decoration:none"
                               onmouseover="this.style.borderColor='#B8935A'" onmouseout="this.style.borderColor='#DDD0C0'">
                                Editar
                            </a>
                            <form action="{{ route('productos.destroy', $producto) }}" method="POST" style="flex:1"
                                  onsubmit="return confirm('¿Eliminar {{ addslashes($producto->nombre) }}?')">
                                @csrf @method('DELETE')
                                <button type="submit"
                                        style="width:100%;padding:5px 0;font-size:0.72rem;font-weight:600;color:#A6375A;background:none;border:1.5px solid #f0b3c7;border-radius:6px;cursor:pointer;font-family:'DM Sans',sans-serif"
                                        onmouseover="this.style.background='#fce4ec'" onmouseout="this.style.background='none'">
                                    Borrar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Modal: Nuevo producto --}}
    <div id="modal-overlay"
         onclick="if(event.target===this)cerrarModal()"
         style="display:none;position:fixed;inset:0;background:rgba(30,20,7,0.45);z-index:900;align-items:center;justify-content:center;padding:1rem">
        <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:1rem;width:100%;max-width:440px;padding:2rem;box-shadow:0 24px 48px rgba(30,20,7,0.18);max-height:90vh;overflow-y:auto">
            <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.4rem;font-weight:600;color:#1E1407;margin-bottom:1.5rem">Nuevo producto</h2>

            <form action="{{ route('productos.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div style="display:flex;flex-direction:column;gap:1rem">

                    {{-- Preview foto --}}
                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:6px">Foto del producto</label>
                        <label id="foto-label" for="foto-input"
                               style="display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;height:130px;border:2px dashed #DDD0C0;border-radius:10px;cursor:pointer;background:#F5EFE6;transition:border-color 0.15s;overflow:hidden;position:relative">
                            <div id="foto-placeholder" style="display:flex;flex-direction:column;align-items:center;gap:6px;pointer-events:none">
                                <svg width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="#C5B8A4" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/></svg>
                                <span style="font-size:0.72rem;color:#9B8C7A">Toca para subir una foto</span>
                                <span style="font-size:0.65rem;color:#C5B8A4">JPG, PNG · máx. 3 MB</span>
                            </div>
                            <img id="foto-preview" src="" alt="" style="display:none;position:absolute;inset:0;width:100%;height:100%;object-fit:cover">
                        </label>
                        <input type="file" id="foto-input" name="foto" accept="image/*" style="display:none" onchange="previsualizarFoto(this)">
                        <button type="button" id="btn-quitar-foto" onclick="quitarFoto()" style="display:none;margin-top:5px;font-size:0.72rem;color:#A6375A;background:none;border:none;cursor:pointer;font-family:'DM Sans',sans-serif">
                            × Quitar foto
                        </button>
                    </div>

                    <div style="display:flex;gap:0.75rem">
                        <div style="flex:0 0 72px">
                            <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Icono</label>
                            <input name="icono" id="icono-input" maxlength="4" placeholder="📦"
                                   style="width:100%;text-align:center;font-size:1.6rem;padding:7px 8px;border:1.5px solid #DDD0C0;border-radius:8px;background:#fff;font-family:'DM Sans',sans-serif;outline:none"
                                   onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                            <div style="font-size:0.6rem;color:#9B8C7A;margin-top:3px;text-align:center">fallback</div>
                        </div>
                        <div style="flex:1">
                            <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Nombre <span style="color:#A6375A">*</span></label>
                            <input name="nombre" required placeholder="Ej. Agua mineral"
                                   style="width:100%;padding:9px 12px;border:1.5px solid #DDD0C0;border-radius:8px;background:#fff;font-size:0.88rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none"
                                   onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                        </div>
                    </div>

                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Precio (S/.) <span style="color:#A6375A">*</span></label>
                        <input name="precio" type="number" step="0.10" min="0" required placeholder="0.00"
                               style="width:100%;padding:9px 12px;border:1.5px solid #DDD0C0;border-radius:8px;background:#fff;font-size:0.88rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>

                    {{-- Emojis rápidos --}}
                    <div>
                        <p style="font-size:0.68rem;color:#9B8C7A;margin-bottom:5px">Emojis frecuentes</p>
                        <div style="display:flex;flex-wrap:wrap;gap:5px">
                            @foreach(['💧','🥤','🍺','🍻','☕','🧃','🧋','🍵','🥛','🍫','🍿','🥔','🥪','🍎','🍌','🍕','🌮','🍜','🥗','🍦','🍰','🎂','🛎️','🧴','🪥','🧹','🔑'] as $emoji)
                                <button type="button" onclick="document.getElementById('icono-input').value='{{ $emoji }}'"
                                        style="font-size:1.3rem;padding:3px 5px;background:#F5EFE6;border:1px solid #DDD0C0;border-radius:6px;cursor:pointer;transition:all 0.1s;line-height:1"
                                        onmouseover="this.style.background='#FEF9EC';this.style.borderColor='#B8935A'" onmouseout="this.style.background='#F5EFE6';this.style.borderColor='#DDD0C0'">{{ $emoji }}</button>
                            @endforeach
                        </div>
                    </div>

                    <div style="display:flex;gap:8px;justify-content:flex-end;padding-top:0.5rem">
                        <button type="button" onclick="cerrarModal()"
                                style="padding:9px 18px;font-size:0.82rem;color:#4A3728;background:#F5EFE6;border:1.5px solid #DDD0C0;border-radius:8px;cursor:pointer;font-family:'DM Sans',sans-serif">
                            Cancelar
                        </button>
                        <button type="submit" class="btn-primary" style="padding:9px 22px;font-size:0.82rem">
                            Guardar
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        function abrirModal() {
            document.getElementById('modal-overlay').style.display = 'flex';
        }
        function cerrarModal() {
            document.getElementById('modal-overlay').style.display = 'none';
        }
        document.addEventListener('keydown', e => { if (e.key === 'Escape') cerrarModal(); });

        @if($errors->any())
            abrirModal();
        @endif

        function previsualizarFoto(input) {
            if (!input.files?.length) return;
            const reader = new FileReader();
            reader.onload = e => {
                document.getElementById('foto-preview').src    = e.target.result;
                document.getElementById('foto-preview').style.display = 'block';
                document.getElementById('foto-placeholder').style.display = 'none';
                document.getElementById('btn-quitar-foto').style.display = 'inline';
                document.getElementById('foto-label').style.borderStyle = 'solid';
                document.getElementById('foto-label').style.borderColor = '#B8935A';
            };
            reader.readAsDataURL(input.files[0]);
        }

        function quitarFoto() {
            document.getElementById('foto-input').value = '';
            document.getElementById('foto-preview').src = '';
            document.getElementById('foto-preview').style.display = 'none';
            document.getElementById('foto-placeholder').style.display = 'flex';
            document.getElementById('btn-quitar-foto').style.display = 'none';
            document.getElementById('foto-label').style.borderStyle = 'dashed';
            document.getElementById('foto-label').style.borderColor = '#DDD0C0';
        }
    </script>

</x-app-layout>

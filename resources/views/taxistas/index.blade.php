<x-app-layout>

    <div style="margin-bottom:1.5rem;display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:0.75rem">
        <div>
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Registro de taxistas</h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Gestiona los taxistas y consulta el historial de comisiones pagadas.</p>
        </div>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;align-items:center">
            <a href="{{ route('taxistas.solicitudes') }}"
               style="padding:8px 14px;background:#FDF0F4;color:#7a1a35;border:1.5px solid #f5bfcc;border-radius:7px;font-size:0.8rem;font-weight:700;text-decoration:none;display:flex;align-items:center;gap:6px">
                <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                Solicitudes
                @php
                    $pendientesCount = \App\Models\ReservaTaxista::where('empresa_id', Auth::user()->empresa_id)->where('estado','pendiente')->count();
                @endphp
                @if($pendientesCount > 0)
                <span style="background:#A6375A;color:white;border-radius:999px;font-size:0.62rem;padding:1px 6px;min-width:18px;text-align:center">{{ $pendientesCount }}</span>
                @endif
            </a>
            <button onclick="toggleQR()"
                    style="padding:8px 16px;background:#F5EFE6;color:#4A3728;border:1.5px solid #DDD0C0;border-radius:7px;font-size:0.8rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;display:flex;align-items:center;gap:6px">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h.01M14 18h.01M18 14h.01M18 18h.01M18 21h.01M21 18h.01M21 21h.01"/></svg>
                QR de registro
            </button>
            <button onclick="document.getElementById('form-nuevo').style.display = document.getElementById('form-nuevo').style.display === 'none' ? 'block' : 'none'"
                    style="padding:8px 18px;background:#3E7155;color:#fff;border:none;border-radius:7px;font-size:0.8rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif">
                + Nuevo taxista
            </button>
        </div>
    </div>

    {{-- Panel QR --}}
    <div id="panel-qr" style="display:none;margin-bottom:1.5rem">
        <div class="g-card" style="padding:1.5rem">
            <div style="display:flex;align-items:flex-start;gap:2rem;flex-wrap:wrap">
                {{-- QR --}}
                <div style="text-align:center">
                    <div id="qrcode" style="display:inline-block;padding:12px;background:white;border:1.5px solid #DDD0C0;border-radius:10px"></div>
                    <div style="margin-top:0.5rem;font-size:0.68rem;color:#9B8C7A">Escanear para registrarse</div>
                </div>
                {{-- Info --}}
                <div style="flex:1;min-width:220px">
                    <div style="font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.07em;margin-bottom:0.5rem">Enlace de registro</div>
                    <div style="font-size:0.78rem;color:#4A3728;word-break:break-all;background:#F5EFE6;padding:8px 10px;border-radius:6px;font-family:monospace;margin-bottom:0.75rem" id="url-registro"></div>
                    <div style="display:flex;gap:0.5rem;flex-wrap:wrap">
                        <button onclick="copiarUrl()"
                                style="padding:7px 14px;background:#3E7155;color:white;border:none;border-radius:7px;font-size:0.78rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif">
                            Copiar enlace
                        </button>
                        <a id="link-registro" href="#" target="_blank"
                           style="padding:7px 14px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:0.78rem;font-weight:700;color:#4A3728;text-decoration:none;display:inline-flex;align-items:center;gap:4px">
                            Abrir
                            <svg width="11" height="11" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6M15 3h6m0 0v6m0-6L10 14"/></svg>
                        </a>
                    </div>
                    <p style="margin-top:1rem;font-size:0.72rem;color:#9B8C7A;line-height:1.5">
                        Muestra este código a los taxistas colaboradores para que puedan registrar sus datos directamente desde su celular.
                    </p>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="flash-success" style="margin-bottom:1rem">{{ session('success') }}</div>
    @endif

    {{-- Formulario nuevo taxista --}}
    <div id="form-nuevo" style="display:none;margin-bottom:1.5rem">
        <div class="g-card" style="padding:1.25rem">
            <div style="font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.07em;margin-bottom:0.875rem">Nuevo taxista</div>
            <form action="{{ route('taxistas.store') }}" method="POST">
                @csrf
                <div style="display:flex;flex-wrap:wrap;gap:0.75rem;align-items:end">
                    <div style="flex:2;min-width:160px">
                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Nombre <span style="color:#A6375A">*</span></label>
                        <input type="text" name="nombre" required maxlength="100" placeholder="Nombre completo"
                               style="width:100%;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none;box-sizing:border-box"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>
                    <div style="flex:1;min-width:110px">
                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">DNI</label>
                        <input type="text" name="dni" maxlength="20" placeholder="12345678"
                               style="width:100%;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none;box-sizing:border-box"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>
                    <div style="flex:1;min-width:110px">
                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Placa</label>
                        <input type="text" name="placa" maxlength="20" placeholder="ABC-123"
                               style="width:100%;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none;box-sizing:border-box"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>
                    <div style="flex:1;min-width:130px">
                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">WhatsApp</label>
                        <input type="text" name="whatsapp" maxlength="30" placeholder="+51 999 000 000"
                               style="width:100%;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none;box-sizing:border-box"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>
                    <div style="flex:1;min-width:130px">
                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Yape</label>
                        <input type="text" name="yape" maxlength="30" placeholder="+51 999 000 000"
                               style="width:100%;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none;box-sizing:border-box"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>
                    <div>
                        <button type="submit"
                                style="padding:8px 20px;background:#3E7155;color:#fff;border:none;border-radius:7px;font-size:0.82rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif"
                                onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
                            Guardar
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Tabla de taxistas --}}
    @if($taxistas->isEmpty())
        <p style="font-size:0.82rem;color:#9B8C7A;font-style:italic">No hay taxistas registrados aún.</p>
    @else
    <div class="g-card" style="overflow:hidden">
        <table class="g-table">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>DNI</th>
                    <th>Placa</th>
                    <th>WhatsApp</th>
                    <th>Yape</th>
                    <th style="text-align:right">Total comisiones</th>
                    <th style="text-align:center">Portal</th>
                    <th style="width:120px"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($taxistas as $tx)
                <tr>
                    <td>
                        <span style="font-weight:700;color:#1E1407">{{ $tx->nombre }}</span>
                    </td>
                    <td style="color:#4A3728;font-size:0.82rem">{{ $tx->dni ?: '—' }}</td>
                    <td>
                        @if($tx->placa)
                        <span style="font-size:0.72rem;font-weight:700;padding:2px 8px;border-radius:999px;background:#fef4cc;color:#7a5800;border:1px solid #e8d580">{{ $tx->placa }}</span>
                        @else
                        <span style="color:#9B8C7A">—</span>
                        @endif
                    </td>
                    <td style="font-size:0.82rem;color:#4A3728">{{ $tx->whatsapp ?: '—' }}</td>
                    <td style="font-size:0.82rem;color:#4A3728">{{ $tx->yape ?: '—' }}</td>
                    <td style="text-align:right;font-weight:700;color:#8c2240">
                        S/. {{ number_format($tx->total_comisiones ?? 0, 2) }}
                    </td>
                    <td style="text-align:center">
                        @if($tx->token)
                        <a href="{{ route('taxistas.portal', $tx->token) }}" target="_blank"
                           title="Abrir portal de {{ $tx->nombre }}"
                           style="display:inline-flex;align-items:center;justify-content:center;padding:4px 8px;background:#F5EFE6;border:1px solid #DDD0C0;border-radius:6px;color:#4A3728;text-decoration:none;font-size:0.7rem;font-weight:700;gap:3px"
                           onmouseover="this.style.background='#EDE3D4'" onmouseout="this.style.background='#F5EFE6'">
                            <svg width="10" height="10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6M15 3h6m0 0v6m0-6L10 14"/></svg>
                            Ver
                        </a>
                        @else
                        <span style="color:#9B8C7A;font-size:0.7rem">—</span>
                        @endif
                    </td>
                    <td style="text-align:right">
                        <div style="display:flex;gap:6px;justify-content:flex-end;align-items:center">
                            <a href="{{ route('taxistas.comisiones', $tx) }}"
                               style="font-size:0.72rem;font-weight:700;color:#1a3d6e;text-decoration:none;padding:3px 8px;border:1px solid #c5d8f0;border-radius:5px;background:#f0f5fc"
                               onmouseover="this.style.background='#d4e6f7'" onmouseout="this.style.background='#f0f5fc'">
                                Ver comisiones
                            </a>
                            <button onclick="toggleEdit({{ $tx->id }})"
                                    style="font-size:0.72rem;color:#9B8C7A;background:none;border:none;cursor:pointer;padding:3px 6px;border-radius:4px"
                                    onmouseover="this.style.background='#EDE3D4'" onmouseout="this.style.background='none'">Editar</button>
                            <form action="{{ route('taxistas.destroy', $tx) }}" method="POST" onsubmit="return confirm('¿Eliminar a {{ addslashes($tx->nombre) }}?')">
                                @csrf @method('DELETE')
                                <button type="submit"
                                        style="font-size:0.72rem;color:#A6375A;background:none;border:none;cursor:pointer;padding:3px 6px;border-radius:4px"
                                        onmouseover="this.style.background='#fce4ec'" onmouseout="this.style.background='none'">×</button>
                            </form>
                        </div>
                    </td>
                </tr>
                {{-- Fila de edición inline --}}
                <tr id="edit-row-{{ $tx->id }}" style="display:none;background:#FDFAF5">
                    <td colspan="8" style="padding:0.75rem 1rem">
                        <form action="{{ route('taxistas.update', $tx) }}" method="POST">
                            @csrf @method('PUT')
                            <div style="display:flex;flex-wrap:wrap;gap:0.75rem;align-items:end">
                                <div style="flex:2;min-width:140px">
                                    <input type="text" name="nombre" value="{{ $tx->nombre }}" required maxlength="100"
                                           style="width:100%;padding:7px 10px;border:1.5px solid #B8935A;border-radius:7px;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;background:#fff;box-sizing:border-box">
                                </div>
                                <div style="flex:1;min-width:100px">
                                    <input type="text" name="dni" value="{{ $tx->dni }}" maxlength="20" placeholder="DNI"
                                           style="width:100%;padding:7px 10px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;background:#fff;box-sizing:border-box">
                                </div>
                                <div style="flex:1;min-width:100px">
                                    <input type="text" name="placa" value="{{ $tx->placa }}" maxlength="20" placeholder="Placa"
                                           style="width:100%;padding:7px 10px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;background:#fff;box-sizing:border-box">
                                </div>
                                <div style="flex:1;min-width:120px">
                                    <input type="text" name="whatsapp" value="{{ $tx->whatsapp }}" maxlength="30" placeholder="WhatsApp"
                                           style="width:100%;padding:7px 10px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;background:#fff;box-sizing:border-box">
                                </div>
                                <div style="flex:1;min-width:120px">
                                    <input type="text" name="yape" value="{{ $tx->yape }}" maxlength="30" placeholder="Yape"
                                           style="width:100%;padding:7px 10px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;background:#fff;box-sizing:border-box">
                                </div>
                                <div style="display:flex;gap:6px">
                                    <button type="submit"
                                            style="padding:7px 16px;background:#3E7155;color:#fff;border:none;border-radius:7px;font-size:0.78rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif">
                                        Guardar
                                    </button>
                                    <button type="button" onclick="toggleEdit({{ $tx->id }})"
                                            style="padding:7px 12px;background:none;border:1px solid #DDD0C0;border-radius:7px;font-size:0.78rem;color:#9B8C7A;cursor:pointer;font-family:'DM Sans',sans-serif">
                                        Cancelar
                                    </button>
                                </div>
                            </div>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        function toggleEdit(id) {
            const row = document.getElementById('edit-row-' + id);
            row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
        }

        const URL_REGISTRO = '{{ route('taxistas.registroPublico', Auth::user()->empresa_id) }}';
        let qrGenerado = false;

        function toggleQR() {
            const panel = document.getElementById('panel-qr');
            const visible = panel.style.display !== 'none';
            panel.style.display = visible ? 'none' : 'block';

            if (!visible && !qrGenerado) {
                document.getElementById('url-registro').textContent = URL_REGISTRO;
                document.getElementById('link-registro').href = URL_REGISTRO;
                new QRCode(document.getElementById('qrcode'), {
                    text: URL_REGISTRO,
                    width: 180,
                    height: 180,
                    colorDark: '#1E1407',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M,
                });
                qrGenerado = true;
            }
        }

        function copiarUrl() {
            navigator.clipboard.writeText(URL_REGISTRO).then(() => {
                const btn = event.target;
                const orig = btn.textContent;
                btn.textContent = '¡Copiado!';
                btn.style.background = '#1e5c38';
                setTimeout(() => { btn.textContent = orig; btn.style.background = '#3E7155'; }, 2000);
            });
        }
    </script>

</x-app-layout>
{{-- resources/views/usuarios/index.blade.php --}}
<x-app-layout>

    <div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.5rem">
        <div>
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Usuarios</h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Gestión de accesos y roles del sistema</p>
        </div>
        <a href="{{ route('usuarios.create') }}"
           class="btn-primary"
           style="display:inline-flex;align-items:center;gap:6px;text-decoration:none">
            <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
            </svg>
            Nuevo usuario
        </a>
    </div>

    @if(session('success'))
        <div class="flash-success">{{ session('success') }}</div>
    @endif

    <div class="g-card" style="overflow:hidden">
        <table class="g-table">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Email</th>
                    <th>Rol</th>
                    <th style="text-align:right;width:80px">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($usuarios as $usuario)
                    @php
                        $rolStyles = match($usuario->rol) {
                            'admin'         => ['bg'=>'#fce4ec','color'=>'#8c2240','border'=>'#f0b3c7'],
                            'recepcionista' => ['bg'=>'#d4e6f7','color'=>'#1a3d6e','border'=>'#a8cff0'],
                            'empleado'      => ['bg'=>'#d6f0e2','color'=>'#1e5c38','border'=>'#b0ddc4'],
                            'limpieza'      => ['bg'=>'#fef4cc','color'=>'#7a5800','border'=>'#E8D5A0'],
                            'casallama'     => ['bg'=>'#EAF1E4','color'=>'#3E5B2F','border'=>'#b0ddc4'],
                            default         => ['bg'=>'#EDE3D4','color'=>'#4A3728','border'=>'#DDD0C0'],
                        };
                    @endphp
                    <tr>
                        <td style="font-weight:600;color:#1E1407">{{ $usuario->nombre }}</td>
                        <td style="color:#9B8C7A;font-size:0.82rem">{{ $usuario->email }}</td>
                        <td>
                            <span style="font-size:0.68rem;font-weight:700;padding:3px 10px;border-radius:999px;background:{{ $rolStyles['bg'] }};color:{{ $rolStyles['color'] }};border:1px solid {{ $rolStyles['border'] }};text-transform:capitalize">
                                {{ $usuario->rol }}
                            </span>
                        </td>
                        <td style="text-align:right;position:relative">
                            <div class="acciones-wrap" style="position:relative;display:inline-block">
                                <button onclick="toggleMenu(this)"
                                        style="background:#F5EFE6;border:1.5px solid #DDD0C0;border-radius:6px;padding:5px 10px;cursor:pointer;font-size:0.78rem;font-weight:600;color:#4A3728;font-family:'DM Sans',sans-serif;display:inline-flex;align-items:center;gap:5px;transition:all 0.15s"
                                        onmouseover="this.style.borderColor='#B8935A';this.style.color='#B8935A'"
                                        onmouseout="if(!this.dataset.open){this.style.borderColor='#DDD0C0';this.style.color='#4A3728'}">
                                    Acciones
                                    <svg width="11" height="11" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M2 4l4 4 4-4"/>
                                    </svg>
                                </button>
                                <div class="acciones-menu"
                                     style="display:none;position:fixed;background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:8px;box-shadow:0 8px 24px rgba(30,20,7,0.12);min-width:140px;z-index:999;overflow:hidden">
                                    <a href="{{ route('usuarios.edit', $usuario) }}"
                                       style="display:flex;align-items:center;gap:8px;padding:9px 14px;font-size:0.82rem;font-weight:500;color:#4A3728;text-decoration:none;transition:background 0.12s"
                                       onmouseover="this.style.background='#F5EFE6'" onmouseout="this.style.background=''">
                                        <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="#9B8C7A" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z"/>
                                        </svg>
                                        Editar
                                    </a>
                                    <button type="button"
                                            onclick="abrirModalPassword({{ $usuario->id }}, '{{ addslashes($usuario->nombre) }}')"
                                            style="width:100%;display:flex;align-items:center;gap:8px;padding:9px 14px;font-size:0.82rem;font-weight:500;color:#4A3728;background:none;border:none;cursor:pointer;font-family:'DM Sans',sans-serif;transition:background 0.12s;text-align:left"
                                            onmouseover="this.style.background='#F5EFE6'" onmouseout="this.style.background=''">
                                        <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="#9B8C7A" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/>
                                        </svg>
                                        Contraseña
                                    </button>
                                    <form action="{{ route('usuarios.duplicar', $usuario) }}" method="POST" style="margin:0">
                                        @csrf
                                        <button type="submit"
                                                style="width:100%;display:flex;align-items:center;gap:8px;padding:9px 14px;font-size:0.82rem;font-weight:500;color:#4A3728;background:none;border:none;cursor:pointer;font-family:'DM Sans',sans-serif;transition:background 0.12s;text-align:left"
                                                onmouseover="this.style.background='#F5EFE6'" onmouseout="this.style.background=''">
                                            <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="#9B8C7A" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75"/>
                                            </svg>
                                            Duplicar
                                        </button>
                                    </form>
                                    <div style="height:1px;background:#EDE3D4;margin:2px 0"></div>
                                    <form action="{{ route('usuarios.destroy', $usuario) }}" method="POST" style="margin:0"
                                          onsubmit="return confirm('¿Eliminar al usuario {{ $usuario->nombre }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                style="width:100%;display:flex;align-items:center;gap:8px;padding:9px 14px;font-size:0.82rem;font-weight:500;color:#A6375A;background:none;border:none;cursor:pointer;font-family:'DM Sans',sans-serif;transition:background 0.12s;text-align:left"
                                                onmouseover="this.style.background='#fce4ec'" onmouseout="this.style.background=''">
                                            <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="#A6375A" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/>
                                            </svg>
                                            Eliminar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align:center;padding:3rem;color:#9B8C7A;font-style:italic">
                            No hay usuarios registrados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Modal cambio de contraseña --}}
    <div id="modal-password"
         style="display:none;position:fixed;inset:0;background:rgba(30,20,7,0.45);z-index:1000;align-items:center;justify-content:center">
        <div style="background:#FDFAF5;border-radius:1rem;padding:1.75rem;width:100%;max-width:380px;box-shadow:0 20px 60px rgba(30,20,7,0.2);margin:1rem">
            <div style="margin-bottom:1.25rem">
                <div style="font-size:0.72rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:2px">Cambiar contraseña</div>
                <div id="modal-password-nombre" style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.3rem;font-weight:700;color:#1E1407"></div>
            </div>
            <form id="modal-password-form" method="POST">
                @csrf
                <div style="margin-bottom:0.875rem">
                    <label style="display:block;font-size:0.72rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:5px">Nueva contraseña</label>
                    <input type="password" name="password" id="mp-pass" required minlength="6"
                           placeholder="Mínimo 6 caracteres"
                           style="width:100%;border:1.5px solid #DDD0C0;border-radius:8px;padding:10px 12px;font-size:0.9rem;color:#1E1407;background:#fff;font-family:'DM Sans',sans-serif;box-sizing:border-box">
                </div>
                <div style="margin-bottom:1.25rem">
                    <label style="display:block;font-size:0.72rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:5px">Confirmar contraseña</label>
                    <input type="password" name="password_confirmation" id="mp-pass2" required
                           placeholder="Repite la contraseña"
                           style="width:100%;border:1.5px solid #DDD0C0;border-radius:8px;padding:10px 12px;font-size:0.9rem;color:#1E1407;background:#fff;font-family:'DM Sans',sans-serif;box-sizing:border-box">
                    <div id="mp-error" style="display:none;font-size:0.72rem;color:#8c2240;margin-top:4px">Las contraseñas no coinciden.</div>
                </div>
                <div style="display:flex;gap:8px">
                    <button type="submit"
                            style="flex:1;background:#3E7155;color:#fff;font-size:0.875rem;font-weight:700;padding:11px;border-radius:8px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif"
                            onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
                        Guardar
                    </button>
                    <button type="button" onclick="cerrarModalPassword()"
                            style="flex:1;background:#EDE3D4;color:#4A3728;font-size:0.875rem;font-weight:500;padding:11px;border-radius:8px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif">
                        Cancelar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function abrirModalPassword(id, nombre) {
            document.getElementById('modal-password-nombre').textContent = nombre;
            document.getElementById('modal-password-form').action = '/usuarios/' + id + '/password';
            document.getElementById('mp-pass').value = '';
            document.getElementById('mp-pass2').value = '';
            document.getElementById('mp-error').style.display = 'none';
            const modal = document.getElementById('modal-password');
            modal.style.display = 'flex';
            document.getElementById('mp-pass').focus();
            // Cerrar menú desplegable
            document.querySelectorAll('.acciones-menu').forEach(m => m.style.display = 'none');
        }

        function cerrarModalPassword() {
            document.getElementById('modal-password').style.display = 'none';
        }

        document.getElementById('modal-password-form').addEventListener('submit', function(e) {
            const p1 = document.getElementById('mp-pass').value;
            const p2 = document.getElementById('mp-pass2').value;
            if (p1 !== p2) {
                e.preventDefault();
                document.getElementById('mp-error').style.display = 'block';
            }
        });

        document.getElementById('modal-password').addEventListener('click', function(e) {
            if (e.target === this) cerrarModalPassword();
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') cerrarModalPassword();
        });

        function toggleMenu(btn) {
            const menu = btn.nextElementSibling;
            const isOpen = menu.style.display === 'block';

            document.querySelectorAll('.acciones-menu').forEach(m => m.style.display = 'none');
            document.querySelectorAll('[data-open]').forEach(b => {
                delete b.dataset.open;
                b.style.borderColor = '#DDD0C0';
                b.style.color = '#4A3728';
            });

            if (!isOpen) {
                menu.style.visibility = 'hidden';
                menu.style.display = 'block';
                menu.style.top = '0px';
                menu.style.left = '0px';
                const menuH = menu.offsetHeight;
                const menuW = menu.offsetWidth;
                menu.style.visibility = '';

                const rect = btn.getBoundingClientRect();
                const top = (window.innerHeight - rect.bottom) >= menuH
                    ? rect.bottom + 4
                    : rect.top - menuH - 4;

                menu.style.top  = top + 'px';
                menu.style.left = (rect.right - menuW) + 'px';

                btn.dataset.open = '1';
                btn.style.borderColor = '#B8935A';
                btn.style.color = '#B8935A';
            }
        }

        document.addEventListener('click', function(e) {
            if (!e.target.closest('.acciones-wrap')) {
                document.querySelectorAll('.acciones-menu').forEach(m => m.style.display = 'none');
                document.querySelectorAll('[data-open]').forEach(b => {
                    delete b.dataset.open;
                    b.style.borderColor = '#DDD0C0';
                    b.style.color = '#4A3728';
                });
            }
        });
    </script>

</x-app-layout>

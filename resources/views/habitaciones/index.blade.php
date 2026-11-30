<x-app-layout>

    @php
        $tipoConfig = [
            'estandar'   => ['label' => 'Estándar',   'color' => '#7C5C3E', 'bg' => '#F5E6D3', 'border' => '#D4A97A', 'dot' => '#C4845A'],
            'doble_2_1'  => ['label' => 'Doble 2+1',  'color' => '#5C3A1E', 'bg' => '#F5EAD6', 'border' => '#D4AA6E', 'dot' => '#B8935A'],
            'doble_2_2'  => ['label' => 'Doble 2+2',  'color' => '#1E2F5C', 'bg' => '#D6DEFF', 'border' => '#8FA5E8', 'dot' => '#4466CC'],
            'doble'      => ['label' => 'Doble',      'color' => '#5C3A1E', 'bg' => '#F5EAD6', 'border' => '#D4AA6E', 'dot' => '#B8935A'],
        ];

        $tiposPresentes = $habitaciones->pluck('tipo')->unique()->filter()->values();
    @endphp

    <div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.5rem">
        <div>
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Habitaciones</h1>
            @if(Auth::user()->rol !== 'recepcionista')
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Arrastra las filas para cambiar el orden</p>
            @endif
        </div>
        @if(Auth::user()->rol !== 'recepcionista')
        <a href="{{ route('habitaciones.create') }}"
           class="btn-primary"
           style="display:inline-flex;align-items:center;gap:6px;text-decoration:none">
            <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
            </svg>
            Nueva habitación
        </a>
        @endif
    </div>

    @if(session('success'))
        <div class="flash-success">{{ session('success') }}</div>
    @endif

    @if($habitaciones->count() > 0)

        {{-- FILTRO POR TIPO --}}
        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:1.25rem;align-items:center">
            <span style="font-size:0.75rem;font-weight:600;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.08em;margin-right:4px">Tipo</span>
            <button onclick="filtrar('todos')" id="filtro-todos"
                style="display:inline-flex;align-items:center;gap:6px;padding:5px 14px;border-radius:999px;border:1.5px solid #6F7D5C;background:#6F7D5C;color:#fff;font-size:0.78rem;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif;transition:all 0.15s">
                Todos
                <span style="background:rgba(255,255,255,0.25);border-radius:999px;padding:1px 7px;font-size:0.72rem;font-weight:700" id="count-todos">{{ $habitaciones->count() }}</span>
            </button>
            @foreach($tiposPresentes as $tipo)
                @php $cfg = $tipoConfig[$tipo] ?? ['label'=>ucfirst($tipo),'color'=>'#4A3728','bg'=>'#EDE3D4','border'=>'#DDD0C0','dot'=>'#9B8C7A']; @endphp
                <button onclick="filtrar('{{ $tipo }}')" id="filtro-{{ $tipo }}"
                    data-tipo="{{ $tipo }}"
                    style="display:inline-flex;align-items:center;gap:6px;padding:5px 14px;border-radius:999px;border:1.5px solid {{ $cfg['border'] }};background:#fff;color:{{ $cfg['color'] }};font-size:0.78rem;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif;transition:all 0.15s">
                    <span style="width:7px;height:7px;border-radius:50%;background:{{ $cfg['dot'] }};flex-shrink:0"></span>
                    {{ $cfg['label'] }}
                    <span style="background:{{ $cfg['bg'] }};border-radius:999px;padding:1px 7px;font-size:0.72rem;font-weight:700;color:{{ $cfg['color'] }}" id="count-{{ $tipo }}">
                        {{ $habitaciones->where('tipo', $tipo)->count() }}
                    </span>
                </button>
            @endforeach
        </div>

        <div class="g-card" style="overflow:hidden">
            <table class="g-table" style="min-width:100%">
                <thead>
                    <tr>
                        @if(Auth::user()->rol !== 'recepcionista')<th style="width:32px"></th>@endif
                        <th>Hab.</th>
                        <th>Tipo</th>
                        <th>Estado</th>
                        <th>Precio / noche</th>
                        <th>Precio / taxi</th>
                        <th>Precio / hora</th>
                        @if(Auth::user()->rol !== 'recepcionista')
                        <th style="text-align:right;width:80px">Acciones</th>
                        @endif
                    </tr>
                </thead>
                <tbody id="sortable-rows">
                    @foreach($habitaciones as $habitacion)
                        @php
                            $estadoStyles = match($habitacion->estado) {
                                'disponible'    => ['bg'=>'#d6f0e2','color'=>'#1e5c38','border'=>'#b0ddc4', 'label'=>'Disponible'],
                                'ocupada'       => ['bg'=>'#fce4ec','color'=>'#8c2240','border'=>'#f0b3c7', 'label'=>'Ocupada'],
                                'mantenimiento' => ['bg'=>'#fef4cc','color'=>'#7a5800','border'=>'#E8D5A0', 'label'=>'Mantenimiento'],
                                'no_disponible' => ['bg'=>'#EDE3D4','color'=>'#4A3728','border'=>'#DDD0C0', 'label'=>'No disponible'],
                                default         => ['bg'=>'#EDE3D4','color'=>'#4A3728','border'=>'#DDD0C0', 'label'=>ucfirst($habitacion->estado)],
                            };
                            $tipoCfg = $tipoConfig[$habitacion->tipo] ?? ['label'=>ucfirst(str_replace('_',' ',$habitacion->tipo)),'color'=>'#4A3728','bg'=>'#EDE3D4','border'=>'#DDD0C0','dot'=>'#9B8C7A'];
                        @endphp
                        <tr data-id="{{ $habitacion->id }}" data-tipo="{{ $habitacion->tipo }}" style="cursor:default">
                            @if(Auth::user()->rol !== 'recepcionista')
                            <td style="width:32px;padding:0 8px;text-align:center">
                                <span class="drag-handle" title="Arrastrar para reordenar"
                                      style="display:inline-flex;align-items:center;justify-content:center;color:#DDD0C0;cursor:grab;padding:4px;border-radius:4px;transition:color 0.15s"
                                      onmouseover="this.style.color='#B8935A'" onmouseout="this.style.color='#DDD0C0'">
                                    <svg width="14" height="14" viewBox="0 0 14 14" fill="currentColor">
                                        <circle cx="4" cy="3" r="1.2"/><circle cx="10" cy="3" r="1.2"/>
                                        <circle cx="4" cy="7" r="1.2"/><circle cx="10" cy="7" r="1.2"/>
                                        <circle cx="4" cy="11" r="1.2"/><circle cx="10" cy="11" r="1.2"/>
                                    </svg>
                                </span>
                            </td>
                            @endif
                            <td>
                                <a href="{{ route('habitaciones.historial', $habitacion) }}" title="Ver el historial de la habitación"
                                   style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.15rem;font-weight:700;color:#1E1407;text-decoration:none;border-bottom:1px dashed #C5B8A4">{{ $habitacion->numero }}</a>
                            </td>
                            <td>
                                <span style="display:inline-flex;align-items:center;gap:6px;padding:4px 11px;border-radius:999px;border:1.5px solid {{ $tipoCfg['border'] }};background:{{ $tipoCfg['bg'] }};color:{{ $tipoCfg['color'] }};font-size:0.75rem;font-weight:700;letter-spacing:0.01em;white-space:nowrap">
                                    <span style="width:6px;height:6px;border-radius:50%;background:{{ $tipoCfg['dot'] }};flex-shrink:0"></span>
                                    {{ $tipoCfg['label'] }}
                                </span>
                            </td>
                            <td>
                                <span style="font-size:0.68rem;font-weight:700;padding:3px 10px;border-radius:999px;background:{{ $estadoStyles['bg'] }};color:{{ $estadoStyles['color'] }};border:1px solid {{ $estadoStyles['border'] }}">
                                    {{ $estadoStyles['label'] }}
                                </span>
                            </td>
                            <td style="font-weight:600;color:#4A3728">S/. {{ number_format($habitacion->precio_noche, 2) }}</td>
                            <td style="color:#9B8C7A">
                                @if($habitacion->precio_taxi)
                                    S/. {{ number_format($habitacion->precio_taxi, 2) }}
                                @else
                                    <span style="color:#DDD0C0">—</span>
                                @endif
                            </td>
                            <td style="color:#9B8C7A">
                                @if($habitacion->precio_hora)
                                    S/. {{ number_format($habitacion->precio_hora, 2) }}
                                @else
                                    <span style="color:#DDD0C0">—</span>
                                @endif
                            </td>
                            @if(Auth::user()->rol !== 'recepcionista')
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
                                        <a href="{{ route('habitaciones.edit', $habitacion) }}"
                                           style="display:flex;align-items:center;gap:8px;padding:9px 14px;font-size:0.82rem;font-weight:500;color:#4A3728;text-decoration:none;transition:background 0.12s"
                                           onmouseover="this.style.background='#F5EFE6'" onmouseout="this.style.background=''">
                                            <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="#9B8C7A" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z"/>
                                            </svg>
                                            Editar
                                        </a>
                                        <form action="{{ route('habitaciones.duplicar', $habitacion) }}" method="POST" style="margin:0">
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
                                        <form action="{{ route('habitaciones.destroy', $habitacion) }}" method="POST" style="margin:0"
                                              onsubmit="return confirm('¿Eliminar habitación {{ $habitacion->numero }}?')">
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
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{-- Sin resultados para el filtro --}}
            <div id="empty-filter" style="display:none;text-align:center;padding:2.5rem 1rem;color:#9B8C7A;font-size:0.88rem">
                No hay habitaciones de ese tipo
            </div>
        </div>

        <div id="orden-toast"
             style="display:none;position:fixed;bottom:1.5rem;right:1.5rem;background:#3E7155;color:#fff;font-size:0.82rem;font-weight:600;padding:10px 18px;border-radius:8px;box-shadow:0 4px 16px rgba(30,20,7,0.18);font-family:'DM Sans',sans-serif;z-index:999;transition:opacity 0.3s">
            ✓ Orden guardado
        </div>

    @else
        <div style="text-align:center;padding:4rem 1rem;background:#FDFAF5;border:1px dashed #DDD0C0;border-radius:0.875rem">
            <div style="width:56px;height:56px;background:#EDE3D4;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem">
                <svg width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="#9B8C7A" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75"/>
                </svg>
            </div>
            <p style="font-size:1rem;font-weight:600;color:#4A3728">Sin habitaciones</p>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:4px">Crea la primera habitación del hotel</p>
        </div>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.3/Sortable.min.js"></script>
    <script>
        // ── Filtro ──────────────────────────────────────────────
        let filtroActivo = 'todos';

        function filtrar(tipo) {
            filtroActivo = tipo;
            const rows = document.querySelectorAll('#sortable-rows tr[data-tipo]');
            let visible = 0;

            rows.forEach(row => {
                const match = tipo === 'todos' || row.dataset.tipo === tipo;
                row.style.display = match ? '' : 'none';
                if (match) visible++;
            });

            document.getElementById('empty-filter').style.display = visible === 0 ? 'block' : 'none';

            // Actualizar estilos de botones
            document.querySelectorAll('[id^="filtro-"]').forEach(btn => {
                const isActive = btn.id === 'filtro-' + tipo;
                if (btn.id === 'filtro-todos') {
                    btn.style.background = isActive ? '#6F7D5C' : '#fff';
                    btn.style.color      = isActive ? '#fff'     : '#4A3728';
                    btn.style.borderColor= isActive ? '#6F7D5C'  : '#DDD0C0';
                } else {
                    const dotColor = btn.querySelector('span')?.style.background || '#9B8C7A';
                    btn.style.background = isActive ? btn.dataset.bg || '#EDE3D4' : '#fff';
                    btn.style.fontWeight = isActive ? '700' : '600';
                    btn.style.boxShadow  = isActive ? 'inset 0 0 0 1px currentColor' : 'none';
                }
            });
        }

        // Guardar bg en dataset para usarlo al activar
        document.querySelectorAll('[id^="filtro-"]:not(#filtro-todos)').forEach(btn => {
            const tipo = btn.dataset.tipo;
            const styles = {
                'estandar':   '#F5E6D3',
                'doble_2_1':  '#F5EAD6',
                'doble_2_2':  '#D6DEFF',
                'doble':      '#F5EAD6',
            };
            btn.dataset.bg = styles[tipo] || '#EDE3D4';
        });

        // ── Drag & drop reordenar ────────────────────────────────
        const tbody = document.getElementById('sortable-rows');
        if (tbody) {
            Sortable.create(tbody, {
                handle: '.drag-handle',
                animation: 150,
                ghostClass: 'sortable-ghost',
                filter: (evt, target) => target.style.display === 'none',
                onEnd: function () {
                    const ids = [...tbody.querySelectorAll('tr[data-id]:not([style*="display: none"])')].map(r => r.dataset.id);
                    fetch('{{ route('habitaciones.reordenar') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        body: JSON.stringify({ orden: ids }),
                    }).then(r => r.json()).then(() => {
                        const toast = document.getElementById('orden-toast');
                        toast.style.display = 'block';
                        toast.style.opacity = '1';
                        setTimeout(() => {
                            toast.style.opacity = '0';
                            setTimeout(() => toast.style.display = 'none', 300);
                        }, 1800);
                    });
                },
            });
        }

        // ── Menú acciones ────────────────────────────────────────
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
                const rect = btn.getBoundingClientRect();
                menu.style.display = 'block';
                menu.style.visibility = 'hidden';
                menu.style.top = '0px';
                menu.style.left = '0px';
                const menuH = menu.offsetHeight;
                const menuW = menu.offsetWidth;
                menu.style.visibility = '';
                const spaceBelow = window.innerHeight - rect.bottom;
                const top = spaceBelow >= menuH ? rect.bottom + 4 : rect.top - menuH - 4;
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

    <style>
        .sortable-ghost { opacity: 0.4; background: #FEF9EC !important; }
        .sortable-chosen { box-shadow: 0 4px 16px rgba(30,20,7,0.1); }
        #sortable-rows tr[data-id]:hover .drag-handle { color: #B8935A !important; }
    </style>

</x-app-layout>

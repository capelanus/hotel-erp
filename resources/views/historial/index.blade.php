<x-app-layout>

    <div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.5rem">
        <div>
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Historial de actividad</h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Registro de todas las acciones realizadas en el sistema</p>
        </div>
    </div>

    {{-- Filtros --}}
    <form method="GET" action="{{ route('historial.index') }}"
          style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:1.25rem;align-items:flex-end">

        <div>
            <label style="display:block;font-size:0.72rem;font-weight:600;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:4px">Acción</label>
            <select name="accion"
                    style="border:1.5px solid #DDD0C0;border-radius:8px;padding:7px 12px;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;background:#FDFAF5;min-width:180px"
                    onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                <option value="">Todas las acciones</option>
                @foreach($acciones as $key => $label)
                    <option value="{{ $key }}" {{ request('accion') === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label style="display:block;font-size:0.72rem;font-weight:600;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:4px">Usuario</label>
            <select name="usuario_id"
                    style="border:1.5px solid #DDD0C0;border-radius:8px;padding:7px 12px;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;background:#FDFAF5;min-width:160px"
                    onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                <option value="">Todos los usuarios</option>
                @foreach($usuarios as $u)
                    <option value="{{ $u->id }}" {{ request('usuario_id') == $u->id ? 'selected' : '' }}>{{ $u->nombre }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label style="display:block;font-size:0.72rem;font-weight:600;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:4px">Fecha</label>
            <input type="date" name="fecha" value="{{ request('fecha') }}"
                   style="border:1.5px solid #DDD0C0;border-radius:8px;padding:7px 12px;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;background:#FDFAF5"
                   onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
        </div>

        <button type="submit"
                style="padding:8px 18px;background:#6F7D5C;color:#fff;border:none;border-radius:8px;font-size:0.82rem;font-weight:600;font-family:'DM Sans',sans-serif;cursor:pointer"
                onmouseover="this.style.background='#5c6a4a'" onmouseout="this.style.background='#6F7D5C'">
            Filtrar
        </button>

        @if(request()->hasAny(['accion','usuario_id','fecha']))
            <a href="{{ route('historial.index') }}"
               style="padding:8px 14px;background:#EDE3D4;color:#9B8C7A;border-radius:8px;font-size:0.82rem;font-weight:600;font-family:'DM Sans',sans-serif;text-decoration:none"
               onmouseover="this.style.background='#DDD0C0'" onmouseout="this.style.background='#EDE3D4'">
                Limpiar
            </a>
        @endif
    </form>

    {{-- Tabla --}}
    <div class="g-card" style="overflow:hidden">
        <table class="g-table">
            <thead>
                <tr>
                    <th style="width:160px">Fecha y hora</th>
                    <th style="width:120px">Usuario</th>
                    <th style="width:160px">Acción</th>
                    <th>Detalle</th>
                </tr>
            </thead>
            <tbody>
                @forelse($registros as $reg)
                    @php
                        $accion  = $reg->accion;
                        $etiq    = \App\Models\Historial::$etiquetas[$accion]  ?? $accion;
                        $icono   = \App\Models\Historial::$iconos[$accion]     ?? '•';
                        $colores = \App\Models\Historial::$colores[$accion]    ?? ['bg'=>'#F5F5F5','color'=>'#555','border'=>'#E0E0E0'];
                    @endphp
                    <tr>
                        <td style="white-space:nowrap">
                            <div style="font-size:0.82rem;font-weight:600;color:#1E1407">
                                {{ $reg->created_at->format('d/m/Y') }}
                            </div>
                            <div style="font-size:0.75rem;color:#9B8C7A">
                                {{ $reg->created_at->format('H:i:s') }}
                            </div>
                        </td>
                        <td>
                            <div style="font-size:0.82rem;font-weight:600;color:#1E1407">
                                {{ $reg->usuario?->nombre ?? '—' }}
                            </div>
                            <div style="font-size:0.72rem;color:#9B8C7A;text-transform:capitalize">
                                {{ $reg->usuario?->rol ?? '' }}
                            </div>
                        </td>
                        <td>
                            <span style="display:inline-flex;align-items:center;gap:5px;padding:3px 10px 3px 8px;border-radius:20px;border:1px solid {{ $colores['border'] }};background:{{ $colores['bg'] }};color:{{ $colores['color'] }};font-size:0.76rem;font-weight:600;white-space:nowrap">
                                <span>{{ $icono }}</span>
                                {{ $etiq }}
                            </span>
                        </td>
                        <td style="font-size:0.82rem;color:#4A3728;max-width:360px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                            {{ $reg->detalle ?? '—' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align:center;padding:3rem;color:#9B8C7A;font-style:italic">
                            No hay registros de actividad.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Paginación --}}
    @if($registros->hasPages())
        <div style="margin-top:1rem;display:flex;align-items:center;gap:6px;font-size:0.8rem;font-family:'DM Sans',sans-serif">
            @if($registros->onFirstPage())
                <span style="padding:5px 12px;border-radius:6px;background:#EDE3D4;color:#C4B5A0;font-weight:600">← Anterior</span>
            @else
                <a href="{{ $registros->previousPageUrl() }}"
                   style="padding:5px 12px;border-radius:6px;background:#EDE3D4;color:#6F7D5C;font-weight:600;text-decoration:none"
                   onmouseover="this.style.background='#DDD0C0'" onmouseout="this.style.background='#EDE3D4'">← Anterior</a>
            @endif

            <span style="color:#9B8C7A;padding:0 4px">
                Página {{ $registros->currentPage() }} de {{ $registros->lastPage() }}
                &nbsp;·&nbsp; {{ $registros->total() }} registros
            </span>

            @if($registros->hasMorePages())
                <a href="{{ $registros->nextPageUrl() }}"
                   style="padding:5px 12px;border-radius:6px;background:#EDE3D4;color:#6F7D5C;font-weight:600;text-decoration:none"
                   onmouseover="this.style.background='#DDD0C0'" onmouseout="this.style.background='#EDE3D4'">Siguiente →</a>
            @else
                <span style="padding:5px 12px;border-radius:6px;background:#EDE3D4;color:#C4B5A0;font-weight:600">Siguiente →</span>
            @endif
        </div>
    @endif

</x-app-layout>

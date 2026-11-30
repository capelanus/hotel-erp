<x-app-layout>

    <div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:0.75rem">
        <div>
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Tareas de turno</h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Checklist diario por recepcionista. Se reinicia cada día de negocio a las 07:00.</p>
        </div>
        <a href="{{ route('tareas.create') }}"
           style="padding:9px 20px;background:#3E7155;color:#fff;border-radius:7px;font-size:0.82rem;font-weight:700;text-decoration:none;font-family:'DM Sans',sans-serif">
            + Nueva tarea
        </a>
    </div>

    @if(session('success'))
        <div class="flash-success" style="margin-bottom:1rem">{{ session('success') }}</div>
    @endif

    @php
        $tipoLabels = ['al_llegar' => 'Al llegar', 'durante_turno' => 'Durante el turno'];
        $grupos = ['todos' => null] + $recepcionistas->keyBy('id')->all();
    @endphp

    @forelse($grupos as $uid => $recep)
        @php
            $listaTareas = $tareas->get($uid === 'todos' ? 'todos' : $uid, collect());
            if ($listaTareas->isEmpty()) continue;
            $nombre = $uid === 'todos' ? 'Todos los recepcionistas' : $recep->nombre;
        @endphp

        <div class="g-card" style="margin-bottom:1.25rem;overflow:hidden">
            <div style="padding:0.875rem 1.25rem;border-bottom:1px solid #EDE3D4;display:flex;align-items:center;gap:0.5rem">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="#9B8C7A" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                </svg>
                <span style="font-size:0.8rem;font-weight:700;color:#4A3728">{{ $nombre }}</span>
                <span style="font-size:0.72rem;color:#9B8C7A;margin-left:4px">{{ $listaTareas->count() }} tarea{{ $listaTareas->count() !== 1 ? 's' : '' }}</span>
            </div>

            <table class="g-table" style="margin:0">
                <thead>
                    <tr>
                        <th style="width:160px">Momento</th>
                        <th>Tarea</th>
                        <th style="width:80px;text-align:center">Activa</th>
                        <th style="width:100px"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($listaTareas->sortBy([['tipo', 'asc'], ['orden', 'asc']]) as $t)
                    <tr style="{{ !$t->activa ? 'opacity:0.45' : '' }}">
                        <td>
                            @if($t->tipo === 'al_llegar')
                                <span style="font-size:0.72rem;font-weight:700;padding:2px 8px;border-radius:999px;background:#e8f5ee;color:#3E7155;border:1px solid #b8ddc9">Al llegar</span>
                            @elseif($t->tipo === 'al_cerrar')
                                <span style="font-size:0.72rem;font-weight:700;padding:2px 8px;border-radius:999px;background:#fce4ec;color:#8c2240;border:1px solid #f0b3c7">Antes de entregar</span>
                            @else
                                <span style="font-size:0.72rem;font-weight:700;padding:2px 8px;border-radius:999px;background:#fef4cc;color:#7a5800;border:1px solid #D4AA6E">Durante el turno</span>
                            @endif
                            <div style="font-size:0.68rem;color:#9B8C7A;margin-top:4px">{{ $t->turno ? 'Turno ' . strtolower(\App\Models\HorarioSemana::$turnosRecepcion[$t->turno]['label'] ?? $t->turno) : 'Todos los turnos' }}</div>
                        </td>
                        <td>
                            <div style="font-size:0.88rem;font-weight:600;color:#1E1407">{{ $t->titulo }}</div>
                            @if($t->descripcion)
                                <div style="font-size:0.75rem;color:#9B8C7A;margin-top:2px">{{ $t->descripcion }}</div>
                            @endif
                        </td>
                        <td style="text-align:center">
                            <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:{{ $t->activa ? '#6fcf97' : '#ccc' }}"></span>
                        </td>
                        <td style="text-align:right">
                            <div style="display:flex;gap:6px;justify-content:flex-end">
                                <a href="{{ route('tareas.edit', $t->id) }}"
                                   style="font-size:0.75rem;padding:4px 10px;border:1.5px solid #DDD0C0;border-radius:5px;color:#4A3728;text-decoration:none;font-weight:600">
                                    Editar
                                </a>
                                <form method="POST" action="{{ route('tareas.destroy', $t->id) }}"
                                      onsubmit="return confirm('¿Eliminar esta tarea?')">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                            style="font-size:0.75rem;padding:4px 10px;border:1.5px solid #e0b0b0;border-radius:5px;color:#9B3A3A;background:#fff;cursor:pointer;font-weight:600">
                                        Eliminar
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <div class="g-card" style="padding:3rem;text-align:center;color:#9B8C7A">
            <p style="font-family:'Cormorant Garamond',serif;font-size:1.2rem">No hay tareas creadas todavía.</p>
            <a href="{{ route('tareas.create') }}" style="display:inline-block;margin-top:1rem;font-size:0.82rem;color:#3E7155;font-weight:700;text-decoration:none">+ Crear primera tarea</a>
        </div>
    @endforelse

</x-app-layout>

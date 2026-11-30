<x-app-layout>

    <div style="max-width:640px">
        <div style="margin-bottom:1.75rem">
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Mis tareas</h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Checklist de tu turno: cada turno empieza con la lista en blanco y cuenta para tu calificación.</p>
        </div>

        @php
            $seccionConfig = [
                'al_llegar'     => ['label' => 'Al llegar',        'color' => '#3E7155', 'bg' => '#e8f5ee', 'border' => '#b8ddc9'],
                'durante_turno' => ['label' => 'Durante el turno', 'color' => '#7a5800', 'bg' => '#fef4cc', 'border' => '#D4AA6E'],
                'al_cerrar'     => ['label' => 'Antes de entregar el turno', 'color' => '#8c2240', 'bg' => '#fce4ec', 'border' => '#f0b3c7'],
            ];
        @endphp

        @if($calificacion)
            @include('turno.partials.calificacion', ['calificacion' => $calificacion])
        @endif

        @forelse($seccionConfig as $tipo => $cfg)
            @php $lista = $porTipo->get($tipo, collect()); @endphp
            @if($lista->isEmpty()) @continue @endif

            <div class="g-card" style="margin-bottom:1.25rem;overflow:hidden">
                <div style="padding:0.875rem 1.25rem;background:{{ $cfg['bg'] }};border-bottom:1px solid {{ $cfg['border'] }};display:flex;align-items:center;justify-content:space-between">
                    <span style="font-size:0.78rem;font-weight:700;color:{{ $cfg['color'] }};text-transform:uppercase;letter-spacing:0.06em">
                        {{ $cfg['label'] }}
                    </span>
                    @php
                        $total    = $lista->count();
                        $hechas   = $lista->filter(fn($t) => isset($completadas[$t->id]))->count();
                    @endphp
                    <span style="font-size:0.75rem;color:{{ $cfg['color'] }};font-weight:600">
                        {{ $hechas }}/{{ $total }}
                    </span>
                </div>

                <div style="padding:0.5rem 0">
                    @foreach($lista as $tarea)
                    @php $hecha = isset($completadas[$tarea->id]); @endphp
                    <div class="tarea-item" id="tarea-{{ $tarea->id }}"
                         style="display:flex;align-items:flex-start;gap:0.875rem;padding:0.875rem 1.25rem;border-bottom:1px solid #f0ebe3;cursor:pointer;transition:background 0.1s"
                         onclick="toggleTarea({{ $tarea->id }}, this)"
                         onmouseover="this.style.background='#faf7f2'" onmouseout="this.style.background='#fff'">

                        <div class="tarea-check" style="flex-shrink:0;margin-top:2px;width:20px;height:20px;border-radius:50%;border:2px solid {{ $hecha ? '#3E7155' : '#DDD0C0' }};
                             background:{{ $hecha ? '#3E7155' : '#fff' }};display:flex;align-items:center;justify-content:center;transition:all 0.15s">
                            @if($hecha)
                            <svg width="10" height="10" viewBox="0 0 10 10" fill="none">
                                <path d="M1.5 5l2.5 2.5 4.5-5" stroke="#fff" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            @endif
                        </div>

                        <div style="flex:1;min-width:0">
                            <div class="tarea-titulo" style="font-size:0.9rem;font-weight:600;color:{{ $hecha ? '#B8935A' : '#1E1407' }};
                                 text-decoration:{{ $hecha ? 'line-through' : 'none' }};transition:all 0.15s">
                                {{ $tarea->titulo }}
                            </div>
                            @if($tarea->descripcion)
                            <div style="font-size:0.78rem;color:#9B8C7A;margin-top:3px">{{ $tarea->descripcion }}</div>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="g-card" style="padding:3rem;text-align:center;color:#9B8C7A">
                <p style="font-family:'Cormorant Garamond',serif;font-size:1.2rem">No tienes tareas asignadas por el momento.</p>
            </div>
        @endforelse
    </div>

<script>
function toggleTarea(id, el) {
    fetch('/tareas/' + id + '/completar', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Content-Type': 'application/json',
            'Accept': 'application/json',
        }
    })
    .then(r => r.json())
    .then(data => {
        const check  = el.querySelector('.tarea-check');
        const titulo = el.querySelector('.tarea-titulo');
        const hecha  = data.completada;
        if (data.calificacion_html) {
            const cal = document.getElementById('calificacion-turno');
            if (cal) cal.outerHTML = data.calificacion_html;
        }

        check.style.background    = hecha ? '#3E7155' : '#fff';
        check.style.borderColor   = hecha ? '#3E7155' : '#DDD0C0';
        check.innerHTML           = hecha ? '<svg width="10" height="10" viewBox="0 0 10 10" fill="none"><path d="M1.5 5l2.5 2.5 4.5-5" stroke="#fff" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>' : '';
        titulo.style.color        = hecha ? '#B8935A' : '#1E1407';
        titulo.style.textDecoration = hecha ? 'line-through' : 'none';

        // Actualizar contadores de sección
        const seccion = el.closest('.g-card');
        const items   = seccion.querySelectorAll('.tarea-item');
        const hechas  = [...items].filter(i => i.querySelector('.tarea-check').style.background === 'rgb(62, 113, 85)').length;
        const total   = items.length;
        seccion.querySelector('span[style*="font-weight:600"]').textContent = hechas + '/' + total;
    });
}
</script>

</x-app-layout>

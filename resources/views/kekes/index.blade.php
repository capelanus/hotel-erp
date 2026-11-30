<x-app-layout>

<style>
.keke-card {
    background: #FDFAF5;
    border: 1.5px solid #DDD0C0;
    border-radius: 1rem;
    padding: 1.5rem;
    display: flex;
    flex-direction: column;
    gap: 1rem;
}
.slice-btn {
    cursor: pointer;
    transition: opacity 0.15s, filter 0.15s;
}
.slice-btn:hover { filter: brightness(1.1); }
.slice-sold { cursor: default; }
.tajada-pill {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 0.7rem;
    font-weight: 700;
}
</style>

<div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:0.75rem">
    <div>
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Queques</h1>
        <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Control de ventas por tajadas</p>
    </div>
    <button onclick="document.getElementById('modal-nuevo').style.display='flex'"
            class="btn-primary" style="display:inline-flex;align-items:center;gap:6px">
        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
        </svg>
        Registrar queque
    </button>
</div>

@if(session('success'))
    <div class="flash-success" style="margin-bottom:1rem">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div style="background:#fce4ec;border:1px solid #f9a8c9;border-radius:8px;padding:10px 14px;font-size:0.82rem;color:#A6375A;margin-bottom:1rem">{{ session('error') }}</div>
@endif

{{-- Queques activos --}}
@if($activos->isEmpty())
    <div style="text-align:center;padding:3.5rem 1rem;background:#FDFAF5;border:1.5px dashed #DDD0C0;border-radius:1rem;margin-bottom:1.5rem">
        <div style="font-size:3rem;margin-bottom:0.5rem">🎂</div>
        <p style="font-weight:600;color:#1E1407;font-size:1rem">No hay queques activos</p>
        <p style="font-size:0.8rem;color:#9B8C7A;margin-top:4px">Registra un nuevo queque para comenzar a vender tajadas</p>
    </div>
@else
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:1rem;margin-bottom:1.5rem">
        @foreach($activos as $keke)
        @php
            $vendidas  = $keke->_vendidas;
            $restantes = max(0, $keke->total_tajadas - $vendidas);
            $pct       = $keke->total_tajadas > 0 ? round($vendidas / $keke->total_tajadas * 100) : 0;
            $totalS    = number_format($vendidas * $keke->precio_tajada, 2);
        @endphp
        <div class="keke-card">
            {{-- Header --}}
            <div style="display:flex;justify-content:space-between;align-items:flex-start">
                <div>
                    <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.25rem;font-weight:700;color:#1E1407;line-height:1.1">{{ $keke->nombre }}</div>
                    <div style="font-size:0.7rem;color:#9B8C7A;margin-top:2px">{{ $keke->created_at->format('d/m/Y H:i') }}</div>
                    @if($keke->notas)
                        <div style="font-size:0.72rem;color:#9B8C7A;margin-top:3px;font-style:italic">{{ $keke->notas }}</div>
                    @endif
                </div>
                <div style="text-align:right">
                    <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.35rem;font-weight:700;color:#B8935A">S/. {{ number_format($keke->precio_tajada, 2) }}</div>
                    <div style="font-size:0.65rem;color:#9B8C7A">por tajada</div>
                </div>
            </div>

            {{-- Pie chart SVG --}}
            <div style="display:flex;align-items:center;gap:1.25rem">
                <div style="flex-shrink:0;position:relative">
                    <svg id="keke-svg-{{ $keke->id }}" width="160" height="160" viewBox="0 0 200 200"
                         style="filter:drop-shadow(0 4px 12px rgba(30,20,7,0.13))"></svg>
                </div>
                <div style="flex:1;min-width:0">
                    {{-- Stats --}}
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.5rem;margin-bottom:0.875rem">
                        <div style="background:#F5EFE6;border-radius:8px;padding:8px 10px;text-align:center">
                            <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.6rem;font-weight:700;color:#C4773A;line-height:1">{{ $restantes }}</div>
                            <div style="font-size:0.6rem;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.06em">Restantes</div>
                        </div>
                        <div style="background:#F5EFE6;border-radius:8px;padding:8px 10px;text-align:center">
                            <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.6rem;font-weight:700;color:#3E7155;line-height:1">{{ $vendidas }}</div>
                            <div style="font-size:0.6rem;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.06em">Vendidas</div>
                        </div>
                    </div>
                    <div style="font-size:0.7rem;color:#9B8C7A;margin-bottom:6px">
                        Total recaudado: <strong style="color:#3E7155">S/. {{ $totalS }}</strong>
                    </div>

                    {{-- Barra progreso --}}
                    <div style="background:#EDE3D4;border-radius:999px;height:6px;overflow:hidden;margin-bottom:0.875rem">
                        <div style="width:{{ $pct }}%;background:linear-gradient(90deg,#C4773A,#B8935A);height:100%;border-radius:999px;transition:width 0.4s ease"></div>
                    </div>

                    {{-- Botón vender --}}
                    @if($restantes > 0)
                    <form action="{{ route('kekes.vender', $keke) }}" method="POST" style="display:flex;gap:5px">
                        @csrf
                        <input type="number" name="tajadas" value="1" min="1" max="{{ $restantes }}"
                               style="width:60px;padding:7px 8px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:0.85rem;text-align:center;font-family:'DM Sans',sans-serif;color:#1E1407;background:#fff;outline:none"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                        <button type="submit"
                                style="flex:1;padding:7px 10px;background:#C4773A;color:#fff;border:none;border-radius:7px;font-size:0.78rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;white-space:nowrap">
                            Vender tajada
                        </button>
                    </form>
                    @else
                    <div style="text-align:center;padding:8px;background:#E8F5EE;border-radius:8px;font-size:0.78rem;font-weight:700;color:#3E7155">
                        🎉 ¡Queque completo!
                    </div>
                    @endif
                </div>
            </div>

            {{-- Historial de ventas de este keke --}}
            @if($keke->ventas->isNotEmpty())
            <div>
                <div style="font-size:0.62rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#9B8C7A;margin-bottom:5px">Ventas</div>
                <div style="display:flex;flex-wrap:wrap;gap:4px">
                    @foreach($keke->ventas->sortByDesc('created_at')->take(12) as $v)
                    <span class="tajada-pill" style="background:#FEF9EC;color:#C4773A;border:1px solid #F5DFB8">
                        {{ $v->tajadas }}🍰 {{ $v->created_at->format('H:i') }}
                    </span>
                    @endforeach
                    @if($keke->ventas->count() > 12)
                        <span style="font-size:0.65rem;color:#9B8C7A;align-self:center">+{{ $keke->ventas->count() - 12 }} más</span>
                    @endif
                </div>
            </div>
            @endif

            {{-- Botón cerrar --}}
            <div style="display:flex;justify-content:flex-end">
                <form action="{{ route('kekes.cerrar', $keke) }}" method="POST"
                      onsubmit="return confirm('¿Cerrar el queque {{ addslashes($keke->nombre) }}?')">
                    @csrf
                    <button type="submit"
                            style="font-size:0.68rem;color:#9B8C7A;background:none;border:1px solid #DDD0C0;border-radius:6px;padding:4px 10px;cursor:pointer;font-family:'DM Sans',sans-serif">
                        Cerrar queque
                    </button>
                </form>
            </div>
        </div>

        <script>
        (function() {
            const total    = {{ $keke->total_tajadas }};
            const vendidas = {{ $vendidas }};
            const svgEl    = document.getElementById('keke-svg-{{ $keke->id }}');
            const CX = 100, CY = 100, R = 90, Ri = 32;
            const TAU = 2 * Math.PI;
            const gap = total > 1 ? 0.035 : 0;

            function pt(cx, cy, r, angle) {
                return [cx + r * Math.cos(angle), cy + r * Math.sin(angle)];
            }

            for (let i = 0; i < total; i++) {
                const a0 = (i / total) * TAU - Math.PI / 2 + gap;
                const a1 = ((i + 1) / total) * TAU - Math.PI / 2 - gap;
                const large = (a1 - a0) > Math.PI ? 1 : 0;

                const [ox0, oy0] = pt(CX, CY, R,  a0);
                const [ox1, oy1] = pt(CX, CY, R,  a1);
                const [ix0, iy0] = pt(CX, CY, Ri, a0);
                const [ix1, iy1] = pt(CX, CY, Ri, a1);

                const d = `M ${ix0} ${iy0} L ${ox0} ${oy0} A ${R} ${R} 0 ${large} 1 ${ox1} ${oy1} L ${ix1} ${iy1} A ${Ri} ${Ri} 0 ${large} 0 ${ix0} ${iy0} Z`;

                const sold = i < vendidas;
                const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                path.setAttribute('d', d);
                path.setAttribute('fill', sold ? '#D4C9BC' : (i % 2 === 0 ? '#C4773A' : '#D4895A'));
                path.setAttribute('stroke', '#FDFAF5');
                path.setAttribute('stroke-width', total > 1 ? '1.5' : '0');
                path.setAttribute('stroke-linejoin', 'round');

                if (!sold) {
                    path.classList.add('slice-btn');
                    path.setAttribute('title', `Tajada ${i + 1}`);
                    path.addEventListener('click', () => {
                        // Submit vender-1 form for this keke
                        const form = document.getElementById('form-slice-{{ $keke->id }}');
                        form.querySelector('input[name=tajadas]').value = 1;
                        form.submit();
                    });
                } else {
                    path.classList.add('slice-sold');
                    path.style.cursor = 'default';
                }
                svgEl.appendChild(path);
            }

            // Centro label
            const txt = document.createElementNS('http://www.w3.org/2000/svg', 'text');
            txt.setAttribute('x', CX);
            txt.setAttribute('y', CY + 5);
            txt.setAttribute('text-anchor', 'middle');
            txt.setAttribute('dominant-baseline', 'middle');
            txt.setAttribute('font-size', '22');
            txt.setAttribute('font-weight', '700');
            txt.setAttribute('fill', '#1E1407');
            txt.setAttribute('font-family', 'Cormorant Garamond, Georgia, serif');
            txt.textContent = (total - vendidas);
            svgEl.appendChild(txt);

            const sub = document.createElementNS('http://www.w3.org/2000/svg', 'text');
            sub.setAttribute('x', CX);
            sub.setAttribute('y', CY + 22);
            sub.setAttribute('text-anchor', 'middle');
            sub.setAttribute('font-size', '9');
            sub.setAttribute('fill', '#9B8C7A');
            sub.setAttribute('font-family', 'DM Sans, sans-serif');
            sub.textContent = 'restantes';
            svgEl.appendChild(sub);
        })();
        </script>

        {{-- Form oculto para click en tajada --}}
        <form id="form-slice-{{ $keke->id }}" action="{{ route('kekes.vender', $keke) }}" method="POST" style="display:none">
            @csrf
            <input type="hidden" name="tajadas" value="1">
        </form>

        @endforeach
    </div>
@endif

{{-- Historial cerrados --}}
@if($cerrados->isNotEmpty())
<div style="margin-top:0.5rem">
    <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;color:#9B8C7A;margin-bottom:0.75rem">
        Queques cerrados (últimos 10)
    </div>
    <div class="g-card" style="overflow:hidden">
        <table class="g-table">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Tajadas</th>
                    <th>Vendidas</th>
                    <th>Precio</th>
                    <th>Total</th>
                    <th>Fecha</th>
                </tr>
            </thead>
            <tbody>
                @foreach($cerrados as $k)
                <tr>
                    <td style="font-weight:600;color:#1E1407">{{ $k->nombre }}</td>
                    <td>{{ $k->total_tajadas }}</td>
                    <td>
                        <span style="font-weight:700;color:{{ $k->_vendidas >= $k->total_tajadas ? '#3E7155' : '#C4773A' }}">
                            {{ $k->_vendidas }}
                        </span>
                    </td>
                    <td>S/. {{ number_format($k->precio_tajada, 2) }}</td>
                    <td style="font-weight:700;color:#3E7155">S/. {{ number_format($k->_vendidas * $k->precio_tajada, 2) }}</td>
                    <td style="font-size:0.75rem;color:#9B8C7A">{{ $k->created_at->format('d/m/Y') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

{{-- Modal: Registrar nuevo queque --}}
<div id="modal-nuevo"
     onclick="if(event.target===this)this.style.display='none'"
     style="display:none;position:fixed;inset:0;background:rgba(30,20,7,0.45);z-index:900;align-items:center;justify-content:center;padding:1rem">
    <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:1rem;width:100%;max-width:400px;padding:2rem;box-shadow:0 24px 48px rgba(30,20,7,0.18)">
        <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.4rem;font-weight:600;color:#1E1407;margin-bottom:1.5rem">Registrar queque</h2>
        <form action="{{ route('kekes.store') }}" method="POST">
            @csrf
            <div style="display:flex;flex-direction:column;gap:1rem">

                <div>
                    <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Nombre</label>
                    <input name="nombre" value="Queque del día" required
                           style="width:100%;padding:9px 12px;border:1.5px solid #DDD0C0;border-radius:8px;background:#fff;font-size:0.88rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none"
                           onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem">
                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">N.° de tajadas <span style="color:#A6375A">*</span></label>
                        <input type="number" name="total_tajadas" min="1" max="100" required placeholder="12"
                               id="inp-tajadas"
                               style="width:100%;padding:9px 12px;border:1.5px solid #DDD0C0;border-radius:8px;background:#fff;font-size:0.88rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'"
                               oninput="actualizarPreviewPie(this.value)">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Precio / tajada <span style="color:#A6375A">*</span></label>
                        <input type="number" name="precio_tajada" step="0.10" min="0" required placeholder="5.00"
                               style="width:100%;padding:9px 12px;border:1.5px solid #DDD0C0;border-radius:8px;background:#fff;font-size:0.88rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>
                </div>

                {{-- Mini preview pie --}}
                <div style="text-align:center">
                    <svg id="preview-pie" width="100" height="100" viewBox="0 0 200 200"
                         style="filter:drop-shadow(0 2px 6px rgba(30,20,7,0.1))"></svg>
                    <div style="font-size:0.65rem;color:#9B8C7A;margin-top:3px">Vista previa del queque</div>
                </div>

                <div>
                    <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Notas <span style="color:#C5B8A4">(opcional)</span></label>
                    <input name="notas" placeholder="Ej. De chocolate, trae 16 porciones..."
                           style="width:100%;padding:9px 12px;border:1.5px solid #DDD0C0;border-radius:8px;background:#fff;font-size:0.88rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none"
                           onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                </div>

                <div style="display:flex;gap:8px;justify-content:flex-end;padding-top:0.25rem">
                    <button type="button" onclick="document.getElementById('modal-nuevo').style.display='none'"
                            style="padding:9px 18px;font-size:0.82rem;color:#4A3728;background:#F5EFE6;border:1.5px solid #DDD0C0;border-radius:8px;cursor:pointer;font-family:'DM Sans',sans-serif">
                        Cancelar
                    </button>
                    <button type="submit" class="btn-primary" style="padding:9px 22px;font-size:0.82rem">
                        Registrar
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') document.getElementById('modal-nuevo').style.display = 'none';
});

function drawPie(svgEl, total, vendidas = 0) {
    svgEl.innerHTML = '';
    if (!total || total < 1) return;
    const CX = 100, CY = 100, R = 90, Ri = 28;
    const TAU = 2 * Math.PI;
    const gap = total > 1 ? 0.04 : 0;

    function pt(cx, cy, r, a) { return [cx + r * Math.cos(a), cy + r * Math.sin(a)]; }

    for (let i = 0; i < total; i++) {
        const a0 = (i / total) * TAU - Math.PI / 2 + gap;
        const a1 = ((i + 1) / total) * TAU - Math.PI / 2 - gap;
        const large = (a1 - a0) > Math.PI ? 1 : 0;
        const [ox0, oy0] = pt(CX, CY, R,  a0);
        const [ox1, oy1] = pt(CX, CY, R,  a1);
        const [ix0, iy0] = pt(CX, CY, Ri, a0);
        const [ix1, iy1] = pt(CX, CY, Ri, a1);
        const d = `M ${ix0} ${iy0} L ${ox0} ${oy0} A ${R} ${R} 0 ${large} 1 ${ox1} ${oy1} L ${ix1} ${iy1} A ${Ri} ${Ri} 0 ${large} 0 ${ix0} ${iy0} Z`;

        const sold = i < vendidas;
        const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        path.setAttribute('d', d);
        path.setAttribute('fill', sold ? '#D4C9BC' : (i % 2 === 0 ? '#C4773A' : '#D4895A'));
        path.setAttribute('stroke', '#FDFAF5');
        path.setAttribute('stroke-width', '2');
        svgEl.appendChild(path);
    }

    const txt = document.createElementNS('http://www.w3.org/2000/svg', 'text');
    txt.setAttribute('x', CX); txt.setAttribute('y', CY + 8);
    txt.setAttribute('text-anchor', 'middle');
    txt.setAttribute('font-size', '28'); txt.setAttribute('font-weight', '700');
    txt.setAttribute('fill', '#1E1407');
    txt.setAttribute('font-family', 'Cormorant Garamond, Georgia, serif');
    txt.textContent = total - vendidas;
    svgEl.appendChild(txt);
}

function actualizarPreviewPie(val) {
    const n = parseInt(val);
    drawPie(document.getElementById('preview-pie'), isNaN(n) ? 0 : n, 0);
}

// Dibujar preview inicial
actualizarPreviewPie(12);
</script>

</x-app-layout>

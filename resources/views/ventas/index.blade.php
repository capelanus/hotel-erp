<x-app-layout>

@php
    $activeTab = request('tab', 'venta');
    $cntKekesActivos = $kekesActivos->count();
@endphp

<style>
.tienda-tab { display:none }
.tienda-tab.active { display:block }
.ttab-btn {
    padding:9px 18px;font-size:0.85rem;font-weight:600;color:#9B8C7A;
    border:none;border-bottom:2px solid transparent;background:none;cursor:pointer;
    display:inline-flex;align-items:center;gap:6px;white-space:nowrap;
    transition:color .15s,border-color .15s;font-family:'DM Sans',sans-serif
}
.ttab-btn:hover { color:#1E1407 }
.ttab-btn.active { color:#1E1407;border-bottom-color:#B8935A;font-weight:700 }
.ttab-badge {
    font-size:0.65rem;font-weight:700;padding:1px 6px;border-radius:999px;
    background:#EDE3D4;color:#9B8C7A;min-width:16px;text-align:center
}
.ttab-btn.active .ttab-badge { background:#B8935A;color:#fff }
.slice-btn { cursor:pointer;transition:opacity .15s,filter .15s }
.slice-btn:hover { filter:brightness(1.1) }
.slice-sold { cursor:default }
.tajada-pill {
    display:inline-flex;align-items:center;gap:4px;
    padding:3px 10px;border-radius:999px;font-size:0.7rem;font-weight:700
}
</style>

{{-- ══ Cabecera + tabs ══ --}}
<div style="margin-bottom:1.25rem">
    <div style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:0.75rem;margin-bottom:0.5rem">
        <div>
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15;margin:0">Tienda</h1>
        </div>
        @if(!request()->routeIs('kekes.*'))
        <a href="{{ route('productos.index') }}"
           style="display:inline-flex;align-items:center;gap:5px;font-size:0.75rem;font-weight:600;color:#9B8C7A;padding:6px 12px;border:1.5px solid #DDD0C0;border-radius:8px;text-decoration:none;background:#FDFAF5"
           onmouseover="this.style.borderColor='#B8935A';this.style.color='#4A3728'" onmouseout="this.style.borderColor='#DDD0C0';this.style.color='#9B8C7A'">
            <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
            Gestionar productos
        </a>
        @endif
    </div>

    <div style="border-bottom:1.5px solid #EDE3D4;display:flex;gap:0">
        <button id="ttab-btn-venta" class="ttab-btn {{ $activeTab === 'venta' ? 'active' : '' }}" onclick="switchTiendaTab('venta')">
            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z"/></svg>
            Venta
        </button>
        <button id="ttab-btn-queques" class="ttab-btn {{ $activeTab === 'queques' ? 'active' : '' }}" onclick="switchTiendaTab('queques')">
            🎂 Queques
            @if($cntKekesActivos > 0)
                <span class="ttab-badge">{{ $cntKekesActivos }}</span>
            @endif
        </button>
    </div>
</div>

@if(session('success'))
    <div class="flash-success" style="margin-bottom:1rem">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div style="background:#fce4ec;border:1px solid #f9a8c9;border-radius:8px;padding:10px 14px;font-size:0.82rem;color:#A6375A;margin-bottom:1rem">{{ session('error') }}</div>
@endif

{{-- ════════════════════════════════════════
     TAB 1 — VENTA
════════════════════════════════════════ --}}
<div id="tienda-tab-venta" class="tienda-tab {{ $activeTab === 'venta' ? 'active' : '' }}">

    @if($productos->isEmpty())
        <div style="text-align:center;padding:4rem 1rem;background:#FDFAF5;border:1px dashed #DDD0C0;border-radius:0.875rem">
            <div style="font-size:2.5rem;margin-bottom:0.75rem">🏪</div>
            <p style="font-size:1rem;font-weight:600;color:#4A3728">Catálogo vacío</p>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:4px">
                <a href="{{ route('productos.index') }}" style="color:#B8935A;text-decoration:none">Añade productos</a> para empezar a vender
            </p>
        </div>
    @else

    <div style="display:flex;gap:1.25rem;align-items:flex-start">

        {{-- Productos --}}
        <div style="flex:1">
            <p style="font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:0.75rem">Productos</p>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(115px,1fr));gap:0.625rem">
                @foreach($productos as $p)
                    <button type="button"
                            onclick="añadir({{ $p->id }}, '{{ addslashes($p->nombre) }}', {{ $p->precio }})"
                            style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.75rem;padding:{{ $p->foto ? '0' : '1rem 0.75rem' }};text-align:center;cursor:pointer;transition:all 0.18s;font-family:'DM Sans',sans-serif;overflow:hidden"
                            onmouseover="this.style.borderColor='#B8935A';this.style.background='#FEF9EC';this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 16px rgba(184,147,90,0.18)'"
                            onmouseout="this.style.borderColor='#DDD0C0';this.style.background='#FDFAF5';this.style.transform='';this.style.boxShadow=''">
                        @if($p->foto)
                            <div style="height:80px;overflow:hidden"><img src="{{ Storage::url($p->foto) }}" alt="{{ $p->nombre }}" style="width:100%;height:100%;object-fit:cover;display:block"></div>
                            <div style="padding:0.5rem 0.625rem">
                        @else
                            <div style="font-size:2rem;line-height:1;margin-bottom:0.5rem">{{ $p->icono }}</div>
                            <div>
                        @endif
                            <div style="font-weight:600;color:#1E1407;font-size:0.82rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $p->nombre }}</div>
                            <div style="color:#9B8C7A;font-size:0.7rem;margin-top:2px;font-weight:600">S/. {{ number_format($p->precio, 2) }}</div>
                            @php $stockActual = $p->stock ?? 999; @endphp
                            @if($stockActual <= 0)
                                <div style="font-size:0.58rem;font-weight:700;color:#8c2240;margin-top:3px;background:#fce4ec;padding:1px 4px;border-radius:3px">AGOTADO</div>
                            @elseif($stockActual <= ($p->stock_minimo ?? 3))
                                <div style="font-size:0.58rem;font-weight:700;color:#7a5800;margin-top:3px;background:#fef4cc;padding:1px 4px;border-radius:3px">{{ $stockActual }} restantes</div>
                            @endif
                        </div>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Ticket --}}
        <div style="width:270px;flex-shrink:0">
            <p style="font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:0.75rem">Ticket</p>
            <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.875rem;overflow:hidden">

                <div style="padding:0.75rem 1rem;border-bottom:1px solid #EDE3D4">
                    <label style="display:block;font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Habitación</label>
                    <select id="select-habitacion"
                            style="width:100%;padding:7px 10px;border:1.5px solid #DDD0C0;border-radius:8px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#4A3728;outline:none"
                            onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                        <option value="">Sin habitación</option>
                        @foreach($habitaciones as $hab)
                            <option value="{{ $hab->id }}">Hab. {{ $hab->numero }} — {{ str_replace('_',' ',$hab->tipo) }}</option>
                        @endforeach
                    </select>
                </div>

                <div id="ticket-lineas" style="min-height:100px;border-bottom:1px solid #EDE3D4">
                    <p id="ticket-vacio" style="text-align:center;color:#9B8C7A;font-size:0.82rem;padding:2rem 1rem;font-style:italic">
                        Toca un producto para añadirlo
                    </p>
                </div>

                <div style="padding:0.75rem 1rem;display:flex;justify-content:space-between;align-items:center;background:#F5EFE6;border-bottom:1px solid #EDE3D4">
                    <span style="font-size:0.78rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em">Total</span>
                    <span id="ticket-total" style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.5rem;font-weight:700;color:#1E1407">S/. 0.00</span>
                </div>

                <div style="padding:0.75rem 1rem;border-bottom:1px solid #EDE3D4">
                    <label style="display:block;font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Pago</label>
                    <div style="display:flex;gap:5px">
                        @foreach(['efectivo'=>'Efectivo','yape_plin'=>'Yape/Plin','pos'=>'POS'] as $val=>$label)
                            <button type="button" onclick="selPago('{{ $val }}')" data-pago="{{ $val }}"
                                    style="flex:1;padding:6px 4px;font-size:0.68rem;font-weight:700;border-radius:7px;border:1.5px solid #DDD0C0;background:#F5EFE6;color:#4A3728;cursor:pointer;font-family:'DM Sans',sans-serif;transition:all 0.15s">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div style="padding:0.875rem;display:flex;flex-direction:column;gap:6px">
                    <button onclick="cobrar()"
                            style="width:100%;background:#3E7155;color:#fff;font-weight:700;font-size:0.85rem;padding:10px;border-radius:8px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif"
                            onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
                        Cobrar
                    </button>
                    <button onclick="limpiarTicket()"
                            style="width:100%;background:#F5EFE6;color:#9B8C7A;font-size:0.78rem;font-weight:500;padding:8px;border-radius:8px;border:1.5px solid #DDD0C0;cursor:pointer;font-family:'DM Sans',sans-serif"
                            onmouseover="this.style.borderColor='#B8935A';this.style.color='#4A3728'" onmouseout="this.style.borderColor='#DDD0C0';this.style.color='#9B8C7A'">
                        Cancelar
                    </button>
                </div>
            </div>
        </div>

    </div>

    {{-- Toast venta --}}
    <div id="venta-toast"
         style="display:none;position:fixed;bottom:1.5rem;right:1.5rem;background:#3E7155;color:#fff;font-size:0.82rem;font-weight:600;padding:12px 20px;border-radius:8px;box-shadow:0 4px 16px rgba(30,20,7,0.18);font-family:'DM Sans',sans-serif;z-index:999;transition:opacity 0.3s">
        ✓ Venta registrada
    </div>

    @endif
</div>

{{-- ════════════════════════════════════════
     TAB 2 — QUEQUES
════════════════════════════════════════ --}}
<div id="tienda-tab-queques" class="tienda-tab {{ $activeTab === 'queques' ? 'active' : '' }}">

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;flex-wrap:wrap;gap:0.5rem">
        <p style="font-size:0.82rem;color:#9B8C7A;margin:0">Control de ventas por tajadas</p>
        <button onclick="document.getElementById('modal-keke-nuevo').style.display='flex'"
                class="btn-primary" style="display:inline-flex;align-items:center;gap:6px;font-size:0.8rem">
            <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            Registrar queque
        </button>
    </div>

    @if($kekesActivos->isEmpty())
        <div style="text-align:center;padding:3.5rem 1rem;background:#FDFAF5;border:1.5px dashed #DDD0C0;border-radius:1rem;margin-bottom:1.5rem">
            <div style="font-size:3rem;margin-bottom:0.5rem">🎂</div>
            <p style="font-weight:600;color:#1E1407;font-size:1rem">No hay queques activos</p>
            <p style="font-size:0.8rem;color:#9B8C7A;margin-top:4px">Registra un nuevo queque para comenzar a vender tajadas</p>
        </div>
    @else
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:1rem;margin-bottom:1.5rem">
            @foreach($kekesActivos as $keke)
            @php
                $vendidas  = $keke->_vendidas;
                $restantes = max(0, $keke->total_tajadas - $vendidas);
                $pct       = $keke->total_tajadas > 0 ? round($vendidas / $keke->total_tajadas * 100) : 0;
                $totalS    = number_format($vendidas * $keke->precio_tajada, 2);
            @endphp
            <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:1rem;padding:1.5rem;display:flex;flex-direction:column;gap:1rem">

                <div style="display:flex;justify-content:space-between;align-items:flex-start">
                    <div>
                        <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.25rem;font-weight:700;color:#1E1407;line-height:1.1">{{ $keke->nombre }}</div>
                        <div style="font-size:0.7rem;color:#9B8C7A;margin-top:2px">{{ $keke->created_at->format('d/m/Y H:i') }}</div>
                        @if($keke->notas)<div style="font-size:0.72rem;color:#9B8C7A;margin-top:3px;font-style:italic">{{ $keke->notas }}</div>@endif
                    </div>
                    <div style="text-align:right">
                        <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.35rem;font-weight:700;color:#B8935A">S/. {{ number_format($keke->precio_tajada, 2) }}</div>
                        <div style="font-size:0.65rem;color:#9B8C7A">por tajada</div>
                    </div>
                </div>

                <div style="display:flex;align-items:center;gap:1.25rem">
                    <div style="flex-shrink:0">
                        <svg id="keke-svg-{{ $keke->id }}" width="160" height="160" viewBox="0 0 200 200"
                             style="filter:drop-shadow(0 4px 12px rgba(30,20,7,0.13))"></svg>
                    </div>
                    <div style="flex:1;min-width:0">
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
                        <div style="font-size:0.7rem;color:#9B8C7A;margin-bottom:6px">Recaudado: <strong style="color:#3E7155">S/. {{ $totalS }}</strong></div>
                        <div style="background:#EDE3D4;border-radius:999px;height:6px;overflow:hidden;margin-bottom:0.875rem">
                            <div style="width:{{ $pct }}%;background:linear-gradient(90deg,#C4773A,#B8935A);height:100%;border-radius:999px"></div>
                        </div>

                        @if($restantes > 0)
                        <form action="{{ route('kekes.vender', $keke) }}" method="POST" style="display:flex;gap:5px">
                            @csrf
                            <input type="number" name="tajadas" value="1" min="1" max="{{ $restantes }}"
                                   style="width:60px;padding:7px 8px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:0.85rem;text-align:center;font-family:'DM Sans',sans-serif;color:#1E1407;background:#fff;outline:none"
                                   onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                            <button type="submit" style="flex:1;padding:7px 10px;background:#C4773A;color:#fff;border:none;border-radius:7px;font-size:0.78rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;white-space:nowrap">
                                Vender tajada
                            </button>
                        </form>
                        @else
                        <div style="text-align:center;padding:8px;background:#E8F5EE;border-radius:8px;font-size:0.78rem;font-weight:700;color:#3E7155">🎉 ¡Queque completo!</div>
                        @endif
                    </div>
                </div>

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

                <div style="display:flex;justify-content:flex-end">
                    <form action="{{ route('kekes.cerrar', $keke) }}" method="POST"
                          onsubmit="return confirm('¿Cerrar el queque {{ addslashes($keke->nombre) }}?')">
                        @csrf
                        <button type="submit" style="font-size:0.68rem;color:#9B8C7A;background:none;border:1px solid #DDD0C0;border-radius:6px;padding:4px 10px;cursor:pointer;font-family:'DM Sans',sans-serif">
                            Cerrar queque
                        </button>
                    </form>
                </div>
            </div>

            {{-- SVG pie por keke --}}
            <script>
            (function() {
                const total = {{ $keke->total_tajadas }};
                const vendidas = {{ $vendidas }};
                const svgEl = document.getElementById('keke-svg-{{ $keke->id }}');
                const CX=100,CY=100,R=90,Ri=32,TAU=2*Math.PI;
                const gap = total > 1 ? 0.035 : 0;
                function pt(cx,cy,r,a){return[cx+r*Math.cos(a),cy+r*Math.sin(a)];}
                for(let i=0;i<total;i++){
                    const a0=(i/total)*TAU-Math.PI/2+gap;
                    const a1=((i+1)/total)*TAU-Math.PI/2-gap;
                    const large=(a1-a0)>Math.PI?1:0;
                    const[ox0,oy0]=pt(CX,CY,R,a0),[ox1,oy1]=pt(CX,CY,R,a1);
                    const[ix0,iy0]=pt(CX,CY,Ri,a0),[ix1,iy1]=pt(CX,CY,Ri,a1);
                    const d=`M ${ix0} ${iy0} L ${ox0} ${oy0} A ${R} ${R} 0 ${large} 1 ${ox1} ${oy1} L ${ix1} ${iy1} A ${Ri} ${Ri} 0 ${large} 0 ${ix0} ${iy0} Z`;
                    const sold=i<vendidas;
                    const path=document.createElementNS('http://www.w3.org/2000/svg','path');
                    path.setAttribute('d',d);
                    path.setAttribute('fill',sold?'#D4C9BC':(i%2===0?'#C4773A':'#D4895A'));
                    path.setAttribute('stroke','#FDFAF5');
                    path.setAttribute('stroke-width','1.5');
                    if(!sold){
                        path.classList.add('slice-btn');
                        path.addEventListener('click',()=>{
                            document.getElementById('form-slice-{{ $keke->id }}').submit();
                        });
                    } else { path.classList.add('slice-sold'); }
                    svgEl.appendChild(path);
                }
                const txt=document.createElementNS('http://www.w3.org/2000/svg','text');
                txt.setAttribute('x',CX);txt.setAttribute('y',CY+5);
                txt.setAttribute('text-anchor','middle');txt.setAttribute('font-size','22');
                txt.setAttribute('font-weight','700');txt.setAttribute('fill','#1E1407');
                txt.setAttribute('font-family','Cormorant Garamond,Georgia,serif');
                txt.textContent=total-vendidas;svgEl.appendChild(txt);
                const sub=document.createElementNS('http://www.w3.org/2000/svg','text');
                sub.setAttribute('x',CX);sub.setAttribute('y',CY+22);
                sub.setAttribute('text-anchor','middle');sub.setAttribute('font-size','9');
                sub.setAttribute('fill','#9B8C7A');sub.setAttribute('font-family','DM Sans,sans-serif');
                sub.textContent='restantes';svgEl.appendChild(sub);
            })();
            </script>
            <form id="form-slice-{{ $keke->id }}" action="{{ route('kekes.vender', $keke) }}" method="POST" style="display:none">
                @csrf <input type="hidden" name="tajadas" value="1">
            </form>

            @endforeach
        </div>
    @endif

    {{-- Cerrados --}}
    @if($kekesCerrados->isNotEmpty())
    <div>
        <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;color:#9B8C7A;margin-bottom:0.75rem">Queques cerrados (últimos 10)</div>
        <div class="g-card" style="overflow:hidden">
            <table class="g-table">
                <thead><tr><th>Nombre</th><th>Tajadas</th><th>Vendidas</th><th>Precio</th><th>Total</th><th>Fecha</th></tr></thead>
                <tbody>
                    @foreach($kekesCerrados as $k)
                    <tr>
                        <td style="font-weight:600;color:#1E1407">{{ $k->nombre }}</td>
                        <td>{{ $k->total_tajadas }}</td>
                        <td><span style="font-weight:700;color:{{ $k->_vendidas>=$k->total_tajadas?'#3E7155':'#C4773A' }}">{{ $k->_vendidas }}</span></td>
                        <td>S/. {{ number_format($k->precio_tajada,2) }}</td>
                        <td style="font-weight:700;color:#3E7155">S/. {{ number_format($k->_vendidas*$k->precio_tajada,2) }}</td>
                        <td style="font-size:0.75rem;color:#9B8C7A">{{ $k->created_at->format('d/m/Y') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Modal: Registrar queque --}}
    <div id="modal-keke-nuevo"
         onclick="if(event.target===this)this.style.display='none'"
         style="display:none;position:fixed;inset:0;background:rgba(30,20,7,0.45);z-index:900;align-items:center;justify-content:center;padding:1rem">
        <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:1rem;width:100%;max-width:400px;padding:2rem;box-shadow:0 24px 48px rgba(30,20,7,0.18)">
            <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.4rem;font-weight:600;color:#1E1407;margin-bottom:1.5rem">Registrar queque</h2>
            <form action="{{ route('kekes.store') }}" method="POST">
                @csrf
                <div style="display:flex;flex-direction:column;gap:1rem">
                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Nombre</label>
                        <input name="nombre" value="Queque del día" required style="width:100%;padding:9px 12px;border:1.5px solid #DDD0C0;border-radius:8px;background:#fff;font-size:0.88rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none" onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem">
                        <div>
                            <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">N.° tajadas <span style="color:#A6375A">*</span></label>
                            <input type="number" name="total_tajadas" min="1" max="100" required placeholder="12" id="keke-inp-tajadas" style="width:100%;padding:9px 12px;border:1.5px solid #DDD0C0;border-radius:8px;background:#fff;font-size:0.88rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none" onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'" oninput="actualizarPreviewPie(this.value)">
                        </div>
                        <div>
                            <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Precio / tajada <span style="color:#A6375A">*</span></label>
                            <input type="number" name="precio_tajada" step="0.10" min="0" required placeholder="5.00" style="width:100%;padding:9px 12px;border:1.5px solid #DDD0C0;border-radius:8px;background:#fff;font-size:0.88rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none" onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                        </div>
                    </div>
                    <div style="text-align:center">
                        <svg id="keke-preview-pie" width="100" height="100" viewBox="0 0 200 200" style="filter:drop-shadow(0 2px 6px rgba(30,20,7,0.1))"></svg>
                        <div style="font-size:0.65rem;color:#9B8C7A;margin-top:3px">Vista previa</div>
                    </div>
                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Notas <span style="color:#C5B8A4">(opcional)</span></label>
                        <input name="notas" placeholder="Ej. De chocolate, 16 porciones..." style="width:100%;padding:9px 12px;border:1.5px solid #DDD0C0;border-radius:8px;background:#fff;font-size:0.88rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none" onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>
                    <div style="display:flex;gap:8px;justify-content:flex-end;padding-top:0.25rem">
                        <button type="button" onclick="document.getElementById('modal-keke-nuevo').style.display='none'" style="padding:9px 18px;font-size:0.82rem;color:#4A3728;background:#F5EFE6;border:1.5px solid #DDD0C0;border-radius:8px;cursor:pointer;font-family:'DM Sans',sans-serif">Cancelar</button>
                        <button type="submit" class="btn-primary" style="padding:9px 22px;font-size:0.82rem">Registrar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

</div>{{-- /tab queques --}}

<script>
// ── Tab switcher ──
function switchTiendaTab(name) {
    document.querySelectorAll('.tienda-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.ttab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tienda-tab-' + name).classList.add('active');
    document.getElementById('ttab-btn-' + name).classList.add('active');
}

// ── POS ──
let carrito = {};
let metodoPago = 'efectivo';
document.addEventListener('DOMContentLoaded', () => selPago('efectivo'));

function selPago(val) {
    metodoPago = val;
    document.querySelectorAll('[data-pago]').forEach(btn => {
        const active = btn.dataset.pago === val;
        btn.style.background  = active ? '#3E7155' : '#F5EFE6';
        btn.style.color       = active ? '#fff'    : '#4A3728';
        btn.style.borderColor = active ? '#3E7155' : '#DDD0C0';
    });
}
function añadir(id, nombre, precio) {
    if (carrito[id]) carrito[id].cantidad++;
    else carrito[id] = { nombre, precio, cantidad: 1 };
    renderTicket();
}
function quitar(id) {
    if (!carrito[id]) return;
    carrito[id].cantidad--;
    if (carrito[id].cantidad <= 0) delete carrito[id];
    renderTicket();
}
function renderTicket() {
    const lineas = document.getElementById('ticket-lineas');
    const total  = document.getElementById('ticket-total');
    const items  = Object.entries(carrito);
    if (!lineas || !total) return;
    if (items.length === 0) {
        lineas.innerHTML = '<p style="text-align:center;color:#9B8C7A;font-size:0.82rem;padding:2rem 1rem;font-style:italic">Toca un producto para añadirlo</p>';
        total.textContent = 'S/. 0.00'; return;
    }
    let html = '', suma = 0;
    items.forEach(([id, item]) => {
        const subtotal = item.precio * item.cantidad; suma += subtotal;
        html += `<div style="display:flex;align-items:center;justify-content:space-between;padding:9px 14px;border-bottom:1px solid #F5EFE6">
            <div style="flex:1;min-width:0"><div style="font-weight:600;color:#1E1407;font-size:0.82rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${item.nombre}</div>
            <div style="color:#9B8C7A;font-size:0.7rem">S/. ${item.precio.toFixed(2)} × ${item.cantidad}</div></div>
            <div style="display:flex;align-items:center;gap:10px;margin-left:8px">
            <span style="font-weight:700;color:#4A3728;font-size:0.85rem">${subtotal.toFixed(2)}</span>
            <button onclick="quitar(${id})" style="color:#A6375A;font-size:1.1rem;font-weight:700;background:none;border:none;cursor:pointer;width:20px;text-align:center;line-height:1">×</button>
            </div></div>`;
    });
    lineas.innerHTML = html;
    total.textContent = 'S/. ' + suma.toFixed(2);
}
function cobrar() {
    if (Object.keys(carrito).length === 0) { alert('El ticket está vacío.'); return; }
    const items = Object.entries(carrito).map(([id, item]) => ({ id: parseInt(id), qty: item.cantidad }));
    const habitacionId = document.getElementById('select-habitacion').value;
    fetch('{{ route('ventas.store') }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        body: JSON.stringify({ items, habitacion_id: habitacionId || null, metodo_pago: metodoPago }),
    })
    .then(r => r.json())
    .then(data => {
        if (data.ok) {
            limpiarTicket();
            document.getElementById('select-habitacion').value = '';
            const toast = document.getElementById('venta-toast');
            toast.textContent = '✓ Venta registrada: S/. ' + data.total.toFixed(2);
            toast.style.display = 'block'; toast.style.opacity = '1';
            setTimeout(() => { toast.style.opacity = '0'; setTimeout(() => toast.style.display = 'none', 300); }, 2200);
        } else { alert('Error al registrar la venta.'); }
    })
    .catch(() => alert('Error de conexión.'));
}
function limpiarTicket() { carrito = {}; renderTicket(); }

// ── Keke preview pie ──
function drawPie(svgEl, total, vendidas) {
    svgEl.innerHTML = '';
    if (!total || total < 1) return;
    const CX=100,CY=100,R=90,Ri=28,TAU=2*Math.PI,gap=total>1?0.04:0;
    function pt(cx,cy,r,a){return[cx+r*Math.cos(a),cy+r*Math.sin(a)];}
    for(let i=0;i<total;i++){
        const a0=(i/total)*TAU-Math.PI/2+gap,a1=((i+1)/total)*TAU-Math.PI/2-gap;
        const large=(a1-a0)>Math.PI?1:0;
        const[ox0,oy0]=pt(CX,CY,R,a0),[ox1,oy1]=pt(CX,CY,R,a1);
        const[ix0,iy0]=pt(CX,CY,Ri,a0),[ix1,iy1]=pt(CX,CY,Ri,a1);
        const d=`M ${ix0} ${iy0} L ${ox0} ${oy0} A ${R} ${R} 0 ${large} 1 ${ox1} ${oy1} L ${ix1} ${iy1} A ${Ri} ${Ri} 0 ${large} 0 ${ix0} ${iy0} Z`;
        const sold=i<vendidas;
        const path=document.createElementNS('http://www.w3.org/2000/svg','path');
        path.setAttribute('d',d);path.setAttribute('fill',sold?'#D4C9BC':(i%2===0?'#C4773A':'#D4895A'));
        path.setAttribute('stroke','#FDFAF5');path.setAttribute('stroke-width','2');
        svgEl.appendChild(path);
    }
    const txt=document.createElementNS('http://www.w3.org/2000/svg','text');
    txt.setAttribute('x',CX);txt.setAttribute('y',CY+8);txt.setAttribute('text-anchor','middle');
    txt.setAttribute('font-size','28');txt.setAttribute('font-weight','700');txt.setAttribute('fill','#1E1407');
    txt.setAttribute('font-family','Cormorant Garamond,Georgia,serif');txt.textContent=total-vendidas;
    svgEl.appendChild(txt);
}
function actualizarPreviewPie(val) {
    const n=parseInt(val);
    drawPie(document.getElementById('keke-preview-pie'),isNaN(n)?0:n,0);
}
actualizarPreviewPie(12);

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') document.getElementById('modal-keke-nuevo').style.display = 'none';
});
</script>

</x-app-layout>

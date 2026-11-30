<x-app-layout>
    <x-slot name="header">Inventario</x-slot>

    <div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:0.75rem">
        <div>
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Inventario de tienda</h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Control de stock · Se descuenta automáticamente con cada venta</p>
        </div>
        <a href="{{ route('ventas.index') }}"
           style="display:inline-flex;align-items:center;gap:5px;font-size:0.78rem;font-weight:600;color:#9B8C7A;padding:6px 12px;border:1.5px solid #DDD0C0;border-radius:8px;text-decoration:none;background:#FDFAF5"
           onmouseover="this.style.borderColor='#B8935A';this.style.color='#4A3728'" onmouseout="this.style.borderColor='#DDD0C0';this.style.color='#9B8C7A'">
            Ir a Tienda
        </a>
    </div>

    @if(session('success'))
        <div class="flash-success">{{ session('success') }}</div>
    @endif

    {{-- KPI Cards --}}
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:0.75rem;margin-bottom:1.5rem">
        <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.75rem;padding:1rem 1.1rem">
            <span style="font-size:0.62rem;font-weight:700;letter-spacing:0.07em;text-transform:uppercase;color:#9B8C7A">Productos</span>
            <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2.2rem;font-weight:700;color:#1E1407;line-height:1.1;margin-top:2px">{{ $productos->count() }}</div>
            <div style="font-size:0.7rem;color:#9B8C7A;margin-top:2px">en catálogo</div>
        </div>
        <div style="background:#fef9ec;border:1.5px solid {{ $bajos > 0 ? '#A07820' : '#DDD0C0' }};border-radius:0.75rem;padding:1rem 1.1rem">
            <span style="font-size:0.62rem;font-weight:700;letter-spacing:0.07em;text-transform:uppercase;color:#9B8C7A">Stock bajo</span>
            <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2.2rem;font-weight:700;color:{{ $bajos > 0 ? '#A07820' : '#1E1407' }};line-height:1.1;margin-top:2px">{{ $bajos }}</div>
            <div style="font-size:0.7rem;color:#9B8C7A;margin-top:2px">por debajo del mínimo</div>
        </div>
        <div style="background:#fbeef3;border:1.5px solid {{ $agotados > 0 ? '#A6375A' : '#DDD0C0' }};border-radius:0.75rem;padding:1rem 1.1rem">
            <span style="font-size:0.62rem;font-weight:700;letter-spacing:0.07em;text-transform:uppercase;color:#9B8C7A">Agotados</span>
            <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2.2rem;font-weight:700;color:{{ $agotados > 0 ? '#A6375A' : '#1E1407' }};line-height:1.1;margin-top:2px">{{ $agotados }}</div>
            <div style="font-size:0.7rem;color:#9B8C7A;margin-top:2px">sin stock disponible</div>
        </div>
    </div>

    @if($productos->isEmpty())
        <div style="text-align:center;padding:4rem 1rem;background:#FDFAF5;border:1px dashed #DDD0C0;border-radius:0.875rem">
            <p style="font-size:0.9rem;color:#9B8C7A">No hay productos en catálogo.</p>
        </div>
    @else
        @php $esRecepcionista = Auth::user()->rol === 'recepcionista'; @endphp
        <div class="g-card" style="overflow:hidden">
            <table class="g-table">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th style="text-align:center">Precio</th>
                        <th style="text-align:center">Stock actual</th>
                        <th style="text-align:center">Estado</th>
                        @if(!$esRecepcionista)
                            <th style="text-align:center;width:120px">Mínimo</th>
                        @endif
                        <th style="text-align:left;width:260px">Agregar unidades</th>
                        @if(!$esRecepcionista)
                            <th style="text-align:left;width:180px">Ajuste manual</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($productos as $p)
                        @php
                            if ($p->stock <= 0) {
                                $estadoBg = '#fce4ec'; $estadoColor = '#8c2240'; $estadoLabel = 'Agotado';
                                $stockBg = '#fce4ec'; $stockColor = '#8c2240';
                            } elseif ($p->stock <= $p->stock_minimo) {
                                $estadoBg = '#fef4cc'; $estadoColor = '#7a5800'; $estadoLabel = 'Stock bajo';
                                $stockBg = '#fef4cc'; $stockColor = '#7a5800';
                            } else {
                                $estadoBg = '#d6f0e2'; $estadoColor = '#1e5c38'; $estadoLabel = 'OK';
                                $stockBg = '#d6f0e2'; $stockColor = '#1e5c38';
                            }
                        @endphp
                        <tr style="{{ !$p->activo ? 'opacity:0.5' : '' }}">
                            <td>
                                <div style="display:flex;align-items:center;gap:8px">
                                    <span style="font-size:1.25rem">{{ $p->icono }}</span>
                                    <span style="font-weight:600;color:#1E1407">{{ $p->nombre }}</span>
                                    @if(!$p->activo)
                                        <span style="font-size:0.62rem;background:#EDE3D4;color:#9B8C7A;padding:1px 6px;border-radius:999px">Inactivo</span>
                                    @endif
                                </div>
                            </td>
                            <td style="text-align:center;font-family:'Cormorant Garamond',serif;font-size:1rem;font-weight:700;color:#4A3728">
                                S/. {{ number_format($p->precio, 2) }}
                            </td>
                            <td style="text-align:center">
                                <span style="font-family:'Cormorant Garamond',serif;font-size:1.5rem;font-weight:700;background:{{ $stockBg }};color:{{ $stockColor }};padding:2px 14px;border-radius:0.5rem;display:inline-block;min-width:48px">
                                    {{ $p->stock }}
                                </span>
                            </td>
                            <td style="text-align:center">
                                <span style="font-size:0.68rem;font-weight:700;padding:3px 10px;border-radius:999px;background:{{ $estadoBg }};color:{{ $estadoColor }}">
                                    {{ $estadoLabel }}
                                </span>
                            </td>
                            {{-- Editar mínimo (solo admin/empleado) --}}
                            @if(!$esRecepcionista)
                            <td style="text-align:center">
                                <form action="{{ route('inventario.minimo', $p) }}" method="POST" style="display:flex;gap:4px;justify-content:center">
                                    @csrf
                                    <input type="number" name="stock_minimo" value="{{ $p->stock_minimo }}" min="0"
                                           style="width:60px;text-align:center;border:1.5px solid #DDD0C0;border-radius:6px;padding:5px 6px;font-size:0.82rem;font-family:'DM Sans',sans-serif;background:#fff;color:#1E1407"
                                           onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                                    <button type="submit"
                                            style="padding:5px 8px;background:#EDE3D4;color:#4A3728;border:1.5px solid #DDD0C0;border-radius:6px;font-size:0.72rem;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif"
                                            onmouseover="this.style.background='#DDD0C0'" onmouseout="this.style.background='#EDE3D4'">✓</button>
                                </form>
                            </td>
                            @endif
                            {{-- Entrada de stock --}}
                            <td>
                                <form action="{{ route('inventario.ajustar', $p) }}" method="POST" style="display:flex;gap:4px;align-items:center">
                                    @csrf
                                    <input type="hidden" name="tipo" value="entrada">
                                    <input type="number" name="cantidad" min="1" placeholder="Ej: 12" required
                                           style="width:80px;border:1.5px solid #DDD0C0;border-radius:6px;padding:5px 8px;font-size:0.82rem;font-family:'DM Sans',sans-serif;background:#fff;color:#1E1407"
                                           onfocus="this.style.borderColor='#3E7155'" onblur="this.style.borderColor='#DDD0C0'">
                                    <button type="submit"
                                            style="padding:5px 10px;background:#3E7155;color:#fff;border:none;border-radius:6px;font-size:0.72rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;white-space:nowrap"
                                            onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
                                        + Agregar
                                    </button>
                                </form>
                            </td>
                            {{-- Ajuste absoluto (solo admin/empleado) --}}
                            @if(!$esRecepcionista)
                            <td>
                                <form action="{{ route('inventario.ajustar', $p) }}" method="POST" style="display:flex;gap:4px;align-items:center">
                                    @csrf
                                    <input type="hidden" name="tipo" value="ajuste">
                                    <input type="number" name="cantidad" min="0" placeholder="Total real"
                                           style="width:80px;border:1.5px solid #DDD0C0;border-radius:6px;padding:5px 8px;font-size:0.82rem;font-family:'DM Sans',sans-serif;background:#fff;color:#1E1407"
                                           onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                                    <button type="submit"
                                            style="padding:5px 10px;background:#B8935A;color:#fff;border:none;border-radius:6px;font-size:0.72rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;white-space:nowrap"
                                            onmouseover="this.style.background='#9A7A48'" onmouseout="this.style.background='#B8935A'">
                                        Fijar
                                    </button>
                                </form>
                            </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p style="font-size:0.7rem;color:#9B8C7A;margin-top:0.75rem">
            «Agregar» suma al stock actual · «Fijar» establece la cantidad exacta tras un conteo físico
        </p>
    @endif

</x-app-layout>

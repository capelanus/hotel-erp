<x-app-layout>

    {{-- Header --}}
    <div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:0.75rem">
        <div>
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Gastos del Hotel</h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Gastos fijos mensuales — se aplican todos los meses</p>
        </div>
        @if($total > 0)
        <div style="text-align:right">
            <div style="font-size:0.62rem;font-weight:700;text-transform:uppercase;letter-spacing:0.07em;color:#9B8C7A">Total mensual</div>
            <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2rem;font-weight:700;color:#A6375A;line-height:1.1">S/. {{ number_format($total, 2) }}</div>
            <div style="font-size:0.68rem;color:#9B8C7A;margin-top:2px">{{ $gastos->count() }} concepto{{ $gastos->count() !== 1 ? 's' : '' }}</div>
        </div>
        @endif
    </div>

    @if(session('success'))
        <div class="flash-success">{{ session('success') }}</div>
    @endif

    <div style="display:grid;grid-template-columns:1fr 360px;gap:1.5rem;align-items:start">

        {{-- Lista de gastos --}}
        <div>
            @if($gastos->isEmpty())
                <div style="background:#FDFAF5;border:1px dashed #DDD0C0;border-radius:0.75rem;padding:3rem;text-align:center">
                    <p style="font-size:0.9rem;color:#9B8C7A;font-style:italic">Aún no hay gastos registrados.<br>Agrégalos con el formulario de la derecha.</p>
                </div>
            @else

                @foreach($categorias as $catKey => $catLabel)
                @if($porCateg->has($catKey))
                @php $c = $colores[$catKey]; $gastosCateg = $porCateg[$catKey]; @endphp
                <div style="margin-bottom:1.25rem">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:0.5rem">
                        <span style="font-size:0.68rem;font-weight:700;text-transform:uppercase;letter-spacing:0.07em;padding:3px 10px;border-radius:999px;background:{{ $c['bg'] }};color:{{ $c['color'] }};border:1.5px solid {{ $c['border'] }}">
                            {{ $catLabel }}
                        </span>
                        <span style="font-size:0.78rem;font-weight:700;color:#9B8C7A">S/. {{ number_format($gastosCateg->sum('monto'), 2) }} / mes</span>
                    </div>
                    <div class="g-card" style="overflow:hidden">
                        <table class="g-table">
                            <tbody>
                                @foreach($gastosCateg as $g)
                                <tr id="row-{{ $g->id }}">
                                    <td style="font-weight:600;color:#1E1407">{{ $g->nombre }}</td>
                                    <td style="color:#9B8C7A;font-size:0.78rem">
                                        @if($g->metodo_pago)
                                            <span style="font-size:0.68rem;font-weight:600;color:{{ ['efectivo'=>'#3E7155','yape_plin'=>'#6B4FA0','transferencia'=>'#B8935A'][$g->metodo_pago] ?? '#9B8C7A' }}">
                                                {{ ['efectivo'=>'Efectivo','yape_plin'=>'Yape/Plin','transferencia'=>'Transferencia'][$g->metodo_pago] ?? $g->metodo_pago }}
                                            </span>
                                        @endif
                                        @if($g->notas)
                                            <div style="font-size:0.7rem;color:#C5B8A4;margin-top:1px">{{ $g->notas }}</div>
                                        @endif
                                    </td>
                                    <td style="text-align:right;font-weight:700;color:#A6375A;white-space:nowrap">S/. {{ number_format($g->monto, 2) }}</td>
                                    <td style="text-align:right;white-space:nowrap;width:90px">
                                        <div style="display:flex;gap:6px;justify-content:flex-end">
                                            <button onclick="abrirEditar({{ $g->id }})"
                                                    style="font-size:0.72rem;font-weight:600;color:#B8935A;padding:3px 9px;border:1.5px solid #D4AA6E;border-radius:6px;background:#fff;cursor:pointer;font-family:'DM Sans',sans-serif">
                                                Editar
                                            </button>
                                            <form method="POST" action="{{ route('gastos-hotel.destroy', $g) }}" onsubmit="return confirm('¿Eliminar {{ $g->nombre }}?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" style="font-size:0.72rem;font-weight:600;color:#8c2240;padding:3px 9px;border:1.5px solid #f0b3c7;border-radius:6px;background:#fce4ec;cursor:pointer;font-family:'DM Sans',sans-serif">×</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <tr id="edit-{{ $g->id }}" style="display:none;background:#FDFAF5">
                                    <td colspan="4" style="padding:0.875rem 1rem">
                                        <form method="POST" action="{{ route('gastos-hotel.update', $g) }}" style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:flex-end">
                                            @csrf @method('PUT')
                                            <div>
                                                <label style="display:block;font-size:0.65rem;font-weight:700;color:#9B8C7A;margin-bottom:3px">Concepto</label>
                                                <input type="text" name="nombre" value="{{ $g->nombre }}" required
                                                       style="border:1.5px solid #DDD0C0;border-radius:6px;padding:6px 9px;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;width:150px">
                                            </div>
                                            <div>
                                                <label style="display:block;font-size:0.65rem;font-weight:700;color:#9B8C7A;margin-bottom:3px">Categoría</label>
                                                <select name="categoria" style="border:1.5px solid #DDD0C0;border-radius:6px;padding:6px 9px;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;background:#fff">
                                                    @foreach($categorias as $k => $v)
                                                        <option value="{{ $k }}" {{ $g->categoria === $k ? 'selected' : '' }}>{{ $v }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label style="display:block;font-size:0.65rem;font-weight:700;color:#9B8C7A;margin-bottom:3px">Monto S/.</label>
                                                <input type="number" step="0.01" min="0.01" name="monto" value="{{ $g->monto }}" required
                                                       style="border:1.5px solid #DDD0C0;border-radius:6px;padding:6px 9px;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;width:90px">
                                            </div>
                                            <div>
                                                <label style="display:block;font-size:0.65rem;font-weight:700;color:#9B8C7A;margin-bottom:3px">Método</label>
                                                <select name="metodo_pago" style="border:1.5px solid #DDD0C0;border-radius:6px;padding:6px 9px;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;background:#fff">
                                                    <option value="">—</option>
                                                    <option value="efectivo" {{ $g->metodo_pago === 'efectivo' ? 'selected' : '' }}>Efectivo</option>
                                                    <option value="yape_plin" {{ $g->metodo_pago === 'yape_plin' ? 'selected' : '' }}>Yape / Plin</option>
                                                    <option value="transferencia" {{ $g->metodo_pago === 'transferencia' ? 'selected' : '' }}>Transferencia</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label style="display:block;font-size:0.65rem;font-weight:700;color:#9B8C7A;margin-bottom:3px">Notas</label>
                                                <input type="text" name="notas" value="{{ $g->notas }}" placeholder="Opcional"
                                                       style="border:1.5px solid #DDD0C0;border-radius:6px;padding:6px 9px;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;width:140px">
                                            </div>
                                            <div style="display:flex;gap:6px">
                                                <button type="submit" style="background:#3E7155;color:#fff;font-size:0.78rem;font-weight:700;padding:7px 14px;border-radius:6px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif">Guardar</button>
                                                <button type="button" onclick="abrirEditar({{ $g->id }})" style="background:#EDE3D4;color:#4A3728;font-size:0.78rem;font-weight:500;padding:7px 12px;border-radius:6px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif">Cancelar</button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif
                @endforeach

                {{-- Total --}}
                <div style="background:#1E1407;border-radius:0.75rem;padding:1rem 1.25rem;display:flex;align-items:center;justify-content:space-between;margin-top:0.5rem">
                    <div>
                        <div style="font-size:0.6rem;font-weight:700;text-transform:uppercase;letter-spacing:0.07em;color:#9B8C7A">Total mensual fijo</div>
                        <div style="font-size:0.68rem;color:#9B8C7A;margin-top:2px">{{ $gastos->count() }} concepto{{ $gastos->count() !== 1 ? 's' : '' }} · se aplica cada mes</div>
                    </div>
                    <span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:700;color:#F48FB1">S/. {{ number_format($total, 2) }}</span>
                </div>
            @endif
        </div>

        {{-- Formulario nuevo gasto --}}
        <div style="position:sticky;top:1rem">
            <div class="g-card" style="padding:1.25rem">
                <h3 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.15rem;font-weight:600;color:#1E1407;margin-bottom:0.25rem">Nuevo gasto fijo</h3>
                <p style="font-size:0.75rem;color:#9B8C7A;margin-bottom:1rem">Se registra una vez y aplica todos los meses</p>

                <form method="POST" action="{{ route('gastos-hotel.store') }}">
                    @csrf

                    <div style="margin-bottom:0.75rem">
                        <label style="display:block;font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.07em;margin-bottom:4px">Concepto *</label>
                        <input type="text" name="nombre" required placeholder="Ej: Alquiler, Agua, Netflix…"
                               value="{{ old('nombre') }}"
                               style="width:100%;border:1.5px solid #DDD0C0;border-radius:7px;padding:8px 11px;font-size:0.85rem;font-family:'DM Sans',sans-serif;color:#1E1407;background:#FDFAF5;box-sizing:border-box"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                        @error('nombre')<div style="font-size:0.72rem;color:#A6375A;margin-top:3px">{{ $message }}</div>@enderror
                    </div>

                    <div style="margin-bottom:0.75rem">
                        <label style="display:block;font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.07em;margin-bottom:4px">Categoría *</label>
                        <select name="categoria" required
                                style="width:100%;border:1.5px solid #DDD0C0;border-radius:7px;padding:8px 11px;font-size:0.85rem;font-family:'DM Sans',sans-serif;color:#1E1407;background:#FDFAF5;box-sizing:border-box"
                                onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                            <option value="">Seleccionar…</option>
                            @foreach($categorias as $k => $v)
                                <option value="{{ $k }}" {{ old('categoria') === $k ? 'selected' : '' }}>{{ $v }}</option>
                            @endforeach
                        </select>
                        @error('categoria')<div style="font-size:0.72rem;color:#A6375A;margin-top:3px">{{ $message }}</div>@enderror
                    </div>

                    <div style="margin-bottom:0.75rem">
                        <label style="display:block;font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.07em;margin-bottom:4px">Monto mensual (S/.) *</label>
                        <input type="number" step="0.01" min="0.01" name="monto" required placeholder="0.00"
                               value="{{ old('monto') }}"
                               style="width:100%;border:1.5px solid #DDD0C0;border-radius:7px;padding:8px 11px;font-size:0.85rem;font-family:'DM Sans',sans-serif;color:#1E1407;background:#FDFAF5;box-sizing:border-box"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                        @error('monto')<div style="font-size:0.72rem;color:#A6375A;margin-top:3px">{{ $message }}</div>@enderror
                    </div>

                    <div style="margin-bottom:0.75rem">
                        <label style="display:block;font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.07em;margin-bottom:4px">Método de pago habitual</label>
                        <select name="metodo_pago"
                                style="width:100%;border:1.5px solid #DDD0C0;border-radius:7px;padding:8px 11px;font-size:0.85rem;font-family:'DM Sans',sans-serif;color:#1E1407;background:#FDFAF5;box-sizing:border-box"
                                onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                            <option value="">— Opcional —</option>
                            <option value="efectivo" {{ old('metodo_pago') === 'efectivo' ? 'selected' : '' }}>Efectivo</option>
                            <option value="yape_plin" {{ old('metodo_pago') === 'yape_plin' ? 'selected' : '' }}>Yape / Plin</option>
                            <option value="transferencia" {{ old('metodo_pago') === 'transferencia' ? 'selected' : '' }}>Transferencia</option>
                        </select>
                    </div>

                    <div style="margin-bottom:1rem">
                        <label style="display:block;font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.07em;margin-bottom:4px">Notas</label>
                        <input type="text" name="notas" placeholder="Opcional" value="{{ old('notas') }}"
                               style="width:100%;border:1.5px solid #DDD0C0;border-radius:7px;padding:8px 11px;font-size:0.85rem;font-family:'DM Sans',sans-serif;color:#1E1407;background:#FDFAF5;box-sizing:border-box"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>

                    <button type="submit"
                            style="width:100%;padding:10px;font-size:0.85rem;font-weight:700;background:#A6375A;color:#fff;border:none;border-radius:7px;cursor:pointer;font-family:'DM Sans',sans-serif"
                            onmouseover="this.style.background='#8c2240'" onmouseout="this.style.background='#A6375A'">
                        + Agregar gasto fijo
                    </button>
                </form>
            </div>
        </div>

    </div>

    <script>
    function abrirEditar(id) {
        const fila = document.getElementById('edit-' + id);
        fila.style.display = fila.style.display === 'none' ? 'table-row' : 'none';
    }
    </script>

</x-app-layout>

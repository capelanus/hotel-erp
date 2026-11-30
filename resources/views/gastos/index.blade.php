<x-app-layout>

    {{-- Header --}}
    <div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:0.75rem">
        <div>
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">
                @if($esAdmin) Gastos del día @else Registro de gastos @endif
            </h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">
                @if($esAdmin)
                    {{ $diaHoteleroInicio->format('d/m/Y H:i') }} — {{ $diaHoteleroFin->format('d/m/Y H:i') }}
                    · Total: <span style="font-weight:700;color:#A6375A">S/. {{ number_format($gastosTotal, 2) }}</span>
                @else
                    {{ Auth::user()->nombre }}
                    @if($turno)
                        · turno desde {{ \Carbon\Carbon::parse($turno->inicio_turno)->format('H:i') }}
                    @endif
                    · Total: <span style="font-weight:700;color:#A6375A">S/. {{ number_format($gastosTotal, 2) }}</span>
                @endif
            </p>
        </div>
        <a href="{{ route('turno.mi') }}"
           style="display:inline-flex;align-items:center;gap:6px;font-size:0.78rem;font-weight:700;color:#4A3728;background:#F5EFE6;border:1.5px solid #DDD0C0;padding:8px 16px;border-radius:8px;text-decoration:none"
           onmouseover="this.style.background='#EDE3D4'" onmouseout="this.style.background='#F5EFE6'">
            ← Mi turno
        </a>
    </div>

    @if(session('success'))
        <div style="background:#d6f0e2;border:1.5px solid #3E7155;border-radius:0.75rem;padding:0.75rem 1rem;margin-bottom:1rem;font-size:0.82rem;color:#1e5c38;font-weight:600">
            {{ session('success') }}
        </div>
    @endif

    {{-- Formulario --}}
    <div class="g-card" style="padding:1.25rem;margin-bottom:1.25rem">
        <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.1rem;font-weight:600;color:#1E1407;margin-bottom:1rem">Registrar nuevo gasto</h2>
        <form action="{{ route('gastos.store') }}" method="POST">
            @csrf
            <div style="display:flex;flex-wrap:wrap;gap:0.75rem;align-items:end">
                @if($esAdmin)
                <div>
                    <label style="display:block;font-size:0.68rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Fecha</label>
                    <input type="date" name="fecha" value="{{ \Carbon\Carbon::today()->toDateString() }}" max="{{ \Carbon\Carbon::today()->toDateString() }}"
                           style="padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none"
                           onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                </div>
                @endif
                <div>
                    <label style="display:block;font-size:0.68rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Categoría <span style="color:#A6375A">*</span></label>
                    <select name="categoria" id="gasto-categoria" required
                            onchange="toggleTaxistaSelect(this.value)"
                            style="width:100%;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none"
                            onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                        <option value="">Seleccionar…</option>
                        @foreach($categorias as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div id="taxista-select-wrap" style="display:none">
                    <label style="display:block;font-size:0.68rem;font-weight:700;color:#A6375A;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Taxista <span style="color:#A6375A">*</span></label>
                    <select name="taxista_id" id="gasto-taxista"
                            style="padding:8px 10px;border:1.5px solid #f48fb1;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none"
                            onfocus="this.style.borderColor='#8c2240'" onblur="this.style.borderColor='#f48fb1'">
                        <option value="">Seleccionar taxista…</option>
                        @foreach($taxistas as $tx)
                            <option value="{{ $tx->id }}">{{ $tx->nombre }}{{ $tx->placa ? ' · '.$tx->placa : '' }}</option>
                        @endforeach
                    </select>
                </div>
                {{-- Descripción normal --}}
                <div id="desc-normal-wrap" style="flex:1;min-width:140px">
                    <label style="display:block;font-size:0.68rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Descripción</label>
                    <input type="text" id="gasto-descripcion" name="descripcion" maxlength="200" placeholder="Detalle opcional…"
                           style="width:100%;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none;box-sizing:border-box"
                           onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                </div>
                {{-- Check-in taxi (solo para comision_taxi) --}}
                @php $taxiCheckins = $checkins->where('tipo_llegada', 'taxi')->values(); @endphp
                <div id="desc-taxi-wrap" style="display:none;flex:1;min-width:180px">
                    <label style="display:block;font-size:0.68rem;font-weight:700;color:#A6375A;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Check-in taxi <span style="color:#A6375A">*</span></label>
                    <select id="taxi-checkin-select" onchange="seleccionarCheckinTaxi(this)"
                            style="width:100%;padding:8px 10px;border:1.5px solid #f48fb1;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none"
                            onfocus="this.style.borderColor='#8c2240'" onblur="this.style.borderColor='#f48fb1'">
                        <option value="">Seleccionar check-in…</option>
                        @forelse($taxiCheckins as $tc)
                        <option value="{{ $tc->id }}"
                                data-monto="{{ $tc->comision_taxi ?? 0 }}"
                                data-desc="Hab. {{ $tc->habitacion->numero ?? '?' }} — {{ $tc->cliente->nombre ?? '—' }}">
                            Hab. {{ $tc->habitacion->numero ?? '?' }} — {{ $tc->cliente->nombre ?? '—' }}{{ $tc->comision_taxi ? ' · S/. '.number_format($tc->comision_taxi,2) : '' }}
                        </option>
                        @empty
                        <option value="" disabled>Sin check-ins taxi en el día</option>
                        @endforelse
                    </select>
                </div>
                <div>
                    <label style="display:block;font-size:0.68rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Monto S/. <span style="color:#A6375A">*</span></label>
                    <input type="number" id="gasto-monto" name="monto" step="0.01" min="0.01" required placeholder="0.00"
                           style="width:110px;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none"
                           onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                </div>
                <div>
                    <label style="display:block;font-size:0.68rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Pagado con</label>
                    <select name="metodo_pago" id="gasto-metodo"
                            style="padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none"
                            title="Solo lo pagado en efectivo sale del cajón en el cierre de turno">
                        @foreach(\App\Models\Gasto::METODOS as $val => $lab)
                            <option value="{{ $val }}" {{ old('metodo_pago', 'efectivo') === $val ? 'selected' : '' }}>{{ $lab }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="padding-bottom:1px">
                    <button type="submit"
                            style="padding:8px 18px;font-size:0.82rem;font-weight:700;background:#3E7155;color:#fff;border:none;border-radius:7px;cursor:pointer;font-family:'DM Sans',sans-serif;white-space:nowrap"
                            onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
                        Guardar
                    </button>
                </div>
            </div>
        </form>
    </div>

    {{-- Lista de gastos --}}
    @if($gastos->isEmpty())
        <div class="g-card" style="padding:2rem;text-align:center">
            <p style="font-size:0.82rem;color:#9B8C7A;font-style:italic">Sin gastos registrados en este día.</p>
        </div>
    @else
        <div class="g-card" style="overflow:hidden">
            <table class="g-table">
                <thead><tr>
                    <th>Categoría</th>
                    <th>Descripción</th>
                    @if($esAdmin)<th>Registrado por</th>@endif
                    <th>Hora</th>
                    <th style="text-align:right">Monto</th>
                    <th style="width:40px"></th>
                </tr></thead>
                <tbody>
                    @foreach($gastos as $g)
                    <tr>
                        <td>
                            <span style="font-size:0.68rem;font-weight:700;padding:2px 9px;border-radius:999px;background:#fce4ec;color:#8c2240;border:1px solid #f0b3c7">
                                {{ \App\Models\Gasto::$categorias[$g->categoria] ?? $g->categoria }}
                            </span>
                            @if($g->categoria === 'comision_taxi' && $g->taxista)
                                <span style="display:block;font-size:0.68rem;color:#8c2240;font-weight:600;margin-top:2px">{{ $g->taxista->nombre }}{{ $g->taxista->placa ? ' · '.$g->taxista->placa : '' }}</span>
                            @endif
                        </td>
                        <td style="color:#4A3728;font-size:0.82rem">{{ $g->descripcion ?: '—' }}</td>
                        @if($esAdmin)
                        <td style="color:#9B8C7A;font-size:0.75rem">{{ $g->usuario?->nombre ?? '—' }}</td>
                        @endif
                        <td style="color:#9B8C7A;font-size:0.75rem">{{ $g->created_at->format('H:i') }}</td>
                        <td style="text-align:right;font-weight:700;color:#A6375A;white-space:nowrap">
                            S/. {{ number_format($g->monto,2) }}
                            @unless($g->esEfectivo())
                                <div style="font-size:0.65rem;font-weight:700;color:#2D5F8A">{{ $g->metodoLabel() }}</div>
                            @endunless
                        </td>
                        <td>
                            <form action="{{ route('gastos.destroy', $g) }}" method="POST" onsubmit="return confirm('¿Eliminar este gasto?')">
                                @csrf @method('DELETE')
                                <button type="submit"
                                        style="color:#A6375A;background:none;border:none;cursor:pointer;font-size:0.78rem;font-weight:600;padding:3px 6px;border-radius:4px"
                                        onmouseover="this.style.background='#fce4ec'" onmouseout="this.style.background='none'">×</button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                @if($esAdmin && $gastos->count() > 1)
                <tfoot>
                    <tr style="background:#FFF8F0">
                        <td colspan="4" style="font-weight:700;font-size:0.78rem;color:#4A3728;text-align:right">Total del día</td>
                        <td style="text-align:right;font-weight:700;color:#A6375A">S/. {{ number_format($gastosTotal, 2) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    @endif

    {{-- ===== EFECTIVO ENTREGADO A ADMINISTRACIÓN =====
         Sale del cajón (el cuadre lo descuenta) pero no es un gasto: no
         baja el ingreso neto del turno ni del día. --}}
    <div style="margin-top:2rem">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:0.35rem;flex-wrap:wrap">
            <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.2rem;font-weight:600;color:#1E1407">Efectivo entregado a administración</h2>
            @if($entregasTotal > 0)
            <span style="font-size:0.72rem;font-weight:700;padding:3px 10px;border-radius:999px;background:#d4e6f7;color:#1a3d6e;border:1px solid #a8cff0">
                S/. {{ number_format($entregasTotal, 2) }}
            </span>
            @endif
        </div>
        <p style="font-size:0.75rem;color:#9B8C7A;margin-bottom:0.875rem">
            Cuando administración se lleva el efectivo de la caja. <strong>No es un gasto</strong>: solo se descuenta del efectivo que debe quedar en el cajón.
        </p>

        <div class="g-card" style="padding:1.25rem;margin-bottom:1rem">
            <form action="{{ route('gastos.entrega') }}" method="POST">
                @csrf
                <div style="display:flex;flex-wrap:wrap;gap:0.75rem;align-items:flex-end">
                    <div>
                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Monto S/. <span style="color:#A6375A">*</span></label>
                        <input type="number" name="monto" step="0.01" min="0.01" required placeholder="0.00"
                               style="width:110px;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none"
                               onfocus="this.style.borderColor='#2D5F8A'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Lo recibe <span style="color:#A6375A">*</span></label>
                        <select name="recibido_por_id" required
                                style="min-width:150px;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none">
                            @if($receptores->count() !== 1)<option value="">Elegir…</option>@endif
                            @foreach($receptores as $rc)
                                <option value="{{ $rc->id }}">{{ $rc->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if($esAdmin && $cajas->isNotEmpty())
                    <div>
                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">De la caja de</label>
                        <select name="caja_de_id" title="El efectivo sale del cajón de este recepcionista: su cierre lo descuenta"
                                style="min-width:150px;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none">
                            @foreach($cajas as $cj)
                                <option value="{{ $cj->id }}" @selected($cj->id === $cajaPorDefecto)>{{ $cj->nombre }}{{ $cj->id === $cajaPorDefecto ? ' (de turno)' : '' }}</option>
                            @endforeach
                            <option value="{{ Auth::id() }}" @selected(! $cajaPorDefecto)>Ninguna (lo tenía yo)</option>
                        </select>
                    </div>
                    @endif
                    <div style="flex:1;min-width:160px">
                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Nota</label>
                        <input type="text" name="nota" maxlength="150" placeholder="Ej: efectivo del turno tarde"
                               style="width:100%;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none;box-sizing:border-box"
                               onfocus="this.style.borderColor='#2D5F8A'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>
                    <div>
                        <button type="submit"
                                style="padding:8px 18px;font-size:0.82rem;font-weight:700;background:#2D5F8A;color:#fff;border:none;border-radius:7px;cursor:pointer;font-family:'DM Sans',sans-serif;white-space:nowrap"
                                onmouseover="this.style.background='#1a3d6e'" onmouseout="this.style.background='#2D5F8A'">
                            Registrar entrega
                        </button>
                    </div>
                </div>
            </form>
        </div>

        @if($entregas->isNotEmpty())
        <div class="g-card" style="overflow:hidden">
            <table class="g-table">
                <thead><tr>
                    <th>Entregado a</th>
                    @if($esAdmin)<th>Por</th>@endif
                    <th>Hora</th>
                    <th style="text-align:right">Monto</th>
                    <th style="width:40px"></th>
                </tr></thead>
                <tbody>
                    @foreach($entregas as $en)
                    <tr>
                        <td style="color:#1a3d6e;font-size:0.82rem;font-weight:600">{{ $en->descripcion }}</td>
                        @if($esAdmin)
                        <td style="color:#9B8C7A;font-size:0.75rem">{{ $en->usuario?->nombre ?? '—' }}</td>
                        @endif
                        <td style="color:#9B8C7A;font-size:0.75rem">{{ $en->created_at->format('H:i') }}</td>
                        <td style="text-align:right;font-weight:700;color:#1a3d6e">S/. {{ number_format($en->monto,2) }}</td>
                        <td>
                            <form action="{{ route('gastos.destroy', $en) }}" method="POST" onsubmit="return confirm('¿Eliminar esta entrega de efectivo?')">
                                @csrf @method('DELETE')
                                <button type="submit"
                                        style="color:#A6375A;background:none;border:none;cursor:pointer;font-size:0.78rem;font-weight:600;padding:3px 6px;border-radius:4px"
                                        onmouseover="this.style.background='#fce4ec'" onmouseout="this.style.background='none'">×</button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>

    {{-- ===== INGRESOS DE CAJA ===== --}}
    <div style="margin-top:2rem">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:0.875rem">
            <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.2rem;font-weight:600;color:#1E1407">Ingresos a caja</h2>
            @if($ingresosTotal > 0)
            <span style="font-size:0.72rem;font-weight:700;padding:3px 10px;border-radius:999px;background:#d6f0e2;color:#1e5c38;border:1px solid #b0ddc4">
                +S/. {{ number_format($ingresosTotal, 2) }}
            </span>
            @endif
        </div>

        @if(session('success_ingreso'))
            <div style="background:#d6f0e2;border:1.5px solid #3E7155;border-radius:0.75rem;padding:0.75rem 1rem;margin-bottom:1rem;font-size:0.82rem;color:#1e5c38;font-weight:600">
                {{ session('success_ingreso') }}
            </div>
        @endif

        <div class="g-card" style="padding:1.25rem;margin-bottom:1rem">
            <form action="{{ route('ingresos-caja.store') }}" method="POST">
                @csrf
                <div style="display:flex;flex-wrap:wrap;gap:0.75rem;align-items:flex-end">
                    <div style="flex:1;min-width:160px">
                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Descripción <span style="color:#A6375A">*</span></label>
                        <input type="text" name="descripcion" maxlength="200" required placeholder="Ej: préstamo a caja, dinero encontrado…"
                               style="width:100%;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none;box-sizing:border-box"
                               onfocus="this.style.borderColor='#3E7155'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Monto S/. <span style="color:#A6375A">*</span></label>
                        <input type="number" name="monto" step="0.01" min="0.01" required placeholder="0.00"
                               style="width:110px;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;outline:none"
                               onfocus="this.style.borderColor='#3E7155'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>
                    <div>
                        <button type="submit"
                                style="padding:8px 18px;font-size:0.82rem;font-weight:700;background:#3E7155;color:#fff;border:none;border-radius:7px;cursor:pointer;font-family:'DM Sans',sans-serif;white-space:nowrap"
                                onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
                            + Ingresar
                        </button>
                    </div>
                </div>
            </form>
        </div>

        @if($ingresosCaja->isNotEmpty())
        <div class="g-card" style="overflow:hidden">
            <table class="g-table">
                <thead><tr>
                    <th>Descripción</th>
                    @if($esAdmin)<th>Registrado por</th>@endif
                    <th>Hora</th>
                    <th style="text-align:right">Monto</th>
                    <th style="width:40px"></th>
                </tr></thead>
                <tbody>
                    @foreach($ingresosCaja as $inc)
                    <tr>
                        <td style="color:#1e5c38;font-size:0.82rem;font-weight:600">{{ $inc->descripcion }}</td>
                        @if($esAdmin)
                        <td style="color:#9B8C7A;font-size:0.75rem">{{ $inc->usuario?->nombre ?? '—' }}</td>
                        @endif
                        <td style="color:#9B8C7A;font-size:0.75rem">{{ $inc->created_at->format('H:i') }}</td>
                        <td style="text-align:right;font-weight:700;color:#3E7155">+S/. {{ number_format($inc->monto,2) }}</td>
                        <td>
                            <form action="{{ route('ingresos-caja.destroy', $inc) }}" method="POST" onsubmit="return confirm('¿Eliminar este ingreso?')">
                                @csrf @method('DELETE')
                                <button type="submit"
                                        style="color:#A6375A;background:none;border:none;cursor:pointer;font-size:0.78rem;font-weight:600;padding:3px 6px;border-radius:4px"
                                        onmouseover="this.style.background='#fce4ec'" onmouseout="this.style.background='none'">×</button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>

    <script>
        function toggleTaxistaSelect(categoria) {
            const show = categoria === 'comision_taxi';
            document.getElementById('taxista-select-wrap').style.display = show ? 'block' : 'none';
            document.getElementById('gasto-taxista').required = show;
            document.getElementById('desc-normal-wrap').style.display = show ? 'none' : 'block';
            document.getElementById('desc-taxi-wrap').style.display   = show ? 'block' : 'none';
            document.getElementById('gasto-descripcion').value = '';
            document.getElementById('gasto-monto').value       = '';
            if (show) document.getElementById('taxi-checkin-select').value = '';
        }

        function seleccionarCheckinTaxi(select) {
            const opt = select.options[select.selectedIndex];
            if (!opt || !opt.value) return;
            document.getElementById('gasto-descripcion').value = opt.dataset.desc  || '';
            document.getElementById('gasto-monto').value       = parseFloat(opt.dataset.monto || 0).toFixed(2);
        }
    </script>

</x-app-layout>

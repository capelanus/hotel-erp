<x-app-layout>

    <div style="max-width:680px">

        <div style="margin-bottom:1.5rem">
            <a href="{{ route('clientes.index') }}"
               style="font-size:0.78rem;color:#9B8C7A;text-decoration:none;display:inline-flex;align-items:center;gap:4px;margin-bottom:0.75rem"
               onmouseover="this.style.color='#B8935A'" onmouseout="this.style.color='#9B8C7A'">
                ← Volver a check-ins
            </a>
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">
                Editar check-in
            </h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">
                Hab. {{ $estancia->habitacion->numero ?? '—' }} · {{ $estancia->cliente->nombre ?? 'Por Horas' }}
            </p>
        </div>

        @if($errors->any())
            <div class="flash-error" style="margin-bottom:1rem">
                @foreach($errors->all() as $error)
                    <div style="font-size:0.82rem">{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('estancias.update', $estancia->id) }}">
            @csrf
            @method('PUT')

            @php $esAdmin = Auth::user()->rol === 'admin'; @endphp

            {{-- Info de check-in --}}
            <div style="background:#FDFAF5;border:1.5px solid #EDE3D4;border-radius:0.875rem;padding:1.25rem;margin-bottom:1.25rem">
                <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#9B8C7A;margin-bottom:0.875rem">
                    Check-in registrado @unless($esAdmin)<span style="font-weight:400;text-transform:none;letter-spacing:0;color:#C5B8A4;font-size:0.7rem"> · solo lectura</span>@endunless
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                    <div>
                        <div style="font-size:0.68rem;color:#9B8C7A;font-weight:600;margin-bottom:3px">Fecha entrada</div>
                        <div style="font-size:0.88rem;font-weight:600;color:#4A3728">{{ \Carbon\Carbon::parse($estancia->checkin_fecha)->format('d/m/Y') }}</div>
                    </div>
                    <div>
                        <div style="font-size:0.68rem;color:#9B8C7A;font-weight:600;margin-bottom:3px">Hora entrada</div>
                        @if($esAdmin)
                            @php
                                $checkinActual = substr(old('checkin_hora', $estancia->checkin_hora ?? '12:00'), 0, 5);
                            @endphp
                            <select name="checkin_hora"
                                    style="width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:7px 9px;font-size:0.85rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box"
                                    onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                                @for($h = 0; $h < 24; $h++)
                                    @foreach([0, 15, 30, 45] as $m)
                                        @php $val = sprintf('%02d:%02d', $h, $m); @endphp
                                        <option value="{{ $val }}" @selected($val === $checkinActual)>{{ $val }}</option>
                                    @endforeach
                                @endfor
                            </select>
                            @error('checkin_hora')<p style="font-size:0.75rem;color:#A6375A;margin-top:4px">{{ $message }}</p>@enderror
                        @else
                            <div style="font-size:0.88rem;font-weight:600;color:#4A3728">{{ $estancia->checkin_hora ?? '—' }}</div>
                        @endif
                    </div>
                </div>

                <div style="margin-top:1rem">
                    <div style="font-size:0.68rem;color:#9B8C7A;font-weight:600;margin-bottom:3px">Recepcionó</div>
                    @if($esAdmin)
                        @php $recepActual = old('recepcionista_id', $estancia->recepcionista_id); @endphp
                        <select name="recepcionista_id"
                                style="width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:7px 9px;font-size:0.85rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box"
                                onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                            @foreach($recepcionistas as $u)
                                <option value="{{ $u->id }}" @selected((int)$recepActual === $u->id)>{{ $u->nombre }} <small>({{ $u->rol }})</small></option>
                            @endforeach
                        </select>
                        @error('recepcionista_id')<p style="font-size:0.75rem;color:#A6375A;margin-top:4px">{{ $message }}</p>@enderror
                    @else
                        <div style="font-size:0.88rem;font-weight:600;color:#4A3728">{{ $estancia->recepcionista->nombre ?? '—' }}</div>
                    @endif
                </div>
            </div>

            {{-- Huésped (editable) --}}
            <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.875rem;padding:1.5rem;margin-bottom:1rem">
                <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#9B8C7A;margin-bottom:1rem">Huésped</div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Nombre completo <span style="color:#A6375A">*</span></label>
                        <input type="text" name="nombre" required maxlength="255"
                               value="{{ old('nombre', $estancia->cliente->nombre ?? '') }}"
                               style="width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:8px 10px;font-size:0.85rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                        @error('nombre')<p style="font-size:0.75rem;color:#A6375A;margin-top:4px">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Nacionalidad</label>
                        <input type="text" name="nacionalidad" maxlength="100"
                               value="{{ old('nacionalidad', $estancia->cliente->nacionalidad ?? '') }}"
                               style="width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:8px 10px;font-size:0.85rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                        @error('nacionalidad')<p style="font-size:0.75rem;color:#A6375A;margin-top:4px">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            {{-- Tipo de llegada (editable) --}}
            <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.875rem;padding:1.5rem;margin-bottom:1rem">
                <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#9B8C7A;margin-bottom:1rem">Tipo de llegada</div>
                <input type="hidden" name="tipo_llegada" id="tipo_llegada" value="{{ old('tipo_llegada', $estancia->tipo_llegada) }}">
                @php $tipoActual = old('tipo_llegada', $estancia->tipo_llegada); @endphp
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:6px">
                    @foreach([
                        'walkin'  => ['label' => 'Walk-in',  'color' => '#2D6A4F', 'bg' => '#EAF5EE', 'border' => '#6FCF97'],
                        'booking' => ['label' => 'Booking',  'color' => '#1D4ED8', 'bg' => '#EEF2FF', 'border' => '#93C5FD'],
                        'taxi'    => ['label' => 'Taxi',     'color' => '#9D174D', 'bg' => '#FDF2F8', 'border' => '#F9A8D4'],
                        'horas'   => ['label' => 'Por horas','color' => '#92400E', 'bg' => '#FFFBEB', 'border' => '#FCD34D'],
                    ] as $val => $opt)
                        <button type="button" onclick="selTipo('{{ $val }}')" data-tipo="{{ $val }}"
                                class="tipo-btn"
                                style="padding:9px 4px;border-radius:8px;border:1.5px solid {{ $tipoActual === $val ? $opt['border'] : '#DDD0C0' }};font-weight:600;font-size:0.75rem;color:{{ $tipoActual === $val ? $opt['color'] : '#4A3728' }};background:{{ $tipoActual === $val ? $opt['bg'] : '#FDFAF5' }};cursor:pointer;transition:all 0.15s;font-family:'DM Sans',sans-serif;text-align:center"
                                data-color="{{ $opt['color'] }}" data-bg="{{ $opt['bg'] }}" data-border="{{ $opt['border'] }}">
                            {{ $opt['label'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Checkout --}}
            <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.875rem;padding:1.5rem;margin-bottom:1rem">
                <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#9B8C7A;margin-bottom:1rem">Salida</div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Fecha check-out</label>
                        <input type="date" name="checkout_fecha"
                               value="{{ old('checkout_fecha', $estancia->checkout_fecha) }}"
                               style="width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:8px 10px;font-size:0.85rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'" required>
                        @error('checkout_fecha')<p style="font-size:0.75rem;color:#A6375A;margin-top:4px">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Hora check-out</label>
                        @php
                            $horaActual = substr(old('checkout_hora', $estancia->checkout_hora ?? '12:00'), 0, 5);
                        @endphp
                        <select name="checkout_hora" required
                                style="width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:8px 10px;font-size:0.85rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box"
                                onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                            @for($h = 0; $h < 24; $h++)
                                @foreach([0, 15, 30, 45] as $m)
                                    @php $val = sprintf('%02d:%02d', $h, $m); @endphp
                                    <option value="{{ $val }}" @selected($val === $horaActual)>{{ $val }}</option>
                                @endforeach
                            @endfor
                        </select>
                        @error('checkout_hora')<p style="font-size:0.75rem;color:#A6375A;margin-top:4px">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            {{-- Huéspedes y noches --}}
            <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.875rem;padding:1.5rem;margin-bottom:1rem">
                <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#9B8C7A;margin-bottom:1rem">Estadía</div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Huéspedes</label>
                        <input type="number" name="num_huespedes" min="1"
                               value="{{ old('num_huespedes', $estancia->num_huespedes ?? 1) }}"
                               style="width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:8px 10px;font-size:0.85rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Noches</label>
                        <input type="number" name="noches" min="1"
                               value="{{ old('noches', $estancia->noches ?? 1) }}"
                               style="width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:8px 10px;font-size:0.85rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>
                </div>
            </div>

            {{-- Deuda --}}
            <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.875rem;padding:1.5rem;margin-bottom:1rem">
                <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#9B8C7A;margin-bottom:1rem">Deuda</div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Monto deuda (S/.)</label>
                        <input type="number" step="0.01" name="monto_deuda" min="0"
                               value="{{ old('monto_deuda', $estancia->monto_deuda) }}"
                               style="width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:8px 10px;font-size:0.85rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box"
                               onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Tipo de deuda</label>
                        <select name="tipo_deuda"
                                style="width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:8px 10px;font-size:0.85rem;background:#fff;color:#1E1407;font-family:'DM Sans',sans-serif"
                                onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                            <option value="cliente_debe" {{ old('tipo_deuda', $estancia->tipo_deuda) === 'cliente_debe' ? 'selected' : '' }}>El cliente debe</option>
                            <option value="hotel_debe"   {{ old('tipo_deuda', $estancia->tipo_deuda) === 'hotel_debe'   ? 'selected' : '' }}>El hotel debe</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- Acciones --}}
            <div style="display:flex;gap:10px;margin-top:1.5rem">
                <a href="{{ route('clientes.index') }}"
                   style="flex:1;text-align:center;padding:10px;border:1.5px solid #DDD0C0;border-radius:8px;font-weight:600;color:#9B8C7A;text-decoration:none;font-size:0.85rem;font-family:'DM Sans',sans-serif">
                    Cancelar
                </a>
                <button type="submit"
                        style="flex:2;padding:10px;background:#3E7155;color:#fff;border:none;border-radius:8px;font-weight:700;font-size:0.9rem;cursor:pointer;font-family:'DM Sans',sans-serif"
                        onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
                    Guardar cambios
                </button>
            </div>
        </form>

        {{-- Pagos (formularios separados, fuera del update principal) --}}
        @php
            $pagos = $estancia->pagos()->with('recepcionista')->get();
            $totalPagado = $pagos->sum('monto');
            $metodos = ['efectivo' => '💵 Efectivo', 'yape_plin' => '📱 Yape', 'pos' => '💳 POS'];
        @endphp
        <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.875rem;padding:1.5rem;margin-top:1rem">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem">
                <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#9B8C7A">Pagos</div>
                <div style="font-size:0.78rem;color:#4A3728">Total: <strong style="color:#3E7155">S/. {{ number_format($totalPagado, 2) }}</strong></div>
            </div>

            @if($pagos->isEmpty())
                <p style="font-size:0.82rem;color:#9B8C7A;font-style:italic;margin-bottom:1rem">Sin pagos registrados.</p>
            @else
                <div style="display:flex;flex-direction:column;gap:6px;margin-bottom:1rem">
                    @foreach($pagos as $p)
                        <div style="display:flex;align-items:center;justify-content:space-between;padding:9px 12px;background:#F5EFE6;border-radius:7px">
                            <div style="display:flex;align-items:center;gap:14px;font-size:0.82rem;color:#4A3728">
                                <span style="min-width:90px;font-weight:700;text-transform:capitalize">{{ str_replace('_', ' ', $p->metodo_pago) }}</span>
                                <span style="font-family:'Cormorant Garamond',serif;font-weight:700;color:#3E7155;font-size:1rem;min-width:75px">S/. {{ number_format($p->monto, 2) }}</span>
                                <span style="color:#9B8C7A;font-size:0.75rem">{{ $p->recepcionista?->nombre ?? '—' }} · {{ $p->created_at->format('d/m H:i') }}</span>
                            </div>
                            {{-- Corregir monto o método sin borrar el pago (queda en el historial) --}}
                            @if($p->entraEnCaja())
                            <details style="position:relative;margin-left:auto;margin-right:4px">
                                <summary style="cursor:pointer;font-size:0.72rem;font-weight:700;color:#2D5F8A;list-style:none;padding:3px 8px;border:1px solid #93B4D4;border-radius:5px">Corregir</summary>
                                <form action="{{ route('estancias.pagos.update', [$estancia, $p]) }}" method="POST"
                                      style="position:absolute;z-index:20;right:0;top:100%;margin-top:6px;background:#fff;border:1.5px solid #DDD0C0;border-radius:10px;padding:12px;box-shadow:0 8px 24px rgba(0,0,0,.12);width:290px;display:flex;flex-direction:column;gap:8px">
                                    @csrf @method('PATCH')
                                    <div style="display:flex;gap:6px">
                                        <input type="number" step="0.01" min="0.01" name="monto" value="{{ number_format($p->monto, 2, '.', '') }}" required
                                               style="width:45%;padding:7px 9px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:0.82rem">
                                        <select name="metodo_pago" style="flex:1;padding:7px 9px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:0.82rem">
                                            @foreach(['efectivo' => 'Efectivo', 'yape_plin' => 'Yape / Plin', 'pos' => 'POS'] as $mv => $ml)
                                                <option value="{{ $mv }}" @selected($p->metodo_pago === $mv)>{{ $ml }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <label style="display:flex;gap:6px;align-items:flex-start;font-size:0.72rem;color:#4A3728;line-height:1.35">
                                        <input type="checkbox" name="ajustar_precio" value="1" @checked($loop->first) style="margin-top:2px">
                                        La estadía también costaba ese monto (ajusta el precio; no deja deuda por la corrección)
                                    </label>
                                    <input type="text" name="motivo" required minlength="5" maxlength="200" placeholder="Motivo (obligatorio)"
                                           style="padding:7px 9px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:0.82rem">
                                    <button type="submit" style="padding:8px;background:#2D5F8A;color:#fff;border:none;border-radius:7px;font-weight:700;font-size:0.8rem;cursor:pointer">Guardar corrección</button>
                                </form>
                            </details>
                            @endif
                            {{-- Borrar un pago exige motivo: queda en el historial con nombre y hora --}}
                            <form action="{{ route('estancias.pagos.destroy', [$estancia, $p]) }}" method="POST"
                                  onsubmit="return pedirMotivoPago(this)">
                                @csrf @method('DELETE')
                                <input type="hidden" name="motivo" value="">
                                <button type="submit" style="background:none;border:none;color:#A6375A;cursor:pointer;font-size:0.95rem;font-weight:700;padding:3px 8px;border-radius:5px"
                                        onmouseover="this.style.background='#fce4ec'" onmouseout="this.style.background='none'"
                                        title="Eliminar pago (pide motivo)">×</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('estancias.pagos.store', $estancia) }}" method="POST" style="border-top:1px dashed #DDD0C0;padding-top:1rem">
                @csrf
                <div style="font-size:0.7rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:8px">Agregar pago</div>
                <input type="hidden" name="metodo_pago" id="nuevo_metodo_pago" value="efectivo">
                <div style="display:flex;gap:6px;margin-bottom:0.75rem">
                    @foreach($metodos as $val => $label)
                        <button type="button" onclick="selNuevoPago('{{ $val }}')" data-pago="{{ $val }}"
                                class="nuevo-pago-btn"
                                style="flex:1;padding:8px 6px;border-radius:7px;border:1.5px solid {{ $val === 'efectivo' ? '#B8935A' : '#DDD0C0' }};font-weight:600;font-size:0.75rem;color:{{ $val === 'efectivo' ? '#A07820' : '#4A3728' }};background:{{ $val === 'efectivo' ? '#FEF9EC' : '#FDFAF5' }};cursor:pointer;font-family:'DM Sans',sans-serif">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
                <div style="display:grid;grid-template-columns:{{ $esAdmin ? '1fr 1fr auto' : '1fr auto' }};gap:8px;align-items:end">
                    @if($esAdmin)
                    <div>
                        <label style="display:block;font-size:0.68rem;color:#4A3728;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Recibido por</label>
                        <select name="recepcionista_id"
                                style="width:100%;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407">
                            @foreach($recepcionistas as $u)
                                <option value="{{ $u->id }}" @selected($u->id === Auth::id())>{{ $u->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    <div>
                        <label style="display:block;font-size:0.68rem;color:#4A3728;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Monto (S/.) <span style="color:#A6375A">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="monto" required placeholder="0.00"
                               style="width:100%;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;box-sizing:border-box">
                    </div>
                    <button type="submit"
                            style="padding:9px 18px;font-size:0.82rem;font-weight:700;background:#3E7155;color:#fff;border:none;border-radius:7px;cursor:pointer;font-family:'DM Sans',sans-serif;white-space:nowrap">
                        Agregar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function selTipo(val) {
            document.getElementById('tipo_llegada').value = val;
            document.querySelectorAll('.tipo-btn').forEach(btn => {
                const active = btn.dataset.tipo === val;
                btn.style.borderColor = active ? btn.dataset.border : '#DDD0C0';
                btn.style.background  = active ? btn.dataset.bg     : '#FDFAF5';
                btn.style.color       = active ? btn.dataset.color  : '#4A3728';
            });
        }
        function selNuevoPago(val) {
            document.getElementById('nuevo_metodo_pago').value = val;
            document.querySelectorAll('.nuevo-pago-btn').forEach(btn => {
                const active = btn.dataset.pago === val;
                btn.style.borderColor = active ? '#B8935A' : '#DDD0C0';
                btn.style.background  = active ? '#FEF9EC' : '#FDFAF5';
                btn.style.color       = active ? '#A07820' : '#4A3728';
            });
        }

        function pedirMotivoPago(form) {
            const motivo = prompt('¿Por qué se elimina este pago? Queda registrado en el historial con tu nombre.');
            if (motivo === null) return false;
            if (motivo.trim().length < 5) {
                alert('Escribe un motivo (al menos 5 caracteres).');
                return false;
            }
            form.querySelector('input[name="motivo"]').value = motivo.trim();
            return true;
        }
    </script>

</x-app-layout>

<x-app-layout>

    {{-- Header --}}
    <div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:0.75rem">
        <div>
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Mi turno</h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">
                {{ \Carbon\Carbon::parse($hoy)->locale('es')->isoFormat('dddd D [de] MMMM YYYY') }} · {{ Auth::user()->nombre }}
                @if($turno)
                    · <span style="font-weight:600;color:#B8935A">Desde {{ \Carbon\Carbon::parse($desde)->format('H:i') }}</span>
                @elseif($pendiente)
                    · <span style="font-weight:600;color:#8c2240">Turno {{ $desde->format('d/m H:i') }} – {{ $hasta->format('H:i') }}, falta tu conteo</span>
                @endif
            </p>
        </div>
        @if($turnoRef)
        <button onclick="document.getElementById('cierre-modal').style.display='flex'"
                style="display:inline-flex;align-items:center;gap:8px;background:#8c2240;color:#fff;font-size:0.875rem;font-weight:700;padding:11px 22px;border-radius:8px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif"
                onmouseover="this.style.background='#6d1a32'" onmouseout="this.style.background='#8c2240'">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75"/>
            </svg>
            {{ $pendiente ? 'Contar caja y cerrar turno' : 'Fin turno' }}
        </button>
        @endif
    </div>

    {{-- Nota provisional del turno --}}
    @if($calificacion)
        @include('turno.partials.calificacion', ['calificacion' => $calificacion])
    @endif

    {{-- Banner: turnos cerrados anteriores del mismo día hotelero --}}
    @if($turnosCerradosHoy->isNotEmpty())
    <div style="background:#FEF4CC;border:1.5px solid #A07820;border-radius:0.75rem;padding:0.875rem 1.1rem;margin-bottom:1.25rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.5rem">
        <div style="display:flex;align-items:center;gap:8px">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="#A07820" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/></svg>
            <span style="font-size:0.82rem;font-weight:600;color:#7a5800">
                {{ $turnosCerradosHoy->count() === 1 ? 'Tienes un turno cerrado de hoy' : 'Tienes ' . $turnosCerradosHoy->count() . ' turnos cerrados de hoy' }} — puede que hayas cerrado sesión sin cerrar tu turno.
            </span>
        </div>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap">
            @foreach($turnosCerradosHoy as $tc)
            <a href="{{ route('turno.reporte', $tc) }}"
               style="font-size:0.72rem;font-weight:700;color:#fff;background:#A07820;padding:5px 12px;border-radius:6px;text-decoration:none;white-space:nowrap"
               onmouseover="this.style.background='#7a5800'" onmouseout="this.style.background='#A07820'">
                Ver reporte {{ \Carbon\Carbon::parse($tc->inicio_turno)->format('H:i') }}–{{ \Carbon\Carbon::parse($tc->fin_turno)->format('H:i') }}
            </a>
            @endforeach
        </div>
    </div>
    @endif

    @php $esRecepcion = in_array(Auth::user()->rol, ['recepcionista', 'empleado'], true); @endphp
    @if($turno && $esRecepcion && \Carbon\Carbon::parse($turno->inicio_turno)->lt(\App\Console\Commands\CortarTurnosDia::inicioDiaHotelero()->subMinutes(\App\Console\Commands\CortarTurnosDia::MARGEN_MINUTOS)))
    <div style="background:#fce4ec;border:1.5px solid #f0b3c7;border-radius:0.75rem;padding:0.75rem 1rem;margin-bottom:1rem;font-size:0.82rem;color:#8c2240;font-weight:600">
        Tu turno empezó antes del cambio de día (07:00) y sigue abierto. Ciérralo ahora con tu conteo («Fin turno»): tienes hasta las {{ \App\Console\Commands\CortarTurnosDia::inicioDiaHotelero()->addMinutes(\App\Console\Commands\CortarTurnosDia::GRACIA_MINUTOS)->format('H:i') }}; después el sistema lo cierra solo, sin conteo.
    </div>
    @endif

    {{-- El sistema le cerró el turno sin conteo: todavía puede contarlo --}}
    @if($pendiente)
    <div style="background:#fce4ec;border:1.5px solid #f0b3c7;border-radius:0.75rem;padding:0.875rem 1.1rem;margin-bottom:1rem;display:flex;align-items:center;justify-content:space-between;gap:0.75rem;flex-wrap:wrap">
        <div style="font-size:0.84rem;color:#8c2240;line-height:1.45">
            <strong>El sistema cerró tu turno a las {{ $hasta->format('H:i') }} sin que contaras la caja.</strong>
            Todavía puedes cerrarlo bien: cuenta el efectivo y manda tu conteo. Abajo ves lo de ese turno ({{ $desde->format('d/m H:i') }} – {{ $hasta->format('H:i') }}).
        </div>
        <button type="button" onclick="document.getElementById('cierre-modal').style.display='flex'"
                style="background:#8c2240;color:#fff;font-size:0.82rem;font-weight:700;padding:9px 16px;border-radius:8px;border:none;cursor:pointer;white-space:nowrap">
            Contar caja y cerrar turno
        </button>
    </div>
    @endif

    {{-- Recepción sin turno abierto (sesión que quedó iniciada): puede empezar uno --}}
    @if(!$turno && $esRecepcion)
    <div style="background:#fff;border:2px dashed #3E7155;border-radius:0.75rem;padding:0.875rem 1.1rem;margin-bottom:1rem;display:flex;align-items:center;justify-content:space-between;gap:0.75rem;flex-wrap:wrap">
        <div style="font-size:0.84rem;color:#4A3728;line-height:1.45">
            <strong>No tienes un turno abierto.</strong>
            Lo que registres ahora no entra en la cuenta de ningún turno.
            {{ $pendiente ? 'Si vas a seguir atendiendo, primero manda el conteo del turno anterior y luego empieza uno nuevo.' : 'Si estás atendiendo, empieza tu turno.' }}
        </div>
        <form method="POST" action="{{ route('turno.iniciar') }}">
            @csrf
            <button type="submit" style="background:#3E7155;color:#fff;font-size:0.82rem;font-weight:700;padding:9px 16px;border-radius:8px;border:none;cursor:pointer;white-space:nowrap">▶ Empezar turno</button>
        </form>
    </div>
    @endif

    {{-- Modal cierre de turno: verificación manual antes de cerrar --}}
    @php
        $hayErroresCierre = $errors->any();
        $yapeEsp = $cierre['yape_esperado'];
        $posEsp  = $cierre['pos_esperado'];
    @endphp
    <style>
        .ct-lbl { display:block;font-size:0.7rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:5px }
        .ct-in  { width:100%;border:1.5px solid #DDD0C0;border-radius:8px;padding:10px 12px;font-size:1rem;font-family:'DM Sans',sans-serif;box-sizing:border-box;background:#fff }
        .ct-in:focus { outline:none;border-color:#B8935A }
        .ct-in.ok  { border-color:#3E7155;background:#F3FAF6 }
        .ct-in.mal { border-color:#c4637c;background:#FDF4F7 }
        .ct-bloque { background:#fff;border:1.5px solid #EDE3D4;border-radius:10px;padding:0.9rem 1rem }
        .ct-tit { font-size:0.68rem;font-weight:700;letter-spacing:0.1em;text-transform:uppercase;color:#4A3728;margin-bottom:0.6rem }
        .ct-dif { font-size:0.78rem;font-weight:700;margin-top:6px;min-height:1.1em }
        .ct-check { display:flex;gap:10px;align-items:flex-start;padding:8px 10px;border:1.5px solid #EDE3D4;border-radius:8px;cursor:pointer;font-size:0.82rem;color:#1E1407;line-height:1.4 }
        .ct-check input { margin-top:3px;width:16px;height:16px;flex-shrink:0 }
        .ct-check.ok { border-color:#3E7155;background:#F3FAF6 }
        .ct-check small { display:block;color:#9B8C7A;font-size:0.72rem;margin-top:2px }
        .ct-den { display:grid;grid-template-columns:repeat(3,1fr);gap:6px }
        .ct-den label { display:flex;align-items:center;gap:4px;font-size:0.72rem;color:#4A3728 }
        .ct-den input { width:100%;border:1px solid #DDD0C0;border-radius:6px;padding:5px 6px;font-size:0.8rem }
        .ct-err { background:#fce4ec;border:1px solid #f0b3c7;color:#8c2240;border-radius:8px;padding:8px 12px;font-size:0.8rem;line-height:1.45 }
    </style>
    <div id="cierre-modal"
         style="display:{{ $hayErroresCierre ? 'flex' : 'none' }};position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:1000;align-items:flex-start;justify-content:center;padding:1rem;overflow-y:auto">
        <div style="background:#FDFAF5;border-radius:1rem;padding:1.5rem;max-width:560px;width:100%;box-shadow:0 20px 60px rgba(0,0,0,0.2);margin:auto">
            <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.5rem;font-weight:700;color:#1E1407;margin-bottom:2px">Cerrar turno</h2>
            <p style="font-size:0.8rem;color:#9B8C7A;margin-bottom:1rem">
                {{ Auth::user()->nombre }} · desde {{ $desde->format('H:i') }}. Cuenta y comprueba antes de cerrar: lo que escribas queda en el reporte con tu nombre.
            </p>

            @if($hayErroresCierre)
                <div class="ct-err" style="margin-bottom:0.9rem">
                    @foreach($errors->all() as $e) {{ $e }}<br> @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('turno.cerrar') }}" id="form-cierre">
                @csrf
                <div style="display:flex;flex-direction:column;gap:0.8rem">

                    @if($calificacion && !empty($calificacion['partes']['tareas']['pendientes']))
                    <div style="background:#FEF4CC;border:1.5px solid #D4AA6E;border-radius:8px;padding:9px 12px;margin-bottom:0.75rem;font-size:0.8rem;color:#4A3728;line-height:1.5">
                        <strong>Te faltan {{ count($calificacion['partes']['tareas']['pendientes']) }} tarea(s) del turno</strong> y bajan tu calificación:
                        {{ implode(' · ', $calificacion['partes']['tareas']['pendientes']) }}.
                        <a href="{{ route('tareas.mis') }}" style="color:#2D5F8A;font-weight:700">Marcarlas</a>
                    </div>
                    @endif

                    {{-- 1 · Efectivo --}}
                    <div class="ct-bloque">
                        <div class="ct-tit">1 · Efectivo que dejas en caja</div>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;align-items:start">
                            <div>
                                <label class="ct-lbl" for="ct-efectivo">Contado (S/)</label>
                                <input type="number" id="ct-efectivo" name="efectivo_anterior" class="ct-in" step="0.01" min="0" required
                                       placeholder="0.00" inputmode="decimal" autocomplete="off" value="{{ old('efectivo_anterior') }}"
                                       oninput="ctRecalcular()">
                                <details style="margin-top:6px">
                                    <summary style="font-size:0.72rem;color:#2D5F8A;cursor:pointer">Contar por billetes y monedas</summary>
                                    <div class="ct-den" style="margin-top:6px">
                                        @foreach([200,100,50,20,10,5,2,1,0.5,0.2,0.1] as $den)
                                        <label><span style="min-width:34px;text-align:right;font-weight:700">{{ $den >= 1 ? 'S/ ' . $den : number_format($den, 2) }}</span>
                                            <input type="number" min="0" step="1" data-den="{{ $den }}" placeholder="×" oninput="ctSumarDenominaciones()"></label>
                                        @endforeach
                                    </div>
                                </details>
                            </div>
                            <div style="background:#F5EFE6;border-radius:8px;padding:10px 12px">
                                <div style="font-size:0.62rem;font-weight:700;text-transform:uppercase;letter-spacing:0.07em;color:#9B8C7A">Debería haber</div>
                                <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.4rem;font-weight:700;color:#1E1407" id="ct-esperado" data-valor="{{ number_format($efectivoEsperado, 2, '.', '') }}">S/ {{ number_format($efectivoEsperado, 2) }}</div>
                                <div style="font-size:0.62rem;color:#9B8C7A;line-height:1.4">
                                    @if($guardado > 0)
                                        empiezas de 0 + cobrado − gastos{{ $entregasPropias > 0 ? ' − entregado' : '' }}. No cuentes los S/ {{ number_format($movimientos['guardado_pendiente'], 2) }} guardados para administración.
                                    @else
                                        recibido {{ number_format($efectivoRecibido, 2) }} + cobrado − gastos{{ $entregasTotal > 0 ? ' − entregado' : '' }}
                                    @endif
                                </div>
                                <div class="ct-dif" id="ct-dif"></div>
                            </div>
                        </div>
                        <div id="ct-motivo-wrap" style="display:{{ old('motivo_diferencia') || $errors->has('motivo_diferencia') ? 'block' : 'none' }};margin-top:0.6rem">
                            <label class="ct-lbl" for="ct-motivo" style="color:#8c2240">¿A qué se debe la diferencia?</label>
                            <textarea id="ct-motivo" name="motivo_diferencia" rows="2" class="ct-in" style="font-size:0.88rem;resize:vertical"
                                      placeholder="Ej: le di S/ 10 de vuelto de más a la 304 · falta registrar un gasto · sobran S/ 20 del turno anterior">{{ old('motivo_diferencia') }}</textarea>
                        </div>
                    </div>

                    {{-- 2 · Yape / POS --}}
                    <div class="ct-bloque">
                        <div class="ct-tit">2 · Lo que marca el celular y el POS <span style="font-weight:400;color:#9B8C7A;text-transform:none;letter-spacing:0">(opcional)</span></div>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem">
                            <div>
                                <label class="ct-lbl" for="ct-yape">Yape / Plin recibido (S/)</label>
                                <input type="number" id="ct-yape" name="yape_turno" class="ct-in" step="0.01" min="0" placeholder="según el celular" inputmode="decimal"
                                       value="{{ old('yape_turno') }}" data-esperado="{{ number_format($yapeEsp, 2, '.', '') }}" oninput="ctComparar(this, 'ct-yape-dif')">
                                <div class="ct-dif" id="ct-yape-dif" style="color:#9B8C7A;font-weight:400">sistema: S/ {{ number_format($yapeEsp, 2) }}</div>
                            </div>
                            <div>
                                <label class="ct-lbl" for="ct-pos">POS / tarjeta (S/)</label>
                                <input type="number" id="ct-pos" name="pos_turno" class="ct-in" step="0.01" min="0" placeholder="suma de vouchers" inputmode="decimal"
                                       value="{{ old('pos_turno') }}" data-esperado="{{ number_format($posEsp, 2, '.', '') }}" oninput="ctComparar(this, 'ct-pos-dif')">
                                <div class="ct-dif" id="ct-pos-dif" style="color:#9B8C7A;font-weight:400">sistema: S/ {{ number_format($posEsp, 2) }}</div>
                            </div>
                        </div>
                    </div>

                    {{-- 3 · Comprobaciones --}}
                    <div class="ct-bloque">
                        <div class="ct-tit">3 · Confirma antes de cerrar</div>
                        <div style="display:flex;flex-direction:column;gap:6px">
                            <label class="ct-check"><input type="checkbox" name="check_conteo" value="1" onchange="ctRecalcular()" {{ old('check_conteo') ? 'checked' : '' }}>
                                <span>Conté el efectivo billete por billete y <strong>dejo en caja S/ <span id="ct-eco">—</span></strong>.</span></label>
                            <label class="ct-check"><input type="checkbox" name="check_gastos" value="1" onchange="ctRecalcular()" {{ old('check_gastos') ? 'checked' : '' }}>
                                <span>Registré todos los gastos y entregas de efectivo del turno.
                                    <small>{{ $cierre['gastos_n'] }} gasto{{ $cierre['gastos_n'] == 1 ? '' : 's' }} por S/ {{ number_format($gastosTotal, 2) }}{{ $cierre['entregas_n'] ? ' · ' . $cierre['entregas_n'] . ' entrega(s) a administración por S/ ' . number_format($entregasTotal, 2) : '' }}. Si falta alguno, <a href="{{ route('gastos.index') }}" style="color:#2D5F8A">regístralo primero</a>.</small></span></label>
                            <label class="ct-check"><input type="checkbox" name="check_habitaciones" value="1" onchange="ctRecalcular()" {{ old('check_habitaciones') ? 'checked' : '' }}>
                                <span>Las <strong>{{ $cierre['ocupadas']->count() }}</strong> habitaciones ocupadas en el sistema son las ocupadas de verdad.
                                    <small>{{ $cierre['ocupadas']->map(fn ($h) => $h->numero)->implode(', ') ?: 'ninguna ocupada' }}</small></span></label>
                            <label class="ct-check"><input type="checkbox" name="check_pendientes" value="1" onchange="ctRecalcular()" {{ old('check_pendientes') ? 'checked' : '' }}>
                                <span>Revisé lo que dejo pendiente al siguiente turno.
                                    <small>{{ $cierre['con_saldo']->count() }} huésped{{ $cierre['con_saldo']->count() == 1 ? '' : 'es' }} con saldo por S/ {{ number_format($cierre['con_saldo']->sum('monto_deuda'), 2) }}{{ $cierre['con_saldo']->isNotEmpty() ? ' (hab. ' . $cierre['con_saldo']->map(fn ($e) => $e->habitacion?->numero)->filter()->implode(', ') . ')' : '' }} · {{ $cierre['reservas_pendientes'] }} reserva{{ $cierre['reservas_pendientes'] == 1 ? '' : 's' }} por atender.</small></span></label>
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem">
                        <div>
                            <label class="ct-lbl">Depositado en caja tienda (S/)</label>
                            <input type="number" name="efectivo_caja_tienda" class="ct-in" value="{{ old('efectivo_caja_tienda', '0') }}" step="0.01" min="0" required inputmode="decimal">
                        </div>
                        <div>
                            <label class="ct-lbl" for="ct-prox">¿Quién toma el siguiente turno?</label>
                            <select name="proximo_recepcionista_id" id="ct-prox" class="ct-in" style="font-size:0.88rem">
                                <option value="">— Nadie (último turno del día) —</option>
                                @foreach($siguientesReceptores as $r)
                                <option value="{{ $r->id }}" @selected(old('proximo_recepcionista_id') == $r->id)>{{ $r->nombre }}{{ $r->rol === 'admin' ? ' (admin)' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="ct-lbl">Observaciones (opcional)</label>
                        <textarea name="notas" rows="2" class="ct-in" style="font-size:0.88rem;resize:vertical"
                                  placeholder="Ej: la 305 paga mañana · el POS estuvo sin señal una hora">{{ old('notas') }}</textarea>
                    </div>

                    <div style="display:flex;gap:0.75rem;margin-top:0.25rem">
                        <button type="button" onclick="document.getElementById('cierre-modal').style.display='none'"
                                style="flex:1;background:#F5EFE6;color:#4A3728;font-size:0.875rem;font-weight:600;padding:12px;border-radius:8px;border:1.5px solid #DDD0C0;cursor:pointer;font-family:'DM Sans',sans-serif">
                            Cancelar
                        </button>
                        <button type="submit" id="ct-submit" disabled
                                style="flex:2;background:#8c2240;color:#fff;font-size:0.9rem;font-weight:700;padding:12px;border-radius:8px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif;opacity:.5">
                            Cerrar turno y generar reporte
                        </button>
                    </div>
                    <p id="ct-falta" style="font-size:0.72rem;color:#9B8C7A;text-align:center;margin:0"></p>
                </div>
            </form>
        </div>
    </div>

    <script>
    // Cierre verificado: el botón se habilita cuando están los montos, las
    // cuatro comprobaciones y, si la caja no cuadra, el motivo.
    function ctNum(id) { const v = parseFloat(document.getElementById(id).value); return isNaN(v) ? null : v; }
    function ctSumarDenominaciones() {
        let total = 0;
        document.querySelectorAll('#cierre-modal [data-den]').forEach(i => { total += (parseFloat(i.dataset.den) * (parseInt(i.value) || 0)); });
        document.getElementById('ct-efectivo').value = total.toFixed(2);
        ctRecalcular();
    }
    function ctComparar(input, difId) {
        const v = parseFloat(input.value), esp = parseFloat(input.dataset.esperado);
        const el = document.getElementById(difId);
        input.classList.remove('ok', 'mal');
        if (isNaN(v)) { el.textContent = 'sistema: S/ ' + esp.toFixed(2); el.style.color = '#9B8C7A'; el.style.fontWeight = '400'; return; }
        const d = Math.round((v - esp) * 100) / 100;
        el.style.fontWeight = '700';
        if (Math.abs(d) < 0.01) { el.textContent = 'cuadra con el sistema (S/ ' + esp.toFixed(2) + ')'; el.style.color = '#1e5c38'; input.classList.add('ok'); }
        else { el.textContent = (d < 0 ? 'faltan' : 'sobran') + ' S/ ' + Math.abs(d).toFixed(2) + ' frente al sistema (S/ ' + esp.toFixed(2) + ')'; el.style.color = '#8c2240'; input.classList.add('mal'); }
    }
    function ctRecalcular() {
        const contado = ctNum('ct-efectivo');
        const esperado = parseFloat(document.getElementById('ct-esperado').dataset.valor);
        const dif = document.getElementById('ct-dif'), inp = document.getElementById('ct-efectivo');
        const motivoWrap = document.getElementById('ct-motivo-wrap'), motivo = document.getElementById('ct-motivo');
        let descuadra = false;
        inp.classList.remove('ok', 'mal');
        document.getElementById('ct-eco').textContent = contado === null ? '—' : contado.toFixed(2);
        if (contado === null) { dif.textContent = ''; motivoWrap.style.display = 'none'; }
        else {
            const d = Math.round((contado - esperado) * 100) / 100;
            if (Math.abs(d) < 0.01) { dif.textContent = '✓ Cuadra'; dif.style.color = '#1e5c38'; inp.classList.add('ok'); motivoWrap.style.display = 'none'; }
            else { descuadra = true; dif.textContent = (d < 0 ? 'Faltan' : 'Sobran') + ' S/ ' + Math.abs(d).toFixed(2); dif.style.color = '#8c2240'; inp.classList.add('mal'); motivoWrap.style.display = 'block'; }
        }
        const checks = [...document.querySelectorAll('#cierre-modal .ct-check')];
        checks.forEach(c => c.classList.toggle('ok', c.querySelector('input').checked));
        const faltan = [];
        if (contado === null) faltan.push('el efectivo contado');
        if (descuadra && motivo.value.trim().length < 5) faltan.push('el motivo de la diferencia');
        const sinMarcar = checks.filter(c => !c.querySelector('input').checked).length;
        if (sinMarcar) faltan.push(sinMarcar + ' comprobación' + (sinMarcar > 1 ? 'es' : ''));
        const btn = document.getElementById('ct-submit');
        btn.disabled = faltan.length > 0; btn.style.opacity = faltan.length ? '.5' : '1';
        document.getElementById('ct-falta').textContent = faltan.length ? 'Falta: ' + faltan.join(', ') + '.' : '';
    }
    document.getElementById('ct-motivo').addEventListener('input', ctRecalcular);
    ['ct-yape', 'ct-pos'].forEach(id => document.getElementById(id).addEventListener('input', ctRecalcular));
    ctRecalcular();
    ['ct-yape', 'ct-pos'].forEach(id => { const i = document.getElementById(id); if (i.value !== '') ctComparar(i, id + '-dif'); });
    </script>

    @if(session('success'))
        <div class="flash-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="flash-error">{{ session('error') }}</div>
    @endif

    {{-- ===== KPI CARDS ===== --}}
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:0.75rem;margin-bottom:1.5rem">

        <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.75rem;padding:1rem 1.1rem">
            <span style="font-size:0.62rem;font-weight:700;letter-spacing:0.07em;text-transform:uppercase;color:#9B8C7A">Check-ins</span>
            <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2.2rem;font-weight:700;color:#1E1407;line-height:1.1;margin-top:2px">{{ $checkins->count() }}</div>
            <div style="font-size:0.7rem;color:#3E7155;font-weight:600;margin-top:2px">S/. {{ number_format($ingresosTotalEst, 2) }} cobrado</div>
        </div>

        <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.75rem;padding:1rem 1.1rem">
            <span style="font-size:0.62rem;font-weight:700;letter-spacing:0.07em;text-transform:uppercase;color:#9B8C7A">Check-outs</span>
            <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2.2rem;font-weight:700;color:#1E1407;line-height:1.1;margin-top:2px">{{ $checkouts->count() }}</div>
            <div style="font-size:0.7rem;color:#9B8C7A;font-weight:600;margin-top:2px">Salidas procesadas</div>
        </div>

        <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.75rem;padding:1rem 1.1rem">
            <span style="font-size:0.62rem;font-weight:700;letter-spacing:0.07em;text-transform:uppercase;color:#9B8C7A">Ventas tienda</span>
            <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2.2rem;font-weight:700;color:#1E1407;line-height:1.1;margin-top:2px">{{ number_format($ventasTotal, 2) }}</div>
            <div style="font-size:0.7rem;color:#9B8C7A;font-weight:600;margin-top:2px">S/. en {{ $ventas->count() }} ventas</div>
        </div>

        <div style="background:#FDFAF5;border:1.5px solid {{ $efectivoNeto >= 0 ? '#b0ddc4' : '#f0b3c7' }};border-radius:0.75rem;padding:1rem 1.1rem">
            <span style="font-size:0.62rem;font-weight:700;letter-spacing:0.07em;text-transform:uppercase;color:#9B8C7A">Efectivo neto</span>
            <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2.2rem;font-weight:700;color:{{ $efectivoNeto >= 0 ? '#1e5c38' : '#8c2240' }};line-height:1.1;margin-top:2px">{{ number_format($efectivoNeto, 2) }}</div>
            <div style="font-size:0.7rem;color:#9B8C7A;font-weight:600;margin-top:2px">S/. efectivo − gastos{{ $entregasPropias > 0 ? ' − entregado' : '' }}</div>
            @if($entregasTotal > 0)
                <div style="font-size:0.7rem;color:#1a3d6e;font-weight:600;margin-top:4px">
                    Entregado a administración: S/. {{ number_format($entregasTotal, 2) }}
                    <span style="color:#9B8C7A;font-weight:400">({{ $entregas->map(fn ($e) => ($e->recibidoPor?->nombre ?? '—') . ' ' . $e->created_at->format('H:i'))->implode(', ') }})</span>
                </div>
            @endif
            @if($guardado > 0)
                {{-- Primer turno del día: lo de los turnos anteriores no es suyo, lo guarda para administración --}}
                <div style="font-size:0.7rem;color:#1a3d6e;margin-top:6px;padding-top:6px;border-top:1px dashed #d9cfc0">
                    <strong>Guardado para administración: S/. {{ number_format($guardado, 2) }}</strong> de los turnos de ayer.
                    @if($movimientos['guardado_pendiente'] > 0)
                        Entrégalo en <a href="{{ route('gastos.index') }}" style="color:#2D5F8A">Gastos → Entregar efectivo</a>; falta S/. {{ number_format($movimientos['guardado_pendiente'], 2) }}. Tu cuenta empieza de 0: no lo cuentes al cerrar.
                    @else
                        Ya entregado. Tu cuenta empieza de 0.
                    @endif
                </div>
            @endif
        </div>

    </div>

    {{-- ===== RESUMEN FINANCIERO: acumulado por medio de pago ===== --}}
    @include('turno.partials.resumen-financiero', [
        'finanzas' => $finanzas, 'finanzasDia' => $finanzasDia,
        'desde' => \Carbon\Carbon::parse($desde), 'hasta' => $hasta,
        'enCurso' => ! $pendiente, 'turnoTipo' => $turnoRef?->turno_tipo,
    ])

    {{-- ===== RESUMEN DE INGRESOS ===== --}}
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1.75rem">

        {{-- Ingresos por estancias --}}
        <div class="g-card" style="padding:1.25rem">
            <p style="font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.07em;margin-bottom:0.875rem">Ingresos por estancias</p>
            <div style="display:flex;flex-direction:column;gap:6px">
                @php $montosPorMetodo = ['efectivo'=>$ingresosEfectivo,'yape_plin'=>$ingresosYape,'pos'=>$ingresosPos]; @endphp
                @foreach(['efectivo'=>['label'=>'Efectivo','color'=>'#3E7155'],'yape_plin'=>['label'=>'Yape / Plin','color'=>'#6B4FA0'],'pos'=>['label'=>'POS / Tarjeta','color'=>'#2D5F8A']] as $met=>$cfg)
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:6px 10px;background:#F5EFE6;border-radius:6px">
                        <span style="font-size:0.78rem;font-weight:600;color:#4A3728">{{ $cfg['label'] }}</span>
                        <span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.05rem;font-weight:700;color:{{ $cfg['color'] }}">S/. {{ number_format($montosPorMetodo[$met],2) }}</span>
                    </div>
                @endforeach
                <div style="display:flex;justify-content:space-between;align-items:center;padding:7px 10px;background:#EDE3D4;border-radius:6px;margin-top:2px">
                    <span style="font-size:0.78rem;font-weight:700;color:#1E1407">Total</span>
                    <span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.15rem;font-weight:700;color:#1E1407">S/. {{ number_format($ingresosTotalEst,2) }}</span>
                </div>
            </div>
        </div>

        {{-- Ventas tienda --}}
        <div class="g-card" style="padding:1.25rem">
            <p style="font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.07em;margin-bottom:0.875rem">Ventas de tienda</p>
            <div style="display:flex;flex-direction:column;gap:6px">
                @foreach(['efectivo'=>['label'=>'Efectivo','color'=>'#3E7155'],'yape_plin'=>['label'=>'Yape / Plin','color'=>'#6B4FA0'],'pos'=>['label'=>'POS / Tarjeta','color'=>'#2D5F8A']] as $met=>$cfg)
                    @php $monto = $ventas->where('metodo_pago',$met)->sum('total'); @endphp
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:6px 10px;background:#F5EFE6;border-radius:6px">
                        <span style="font-size:0.78rem;font-weight:600;color:#4A3728">{{ $cfg['label'] }}</span>
                        <span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.05rem;font-weight:700;color:{{ $cfg['color'] }}">S/. {{ number_format($monto,2) }}</span>
                    </div>
                @endforeach
                <div style="display:flex;justify-content:space-between;align-items:center;padding:7px 10px;background:#EDE3D4;border-radius:6px;margin-top:2px">
                    <span style="font-size:0.78rem;font-weight:700;color:#1E1407">Total</span>
                    <span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.15rem;font-weight:700;color:#1E1407">S/. {{ number_format($ventasTotal,2) }}</span>
                </div>
            </div>
        </div>

    </div>

    {{-- ===== RESUMEN NETO ===== --}}
    @php $netoTotal = $ingresosTotalEst + $ventasTotal + $ingresosCajaTotal - $gastosTotal; @endphp
    <div class="g-card" style="padding:1rem 1.25rem;margin-bottom:1.75rem;border-color:{{ $netoTotal >= 0 ? '#b0ddc4' : '#f0b3c7' }}">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap">
            <div style="display:flex;gap:1.5rem;flex-wrap:wrap">
                <span style="font-size:0.78rem;color:#9B8C7A">Estancias <strong style="color:#3E7155">S/. {{ number_format($ingresosTotalEst,2) }}</strong></span>
                <span style="font-size:0.78rem;color:#9B8C7A">+ Tienda <strong style="color:#3E7155">S/. {{ number_format($ventasTotal,2) }}</strong></span>
                @if($ingresosCajaTotal > 0)
                <span style="font-size:0.78rem;color:#9B8C7A">+ Ingresos <strong style="color:#3E7155">S/. {{ number_format($ingresosCajaTotal,2) }}</strong></span>
                @endif
                <span style="font-size:0.78rem;color:#9B8C7A">− Gastos <strong style="color:#A6375A">S/. {{ number_format($gastosTotal,2) }}</strong></span>
            </div>
            <div style="display:flex;align-items:baseline;gap:6px">
                <span style="font-size:0.65rem;font-weight:700;letter-spacing:0.07em;text-transform:uppercase;color:#9B8C7A">Neto total</span>
                <span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.6rem;font-weight:700;color:{{ $netoTotal >= 0 ? '#1e5c38' : '#8c2240' }}">S/. {{ number_format($netoTotal,2) }}</span>
            </div>
        </div>
        @if($ingresosCaja->isNotEmpty())
        <div style="margin-top:8px;padding-top:8px;border-top:1px solid #EDE3D4;display:flex;flex-wrap:wrap;gap:8px">
            @foreach($ingresosCaja as $inc)
            <span style="font-size:0.7rem;background:#d6f0e2;color:#1e5c38;border:1px solid #b0ddc4;border-radius:999px;padding:2px 10px">
                +S/. {{ number_format($inc->monto,2) }} · {{ $inc->descripcion }}
            </span>
            @endforeach
        </div>
        @endif
    </div>

    {{-- ===== ABONOS DE RESERVAS ===== --}}
    @if($abonosReservas->isNotEmpty())
    <div style="margin-bottom:1.75rem">
        <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.2rem;font-weight:600;color:#1E1407;margin-bottom:0.75rem">
            Reservas <span style="font-size:0.82rem;font-weight:400;color:#9B8C7A">({{ $abonosReservas->count() }} abono{{ $abonosReservas->count() != 1 ? 's' : '' }} · S/. {{ number_format($abonosTotal, 2) }})</span>
        </h2>
        <div class="g-card" style="overflow:hidden">
            <table class="g-table">
                <thead><tr>
                    <th>Huésped</th><th>Llegada</th><th>Pago</th><th>Hora</th><th style="text-align:right">Abono</th>
                </tr></thead>
                <tbody>
                    @foreach($abonosReservas as $abono)
                    @php
                        $metodoLabel = ['efectivo'=>'Efectivo','yape_plin'=>'Yape/Plin','pos'=>'POS','transferencia'=>'Transferencia'][$abono->metodo_pago] ?? $abono->metodo_pago;
                        $metodoColor = ['efectivo'=>'#3E7155','yape_plin'=>'#6B4FA0','pos'=>'#2D5F8A','transferencia'=>'#B8935A'][$abono->metodo_pago] ?? '#9B8C7A';
                    @endphp
                    <tr>
                        <td style="font-weight:600">{{ $abono->reserva?->nombre_huesped ?? '—' }}</td>
                        <td style="color:#9B8C7A;font-size:0.78rem">
                            {{ $abono->reserva ? \Carbon\Carbon::parse($abono->reserva->fecha_llegada)->format('d/m/Y') : '—' }}
                        </td>
                        <td><span style="font-size:0.7rem;font-weight:700;color:{{ $metodoColor }}">{{ $metodoLabel }}</span></td>
                        <td style="color:#9B8C7A;font-size:0.78rem">{{ $abono->created_at->format('H:i') }}</td>
                        <td style="text-align:right;font-weight:700;color:#3E7155">S/. {{ number_format($abono->monto, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- ===== CHECKINS ===== --}}
    <div style="margin-bottom:1.75rem">
        <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.2rem;font-weight:600;color:#1E1407;margin-bottom:0.75rem">Check-ins del turno <span style="font-size:0.82rem;font-weight:400;color:#9B8C7A">({{ $checkins->count() }})</span></h2>
        @if($checkins->isEmpty())
            <p style="font-size:0.82rem;color:#9B8C7A;font-style:italic">Sin check-ins hoy.</p>
        @else
            <div class="g-card" style="overflow:hidden">
                <table class="g-table">
                    <thead><tr>
                        <th>Hab.</th><th>Huésped</th><th>Tipo</th><th>Hora</th><th>Noches</th><th>Pago</th><th style="text-align:right">Cobrado</th>
                    </tr></thead>
                    <tbody>
                        @foreach($checkins as $e)
                        @php
                            $tipoBg    = ['walkin'=>'#d6f0e2','booking'=>'#d4e6f7','taxi'=>'#fce4ec','horas'=>'#fef4cc','cambio_hab'=>'#EDE3D4'][$e->tipo_llegada] ?? '#EDE3D4';
                            $tipoColor = ['walkin'=>'#1e5c38','booking'=>'#1a3d6e','taxi'=>'#8c2240','horas'=>'#7a5800','cambio_hab'=>'#4A3728'][$e->tipo_llegada] ?? '#4A3728';
                            $tipoLbl2  = ['walkin'=>'Walk-in','booking'=>'Booking','taxi'=>'Taxi','horas'=>'Horas','cambio_hab'=>'Cambio hab.'][$e->tipo_llegada] ?? ucfirst($e->tipo_llegada);
                        @endphp
                        <tr>
                            <td><span style="font-family:'Cormorant Garamond',serif;font-size:1.05rem;font-weight:700;color:#1E1407">{{ $e->habitacion->numero ?? '-' }}</span></td>
                            <td style="font-weight:600"><a href="{{ route('estancias.detalle', $e->id) }}" style="color:#4A3728;text-decoration:none" onmouseover="this.style.color='#B8935A'" onmouseout="this.style.color='#4A3728'">{{ $e->cliente->nombre ?? '-' }}</a></td>
                            <td><span style="font-size:0.68rem;font-weight:700;padding:2px 8px;border-radius:999px;background:{{ $tipoBg }};color:{{ $tipoColor }}">{{ $tipoLbl2 }}</span></td>
                            <td style="color:#9B8C7A;font-size:0.78rem">{{ $e->checkin_hora ? \Carbon\Carbon::parse($e->checkin_hora)->format('H:i') : '-' }}</td>
                            <td style="text-align:center">{{ $e->noches ?? '-' }}</td>
                            <td style="font-size:0.75rem;color:#4A3728;text-transform:capitalize">{{ str_replace('_',' ',$e->metodo_pago ?? '-') }}</td>
                            <td style="text-align:right;font-weight:700;color:#3E7155">S/. {{ number_format($e->monto_cancelado,2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- ===== CHECKOUTS ===== --}}
    <div style="margin-bottom:1.75rem">
        <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.2rem;font-weight:600;color:#1E1407;margin-bottom:0.75rem">Check-outs del turno <span style="font-size:0.82rem;font-weight:400;color:#9B8C7A">({{ $checkouts->count() }})</span></h2>
        @if($checkouts->isEmpty())
            <p style="font-size:0.82rem;color:#9B8C7A;font-style:italic">Sin check-outs procesados hoy.</p>
        @else
            <div class="g-card" style="overflow:hidden">
                <table class="g-table">
                    <thead><tr>
                        <th>Hab.</th><th>Huésped</th><th>Tipo</th><th>Check-in</th><th>Check-out</th><th style="text-align:right">Total cobrado</th>
                    </tr></thead>
                    <tbody>
                        @foreach($checkouts as $e)
                        @php
                            $esHoras = $e->tipo_llegada === 'horas';
                            $tipoBg    = ['walkin'=>'#d6f0e2','booking'=>'#d4e6f7','taxi'=>'#fce4ec','horas'=>'#fef4cc','cambio_hab'=>'#EDE3D4'][$e->tipo_llegada] ?? '#EDE3D4';
                            $tipoColor = ['walkin'=>'#1e5c38','booking'=>'#1a3d6e','taxi'=>'#8c2240','horas'=>'#7a5800','cambio_hab'=>'#4A3728'][$e->tipo_llegada] ?? '#4A3728';
                            $tipoLabel = ['walkin'=>'Noche','booking'=>'Booking','taxi'=>'Taxi','horas'=>'Horas','cambio_hab'=>'Cambio hab.'][$e->tipo_llegada] ?? $e->tipo_llegada;
                        @endphp
                        <tr>
                            <td><span style="font-family:'Cormorant Garamond',serif;font-size:1.05rem;font-weight:700;color:#1E1407">{{ $e->habitacion->numero ?? '-' }}</span></td>
                            <td style="font-weight:600"><a href="{{ route('estancias.detalle', $e->id) }}" style="color:#4A3728;text-decoration:none" onmouseover="this.style.color='#B8935A'" onmouseout="this.style.color='#4A3728'">{{ $e->cliente->nombre ?? '-' }}</a></td>
                            <td>
                                <span style="font-size:0.68rem;font-weight:700;padding:2px 8px;border-radius:999px;background:{{ $tipoBg }};color:{{ $tipoColor }}">{{ $tipoLabel }}</span>
                                @if($esHoras)
                                    <span style="font-size:0.72rem;color:#9B8C7A;display:block;margin-top:2px">salida {{ $e->checkout_hora ?? '-' }}</span>
                                @else
                                    <span style="font-size:0.72rem;color:#9B8C7A;display:block;margin-top:2px">{{ $e->noches ?? 1 }} {{ ($e->noches ?? 1) == 1 ? 'noche' : 'noches' }}</span>
                                @endif
                            </td>
                            <td style="color:#9B8C7A;font-size:0.78rem">{{ $e->checkin_fecha ? \Carbon\Carbon::parse($e->checkin_fecha)->format('d/m/Y') : '-' }}</td>
                            <td style="color:#9B8C7A;font-size:0.78rem">
                                @if($esHoras)
                                    {{ $e->checkout_hora ?? '-' }}
                                @else
                                    {{ $e->checkout_fecha ? \Carbon\Carbon::parse($e->checkout_fecha)->format('d/m/Y') : '-' }}
                                @endif
                            </td>
                            <td style="text-align:right;font-weight:700;color:#4A3728">S/. {{ number_format($e->monto_cancelado,2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- ===== VENTAS ===== --}}
    @if($ventas->isNotEmpty())
    <div style="margin-bottom:1.75rem">
        <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.2rem;font-weight:600;color:#1E1407;margin-bottom:0.75rem">Ventas de tienda <span style="font-size:0.82rem;font-weight:400;color:#9B8C7A">({{ $ventas->count() }})</span></h2>
        <div class="g-card" style="overflow:hidden">
            <table class="g-table">
                <thead><tr>
                    <th>Hora</th><th>Productos</th><th>Habitación</th><th>Pago</th><th style="text-align:right">Total</th>
                </tr></thead>
                <tbody>
                    @foreach($ventas as $v)
                    <tr>
                        <td style="color:#9B8C7A;font-size:0.78rem">{{ \Carbon\Carbon::parse($v->fecha)->format('H:i') }}</td>
                        <td style="font-size:0.78rem;color:#4A3728">{{ $v->detalles->map(fn($d)=>$d->descripcion.($d->cantidad>1?' ×'.$d->cantidad:''))->join(', ') }}</td>
                        <td style="font-size:0.78rem;color:#9B8C7A">{{ $v->habitacion ? 'Hab. '.$v->habitacion->numero : '—' }}</td>
                        <td style="font-size:0.75rem;color:#4A3728;text-transform:capitalize">{{ str_replace('_',' ',$v->metodo_pago ?? '-') }}</td>
                        <td style="text-align:right;font-weight:700;color:#4A3728">S/. {{ number_format($v->total,2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- ===== GASTOS ===== --}}
    <div class="g-card" style="padding:1rem 1.25rem;display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap">
        <div style="display:flex;align-items:center;gap:12px">
            <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#A6375A" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z"/>
            </svg>
            <div>
                <span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.1rem;font-weight:600;color:#1E1407">Gastos del turno</span>
                <span style="font-size:0.82rem;color:#9B8C7A;margin-left:8px">
                    {{ $gastos->count() }} {{ $gastos->count() === 1 ? 'gasto' : 'gastos' }} ·
                    <span style="font-weight:700;color:#A6375A">S/. {{ number_format($gastosTotal, 2) }}</span>
                </span>
            </div>
        </div>
        <a href="{{ route('gastos.index') }}"
           style="display:inline-flex;align-items:center;gap:6px;font-size:0.78rem;font-weight:700;color:#fff;background:#B8935A;padding:8px 16px;border-radius:8px;text-decoration:none;white-space:nowrap"
           onmouseover="this.style.background='#9A7A48'" onmouseout="this.style.background='#B8935A'">
            <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            Ver / Registrar gastos
        </a>
    </div>

    {{-- Movimientos de dinero del turno en curso, en orden de hora --}}
    <div style="background:#fff;border:1.5px solid #DDD0C0;border-radius:0.875rem;padding:0.5rem 1.1rem 0.75rem;margin-top:1rem">
        @include('turno.partials.movimientos', [
            'bloque' => $movimientos,
            'titulo' => 'Movimientos de dinero del turno',
        ])
    </div>

</x-app-layout>

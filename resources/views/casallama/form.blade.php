<x-app-layout>
<x-slot name="header">{{ $reserva->exists ? 'Editar reserva' : 'Nueva reserva' }} · Sala de Eventos</x-slot>

<style>
    .cl-form { background:#fff; border:1px solid #EDE3D4; border-radius:14px; padding:22px; max-width:860px }
    .cl-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px }
    @media(max-width:700px){ .cl-grid { grid-template-columns:1fr } }
    .cl-full { grid-column:1/-1 }
    .cl-form label { display:block; font-size:0.7rem; font-weight:700; letter-spacing:0.05em; text-transform:uppercase; color:#9B8C7A; margin-bottom:5px }
    .cl-form input, .cl-form select, .cl-form textarea {
        width:100%; padding:9px 12px; border:1.5px solid #DDD0C0; border-radius:8px;
        font-size:0.88rem; font-family:inherit; background:#fff; color:#1E1407;
    }
    .cl-form input:focus, .cl-form select:focus, .cl-form textarea:focus { outline:none; border-color:#B8935A }
    .cl-leg { font-family:'Cormorant Garamond',Georgia,serif; font-size:1.15rem; color:#1E1407; margin:22px 0 10px; grid-column:1/-1 }
    .cl-nota { font-size:0.74rem; color:#9B8C7A; margin-top:4px }
    .cl-err { background:#FBEDEB; border:1px solid #B5473C; border-radius:10px; padding:10px 16px; font-size:0.82rem; color:#8a2318; margin-bottom:1.25rem }
    .btn-cl { display:inline-block; padding:10px 20px; border:0; border-radius:8px; font-size:0.82rem; font-weight:700; text-decoration:none; background:#3E7155; color:#fff; cursor:pointer; font-family:inherit }
    .btn-cl.sec { background:#fff; color:#3E7155; border:1.5px solid #3E7155 }
    .btn-cl.peligro { background:#fff; color:#B5473C; border:1.5px solid #B5473C }
    .cl-bono { background:#F4F7FA; border:1px solid #D7E0E8; border-radius:10px; padding:11px 14px; font-size:0.78rem; color:#4A5A66; margin-top:8px }
</style>

@include('casallama.partials.nav')

@if(session('success'))
<div style="background:#E6F4EC;border:1px solid #2F7D52;border-radius:10px;padding:10px 16px;font-size:0.82rem;color:#1E4D33;margin-bottom:1.25rem">{{ session('success') }}</div>
@endif

@if($errors->any())
<div class="cl-err">
    <strong>No se pudo guardar:</strong>
    <ul style="margin:6px 0 0 18px">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

<form class="cl-form" method="POST"
      action="{{ $reserva->exists ? route('casallama.update', $reserva) : route('casallama.store') }}">
    @csrf
    @if($reserva->exists) @method('PUT') @endif

    <div class="cl-grid">
        <p class="cl-leg">Cuándo</p>

        <div>
            <label for="fecha">Fecha</label>
            <input type="date" id="fecha" name="fecha" required
                   value="{{ old('fecha', $reserva->exists ? $reserva->fecha->toDateString() : $fecha) }}">
        </div>
        <div>
            <label for="modalidad">Modalidad</label>
            <select id="modalidad" name="modalidad">
                @foreach(config('casallama.modalidades') as $k => $v)
                    <option value="{{ $k }}" {{ old('modalidad', $reserva->modalidad) === $k ? 'selected' : '' }}>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        @include('casallama.partials.horario', [
            'inicio' => old('hora_inicio', substr((string) $reserva->hora_inicio, 0, 5) ?: '09:00'),
            'fin'    => old('hora_fin', substr((string) $reserva->hora_fin, 0, 5) ?: '11:00'),
            'required' => true,
        ])
        <div style="grid-column:1/-1">
            <p class="cl-nota">Mínimo {{ config('casallama.minimo_horas') }} h · S/ {{ config('casallama.tarifas.hora') }} la hora
               cualquier día, o S/ {{ config('casallama.tarifas.hora_con_coffee') }} con el coffee break que da descuento.</p>
        </div>

        <p class="cl-leg">Quién</p>

        <div>
            <label for="tipo_evento">Tipo de evento</label>
            <select id="tipo_evento" name="tipo_evento">
                @foreach(config('casallama.tipos_evento') as $k => $v)
                    <option value="{{ $k }}" {{ old('tipo_evento', $reserva->tipo_evento ?? 'taller') === $k ? 'selected' : '' }}>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="titulo">Nombre del evento</label>
            <input type="text" id="titulo" name="titulo" required maxlength="160"
                   placeholder="Taller de cerámica, cumpleaños de Lucía…" value="{{ old('titulo', $reserva->titulo) }}">
        </div>
        <div>
            <label for="facilitador">Quién reserva (facilitador, anfitrión o empresa)</label>
            <input type="text" id="facilitador" name="facilitador" required maxlength="160"
                   value="{{ old('facilitador', $reserva->facilitador) }}">
        </div>
        <div>
            <label for="telefono">Teléfono / WhatsApp</label>
            <input type="text" id="telefono" name="telefono" maxlength="32"
                   placeholder="+51 999 999 999" value="{{ old('telefono', $reserva->telefono) }}">
        </div>
        <div>
            <label for="email">Correo</label>
            <input type="email" id="email" name="email" maxlength="160" value="{{ old('email', $reserva->email) }}">
        </div>
        <div>
            <label for="documento_cliente">DNI / CE / RUC (para el contrato)</label>
            <input type="text" id="documento_cliente" name="documento_cliente" maxlength="20" inputmode="numeric"
                   value="{{ old('documento_cliente', $reserva->documento_cliente) }}">
        </div>
        <div>
            <label for="personas">Personas</label>
            <input type="number" id="personas" name="personas" min="1" max="50"
                   value="{{ old('personas', $reserva->personas) }}">
            <p class="cl-nota">Aforo máximo 50.</p>
        </div>

        <div>
            <label for="coffee_break">Coffee break</label>
            <select id="coffee_break" name="coffee_break">
                <option value="">Sin coffee break</option>
                @foreach(config('casallama.coffee') as $k => $cb)
                    <option value="{{ $k }}" {{ old('coffee_break', $reserva->coffee_break) === $k ? 'selected' : '' }}>
                        {{ $cb['label'] }} · S/ {{ $cb['precio'] }} por persona{{ $cb['activa_descuento'] ? ' · baja la hora de sala' : '' }}
                    </option>
                @endforeach
            </select>
            @php $t = config('casallama.tarifas'); @endphp
            <p class="cl-nota">Con {{ collect(config('casallama.coffee'))->firstWhere('activa_descuento', true)['label'] }}
               para {{ $t['coffee_minimo_pax'] }} personas o más, la hora baja de S/ {{ $t['hora'] }} a S/ {{ $t['hora_con_coffee'] }}.
               Se cobra por persona, así que rellena «Personas».</p>
        </div>

        <div>
            <label for="habitaciones_acreditadas">Habitaciones de sus asistentes</label>
            <input type="number" id="habitaciones_acreditadas" name="habitaciones_acreditadas" min="0" max="20"
                   value="{{ old('habitaciones_acreditadas', $reserva->habitaciones_acreditadas) }}">
            @php $c = config('casallama.beneficio_facilitador'); @endphp
            <div class="cl-bono">
                @if($beneficio->activo())
                    Gana <strong>1 hora por cada {{ $c['habitaciones_por_hora'] }} habitaciones</strong> que ocupen sus
                    alumnos, hasta <strong>{{ $c['tope_horas'] }} h</strong>. Solo de lunes a jueves y domingo, en talleres
                    que empiecen antes de las {{ substr($c['hasta_hora'],0,5) }}. Las horas ganadas se suman por encima de
                    las {{ $c['minimo_pagado'] }} h mínimas pagadas, nunca las sustituyen.
                @else
                    El beneficio está <strong>apagado</strong>: este número se guarda igual, para poder medir cuánto
                    habría costado antes de encenderlo.
                @endif
                <br><span style="color:#9B8C7A">Anótalo solo si lo has verificado contra las estancias de esa noche.</span>
            </div>
        </div>

        <p class="cl-leg">Cobro</p>

        <div>
            <label for="estado">Estado</label>
            <select id="estado" name="estado">
                @foreach(config('casallama.estados') as $k => $v)
                    <option value="{{ $k }}" {{ old('estado', $reserva->estado) === $k ? 'selected' : '' }}>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        @if(! $reserva->exists)
        <div>
            <label for="adelanto">Adelanto cobrado (S/)</label>
            <input type="number" id="adelanto" name="adelanto" min="0" step="0.01"
                   value="{{ old('adelanto', '') }}">
            <p class="cl-nota">La mitad por adelantado, el resto el día del evento. Queda registrado como primer cobro.</p>
        </div>
        <div>
            <label for="metodo_pago">Método</label>
            <input type="text" id="metodo_pago" name="metodo_pago" maxlength="30"
                   placeholder="Yape, Plin, transferencia" value="{{ old('metodo_pago', $reserva->metodo_pago) }}">
        </div>
        @else
        <div>
            <label>Cobrado hasta ahora</label>
            <div style="padding:9px 12px;border:1.5px solid #EDE3D4;border-radius:8px;background:#FAF7F1;font-size:0.88rem">
                S/ {{ number_format((float) $reserva->adelanto, 2) }} de S/ {{ number_format((float) $reserva->total, 2) }}
                · <strong style="color:{{ $reserva->saldo() > 0 ? '#8a2318' : '#2F7D52' }}">{{ $reserva->saldo() > 0 ? 'saldo S/ ' . number_format($reserva->saldo(), 2) : 'pagado ✓' }}</strong>
            </div>
            <p class="cl-nota">Los cobros se registran abajo, uno por uno.</p>
        </div>
        @endif

        <div class="cl-full">
            <label for="notas">Notas</label>
            <textarea id="notas" name="notas" rows="3" maxlength="1000"
                      placeholder="Montaje en U, va a usar la TV, trae comida externa…">{{ old('notas', $reserva->notas) }}</textarea>
        </div>
    </div>

    @if($reserva->exists)
    <div style="background:#FAF7F1;border:1px solid #EDE3D4;border-radius:10px;padding:12px 16px;margin-top:18px;font-size:0.8rem;color:#4A3728">
        Cotizado: <strong>{{ rtrim(rtrim(number_format((float) $reserva->horas, 1), '0'), '.') }} h</strong>
        a S/ {{ number_format((float) $reserva->precio_hora, 2) }}/h ·
        se cobran {{ rtrim(rtrim(number_format((float) $reserva->horas_cobradas, 1), '0'), '.') }} h
        @if((float) $reserva->coffee_total > 0)
            · coffee break S/ {{ number_format((float) $reserva->coffee_total, 2) }}
        @endif
        · total <strong>S/ {{ number_format((float) $reserva->total, 2) }}</strong>
        @if((float) $reserva->adelanto > 0)
            · saldo S/ {{ number_format($reserva->saldo(), 2) }}
        @endif
    </div>
    @endif

    <div style="display:flex;gap:10px;margin-top:20px;flex-wrap:wrap">
        <button type="submit" class="btn-cl">{{ $reserva->exists ? 'Guardar cambios' : 'Crear reserva' }}</button>
        <a class="btn-cl sec" href="{{ route('casallama.index') }}">Volver a la agenda</a>
    </div>
</form>

@if($reserva->exists)
{{-- Cobros --}}
<div class="cl-form" style="margin-top:18px" id="cobros">
    <p class="cl-leg" style="margin-top:0">Cobros</p>
    @if($pagos->isEmpty())
        <p style="font-size:0.82rem;color:#9B8C7A">Todavía no hay ningún cobro registrado.</p>
    @else
    <table style="width:100%;border-collapse:collapse;font-size:0.82rem;margin-bottom:14px">
        <thead><tr style="color:#9B8C7A;font-size:0.68rem;text-transform:uppercase;letter-spacing:.05em;text-align:left">
            <th style="padding:6px 8px">Fecha</th><th style="padding:6px 8px">Concepto</th><th style="padding:6px 8px">Método</th>
            <th style="padding:6px 8px">Referencia</th><th style="padding:6px 8px;text-align:right">Monto</th><th></th>
        </tr></thead>
        <tbody>
        @foreach($pagos as $p)
            <tr style="border-top:1px solid #EDE3D4;{{ $p->anulado_at ? 'color:#9B8C7A;text-decoration:line-through' : '' }}">
                <td style="padding:7px 8px">{{ $p->fecha->format('d/m/Y') }}</td>
                <td style="padding:7px 8px">{{ $p->conceptoLabel() }}@if($p->notas)<br><span style="font-size:0.7rem;color:#9B8C7A">{{ $p->notas }}</span>@endif</td>
                <td style="padding:7px 8px">{{ $p->metodoLabel() }}</td>
                <td style="padding:7px 8px">{{ $p->referencia ?: '—' }}</td>
                <td style="padding:7px 8px;text-align:right;font-variant-numeric:tabular-nums">S/ {{ number_format((float) $p->monto, 2) }}</td>
                <td style="padding:7px 8px;text-align:right">
                    @if($p->anulado_at)
                        <span style="font-size:0.68rem;text-decoration:none;display:inline-block">anulado: {{ $p->anulado_motivo }}</span>
                    @else
                    <form method="POST" action="{{ route('casallama.pagos.anular', [$reserva, $p]) }}" style="display:inline"
                          onsubmit="var m = prompt('¿Por qué se anula este cobro?'); if (!m) return false; this.motivo.value = m; return true;">
                        @csrf <input type="hidden" name="motivo" value="">
                        <button type="submit" style="background:none;border:0;color:#B5473C;font-size:0.72rem;font-weight:700;cursor:pointer">Anular</button>
                    </form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @endif

    @if($reserva->estado !== 'cancelada')
    <form method="POST" action="{{ route('casallama.pagos.store', $reserva) }}">
        @csrf
        <div class="cl-grid" style="grid-template-columns:repeat(auto-fit,minmax(140px,1fr))">
            <div>
                <label for="p_monto">Monto (S/)</label>
                <input type="number" id="p_monto" name="monto" min="0.01" step="0.01" required
                       value="{{ old('monto', $reserva->saldo() > 0 ? number_format($reserva->saldo(), 2, '.', '') : '') }}">
            </div>
            <div>
                <label for="p_fecha">Fecha</label>
                <input type="date" id="p_fecha" name="fecha" required value="{{ old('fecha', now('America/Lima')->toDateString()) }}">
            </div>
            <div>
                <label for="p_concepto">Concepto</label>
                <select id="p_concepto" name="concepto">
                    @foreach(\App\Models\CasaLlamaPago::CONCEPTOS as $k => $v)
                        <option value="{{ $k }}" {{ old('concepto', (float) $reserva->adelanto > 0 ? 'saldo' : 'adelanto') === $k ? 'selected' : '' }}>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="p_metodo">Método</label>
                <select id="p_metodo" name="metodo">
                    @foreach(\App\Models\CasaLlamaPago::METODOS as $k => $v)
                        <option value="{{ $k }}" {{ old('metodo', 'yape_plin') === $k ? 'selected' : '' }}>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="p_ref">Referencia / N.º operación</label>
                <input type="text" id="p_ref" name="referencia" maxlength="80" value="{{ old('referencia') }}">
            </div>
        </div>
        <button type="submit" class="btn-cl" style="margin-top:14px">Registrar cobro</button>
    </form>
    @endif
</div>

{{-- Contrato --}}
<div class="cl-form" style="margin-top:18px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
    <div>
        <p class="cl-leg" style="margin:0">Contrato de uso del salón</p>
        <p class="cl-nota" style="margin:4px 0 0">Con las cláusulas de Sala de Eventos y los datos de {{ $reserva->facilitador }}{{ $reserva->documento_cliente ? '' : ' (falta su documento)' }}. Listo para copiar o enviar por WhatsApp.</p>
    </div>
    <a class="btn-cl" href="{{ route('casallama.contrato', $reserva) }}">📄 Generar contrato</a>
</div>

{{-- Mensaje para el cliente --}}
<div class="cl-form" style="margin-top:18px">
    <p class="cl-leg" style="margin-top:0">Mensaje para {{ $reserva->facilitador }}</p>
    <p class="cl-nota" style="margin-bottom:8px">Confirmación con el total, lo pagado y el saldo. Cópialo o ábrelo directo en WhatsApp.</p>
    <textarea id="cl-msg" rows="9" readonly style="width:100%;padding:10px 12px;border:1.5px solid #DDD0C0;border-radius:8px;font-size:0.8rem;font-family:inherit;background:#FAF7F1">{{ $mensaje }}</textarea>
    <div style="display:flex;gap:10px;margin-top:10px;flex-wrap:wrap">
        <button type="button" class="btn-cl sec" onclick="navigator.clipboard.writeText(document.getElementById('cl-msg').value).then(()=>{this.textContent='Copiado ✓'})">Copiar</button>
        @if($waUrl ?? null)
            <a class="btn-cl" style="background:#25D366" href="{{ $waUrl }}?text={{ rawurlencode($mensaje) }}" target="_blank" rel="noopener">Abrir en WhatsApp</a>
        @else
            <span class="cl-nota" style="align-self:center">Sin teléfono válido para abrir WhatsApp directo.</span>
        @endif
    </div>
</div>
@endif

@if($reserva->exists && $reserva->estado !== 'cancelada')
<form method="POST" action="{{ route('casallama.cancelar', $reserva) }}" class="cl-form" style="margin-top:18px"
      onsubmit="return confirm('¿Cancelar esta reserva? La sala quedará libre en esa franja.')">
    @csrf
    <p class="cl-leg" style="margin-top:0">Cancelar</p>
    <label for="motivo">Motivo (opcional)</label>
    <input type="text" id="motivo" name="motivo" maxlength="200" placeholder="El cliente reprogramó">
    <button type="submit" class="btn-cl peligro" style="margin-top:14px">Cancelar reserva</button>
</form>
@endif

</x-app-layout>

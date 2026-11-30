<x-app-layout>
<x-slot name="header">Noches guardadas</x-slot>

@php
    $ayudaTab = [
        'disponibles' => 'Noches que el hotel le debe al huésped y todavía puede usar.',
        'por_vencer'  => 'Caducan en los próximos ' . \App\Models\NocheGuardada::DIAS_AVISO . ' días. Conviene avisarle al huésped.',
        'usadas'      => 'Ya se canjearon en una estadía.',
        'cerradas'    => 'Se pasó la fecha o se anularon de común acuerdo.',
        'todas'       => 'Todo el histórico de noches guardadas.',
    ];
    $contadorTab = [
        'disponibles' => $contadores['disponibles'],
        'por_vencer'  => $contadores['por_vencer'],
        'usadas'      => $contadores['usadas'],
        'cerradas'    => $contadores['vencidas'],
        'todas'       => null,
    ];
@endphp

<style>
.ng-tab { display:inline-flex;align-items:center;gap:6px;padding:9px 14px;font-size:0.82rem;font-weight:600;color:#6B7280;text-decoration:none;border-bottom:2px solid transparent;white-space:nowrap }
.ng-tab:hover { color:#1E1407 }
.ng-tab.active { color:#1E1407;font-weight:700;border-bottom-color:#1E1407 }
.ng-count { font-size:0.68rem;font-weight:700;padding:1px 7px;border-radius:999px;background:#E5E7EB;color:#6B7280;min-width:18px;text-align:center }
.ng-tab.active .ng-count { background:#1E1407;color:#fff }
.ng-kpi { background:#FDFAF5;border:1px solid #EDE3D4;border-radius:10px;padding:0.85rem 1rem;flex:1;min-width:150px }
.ng-kpi-n { font-family:'Cormorant Garamond',Georgia,serif;font-size:1.6rem;font-weight:600;color:#1E1407;line-height:1.1 }
.ng-kpi-l { font-size:0.68rem;font-weight:700;letter-spacing:0.04em;text-transform:uppercase;color:#9B8C7A;margin-top:2px }
.ng-in { padding:8px 12px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-family:'DM Sans',sans-serif;font-size:0.85rem;color:#1E1407;width:100% }
.ng-lbl { font-size:0.68rem;font-weight:700;letter-spacing:0.04em;text-transform:uppercase;color:#9B8C7A }
.ng-td { padding:0.7rem 0.75rem;border-bottom:1px solid #F0E8DC;font-size:0.85rem;color:#4A3728;vertical-align:top }
.ng-th { padding:0.6rem 0.75rem;text-align:left;font-size:0.68rem;font-weight:700;letter-spacing:0.04em;text-transform:uppercase;color:#9B8C7A;border-bottom:1.5px solid #EDE3D4 }
.ng-chip { display:inline-block;font-size:0.7rem;font-weight:700;padding:2px 9px;border-radius:999px;border:1px solid }
.ng-btn { font-family:'DM Sans',sans-serif;font-size:0.78rem;font-weight:700;padding:6px 12px;border-radius:7px;border:1.5px solid #DDD0C0;background:#fff;color:#4A3728;cursor:pointer }
.ng-btn:hover { background:#F5EFE6 }
.ng-pag { display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border:1.5px solid #DDD0C0;border-radius:8px;background:#fff;color:#4A3728;font-size:0.82rem;font-weight:700;text-decoration:none }
.ng-pag.off { opacity:0.4;pointer-events:none }
.ng-modal { display:none;position:fixed;inset:0;background:rgba(30,20,7,0.45);z-index:90;align-items:center;justify-content:center;padding:1rem }
.ng-modal.open { display:flex }
.ng-card { background:#fff;border-radius:12px;padding:1.5rem;max-width:480px;width:100%;max-height:90vh;overflow-y:auto }
.ng-h3 { font-family:'Cormorant Garamond',Georgia,serif;font-size:1.35rem;font-weight:600;color:#1E1407;margin-bottom:0.3rem }
</style>

<div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.25rem;flex-wrap:wrap;gap:0.75rem">
    <div>
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Noches guardadas</h1>
        <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">{{ $ayudaTab[$tab] }}</p>
    </div>
    <button type="button" onclick="document.getElementById('ng-nueva').classList.add('open')"
            style="display:inline-flex;align-items:center;gap:8px;background:#3E7155;color:#fff;font-size:0.875rem;font-weight:700;padding:10px 20px;border-radius:8px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
        </svg>
        Guardar una noche
    </button>
</div>

@if(session('success'))
    <div class="flash-success">{{ session('success') }}</div>
@endif
@if(session('error') || $errors->has('noche'))
    <div style="background:#fce4ec;border:1px solid #f0b3c7;color:#8c2240;padding:0.75rem 1rem;border-radius:8px;margin-bottom:1rem;font-size:0.875rem">
        {{ session('error') ?: $errors->first('noche') }}
    </div>
@endif
@if($errors->any() && ! $errors->has('noche'))
    <div style="background:#fce4ec;border:1px solid #f0b3c7;color:#8c2240;padding:0.75rem 1rem;border-radius:8px;margin-bottom:1rem;font-size:0.875rem">
        <ul style="margin:0;padding-left:1.1rem">
            @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </div>
@endif

{{-- Lo que el hotel debe en estadías --}}
<div style="display:flex;gap:0.75rem;flex-wrap:wrap;margin-bottom:1.25rem">
    <div class="ng-kpi">
        <div class="ng-kpi-n">{{ $contadores['disponibles'] }}</div>
        <div class="ng-kpi-l">Vigentes</div>
    </div>
    <div class="ng-kpi">
        <div class="ng-kpi-n">S/ {{ number_format($contadores['monto_disponible'], 2) }}</div>
        <div class="ng-kpi-l">Deuda en estadías</div>
    </div>
    <div class="ng-kpi" style="{{ $contadores['por_vencer'] > 0 ? 'border-color:#D4AA6E;background:#FEF4CC' : '' }}">
        <div class="ng-kpi-n">{{ $contadores['por_vencer'] }}</div>
        <div class="ng-kpi-l">Caducan en {{ \App\Models\NocheGuardada::DIAS_AVISO }} días</div>
    </div>
    <div class="ng-kpi">
        <div class="ng-kpi-n">S/ {{ number_format($contadores['monto_vencido'], 2) }}</div>
        <div class="ng-kpi-l">Caducado sin usar</div>
    </div>
</div>

{{-- Pestañas --}}
<div style="display:flex;gap:2px;border-bottom:1.5px solid #EDE3D4;margin-bottom:1rem;overflow-x:auto">
    @foreach($tabs as $clave => $label)
        @php $n = $contadorTab[$clave]; @endphp
        <a href="{{ route('noches-guardadas.index', array_filter(['tab' => $clave, 'q' => $busca])) }}"
           class="ng-tab {{ $tab === $clave ? 'active' : '' }}">
            {{ $label }}
            @if($n !== null)
                <span class="ng-count" style="{{ $n > 0 && $tab !== $clave && $clave === 'por_vencer' ? 'background:#D4AA6E;color:#7a5800' : '' }}">{{ $n }}</span>
            @endif
        </a>
    @endforeach
</div>

<form method="GET" action="{{ route('noches-guardadas.index') }}"
      style="display:flex;flex-wrap:wrap;align-items:flex-end;gap:0.75rem;background:#FDFAF5;border:1px solid #EDE3D4;border-radius:10px;padding:0.9rem 1.1rem;margin-bottom:1.25rem">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <div style="display:flex;flex-direction:column;gap:4px;flex:1;min-width:220px">
        <label class="ng-lbl">Buscar</label>
        <input type="search" name="q" value="{{ $busca }}" class="ng-in" placeholder="Nombre, documento o motivo">
    </div>
    <button type="submit" class="ng-btn" style="padding:9px 18px">Buscar</button>
    @if($busca)
        <a href="{{ route('noches-guardadas.index', ['tab' => $tab]) }}" class="ng-btn" style="padding:9px 18px;text-decoration:none">Limpiar</a>
    @endif
</form>

@if($noches->isEmpty())
    <div style="background:#FDFAF5;border:1px dashed #DDD0C0;border-radius:10px;padding:2.5rem 1rem;text-align:center">
        <p style="font-size:0.9rem;color:#9B8C7A">No hay noches guardadas en esta vista.</p>
        <p style="font-size:0.8rem;color:#B5A795;margin-top:4px">
            Se crean solas cuando en el check-out marcas que el huésped se va antes y se le guarda la noche.
        </p>
    </div>
@else
<div style="background:#fff;border:1px solid #EDE3D4;border-radius:10px;overflow-x:auto">
    <table style="width:100%;border-collapse:collapse;min-width:900px">
        <thead>
            <tr>
                <th class="ng-th">Huésped</th>
                <th class="ng-th">Guardado</th>
                <th class="ng-th">Motivo</th>
                <th class="ng-th">Origen</th>
                <th class="ng-th">Vence</th>
                <th class="ng-th">Estado</th>
                <th class="ng-th"></th>
            </tr>
        </thead>
        <tbody>
        @foreach($noches as $n)
            @php $c = $n->color(); $dias = $n->diasRestantes(); @endphp
            <tr>
                <td class="ng-td">
                    <div style="font-weight:700;color:#1E1407">{{ $n->nombre_huesped }}</div>
                    <div style="font-size:0.75rem;color:#9B8C7A">
                        {{ $n->documento_huesped ?: 'sin documento' }}
                        @if($n->telefono_huesped) · {{ $n->telefono_huesped }} @endif
                    </div>
                </td>
                <td class="ng-td">
                    <div style="font-weight:700;color:#1E1407">S/ {{ number_format((float) $n->monto, 2) }}</div>
                    <div style="font-size:0.75rem;color:#9B8C7A">{{ $n->noches }} noche{{ $n->noches > 1 ? 's' : '' }}</div>
                </td>
                <td class="ng-td" style="max-width:260px">{{ $n->motivo }}</td>
                <td class="ng-td" style="font-size:0.78rem;color:#6B7280">
                    @if($n->estanciaOrigen)
                        Check-out hab. {{ $n->estanciaOrigen->habitacion?->numero ?? '—' }}
                    @elseif($n->reservaOrigen)
                        Reserva #{{ $n->reservaOrigen->id }}
                    @else
                        Registro manual
                    @endif
                    <div style="color:#B5A795">{{ $n->created_at?->format('d/m/Y') }} · {{ $n->creadaPor?->nombre ?? '—' }}</div>
                </td>
                <td class="ng-td">
                    {{ $n->vence_at->format('d/m/Y') }}
                    @if($n->estado === \App\Models\NocheGuardada::DISPONIBLE)
                        <div style="font-size:0.75rem;color:{{ $dias <= 7 ? '#8c2240' : '#9B8C7A' }};font-weight:{{ $dias <= 7 ? '700' : '400' }}">
                            {{ $dias < 0 ? 'venció hace ' . abs($dias) . ' d' : ($dias === 0 ? 'vence hoy' : 'quedan ' . $dias . ' d') }}
                        </div>
                    @endif
                </td>
                <td class="ng-td">
                    <span class="ng-chip" style="background:{{ $c['bg'] }};color:{{ $c['c'] }};border-color:{{ $c['b'] }}">{{ $n->estadoLabel() }}</span>
                    @if($n->estado === \App\Models\NocheGuardada::USADA && $n->usadaEnEstancia)
                        <div style="font-size:0.72rem;color:#9B8C7A;margin-top:3px">
                            hab. {{ $n->usadaEnEstancia->habitacion?->numero ?? '—' }} · {{ $n->usada_at?->format('d/m/Y') }}
                        </div>
                    @elseif($n->cierre_motivo)
                        <div style="font-size:0.72rem;color:#9B8C7A;margin-top:3px">{{ $n->cierre_motivo }}</div>
                    @endif
                </td>
                <td class="ng-td" style="text-align:right;white-space:nowrap">
                    @if($n->estaDisponible())
                        <button type="button" class="ng-btn"
                                onclick="ngAnular({{ $n->id }}, @js($n->nombre_huesped))">Anular</button>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<div style="display:flex;justify-content:space-between;align-items:center;margin-top:1rem;gap:0.75rem;flex-wrap:wrap">
    <span style="font-size:0.8rem;color:#9B8C7A">
        {{ $noches->firstItem() }}–{{ $noches->lastItem() }} de {{ $noches->total() }}
    </span>
    <div style="display:flex;gap:0.5rem">
        <a href="{{ $noches->previousPageUrl() ?: '#' }}" class="ng-pag {{ $noches->onFirstPage() ? 'off' : '' }}">Anterior</a>
        <a href="{{ $noches->nextPageUrl() ?: '#' }}" class="ng-pag {{ $noches->hasMorePages() ? '' : 'off' }}">Siguiente</a>
    </div>
</div>
@endif

{{-- Alta manual --}}
<div class="ng-modal" id="ng-nueva" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="ng-card">
        <h3 class="ng-h3">Guardarle una noche</h3>
        <p style="font-size:0.8rem;color:#9B8C7A;margin-bottom:1rem">
            Para compensaciones y noches de Booking que el huésped pagó y no usó.
            Si viene de un check-out, márcalo en la pantalla de check-out: así queda enlazado a la estadía.
        </p>
        <form method="POST" action="{{ route('noches-guardadas.store') }}">
            @csrf
            <div style="display:flex;flex-direction:column;gap:0.8rem">
                <div>
                    <label class="ng-lbl">Nombre del huésped *</label>
                    <input type="text" name="nombre_huesped" class="ng-in" required value="{{ old('nombre_huesped') }}">
                </div>
                <div style="display:flex;gap:0.6rem">
                    <div style="flex:1">
                        <label class="ng-lbl">Documento</label>
                        <input type="text" name="documento_huesped" class="ng-in" value="{{ old('documento_huesped') }}">
                    </div>
                    <div style="flex:1">
                        <label class="ng-lbl">Teléfono</label>
                        <input type="text" name="telefono_huesped" class="ng-in" value="{{ old('telefono_huesped') }}" placeholder="999 888 777">
                    </div>
                </div>
                <div style="display:flex;gap:0.6rem">
                    <div style="flex:1">
                        <label class="ng-lbl">Noches *</label>
                        <input type="number" name="noches" class="ng-in" min="1" max="30" value="{{ old('noches', 1) }}" required>
                    </div>
                    <div style="flex:1">
                        <label class="ng-lbl">Monto S/ *</label>
                        <input type="number" name="monto" class="ng-in" min="1" step="0.01" value="{{ old('monto') }}" required>
                    </div>
                    <div style="flex:1">
                        <label class="ng-lbl">Vigencia (días) *</label>
                        <input type="number" name="dias_validez" class="ng-in" min="1" max="{{ $diasMaximos }}"
                               value="{{ old('dias_validez', $diasMaximos) }}" required>
                    </div>
                </div>
                <div>
                    <label class="ng-lbl">Motivo *</label>
                    <textarea name="motivo" class="ng-in" rows="2" required
                              placeholder="Ej.: salió una noche antes y se le guardó">{{ old('motivo') }}</textarea>
                </div>
                <p style="font-size:0.75rem;color:#9B8C7A;margin:0">
                    Máximo {{ $diasMaximos }} días. El dinero ya entró a caja cuando se cobró:
                    al canjearla no vuelve a contarse como ingreso del turno.
                </p>
            </div>
            <div style="display:flex;gap:0.6rem;justify-content:flex-end;margin-top:1.25rem">
                <button type="button" class="ng-btn" onclick="document.getElementById('ng-nueva').classList.remove('open')">Cancelar</button>
                <button type="submit" class="ng-btn" style="background:#3E7155;color:#fff;border-color:#3E7155">Guardar</button>
            </div>
        </form>
    </div>
</div>

{{-- Anular --}}
<div class="ng-modal" id="ng-anular" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="ng-card" style="max-width:420px">
        <h3 class="ng-h3">Anular la noche guardada</h3>
        <p style="font-size:0.8rem;color:#9B8C7A;margin-bottom:1rem">
            De <strong id="ng-anular-nombre"></strong>. El registro no se borra: queda como anulado con el motivo.
        </p>
        <form method="POST" id="ng-anular-form">
            @csrf
            <label class="ng-lbl">Motivo *</label>
            <textarea name="motivo" class="ng-in" rows="3" required minlength="5"
                      placeholder="Ej.: se le devolvió el dinero en efectivo"></textarea>
            <div style="display:flex;gap:0.6rem;justify-content:flex-end;margin-top:1.25rem">
                <button type="button" class="ng-btn" onclick="document.getElementById('ng-anular').classList.remove('open')">Cancelar</button>
                <button type="submit" class="ng-btn" style="background:#8c2240;color:#fff;border-color:#8c2240">Anular</button>
            </div>
        </form>
    </div>
</div>

<script>
function ngAnular(id, nombre) {
    document.getElementById('ng-anular-nombre').textContent = nombre;
    document.getElementById('ng-anular-form').action = '{{ url('/noches-guardadas') }}/' + id + '/anular';
    document.getElementById('ng-anular').classList.add('open');
}
@if($errors->any() && old('nombre_huesped'))
    document.getElementById('ng-nueva').classList.add('open');
@endif
</script>
</x-app-layout>

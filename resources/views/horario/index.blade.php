<x-app-layout>

@php
    $esAdmin = Auth::user()->rol === 'admin';
    $diasNombres   = \App\Models\HorarioSemana::$diasNombres;
    $turnosRecep   = \App\Models\HorarioSemana::$turnosRecepcion;
    $horasLimpieza = \App\Models\HorarioSemana::$horasLimpieza;

    $selectStyle = "width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:5px 8px;font-size:0.76rem;font-family:'DM Sans',sans-serif;color:#1E1407;background:#FDFAF5;cursor:pointer";
@endphp

{{-- Encabezado --}}
<div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.5rem">
    <div>
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Horario semanal</h1>
        <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Asignación de turnos por semana</p>
    </div>
</div>

@if(session('success'))
    <div class="flash-success">{{ session('success') }}</div>
@endif

{{-- Navegación de semana --}}
<div style="display:flex;align-items:center;gap:10px;margin-bottom:1.25rem">
    <a href="{{ route('horario.index', ['semana' => $semanaPrev]) }}"
       style="padding:6px 14px;background:#EDE3D4;color:#4A3728;border-radius:8px;font-size:0.82rem;font-weight:600;text-decoration:none"
       onmouseover="this.style.background='#DDD0C0'" onmouseout="this.style.background='#EDE3D4'">← Anterior</a>

    <div style="padding:6px 18px;background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:8px;font-size:0.85rem;font-weight:600;color:#1E1407">
        {{ $semanaInicio->locale('es')->isoFormat('D MMM') }} – {{ $semanaInicio->copy()->endOfWeek(Carbon\Carbon::SUNDAY)->locale('es')->isoFormat('D MMM YYYY') }}
    </div>

    <a href="{{ route('horario.index', ['semana' => $semanaNext]) }}"
       style="padding:6px 14px;background:#EDE3D4;color:#4A3728;border-radius:8px;font-size:0.82rem;font-weight:600;text-decoration:none"
       onmouseover="this.style.background='#DDD0C0'" onmouseout="this.style.background='#EDE3D4'">Siguiente →</a>

    <a href="{{ route('horario.index') }}"
       style="padding:6px 14px;background:#6F7D5C;color:#fff;border-radius:8px;font-size:0.82rem;font-weight:600;text-decoration:none;margin-left:4px"
       onmouseover="this.style.background='#5c6a4a'" onmouseout="this.style.background='#6F7D5C'">Hoy</a>
</div>

<form method="POST" action="{{ route('horario.guardar') }}">
@csrf
<input type="hidden" name="semana_inicio" value="{{ $semanaInicio->toDateString() }}">

{{-- ═══ RECEPCIÓN ═══ --}}
<div class="g-card" style="overflow:auto;margin-bottom:1.25rem">
    <div style="padding:0.75rem 1.25rem;border-bottom:1px solid #EDE3D4;background:#FDFAF5;display:flex;align-items:center;gap:8px">
        <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#2D5F8A"></span>
        <span style="font-size:0.72rem;font-weight:700;letter-spacing:0.1em;text-transform:uppercase;color:#2D5F8A">Recepción</span>
    </div>

    <table style="width:100%;border-collapse:collapse;min-width:700px">
        <thead>
            <tr style="background:#FDFAF5">
                <th style="padding:10px 14px;text-align:left;font-size:0.72rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.08em;border-bottom:1px solid #EDE3D4;width:150px">
                    Turno
                </th>
                @foreach($diasDates as $i => $fecha)
                <th style="padding:10px 8px;text-align:center;font-size:0.72rem;font-weight:700;color:{{ $i === 6 ? '#8c2240' : '#9B8C7A' }};text-transform:uppercase;letter-spacing:0.08em;border-bottom:1px solid #EDE3D4;border-left:1px solid #EDE3D4;min-width:100px">
                    <div>{{ $diasNombres[$i] }}</div>
                    <div style="font-weight:500;font-size:0.75rem;margin-top:2px">{{ $fecha->format('d/m') }}</div>
                </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($turnosRecep as $turnoKey => $tc)
            <tr style="border-bottom:1px solid #EDE3D4" onmouseover="this.style.background='#FDFAF5'" onmouseout="this.style.background=''">
                <td style="padding:10px 14px">
                    <div style="font-size:0.82rem;font-weight:600;color:#1E1407">{{ $tc['label'] }}</div>
                    <div style="font-size:0.72rem;color:#9B8C7A;margin-top:1px">{{ $tc['hora'] }}</div>
                </td>
                @foreach($diasDates as $i => $fecha)
                <td style="padding:8px;text-align:center;border-left:1px solid #EDE3D4;vertical-align:middle">
                    @if(in_array($i, $tc['dias']))
                        @php $key = $i . '_' . $turnoKey; $asig = $asignaciones->get($key); @endphp
                        @if($esAdmin)
                            <select name="turnos[{{ $key }}]" style="{{ $selectStyle }}"
                                    onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                                <option value="">— sin asignar —</option>
                                @foreach($usuariosRecepcion as $u)
                                    <option value="{{ $u->id }}" {{ $asig?->usuario_id == $u->id ? 'selected' : '' }}>
                                        {{ $u->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            @if($asig?->usuario)
                                <span style="font-size:0.78rem;font-weight:600;color:#1E1407">{{ $asig->usuario->nombre }}</span>
                            @else
                                <span style="font-size:0.75rem;color:#C4B5A0;font-style:italic">Sin asignar</span>
                            @endif
                        @endif
                    @else
                        <span style="color:#DDD0C0;font-size:0.8rem">—</span>
                    @endif
                </td>
                @endforeach
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

{{-- ═══ LIMPIEZA ═══ --}}
<div class="g-card" style="overflow:auto;margin-bottom:1.5rem">
    <div style="padding:0.75rem 1.25rem;border-bottom:1px solid #EDE3D4;background:#FDFAF5;display:flex;align-items:center;gap:8px">
        <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#6F7D5C"></span>
        <span style="font-size:0.72rem;font-weight:700;letter-spacing:0.1em;text-transform:uppercase;color:#6F7D5C">Limpieza</span>
    </div>

    <table style="width:100%;border-collapse:collapse;min-width:700px">
        <thead>
            <tr style="background:#FDFAF5">
                <th style="padding:10px 14px;text-align:left;font-size:0.72rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.08em;border-bottom:1px solid #EDE3D4;width:150px">
                    Turno
                </th>
                @foreach($diasDates as $i => $fecha)
                <th style="padding:10px 8px;text-align:center;font-size:0.72rem;font-weight:700;color:{{ $i === 6 ? '#8c2240' : '#9B8C7A' }};text-transform:uppercase;letter-spacing:0.08em;border-bottom:1px solid #EDE3D4;border-left:1px solid #EDE3D4;min-width:100px">
                    <div>{{ $diasNombres[$i] }}</div>
                    <div style="font-weight:500;font-size:0.75rem;margin-top:2px">{{ $fecha->format('d/m') }}</div>
                </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="padding:10px 14px">
                    <div style="font-size:0.82rem;font-weight:600;color:#1E1407">Limpieza</div>
                    <div style="font-size:0.72rem;color:#9B8C7A;margin-top:1px">Lun–Sáb 12:00–22:00</div>
                    <div style="font-size:0.72rem;color:#9B8C7A">Dom 12:00–20:00</div>
                </td>
                @foreach($diasDates as $i => $fecha)
                <td style="padding:8px;text-align:center;border-left:1px solid #EDE3D4;vertical-align:middle;border-bottom:1px solid #EDE3D4">
                    @php $key = $i . '_limpieza'; $asig = $asignaciones->get($key); @endphp
                    @if($esAdmin)
                        <select name="turnos[{{ $key }}]" style="{{ $selectStyle }}"
                                onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                            <option value="">— sin asignar —</option>
                            @foreach($usuariosLimpieza as $u)
                                <option value="{{ $u->id }}" {{ $asig?->usuario_id == $u->id ? 'selected' : '' }}>
                                    {{ $u->nombre }}
                                </option>
                            @endforeach
                        </select>
                        <div style="font-size:0.68rem;color:#9B8C7A;margin-top:3px">{{ $horasLimpieza[$i] }}</div>
                    @else
                        @if($asig?->usuario)
                            <span style="font-size:0.78rem;font-weight:600;color:#1E1407">{{ $asig->usuario->nombre }}</span>
                            <div style="font-size:0.68rem;color:#9B8C7A;margin-top:2px">{{ $horasLimpieza[$i] }}</div>
                        @else
                            <span style="font-size:0.75rem;color:#C4B5A0;font-style:italic">Sin asignar</span>
                        @endif
                    @endif
                </td>
                @endforeach
            </tr>
        </tbody>
    </table>
</div>

{{-- Botón guardar (solo admin) --}}
@if($esAdmin)
<div style="display:flex;justify-content:flex-end">
    <button type="submit"
            style="padding:10px 28px;background:#6F7D5C;color:#fff;border:none;border-radius:8px;font-size:0.88rem;font-weight:600;font-family:'DM Sans',sans-serif;cursor:pointer;letter-spacing:0.02em"
            onmouseover="this.style.background='#5c6a4a'" onmouseout="this.style.background='#6F7D5C'">
        Guardar horario
    </button>
</div>
@endif

</form>

</x-app-layout>

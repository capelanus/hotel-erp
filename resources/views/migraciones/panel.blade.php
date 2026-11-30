<x-app-layout>
<x-slot name="header">Migraciones</x-slot>

<style>
    .mig-head { display:flex; align-items:flex-end; justify-content:space-between; flex-wrap:wrap; gap:0.75rem; margin-bottom:1.25rem }
    .mig-kpis { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; margin-bottom:20px }
    @media(max-width:700px){ .mig-kpis { grid-template-columns:1fr } }
    .mig-kpi { background:#fff; border:1px solid #EDE3D4; border-radius:14px; padding:14px 18px }
    .mig-kpi.warn { background:#FFF8ED; border-color:#E9A13B }
    .mig-kpi.danger { background:#FDEDEB; border-color:#B5473C }
    .mig-kpi .lbl { font-size:0.68rem; font-weight:700; letter-spacing:0.06em; text-transform:uppercase; color:#9B8C7A }
    .mig-kpi .val { font-family:'Cormorant Garamond',Georgia,serif; font-size:1.9rem; font-weight:700; color:#1E1407; margin-top:3px }

    .mig-table { width:100%; border-collapse:separate; border-spacing:0; border:1px solid #EDE3D4; border-radius:12px; overflow:hidden; background:#fff }
    .mig-table thead th { background:#6F7D5C; color:#fff; font-size:10.5px; font-weight:700; letter-spacing:0.05em; text-transform:uppercase; padding:9px 12px; text-align:left }
    .mig-table tbody td { padding:10px 12px; font-size:0.82rem; border-top:1px solid #EDE3D4; vertical-align:middle }
    .mig-table tbody tr:nth-child(even) td { background:#FAF7F1 }
    .mig-table tbody tr:hover td { background:#F5EFE6 }

    .sem { display:inline-flex; align-items:center; gap:6px; font-size:0.7rem; font-weight:700; padding:3px 10px; border-radius:999px }
    .sem-pendiente { background:#EAF1E4; color:#4A6B3A }
    .sem-por_vencer { background:#FFF3D6; color:#8a5a10 }
    .sem-vencido { background:#FBEDEB; color:#B5473C }
    .sem-enviado { background:#E6F4EC; color:#2F7D52 }
    .sem-no_aplica { background:#EDE3D4; color:#9B8C7A }
    .dot-i { width:7px; height:7px; border-radius:50%; background:currentColor }

    .btn-mini { display:inline-block; padding:5px 12px; border-radius:6px; font-size:0.72rem; font-weight:700; text-decoration:none }
    .btn-enviar { background:#3E7155; color:#fff }
    .btn-doc { background:#fff; color:#3E7155; border:1.5px solid #3E7155 }

    .aviso-catalogo { background:#FFF3D6; border:1px solid #E9A13B; border-radius:10px; padding:10px 16px; font-size:0.78rem; color:#8a5a10; margin-bottom:1.25rem }
</style>

<div class="mig-head">
    <div>
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Migraciones</h1>
        <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Registro de huéspedes extranjeros — D.S. 011-2024-IN</p>
    </div>
    @if($esGerencia)
    <a href="{{ route('migraciones.mincetur') }}"
       style="display:inline-flex;align-items:center;gap:8px;background:#fff;border:1.5px solid #DDD0C0;color:#4A3728;font-size:0.82rem;font-weight:700;padding:9px 18px;border-radius:8px;text-decoration:none">
        Registro MINCETUR (todos los huéspedes) →
    </a>
    @endif
</div>

@if(session('success'))
    <div class="flash-success" style="margin-bottom:1rem">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div style="background:#fce4ec;border:1px solid #f0b3c7;color:#8c2240;padding:0.75rem 1rem;border-radius:8px;margin-bottom:1rem;font-size:0.875rem">{{ session('error') }}</div>
@endif

@if(!$catalogosVerificados && $esGerencia)
<div class="aviso-catalogo">
    ⚠️ <strong>Tipos de documento: verificados</strong> contra el
    <a href="https://registrohuespedes.migraciones.gob.pe/web_sigrhe/ResponsableHospedaje/Index" target="_blank" rel="noopener" style="color:#8a5a10;text-decoration:underline">portal SIGRHE</a>
    el 21/10/2026 — son los mismos seis.
    <strong>Nacionalidades: no una por una.</strong> Están las 249 de la ISO 3166-1, pero el portal
    no siempre usa el nombre en español (escribe <em>AFGHANISTAN</em>, no <em>AFGANISTAN</em>).
    Usa el buscador del desplegable del portal en vez de fiarte de la etiqueta de aquí.
    Cuando se repasen una por una, marcar <code>MIGRACIONES_CATALOGOS_VERIFICADOS=true</code> en el servidor.
</div>
@endif

<div class="mig-kpis">
    <div class="mig-kpi">
        <div class="lbl">Pendientes hoy</div>
        <div class="val">{{ $contadores['pendientes_hoy'] }}</div>
    </div>
    <div class="mig-kpi danger">
        <div class="lbl">Vencidos</div>
        <div class="val">{{ $contadores['vencidos'] }}</div>
    </div>
    <div class="mig-kpi">
        <div class="lbl">Enviados este mes</div>
        <div class="val">{{ $contadores['enviados_mes'] }}</div>
    </div>
</div>

@php
    $labelsEstado = [
        'PENDIENTE'  => 'Pendiente',
        'POR_VENCER' => 'Por vencer',
        'VENCIDO'    => 'Vencido',
        'ENVIADO'    => 'Enviado',
        'NO_APLICA'  => 'No aplica',
    ];
@endphp

@if($registros->isEmpty())
    <div style="text-align:center;padding:4rem 1rem;background:#FDFAF5;border:1px dashed #DDD0C0;border-radius:0.875rem">
        <p style="font-size:1rem;font-weight:600;color:#9B8C7A;font-family:'Cormorant Garamond',Georgia,serif">Sin registros migratorios</p>
        <p style="font-size:0.82rem;color:#9B8C7A;margin-top:4px">Aparecerán aquí los huéspedes extranjeros registrados en el check-in.</p>
    </div>
@else
<div style="overflow-x:auto">
<table class="mig-table">
    <thead>
        <tr>
            <th>Huésped</th>
            <th>Nacionalidad</th>
            <th>Documento</th>
            <th>Hab.</th>
            <th>Ingreso</th>
            <th>Salida prev.</th>
            <th>Estado</th>
            @if($esGerencia)<th>Recepcionista</th>@endif
            <th style="width:1%">Acciones</th>
        </tr>
    </thead>
    <tbody>
        @foreach($registros as $r)
        @php
            $sem = strtolower($r->estado_visual);
            $horasRest = $r->horasRestantesSla();
        @endphp
        <tr>
            <td>
                <div style="font-weight:600;color:#1E1407">{{ $r->nombres ? $r->nombre_completo : ($r->cliente?->nombre ?? '—') }}</div>
                @if($r->excepcion_supervisor)
                    <div style="font-size:0.68rem;color:#B5473C;font-weight:600">⚠ Excepción de supervisor</div>
                @endif
            </td>
            <td>{{ $r->nacionalidad?->nombre_es ?? '—' }}</td>
            <td style="font-size:0.75rem">{{ $r->tipoDocumento?->codigo ?? '—' }} {{ $r->numero_documento ?? '' }}</td>
            <td style="font-weight:700;color:#59694A">{{ $r->habitacion ?? $r->estancia?->habitacion?->numero ?? '—' }}</td>
            <td style="font-size:0.75rem">{{ $r->fecha_ingreso?->format('d/m/Y') ?? $r->estancia?->checkin_fecha?->format('d/m/Y') }}</td>
            <td style="font-size:0.75rem">{{ $r->fecha_salida_prevista?->format('d/m/Y') ?? '—' }}</td>
            <td>
                <span class="sem sem-{{ $sem }}"><span class="dot-i"></span>{{ $labelsEstado[$r->estado_visual] ?? $r->estado_visual }}</span>
                @if(in_array($r->estado_visual, ['PENDIENTE','POR_VENCER']))
                    <div style="font-size:0.66rem;color:#9B8C7A;margin-top:2px">{{ number_format($horasRest,1) }}h restantes</div>
                @endif
            </td>
            @if($esGerencia)<td style="font-size:0.75rem;color:#9B8C7A">{{ $r->estancia?->recepcionista?->nombre ?? '—' }}</td>@endif
            <td style="white-space:nowrap">
                @if(!$r->estaCompleto())
                    <a href="{{ route('migraciones.enviar', $r) }}" class="btn-mini" style="background:#E9A13B;color:#fff">Completar</a>
                @else
                    @if($r->estado !== 'ENVIADO')
                        <a href="{{ route('migraciones.enviar', $r) }}" class="btn-mini btn-enviar">Enviar</a>
                    @endif
                    <a href="{{ route('migraciones.documento', $r) }}" target="_blank" class="btn-mini btn-doc">Doc</a>
                @endif
            </td>
        </tr>
        @endforeach
    </tbody>
</table>
</div>
@endif

</x-app-layout>

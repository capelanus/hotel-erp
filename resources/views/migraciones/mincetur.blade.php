<x-app-layout>
<x-slot name="header">Registro MINCETUR</x-slot>

<style>
    .mc-filtro { display:flex; align-items:flex-end; gap:0.75rem; flex-wrap:wrap; background:#FDFAF5; border:1px solid #EDE3D4; border-radius:10px; padding:0.9rem 1.1rem; margin-bottom:1.25rem }
    .mc-filtro label { display:block; font-size:0.68rem; font-weight:700; letter-spacing:0.04em; text-transform:uppercase; color:#9B8C7A; margin-bottom:4px }
    .mc-filtro input { padding:8px 12px; border:1.5px solid #DDD0C0; border-radius:7px; background:#fff; font-size:0.85rem }
    .mc-table { width:100%; border-collapse:separate; border-spacing:0; border:1px solid #EDE3D4; border-radius:12px; overflow:hidden; background:#fff }
    .mc-table thead th { background:#6F7D5C; color:#fff; font-size:10px; font-weight:700; letter-spacing:0.04em; text-transform:uppercase; padding:8px 10px; text-align:left }
    .mc-table tbody td { padding:8px 10px; font-size:0.78rem; border-top:1px solid #EDE3D4 }
    .mc-table tbody tr:nth-child(even) td { background:#FAF7F1 }
</style>

<div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.25rem;flex-wrap:wrap;gap:0.75rem">
    <div>
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Registro de Huéspedes</h1>
        <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Art. 26, D.S. 001-2015-MINCETUR — todos los huéspedes, peruanos y extranjeros</p>
    </div>
    <a href="{{ route('migraciones.panel') }}" style="font-size:0.82rem;color:#9B8C7A;text-decoration:none">← Panel de cumplimiento</a>
</div>

<form method="GET" action="{{ route('migraciones.mincetur') }}" class="mc-filtro">
    <div>
        <label>Desde</label>
        <input type="date" name="desde" value="{{ $desde->toDateString() }}">
    </div>
    <div>
        <label>Hasta</label>
        <input type="date" name="hasta" value="{{ $hasta->toDateString() }}">
    </div>
    <button type="submit" style="background:#3E7155;color:#fff;font-size:0.82rem;font-weight:700;padding:9px 18px;border:none;border-radius:7px;cursor:pointer">Filtrar</button>
    <a href="{{ route('migraciones.mincetur', ['desde'=>$desde->toDateString(),'hasta'=>$hasta->toDateString(),'export'=>'csv']) }}"
       style="margin-left:auto;background:#fff;border:1.5px solid #3E7155;color:#3E7155;font-size:0.82rem;font-weight:700;padding:9px 18px;border-radius:7px;text-decoration:none">
        ⬇ Exportar CSV
    </a>
    <a href="{{ route('migraciones.mincetur', ['desde'=>$desde->toDateString(),'hasta'=>$hasta->toDateString(),'export'=>'pdf']) }}" target="_blank"
       style="background:#fff;border:1.5px solid #DDD0C0;color:#4A3728;font-size:0.82rem;font-weight:700;padding:9px 18px;border-radius:7px;text-decoration:none">
        🖨️ Ver PDF
    </a>
</form>

@if(empty($filas))
    <div style="text-align:center;padding:4rem 1rem;background:#FDFAF5;border:1px dashed #DDD0C0;border-radius:0.875rem">
        <p style="font-size:1rem;font-weight:600;color:#9B8C7A;font-family:'Cormorant Garamond',Georgia,serif">Sin check-ins en ese rango</p>
    </div>
@else
<div style="overflow-x:auto">
<table class="mc-table">
    <thead>
        <tr>
            <th>Nombre completo</th><th>Sexo</th><th>Nacionalidad</th><th>Documento</th>
            <th>Ingreso</th><th>Salida</th><th>Hab.</th><th style="text-align:right">Tarifa</th>
        </tr>
    </thead>
    <tbody>
        @foreach($filas as $f)
        <tr>
            <td>{{ $f['nombre'] }}</td>
            <td>{{ $f['sexo'] ?: '—' }}</td>
            <td>{{ $f['nacionalidad'] }}</td>
            <td>{{ $f['documento'] }}</td>
            <td>{{ $f['ingreso'] }}</td>
            <td>{{ $f['salida'] }}</td>
            <td>{{ $f['habitacion'] }}</td>
            <td style="text-align:right">S/ {{ number_format($f['tarifa'], 2) }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
</div>
<p style="font-size:0.75rem;color:#9B8C7A;margin-top:0.75rem">{{ count($filas) }} huésped(es) en el rango seleccionado.</p>
@endif

</x-app-layout>

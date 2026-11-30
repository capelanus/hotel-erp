<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Registro de Huéspedes MINCETUR</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0 }
        body { font-family: Arial, sans-serif; font-size: 10px; color: #1E1407 }
        h1 { font-size: 15px; margin-bottom: 2px }
        .sub { font-size: 10px; color: #555; margin-bottom: 14px }
        table { width: 100%; border-collapse: collapse }
        th, td { border: 1px solid #ccc; padding: 4px 6px; text-align: left }
        th { background: #6F7D5C; color: #fff; font-size: 9px; text-transform: uppercase }
        tr:nth-child(even) td { background: #FAF7F1 }
        .r { text-align: right }
    </style>
</head>
<body>
    <h1>Mi Hostal Hostel — Registro de Huéspedes (Art. 26, D.S. 001-2015-MINCETUR)</h1>
    <div class="sub">Del {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }} · {{ count($filas) }} huésped(es)</div>

    <table>
        <thead>
            <tr>
                <th>Nombre completo</th><th>Sexo</th><th>Nacionalidad</th><th>Documento</th>
                <th>Ingreso</th><th>Salida</th><th>Hab.</th><th class="r">Tarifa (S/)</th>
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
                <td class="r">{{ number_format($f['tarifa'], 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>

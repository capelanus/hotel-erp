<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; margin: 20px; font-size: 12px; }
        h2, h3 { text-align: center; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #333; padding: 5px; text-align: left; }
        th { background-color: #eee; }
        .header { text-align: center; margin-bottom: 20px; }
        .footer { text-align: right; margin-top: 30px; font-weight: bold; }
    </style><!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Turno {{ $turno->id }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        .header { text-align: center; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #333; padding: 6px; text-align: left; }
        th { background-color: #f2f2f2; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ $empresa->nombre ?? 'Empresa' }}</h2>
        <p><strong>Recepcionista:</strong> {{ $usuario->nombre }}</p>
        <p><strong>Fecha/Inicio:</strong> {{ $inicio->format('d/m/Y H:i') }}  —  <strong>Fin:</strong> {{ $fin->format('d/m/Y H:i') }}</p>
    </div>

    <h4>Movimientos (cronológico)</h4>

    <table>
        <thead>
            <tr>
                <th>Habitación</th>
                <th>Cliente</th>
                <th>Tipo</th>
                <th>Fecha</th>
                <th>Hora</th>
                <th class="right">Monto</th>
            </tr>
        </thead>
        <tbody>
            @forelse($movimientos as $m)
                <tr>
                    <td>{{ $m->habitacion->numero ?? '-' }}</td>
                    <td>{{ $m->cliente->nombre ?? '-' }}</td>
                    <td>{{ $m->tipo ?? '-' }}</td>
                    <td>{{ \Carbon\Carbon::parse($m->fecha)->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ $m->hora ?? '-' }}</td>
                    <td class="right">
                        {{ $m->monto_cancelado ? 'S/. ' . number_format($m->monto_cancelado, 2, ',', '.') : 'S/. 0,00' }}
                    </td>
                </tr>
            @empty

                <tr>
                    <td colspan="6" style="text-align:center;">Sin movimientos (0)</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top: 12px; text-align: right; font-weight: bold;">
        Total recibido: S/. {{ number_format($total ?? 0, 2, ',', '.') }}

    </div>
</body>
</html>

</head>
<body>

<div class="header">
    <h2>{{ $turno->usuario->empresa->nombre ?? 'Hotel sin nombre' }}</h2>
    <h3>Resumen de turno del recepcionista</h3>
</div>

<p><strong>Recepcionista:</strong> {{ $turno->usuario->nombre }}</p>
<p><strong>Inicio del turno:</strong> {{ $turno->inicio_turno }}</p>
<p><strong>Fin del turno:</strong> {{ $turno->fin_turno }}</p>

<h4>Movimientos del turno:</h4>

<table>
    <thead>
        <tr>
            <th>Habitación</th>
            <th>Cliente</th>
            <th>Tipo</th>
            <th>Fecha</th>
            <th>Hora</th>
            <th>Monto</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($estancias as $estancia)
            <tr>
                <td>{{ $estancia->habitacion->numero ?? '-' }}</td>
                <td>{{ $estancia->cliente->nombre ?? '-' }}</td>
                <td>
                    @if($estancia->checkin_fecha >= $turno->inicio_turno && $estancia->checkin_fecha <= $turno->fin_turno)
                        Check-in
                    @elseif($estancia->checkout_fecha >= $turno->inicio_turno && $estancia->checkout_fecha <= $turno->fin_turno)
                        Check-out
                    @else
                        -
                    @endif
                </td>
                <td>{{ $estancia->checkin_fecha ?? $estancia->checkout_fecha }}</td>
                <td>{{ $estancia->checkin_hora ?? $estancia->checkout_hora }}</td>
                <td>{{ $estancia->monto_cancelado ? 'S/. ' . number_format($estancia->monto_cancelado, 2) : '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" style="text-align:center;">Sin movimientos registrados</td></tr>
        @endforelse
    </tbody>
</table>

<div class="footer">
    Total recibido: S/. {{ number_format($total, 2) }}
</div>

</body>
</html>

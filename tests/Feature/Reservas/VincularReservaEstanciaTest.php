<?php

use App\Models\AbonoReserva;
use Tests\Support\ReservaFixtures as F;

test('vincula a mano una reserva en no-show con su estancia y reclasifica el abono', function () {
    $hab = F::habitacion();
    $r = F::reserva([
        'nombre_huesped' => 'JHANIRA LUCER0', 'fecha_llegada' => today()->subDays(5)->toDateString(),
        'estado' => 'confirmada', 'adelanto' => 40, 'metodo_adelanto' => 'yape', 'total' => 70,
    ]);
    app(\App\Services\ReservaLifecycle::class)->marcarNoShow($r, null, 'Automático');

    $cliente  = F::cliente(['nombre' => 'Paula Reyes Cruz']);
    $estancia = F::estancia($hab, [
        'cliente' => $cliente, 'checkin_fecha' => today()->subDays(5)->toDateString(),
        'estado' => 'finalizada', 'monto_cancelado' => 70,
    ]);

    $this->artisan("reservas:vincular {$r->id} {$estancia->id}")->assertSuccessful();
    expect($r->fresh()->estado)->toBe('no_show', 'sin --aplicar no cambia nada');

    $this->artisan("reservas:vincular {$r->id} {$estancia->id} --aplicar")->assertSuccessful();

    $r->refresh();
    expect($r->estado)->toBe('llego');
    expect($r->estancia_id)->toBe($estancia->id);
    expect($estancia->fresh()->reserva_id)->toBe($r->id);
    expect($r->abonos->first()->destino)->toBe(AbonoReserva::DESTINO_ESTANCIA);
    expect((float) $estancia->fresh()->monto_cancelado)->toBe(70.0, 'no se inventan pagos nuevos');
});

test('no vincula una estancia que ya pertenece a otra reserva', function () {
    $hab = F::habitacion();
    $primera = F::reserva(['fecha_llegada' => today()->subDays(3)->toDateString()]);
    $estancia = F::estancia($hab, ['reserva_id' => $primera->id]);
    $otra = F::reserva(['fecha_llegada' => today()->subDays(3)->toDateString(), 'estado' => 'no_show']);

    $this->artisan("reservas:vincular {$otra->id} {$estancia->id} --aplicar")->assertFailed();

    expect($otra->fresh()->estado)->toBe('no_show');
});

test('no vincula una reserva ya cancelada', function () {
    $hab = F::habitacion();
    $r = F::reserva(['estado' => 'cancelada_con_cargo']);
    $estancia = F::estancia($hab);

    $this->artisan("reservas:vincular {$r->id} {$estancia->id} --aplicar")->assertFailed();

    expect($estancia->fresh()->reserva_id)->toBeNull();
});

test('vincular dos veces no duplica nada', function () {
    $hab = F::habitacion();
    $r = F::reserva(['fecha_llegada' => today()->subDays(2)->toDateString(), 'estado' => 'no_show']);
    $estancia = F::estancia($hab, ['checkin_fecha' => today()->subDays(2)->toDateString()]);

    $this->artisan("reservas:vincular {$r->id} {$estancia->id} --aplicar")->assertSuccessful();
    $this->artisan("reservas:vincular {$r->id} {$estancia->id} --aplicar")->assertSuccessful();

    expect($r->fresh()->estado)->toBe('llego');
    expect(\App\Models\ReservaTransicion::where('reserva_id', $r->id)->where('a', 'llego')->count())->toBe(1);
});

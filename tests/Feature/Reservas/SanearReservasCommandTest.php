<?php

use App\Models\AbonoReserva;
use App\Models\Reserva;
use Tests\Support\ReservaFixtures as F;

test('el dry-run lista sin cambiar nada y escribe un CSV', function () {
    F::habitacion();
    $vencida = F::reserva(['fecha_llegada' => today()->subDays(10)->toDateString(), 'estado' => 'confirmada']);
    $rara    = F::reserva(['fecha_llegada' => '2030-01-01', 'estado' => 'confirmada']);

    $this->artisan('reservas:sanear')->assertSuccessful();

    expect($vencida->fresh()->estado)->toBe('confirmada');
    expect($rara->fresh()->estado)->toBe('confirmada');
    $csv = collect(\Illuminate\Support\Facades\Storage::disk('local')->files('saneamiento'))->last();
    expect($csv)->not->toBeNull();
    $contenido = \Illuminate\Support\Facades\Storage::disk('local')->get($csv);
    expect($contenido)->toContain('no_show')->toContain('revisar_fecha');
});

test('aplicar vincula la vencida con la estancia que calza y marca no-show el resto', function () {
    $hab = F::habitacion();
    $u   = F::usuario();

    $conCheckin = F::reserva(['nombre_huesped' => 'Kateryne Fiorela Quispe', 'documento_huesped' => '12345678',
        'fecha_llegada' => today()->subDays(5)->toDateString(), 'estado' => 'confirmada', 'adelanto' => 40, 'metodo_adelanto' => 'yape']);
    $cliente = F::cliente(['nombre' => 'Kateryne Fiorela Quispe', 'numero_documento' => '12345678']);
    $estancia = F::estancia($hab, ['cliente' => $cliente, 'checkin_fecha' => today()->subDays(4)->toDateString(), 'estado' => 'finalizada', 'monto_cancelado' => 160]);

    $sinCheckin = F::reserva(['nombre_huesped' => 'Nadie Vino', 'fecha_llegada' => today()->subDays(20)->toDateString(), 'estado' => 'solicitada']);
    $futura     = F::reserva(['fecha_llegada' => today()->addDays(3)->toDateString(), 'estado' => 'confirmada']);

    $this->artisan('reservas:sanear', ['--aplicar' => true, '--sin-backup' => true])->assertSuccessful();

    $conCheckin->refresh();
    expect($conCheckin->estado)->toBe('llego');
    expect($conCheckin->estancia_id)->toBe($estancia->id);
    expect($estancia->fresh()->reserva_id)->toBe($conCheckin->id);
    expect((float) $estancia->fresh()->monto_cancelado)->toBe(160.0); // histórico: no se mueven pagos
    expect(AbonoReserva::where('reserva_id', $conCheckin->id)->first()->destino)->toBe(AbonoReserva::DESTINO_ESTANCIA);

    expect($sinCheckin->fresh()->estado)->toBe('no_show');
    expect($futura->fresh()->estado)->toBe('confirmada');
});

test('rescata una reserva que el job ya cerró como no-show pero sí tenía check-in', function () {
    $hab = F::habitacion();
    $u   = F::usuario();

    // Escenario real: el job nocturno corrió antes del saneamiento.
    $r = F::reserva([
        'nombre_huesped' => 'Olga Ibarra Mejía', 'documento_huesped' => '44556677',
        'fecha_llegada' => today()->subDays(6)->toDateString(), 'estado' => 'confirmada',
        'adelanto' => 40, 'metodo_adelanto' => 'yape',
    ]);
    app(\App\Services\ReservaLifecycle::class)->marcarNoShow($r, null, 'Automático');
    expect($r->fresh()->abonos->first()->destino)->toBe(AbonoReserva::DESTINO_NO_SHOW);

    $cliente  = F::cliente(['nombre' => 'Olga Ibarra Mejía', 'numero_documento' => '44556677']);
    $estancia = F::estancia($hab, [
        'cliente' => $cliente, 'checkin_fecha' => today()->subDays(6)->toDateString(),
        'estado' => 'finalizada', 'monto_cancelado' => 160,
    ]);

    $this->artisan('reservas:sanear', ['--aplicar' => true, '--sin-backup' => true])->assertSuccessful();

    $r->refresh();
    expect($r->estado)->toBe('llego');
    expect($r->estancia_id)->toBe($estancia->id);
    expect($estancia->fresh()->reserva_id)->toBe($r->id);
    // El adelanto deja de estar retenido y pasa a la estadía
    expect($r->abonos->first()->destino)->toBe(AbonoReserva::DESTINO_ESTANCIA);
    // No se inventan pagos: la caja de ese día ya se cerró en su momento
    expect((float) $estancia->fresh()->monto_cancelado)->toBe(160.0);
});

test('una reserva ya en no-show sin check-in que calce se deja como está', function () {
    F::habitacion();
    $r = F::reserva(['nombre_huesped' => 'Nadie Vino', 'fecha_llegada' => today()->subDays(9)->toDateString(), 'estado' => 'no_show']);

    $this->artisan('reservas:sanear', ['--aplicar' => true, '--sin-backup' => true])->assertSuccessful();

    expect($r->fresh()->estado)->toBe('no_show');
    $csv = \Illuminate\Support\Facades\Storage::disk('local')->get(
        collect(\Illuminate\Support\Facades\Storage::disk('local')->files('saneamiento'))->last()
    );
    expect($csv)->toContain('no_show_ok');
});

test('aplicar sin backup reciente se niega', function () {
    F::reserva(['fecha_llegada' => today()->subDays(3)->toDateString()]);

    $this->artisan('reservas:sanear', ['--aplicar' => true])->assertFailed();

    expect(Reserva::first()->estado)->toBe('solicitada');
});

<?php

use App\Models\Estancia;
use App\Models\Reserva;
use App\Services\ReservaLifecycle;
use Tests\Support\ReservaFixtures as F;

/**
 * El early check-in es entrar a la habitación antes de la 1:00 PM del día
 * hotelero. El día hotelero empieza a las 07:00, así que llegar entre la
 * medianoche y las 07:00 es una llegada tarde de la noche anterior, no un
 * ingreso anticipado. Es la misma regla que usa el check-in directo.
 *
 * Caso real: reserva de Hugo Medina (LL-D3QR) para las 00:00, cobrada con
 * 13 horas de early check-in (S/65) sobre una noche de S/80.
 */
function ecDatos(array $extra = []): array
{
    return array_merge([
        'nombre_huesped'   => 'Hugo Medina Varela',
        'telefono_huesped' => '999 888 777',
        'num_pax'          => 1,
        'tipo_habitacion'  => 'estandar',
        'origen'           => 'whatsapp',
        'fecha_llegada'    => today()->addDays(2)->toDateString(),
        'noches'           => 1,
        'precio_noche'     => 80,
        'total'            => 80,
        'adelanto'         => 0,
    ], $extra);
}

beforeEach(function () {
    $this->user = F::usuario();
    F::habitacion();
});

test('llegar de madrugada no es early check-in', function (string $hora) {
    $this->actingAs($this->user)
        ->post(route('reservas.store'), ecDatos(['hora_llegada' => $hora]))
        ->assertRedirect();

    expect(Reserva::first()->early_checkin_cobro)->toBeNull();
})->with(['00:00', '01:00', '03:30', '06:59']);

test('desde las 07:00 y antes de la 1 PM sí se cobra, por hora empezada', function (string $hora, float $esperado) {
    $this->actingAs($this->user)
        ->post(route('reservas.store'), ecDatos(['hora_llegada' => $hora]))
        ->assertRedirect();

    expect((float) Reserva::first()->early_checkin_cobro)->toBe($esperado);
})->with([
    'a las 07:00, 6 horas' => ['07:00', 30.0],
    'a las 08:30, 5 horas' => ['08:30', 25.0],
    'a las 12:00, 1 hora'  => ['12:00', 5.0],
]);

test('desde la 1 PM no hay early check-in', function (string $hora) {
    $this->actingAs($this->user)
        ->post(route('reservas.store'), ecDatos(['hora_llegada' => $hora]))
        ->assertRedirect();

    expect(Reserva::first()->early_checkin_cobro)->toBeNull();
})->with(['13:00', '18:00', '23:30']);

test('reprogramar a la madrugada quita el early check-in', function () {
    $r = F::reserva(['hora_llegada' => '09:00:00', 'early_checkin_cobro' => 20]);

    $this->actingAs($this->user)->post(route('reservas.reprogramar', $r), [
        'fecha_llegada' => today()->addDays(3)->toDateString(),
        'hora_llegada'  => '00:30',
        'noches'        => 2,
    ])->assertRedirect();

    expect($r->fresh()->early_checkin_cobro)->toBeNull();
});

test('convertir una reserva de medianoche no deja deuda fantasma', function () {
    $hab = \App\Models\Habitacion::first();

    $this->actingAs($this->user)
        ->post(route('reservas.store'), ecDatos([
            'fecha_llegada' => today()->toDateString(),
            'hora_llegada'  => '00:00',
        ]))->assertRedirect();
    $r = Reserva::first();
    app(ReservaLifecycle::class)->agregarAbono($r, 40, 'yape_plin', null, $this->user);

    $this->actingAs($this->user)->post(route('reservas.convertirCheckin', $r), [
        'habitacion_id' => $hab->id, 'tipo_llegada' => 'booking',
        'pago_ahora' => 40, 'metodo_pago_ahora' => 'yape_plin',
    ])->assertRedirect();

    $e = Estancia::find($r->fresh()->estancia_id);
    expect($e->monto_deuda)->toBeNull();
    expect((float) $e->monto_cancelado)->toBe(80.0);
});

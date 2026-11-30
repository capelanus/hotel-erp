<?php

use App\Models\Reserva;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * Caso real (18/10, 10:18): recepción quiso reservar para esa tarde y el
 * sistema decía que no había estándar porque las cinco libres se estaban
 * limpiando. La limpieza termina antes del check-in de las 13:00: una
 * habitación en limpieza tiene que poder reservarse para hoy. Una ocupada no.
 */
beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-18 10:18:00', 'America/Lima'));
    $this->recep = F::usuario('recepcionista', 'Jorge');
});

afterEach(fn () => Carbon::setTestNow());

function reservaHoy(array $extra = []): array
{
    return array_merge([
        'nombre_huesped' => 'Sara Elena Díaz', 'documento_huesped' => '40000001',
        'telefono_huesped' => '999 888 777', 'num_pax' => 1, 'tipo_habitacion' => 'estandar',
        'origen' => 'whatsapp', 'fecha_llegada' => '2026-10-18', 'hora_llegada' => '13:00',
        'noches' => 1, 'precio_noche' => 80, 'total' => 80, 'adelanto' => 0,
    ], $extra);
}

test('se puede reservar para hoy aunque las habitaciones libres estén en limpieza', function () {
    F::habitacion('estandar', 80, 100, ['numero' => '302', 'estado' => 'mantenimiento']);
    F::habitacion('estandar', 80, 100, ['numero' => '304', 'estado' => 'mantenimiento']);

    $this->actingAs($this->recep)->post(route('reservas.store'), reservaHoy())->assertSessionHasNoErrors();

    expect(Reserva::where('documento_huesped', '40000001')->exists())->toBeTrue();
});

test('si todas las del tipo están ocupadas, no se puede reservar para hoy', function () {
    F::habitacion('estandar', 80, 100, ['numero' => '302', 'estado' => 'ocupada']);

    $this->actingAs($this->recep)->post(route('reservas.store'), reservaHoy());

    expect(Reserva::where('documento_huesped', '40000001')->exists())->toBeFalse();
});

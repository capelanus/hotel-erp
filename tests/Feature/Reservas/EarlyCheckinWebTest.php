<?php

use App\Models\Reserva;
use App\Support\EarlyCheckin;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * La web muestra junto a cada hora de llegada temprana lo que se paga de más
 * (S/ 5 por hora antes de las 13:00) y la reserva lo registra, igual que en
 * recepción. Antes la web decía solo "early check-in" y no lo cobraba.
 */
beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-23 09:00:00', 'America/Lima'));
    F::habitacion('estandar', 80, 100, ['numero' => '302']);
});

afterEach(fn () => Carbon::setTestNow());

test('la regla: S/ 5 por hora empezada entre las 07:00 y las 13:00', function () {
    expect(EarlyCheckin::cobro('10:00'))->toBe(15.0);
    expect(EarlyCheckin::cobro('12:00'))->toBe(5.0);
    expect(EarlyCheckin::cobro('12:30'))->toBe(5.0);
    expect(EarlyCheckin::cobro('13:00'))->toBeNull();
    expect(EarlyCheckin::cobro('14:00'))->toBeNull();
    expect(EarlyCheckin::cobro('06:30'))->toBeNull();
});

test('el formulario web muestra el costo junto a cada hora temprana', function () {
    $this->get(route('booking.index'))->assertOk()
        ->assertSee('10:00 (early check-in + S/ 15)')
        ->assertSee('12:00 (early check-in + S/ 5)')
        ->assertSee('se pagan S/&nbsp;5 por cada hora adelantada', false);
});

test('la reserva web registra el cobro y la confirmación lo muestra', function () {
    $this->post(route('booking.store'), [
        'tipo_habitacion' => 'estandar', 'fecha_llegada' => '2026-10-25', 'hora_llegada' => '10:00',
        'noches' => 1, 'num_pax' => 1, 'nombre_huesped' => 'Ana Torres', 'telefono_huesped' => '987654321',
    ])->assertRedirect();

    $r = Reserva::latest('id')->first();
    expect((float) $r->early_checkin_cobro)->toBe(15.0);
    expect($r->por_pagar)->toBe((float) $r->total + 15.0);

    $this->get(route('booking.confirmacion', $r->token_confirmacion))->assertOk()
        ->assertSee('early check-in + S/ 15.00, se paga al llegar');
});

test('llegando a las 14:00 no hay cobro extra', function () {
    $this->post(route('booking.store'), [
        'tipo_habitacion' => 'estandar', 'fecha_llegada' => '2026-10-25', 'hora_llegada' => '14:00',
        'noches' => 1, 'num_pax' => 1, 'nombre_huesped' => 'Ana Torres', 'telefono_huesped' => '987654321',
    ]);

    expect(Reserva::latest('id')->first()->early_checkin_cobro)->toBeNull();
});

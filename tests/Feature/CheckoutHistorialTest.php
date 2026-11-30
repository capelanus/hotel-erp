<?php

use App\Models\Historial;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * El check-out pasa la habitación a limpieza y sobrescribe la hora de salida
 * con la hora real. El historial solo decía «Check-out — hab. 306 · Horas»:
 * no se veía que la habitación se mandó a limpieza ni si fue antes de la
 * hora pagada, y la salida prevista se perdía.
 *
 * Caso real: 08/10, Pedro Ramos hizo el check-out de la 306 (por horas, desde
 * las 15:05) a las 16:50 y el huésped seguía dentro.
 */
beforeEach(function () {
    $this->luis = F::usuario('recepcionista', 'Pedro Ramos');
    $this->hab  = F::habitacion('estandar', 80, 100, ['numero' => '306', 'estado' => 'ocupada']);
});

afterEach(fn () => Carbon::setTestNow());

test('un check-out antes de la hora pagada queda marcado en el historial', function () {
    $e = F::estancia($this->hab, [
        'tipo_llegada' => 'horas', 'checkin_fecha' => '2026-10-08', 'checkin_hora' => '15:05:00',
        'checkout_fecha' => '2026-10-08', 'checkout_hora' => '18:05:00',
    ]);

    Carbon::setTestNow(Carbon::parse('2026-10-08 16:50:00', 'America/Lima'));
    $this->actingAs($this->luis)->post(route('estancias.checkout', $e), ['pago_checkout' => 0])->assertRedirect();

    $h = Historial::where('accion', 'check_out')->latest('id')->first();
    expect($h->usuario_id)->toBe($this->luis->id);
    expect($h->detalle)
        ->toContain('hab. 306')
        ->toContain('salida prevista 08/10 18:05')
        ->toContain('1 h 15 min antes')
        ->toContain('pasa a limpieza');

    expect($this->hab->fresh()->estado)->toBe('mantenimiento');
});

test('un check-out a la hora no lleva aviso de salida anticipada', function () {
    $e = F::estancia($this->hab, [
        'checkin_fecha' => '2026-10-07', 'checkout_fecha' => '2026-10-08', 'checkout_hora' => '12:00:00',
    ]);

    Carbon::setTestNow(Carbon::parse('2026-10-08 11:55:00', 'America/Lima'));
    $this->actingAs($this->luis)->post(route('estancias.checkout', $e), ['pago_checkout' => 0])->assertRedirect();

    $h = Historial::where('accion', 'check_out')->latest('id')->first();
    expect($h->detalle)->toContain('salida prevista 08/10 12:00')->not->toContain('antes');
});

test('la pantalla de mantenimiento dice quién mandó la habitación y cuándo', function () {
    $e = F::estancia($this->hab, [
        'tipo_llegada' => 'horas', 'checkin_fecha' => '2026-10-08', 'checkin_hora' => '15:05:00',
        'checkout_fecha' => '2026-10-08', 'checkout_hora' => '18:05:00',
    ]);

    Carbon::setTestNow(Carbon::parse('2026-10-08 16:50:00', 'America/Lima'));
    $this->actingAs($this->luis)->post(route('estancias.checkout', $e), ['pago_checkout' => 0])->assertRedirect();

    $this->actingAs(F::usuario('admin', 'Mario'))
        ->get(route('habitaciones.mantenimiento'))
        ->assertOk()
        ->assertSee('Pedro Ramos')
        ->assertSee('08/10 16:50');
});

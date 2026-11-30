<?php

use App\Models\Pago;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * Tarjetas de check-out: la noche completa de un huésped por horas vale el
 * precio de la noche (config tarifas.noche_completa) y se cobra solo lo que
 * falta, no un fijo de S/ 40. Y recepción puede dejar observaciones.
 */
beforeEach(function () {
    config(['tarifas.noche_completa' => 100]);
    $this->luis = F::usuario('recepcionista', 'Pedro Ramos');
    $this->hab  = F::habitacion('estandar', 80, 100, ['numero' => '404', 'estado' => 'ocupada']);
    Carbon::setTestNow(Carbon::parse('2026-11-09 15:00:00', 'America/Lima'));
});

afterEach(fn () => Carbon::setTestNow());

function estanciaHoras(object $t, float $pagado): \App\Models\Estancia
{
    $e = F::estancia($t->hab, [
        'tipo_llegada' => 'horas', 'checkin_fecha' => '2026-11-09', 'checkin_hora' => '11:55:00',
        'checkout_fecha' => '2026-11-09', 'checkout_hora' => '14:42:00',
    ]);
    Pago::create(['estancia_id' => $e->id, 'recepcionista_id' => $t->luis->id, 'metodo_pago' => 'pos', 'monto' => $pagado]);
    $e->recalcularTotalPagado();

    return $e;
}

test('la noche completa cobra la diferencia hasta los S/ 100 de la noche', function () {
    $e = estanciaHoras($this, 60);

    $this->actingAs($this->luis)
        ->post(route('estancias.nocheCompleta', $e), ['metodo_pago' => 'yape_plin'])
        ->assertRedirect()
        ->assertSessionHas('success', fn ($m) => str_contains($m, 'S/. 40.00'));

    $e->refresh();
    expect((float) $e->pagos()->sum('monto'))->toBe(100.0)
        ->and($e->tipo_llegada)->toBe('noche_completa')
        ->and($e->checkout_fecha->format('Y-m-d'))->toBe('2026-11-10')
        ->and(substr($e->checkout_hora, 0, 5))->toBe('12:00');
});

test('si ya pagó la noche por horas no se cobra nada más', function () {
    $e = estanciaHoras($this, 110);

    $this->actingAs($this->luis)
        ->post(route('estancias.nocheCompleta', $e))
        ->assertRedirect()
        ->assertSessionHas('success', fn ($m) => str_contains($m, 'ya tenía la noche pagada'));

    expect($e->pagos()->count())->toBe(1)
        ->and($e->fresh()->tipo_llegada)->toBe('noche_completa');
});

test('si falta cobrar hay que decir cómo paga', function () {
    $e = estanciaHoras($this, 60);

    $this->actingAs($this->luis)
        ->from(route('habitaciones.checkout'))
        ->post(route('estancias.nocheCompleta', $e))
        ->assertSessionHasErrors('metodo_pago');

    expect($e->pagos()->count())->toBe(1);
});

test('la tarjeta muestra la diferencia y las horas sin segundos', function () {
    $e = estanciaHoras($this, 60);

    $html = $this->actingAs($this->luis)->get(route('habitaciones.checkout'))->assertOk()->getContent();

    expect($html)->toContain('Noche completa · +S/. 40.00')
        ->toContain('>11:55<')
        ->toContain('>14:42<')
        ->not->toContain('11:55:00')
        ->not->toContain('14:42:00');
});

test('las observaciones se guardan desde la tarjeta y se ven al volver', function () {
    $e = estanciaHoras($this, 60);

    $this->actingAs($this->luis)
        ->postJson(route('estancias.observaciones', $e), ['observaciones' => '  Pidió toalla extra, paga mañana el saldo  '])
        ->assertOk()->assertJson(['ok' => true]);

    expect($e->fresh()->observaciones)->toBe('Pidió toalla extra, paga mañana el saldo');

    $this->actingAs($this->luis)->get(route('habitaciones.checkout'))
        ->assertSee('Pidió toalla extra, paga mañana el saldo');

    // Vaciarla la borra, no deja una cadena vacía.
    $this->actingAs($this->luis)->postJson(route('estancias.observaciones', $e), ['observaciones' => '   ']);
    expect($e->fresh()->observaciones)->toBeNull();
});

test('una noche vencida ofrece renovar desde la tarjeta y la renovación mueve la salida', function () {
    $e = F::estancia($this->hab, [
        'tipo_llegada' => 'walkin', 'checkin_fecha' => '2026-11-03', 'checkin_hora' => '13:00:00',
        'checkout_fecha' => '2026-11-09', 'checkout_hora' => '12:00:00', 'noches' => 6,
    ]);

    $html = $this->actingAs($this->luis)->get(route('habitaciones.checkout'))->assertOk()->getContent();
    expect($html)->toContain('Renovar (se queda)')->toContain('vencido')->toContain('modal-rn-' . $e->id);

    $this->actingAs($this->luis)->post(route('estancias.renovar', $e), [
        'dias' => 1, 'monto_adicional' => 80, 'metodo_pago' => 'efectivo', 'tipo_llegada' => 'walkin',
    ])->assertRedirect();

    $e->refresh();
    expect($e->checkout_fecha->format('Y-m-d'))->toBe('2026-11-10')
        ->and($e->noches)->toBe(7)
        ->and((float) $e->pagos()->sum('monto'))->toBe(80.0);
});

test('las tarjetas van ordenadas por la salida más próxima', function () {
    $hab2 = F::habitacion('estandar', 80, 100, ['numero' => '201', 'estado' => 'ocupada']);
    $hab3 = F::habitacion('estandar', 80, 100, ['numero' => '101', 'estado' => 'ocupada']);
    F::estancia($this->hab, ['checkout_fecha' => '2026-11-11', 'checkout_hora' => '12:00:00']); // 404, pasado mañana
    F::estancia($hab2, ['checkout_fecha' => '2026-11-09', 'checkout_hora' => '18:00:00']);      // 201, hoy tarde
    F::estancia($hab3, ['checkout_fecha' => '2026-11-10', 'checkout_hora' => '12:00:00']);      // 101, mañana

    $html = $this->actingAs($this->luis)->get(route('habitaciones.checkout'))->assertOk()->getContent();
    preg_match_all('/modal-co-(\d+)\'\)\.style\.display=\'flex\'/', $html, $m);
    $orden = array_map(fn ($id) => \App\Models\Estancia::find($id)->habitacion->numero, array_values(array_unique($m[1])));

    expect($orden)->toBe(['201', '101', '404']);
});

test('con tiempo adicional hasta las 22:00 no aparece late antes de esa hora', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-13 13:30:00', 'America/Lima'));
    F::estancia($this->hab, [
        'tipo_llegada' => 'walkin', 'checkin_fecha' => '2026-11-12', 'checkin_hora' => '22:00:00',
        'checkout_fecha' => '2026-11-13', 'checkout_hora' => '22:00:00',
    ]);

    $html = $this->actingAs($this->luis)->get(route('habitaciones.checkout'))->assertOk()->getContent();
    expect($html)->toContain('>22:00<')->not->toContain('Late +')->not->toContain('vencido');

    Carbon::setTestNow(Carbon::parse('2026-11-13 23:10:00', 'America/Lima'));
    $html = $this->actingAs($this->luis)->get(route('habitaciones.checkout'))->assertOk()->getContent();
    expect($html)->toContain('Late +2h')->toContain('después de las 22:00');
});

test('cada tarjeta lleva un contador de lo que falta para la salida', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-13 13:30:00', 'America/Lima'));
    $hab2 = F::habitacion('estandar', 80, 100, ['numero' => '201', 'estado' => 'ocupada']);
    $hab3 = F::habitacion('estandar', 80, 100, ['numero' => '101', 'estado' => 'ocupada']);
    F::estancia($this->hab, ['checkout_fecha' => '2026-11-16', 'checkout_hora' => '12:00:00']); // 2 d 22 h
    F::estancia($hab2, ['checkout_fecha' => '2026-11-13', 'checkout_hora' => '14:15:00']);      // 45 min
    F::estancia($hab3, ['checkout_fecha' => '2026-11-13', 'checkout_hora' => '12:00:00']);      // pasó hace 1 h 30

    $html = $this->actingAs($this->luis)->get(route('habitaciones.checkout'))->assertOk()->getContent();
    expect($html)->toContain('Faltan 2 d 22 h')
        ->toContain('Faltan 45 min')
        ->toContain('Pasado hace 1 h 30 min')
        ->toContain('data-salida="' . Carbon::parse('2026-11-16 12:00', 'America/Lima')->getTimestamp() . '"');
});

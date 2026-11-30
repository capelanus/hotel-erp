<?php

use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * El barrido de conservación de datos personales. Esto no es una comodidad
 * interna: el plazo está PUBLICADO en mihostal.example.com/privacidad/ y el
 * art. 8 de la Ley 29733 obliga a cumplirlo. Si estos tests se caen, la
 * política está prometiendo algo que el sistema no hace.
 *
 * Lo que vigilan:
 *   - que el plazo que se aplica sea el del config (la fuente que se publica),
 *   - que la fila sobreviva sin identidad, para no falsear ocupación ni caja,
 *   - que en una cancelada el reloj corra desde la cancelación, como dice la
 *     política, y no desde una estancia que nunca ocurrió,
 *   - que correr dos noches seguidas no reescriba lo ya anonimizado.
 */
afterEach(fn () => Carbon::setTestNow());

test('anonimiza al cumplirse el plazo del config y no antes', function () {
    config(['reservas.purga_dias' => 365]);
    Carbon::setTestNow(Carbon::parse('2026-11-09 03:15:00', 'America/Lima'));

    // Estancia terminada el 2025-11-03: 371 días atrás, pasó el plazo.
    $vieja   = F::reserva(['fecha_llegada' => '2025-11-01', 'noches' => 2, 'estado' => 'llego']);
    // Estancia terminada el 2026-10-03: 37 días atrás, dentro del plazo.
    $reciente = F::reserva(['fecha_llegada' => '2026-10-01', 'noches' => 2, 'estado' => 'llego']);

    $this->artisan('reservas:purgar')->assertSuccessful();

    expect($vieja->fresh()->nombre_huesped)->toBe('Huésped anonimizado');
    expect($vieja->fresh()->telefono_huesped)->toBeNull();
    expect($reciente->fresh()->nombre_huesped)->toBe('Huésped Prueba');
    expect($reciente->fresh()->telefono_huesped)->toBe('+51999888777');
});

test('conserva la fila y los datos no personales, para que cuadren ocupación e ingresos', function () {
    config(['reservas.purga_dias' => 365]);
    Carbon::setTestNow(Carbon::parse('2026-11-09 03:15:00', 'America/Lima'));

    $r = F::reserva(['fecha_llegada' => '2025-11-01', 'noches' => 2, 'total' => 160, 'estado' => 'llego']);

    $this->artisan('reservas:purgar')->assertSuccessful();

    $tras = $r->fresh();
    expect($tras)->not->toBeNull();
    expect((float) $tras->total)->toBe(160.0);
    expect($tras->noches)->toBe(2);
    expect($tras->fecha_llegada->toDateString())->toBe('2025-11-01');
});

test('en una cancelada el plazo corre desde la cancelación, no desde la estancia que nunca ocurrió', function () {
    config(['reservas.purga_dias' => 365]);
    Carbon::setTestNow(Carbon::parse('2026-11-09 03:15:00', 'America/Lima'));

    // Reservó para dentro de un mes y canceló ayer: hay que conservarla.
    $cancelada = F::reserva([
        'fecha_llegada' => '2026-12-09', 'noches' => 2,
        'estado' => 'cancelada_sin_cargo', 'cancelada_at' => '2026-11-08 10:00:00',
    ]);
    // Canceló hace más de un año: ya pasó el plazo, aunque su estancia
    // teórica fuese posterior.
    $antigua = F::reserva([
        'fecha_llegada' => '2025-12-09', 'noches' => 2,
        'estado' => 'cancelada_sin_cargo', 'cancelada_at' => '2025-10-01 10:00:00',
    ]);

    $this->artisan('reservas:purgar')->assertSuccessful();

    expect($cancelada->fresh()->nombre_huesped)->toBe('Huésped Prueba');
    expect($antigua->fresh()->nombre_huesped)->toBe('Huésped anonimizado');
});

test('correr dos veces no vuelve a tocar lo ya anonimizado', function () {
    config(['reservas.purga_dias' => 365]);
    Carbon::setTestNow(Carbon::parse('2026-11-09 03:15:00', 'America/Lima'));

    $r = F::reserva(['fecha_llegada' => '2025-11-01', 'noches' => 2, 'estado' => 'llego']);
    $this->artisan('reservas:purgar')->assertSuccessful();

    $sello = $r->fresh()->updated_at;

    // Al día siguiente el barrido no debe encontrar nada que hacer.
    Carbon::setTestNow(Carbon::parse('2026-11-10 03:15:00', 'America/Lima'));
    $this->artisan('reservas:purgar')->expectsOutputToContain('Nada que purgar')->assertSuccessful();

    expect($r->fresh()->updated_at->eq($sello))->toBeTrue();
});

test('el modo seco informa pero no toca nada', function () {
    config(['reservas.purga_dias' => 365]);
    Carbon::setTestNow(Carbon::parse('2026-11-09 03:15:00', 'America/Lima'));

    $r = F::reserva(['fecha_llegada' => '2025-11-01', 'noches' => 2, 'estado' => 'llego']);

    $this->artisan('reservas:purgar', ['--seco' => true])->assertSuccessful();

    expect($r->fresh()->nombre_huesped)->toBe('Huésped Prueba');
});

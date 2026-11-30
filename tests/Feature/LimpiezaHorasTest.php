<?php

use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * Limpieza ve de qué tipo es cada ingreso (booking, por horas, taxi,
 * walk-in) y el nombre del huésped. De las habitaciones por horas ve a qué
 * hora entraron y a qué hora salen, frente al fin de su turno: Lucía sale
 * a las 22:00, así que deberían salir antes de las 21:30.
 */
beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-16 18:00:00', 'America/Lima')); // viernes
    $this->limpieza = F::usuario('limpieza', 'Lucía');
});

afterEach(fn () => Carbon::setTestNow());

function ocupar(string $numero, string $tipo, string $nombre, array $extra = [])
{
    $hab = F::habitacion('estandar', 80, 100, ['numero' => $numero, 'estado' => 'ocupada']);

    return F::estancia($hab, array_merge([
        'tipo_llegada' => $tipo, 'cliente' => F::cliente(['nombre' => $nombre]),
    ], $extra));
}

test('limpieza ve el tipo de ingreso y el nombre de cada huésped', function () {
    ocupar('301', 'booking', 'Ana Booking');
    ocupar('302', 'taxi', 'Toño Taxi');
    ocupar('303', 'walkin', 'Óscar Bravo');
    ocupar('304', 'horas', 'Hugo Horas', ['checkin_hora' => '17:30:00', 'checkout_fecha' => '2026-10-16', 'checkout_hora' => '19:30:00']);

    $this->actingAs($this->limpieza)->get(route('limpieza.ocupacion'))->assertOk()
        ->assertSee('Booking')->assertSee('Taxi')->assertSee('Walk-in')->assertSee('Por horas')
        ->assertSee('Ana Booking')->assertSee('Toño Taxi')->assertSee('Óscar Bravo')->assertSee('Hugo Horas');
});

test('de las por horas ve a qué hora entraron y salen, y se avisa si salen después de las 21:30', function () {
    ocupar('304', 'horas', 'Hugo Horas', ['checkin_hora' => '17:30:00', 'checkout_fecha' => '2026-10-16', 'checkout_hora' => '19:30:00']);
    ocupar('305', 'horas', 'Tardío Pérez', ['checkin_hora' => '19:45:00', 'checkout_fecha' => '2026-10-16', 'checkout_hora' => '22:15:00']);

    $res = $this->actingAs($this->limpieza)->get(route('limpieza.ocupacion'))->assertOk();

    $res->assertSee('Limpieza hasta las <strong>22:00</strong>', false)
        ->assertSee('deberían salir antes de las <strong>21:30</strong>', false)
        ->assertSee('Entró 17:30')->assertSee('sale <strong>19:30</strong>', false)
        ->assertSee('Entró 19:45')->assertSee('sale <strong>22:15</strong>', false)
        ->assertSee('Sale después de las 21:30');

    // Ordenadas por la hora de salida.
    expect($res->viewData('horas')['porHoras']->pluck('numero')->all())->toBe(['304', '305']);
});

test('el domingo limpieza sale a las 20:00 y el límite es 19:30', function () {
    Carbon::setTestNow(Carbon::parse('2026-10-18 15:00:00', 'America/Lima')); // domingo
    ocupar('304', 'horas', 'Hugo Horas', ['checkin_hora' => '17:00:00', 'checkout_fecha' => '2026-10-18', 'checkout_hora' => '19:45:00']);

    $this->actingAs($this->limpieza)->get(route('limpieza.ocupacion'))->assertOk()
        ->assertSee('deberían salir antes de las <strong>19:30</strong>', false)
        ->assertSee('Sale después de las 19:30');
});

test('una por horas que ya debió salir se marca', function () {
    ocupar('304', 'horas', 'Hugo Horas', ['checkin_hora' => '14:00:00', 'checkout_fecha' => '2026-10-16', 'checkout_hora' => '17:00:00']);

    $this->actingAs($this->limpieza)->get(route('limpieza.ocupacion'))->assertOk()->assertSee('Ya debió salir');
});

test('la pantalla de limpieza también muestra cuándo salen las por horas', function () {
    ocupar('304', 'horas', 'Hugo Horas', ['checkin_hora' => '17:30:00', 'checkout_fecha' => '2026-10-16', 'checkout_hora' => '19:30:00']);

    $this->actingAs($this->limpieza)->get(route('habitaciones.mantenimiento'))->assertOk()
        ->assertSee('Por horas · cuándo salen')->assertSee('Hugo Horas')->assertSee('sale <strong>19:30</strong>', false);
});

test('sin habitaciones por horas no aparece el panel', function () {
    ocupar('301', 'booking', 'Ana Booking');

    $this->actingAs($this->limpieza)->get(route('habitaciones.mantenimiento'))->assertOk()
        ->assertDontSee('Por horas · cuándo salen');
});

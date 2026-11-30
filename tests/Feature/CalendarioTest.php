<?php

use App\Models\Reserva;
use App\Services\CalendarioDisponibilidad;
use App\Services\TarifarioService;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * Calendario por tipo de habitación, al estilo del extranet de Booking.
 *
 * Regla de oro: lo que el calendario dice que está «a la venta» es
 * exactamente lo que vende la web, porque sale de la misma función
 * (TarifarioService::inventario para esa noche). Si algún día divergen, el
 * primer test lo caza.
 */
beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-11 10:00:00', 'America/Lima'));
    $this->user = F::usuario('recepcionista', 'Pedro Ramos');

    $this->est = collect(range(1, 3))->map(fn ($i) => F::habitacion('estandar', 80, 100, ['numero' => "30$i"]));
    $this->d21 = F::habitacion('doble_2_1', 120, null, ['numero' => '203']);
    $this->d22 = F::habitacion('doble_2_2', 140, null, ['numero' => '401']);

    $this->svc = app(CalendarioDisponibilidad::class);
});

afterEach(fn () => Carbon::setTestNow());

function dia(array $cal, string $tipo, string $fecha): array
{
    return collect($cal['tipos'])->firstWhere('tipo', $tipo)['dias'][$fecha];
}

test('lo que el calendario pone a la venta es lo mismo que vende la web', function () {
    F::reserva(['fecha_llegada' => '2026-10-12', 'noches' => 2, 'origen' => 'web']);
    F::reserva(['fecha_llegada' => '2026-10-13', 'noches' => 1, 'origen' => 'whatsapp']);
    F::estancia($this->est[0], ['checkin_fecha' => '2026-10-11', 'checkout_fecha' => '2026-10-14']);

    $cal = $this->svc->rango(Carbon::parse('2026-10-11'), 7);
    $tarifario = app(TarifarioService::class);

    for ($d = Carbon::parse('2026-10-11'); $d->lte(Carbon::parse('2026-10-17')); $d->addDay()) {
        $web = $tarifario->inventario($d->copy(), $d->copy()->addDay());
        foreach (['estandar', 'doble_2_1', 'doble_2_2'] as $tipo) {
            expect(dia($cal, $tipo, $d->toDateString())['libres'])
                ->toBe($web[$tipo]['libres'], "$tipo el {$d->toDateString()}");
        }
    }
});

test('cuenta las reservas de la web y las de recepción en cada noche que ocupan', function () {
    F::reserva(['fecha_llegada' => '2026-10-12', 'noches' => 2, 'origen' => 'web', 'nombre_huesped' => 'Ana Web']);
    F::reserva(['fecha_llegada' => '2026-10-13', 'noches' => 1, 'origen' => 'whatsapp', 'nombre_huesped' => 'Beto Recepcion']);

    $cal = $this->svc->rango(Carbon::parse('2026-10-11'), 5);

    expect(dia($cal, 'estandar', '2026-10-11')['reservas'])->toHaveCount(0);
    expect(dia($cal, 'estandar', '2026-10-12')['reservas'])->toHaveCount(1);
    expect(dia($cal, 'estandar', '2026-10-13')['reservas'])->toHaveCount(2);
    // La salida es el 14: esa noche ya no está ocupada.
    expect(dia($cal, 'estandar', '2026-10-14')['reservas'])->toHaveCount(0);

    expect(dia($cal, 'estandar', '2026-10-13')['libres'])->toBe(1);
});

test('una reserva con habitación asignada cuenta en el tipo de esa habitación', function () {
    // Pidió estándar pero se le asignó la doble 2+2.
    F::reserva(['fecha_llegada' => '2026-10-12', 'noches' => 1, 'habitacion_id' => $this->d22->id]);

    $cal = $this->svc->rango(Carbon::parse('2026-10-12'), 1);

    expect(dia($cal, 'doble_2_2', '2026-10-12')['reservas'])->toHaveCount(1);
    expect(dia($cal, 'estandar', '2026-10-12')['reservas'])->toHaveCount(0);
    expect(dia($cal, 'doble_2_2', '2026-10-12')['estado'])->toBe('agotada');
});

test('las canceladas, los no-show y las solicitadas vencidas no ocupan', function () {
    F::reserva(['fecha_llegada' => '2026-10-12', 'noches' => 1, 'estado' => 'cancelada_sin_cargo']);
    F::reserva(['fecha_llegada' => '2026-10-12', 'noches' => 1, 'estado' => 'no_show']);
    F::reserva(['fecha_llegada' => '2026-10-12', 'noches' => 1, 'fecha_limite_adelanto' => '2026-10-11 08:00:00']);

    $cal = $this->svc->rango(Carbon::parse('2026-10-12'), 1);

    expect(dia($cal, 'estandar', '2026-10-12')['reservas'])->toHaveCount(0);
    expect(dia($cal, 'estandar', '2026-10-12')['libres'])->toBe(3);
});

test('los huéspedes alojados ocupan hasta su salida, renovaciones incluidas', function () {
    F::estancia($this->d21, ['checkin_fecha' => '2026-10-10', 'checkout_fecha' => '2026-10-13', 'noches' => 1]);

    $cal = $this->svc->rango(Carbon::parse('2026-10-11'), 3);

    expect(dia($cal, 'doble_2_1', '2026-10-11')['alojados'])->toHaveCount(1);
    expect(dia($cal, 'doble_2_1', '2026-10-12')['alojados'])->toHaveCount(1);
    expect(dia($cal, 'doble_2_1', '2026-10-13')['alojados'])->toHaveCount(0);
    expect(dia($cal, 'doble_2_1', '2026-10-12')['estado'])->toBe('agotada');
    expect(dia($cal, 'doble_2_1', '2026-10-13')['estado'])->toBe('disponible');
});

test('si hay más ocupadas que habitaciones el día se marca como sobreventa', function () {
    F::reserva(['fecha_llegada' => '2026-10-12', 'noches' => 1, 'tipo_habitacion' => 'doble_2_2']);
    F::reserva(['fecha_llegada' => '2026-10-12', 'noches' => 1, 'tipo_habitacion' => 'doble_2_2']);

    $cal = $this->svc->rango(Carbon::parse('2026-10-12'), 1);

    expect(dia($cal, 'doble_2_2', '2026-10-12')['estado'])->toBe('sobreventa');
    expect(dia($cal, 'doble_2_2', '2026-10-12')['libres'])->toBe(0);
});

/**
 * «mantenimiento» es la limpieza después de un check-out (lo pone el
 * check-out y el cambio de habitación). Antes sacaba la habitación del
 * inventario para TODAS las fechas, y después todavía la noche de hoy:
 * con las estándar limpiándose a media mañana, recepción no podía reservar
 * para esa tarde. La limpieza termina antes del check-in (13:00), así que
 * hoy también se vende. Una habitación OCUPADA, en cambio, no.
 */
test('una habitación en limpieza se vende hoy y desde mañana', function () {
    $this->d22->update(['estado' => 'mantenimiento']);

    $tarifario = app(TarifarioService::class);
    $hoy    = $tarifario->inventario(Carbon::parse('2026-10-11'), Carbon::parse('2026-10-12'));
    $manana = $tarifario->inventario(Carbon::parse('2026-10-12'), Carbon::parse('2026-10-13'));

    expect($hoy['doble_2_2']['libres'])->toBe(1);
    expect($manana['doble_2_2']['libres'])->toBe(1);

    $tramos = $tarifario->tramosSinCupo('doble_2_2', Carbon::parse('2026-10-11'), Carbon::parse('2026-12-31'));
    expect($tramos)->toBeEmpty('Booking no debe cerrar el tipo por una limpieza');
});

test('una habitación no disponible sigue fuera en todas las fechas', function () {
    $this->d22->update(['estado' => 'no_disponible']);

    $manana = app(TarifarioService::class)->inventario(Carbon::parse('2026-10-20'), Carbon::parse('2026-10-21'));

    expect($manana['doble_2_2'] ?? ['libres' => 0])->toMatchArray(['libres' => 0]);
});

test('la pantalla muestra los tres tipos y el detalle de quién reservó', function () {
    F::reserva(['fecha_llegada' => '2026-10-12', 'noches' => 1, 'origen' => 'web', 'nombre_huesped' => 'Ana Web']);

    $this->actingAs($this->user)
        ->get(route('calendario.index', ['desde' => '2026-10-11']))
        ->assertOk()
        ->assertSee('Estándar')
        ->assertSee('Doble 2+1')
        ->assertSee('Doble 2+2')
        ->assertSee('Ana Web')
        ->assertSee('A la venta');
});

test('los días seguidos con el mismo estado se agrupan en un solo tramo', function () {
    // La única doble 2+2 se vende solo la noche del 13: queda partida en tres.
    F::reserva(['fecha_llegada' => '2026-10-13', 'noches' => 1, 'tipo_habitacion' => 'doble_2_2']);

    $cal    = $this->svc->rango(Carbon::parse('2026-10-11'), 7);
    $tramos = collect($cal['tipos'])->firstWhere('tipo', 'doble_2_2')['tramos'];

    expect($tramos)->toHaveCount(3);
    expect($tramos[0])->toMatchArray(['estado' => 'disponible', 'desde' => '2026-10-11', 'hasta' => '2026-10-12', 'dias' => 2]);
    expect($tramos[1])->toMatchArray(['estado' => 'agotada',    'desde' => '2026-10-13', 'hasta' => '2026-10-13', 'dias' => 1]);
    expect($tramos[2])->toMatchArray(['estado' => 'disponible', 'desde' => '2026-10-14', 'hasta' => '2026-10-17', 'dias' => 4]);

    // Sin cambios en toda la ventana: un solo tramo.
    expect(collect($cal['tipos'])->firstWhere('tipo', 'doble_2_1')['tramos'])->toHaveCount(1);
});

test('la pantalla escribe «Disponible» una vez por tramo, no una por día', function () {
    $html = $this->actingAs($this->user)
        ->get(route('calendario.index', ['desde' => '2026-10-11']))
        ->assertOk()
        ->getContent();

    // 28 días disponibles en los tres tipos: tres barras, no 84 etiquetas.
    expect(substr_count($html, 'class="barra-txt">Disponible<'))->toBe(3);
});

test('el calendario exige iniciar sesión', function () {
    $this->get(route('calendario.index'))->assertRedirect(route('login'));
});

test('una habitación ocupada sigue sin venderse hoy', function () {
    $this->d22->update(['estado' => 'ocupada']);

    $hoy = app(TarifarioService::class)->inventario(Carbon::parse('2026-10-11'), Carbon::parse('2026-10-12'));

    expect($hoy['doble_2_2']['libres'])->toBe(0);
});

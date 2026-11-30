<?php

use App\Services\TarifarioService;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-05 12:00:00', 'America/Lima'));
    $this->tarifario = app(TarifarioService::class);
    $this->llegada = Carbon::parse('2026-10-20');
    $this->salida  = Carbon::parse('2026-10-22');
});

afterEach(fn () => Carbon::setTestNow());

test('una confirmada y una recordada bloquean cupo', function () {
    F::habitacion('estandar', 80, 100, ['numero' => '201']);
    F::habitacion('estandar', 80, 100, ['numero' => '202']);
    F::reserva(['fecha_llegada' => '2026-10-20', 'noches' => 2, 'estado' => 'confirmada']);
    F::reserva(['fecha_llegada' => '2026-10-21', 'noches' => 1, 'estado' => 'recordada']);

    expect($this->tarifario->inventario($this->llegada, $this->salida)['estandar']['libres'])->toBe(0);
});

test('una solicitada bloquea mientras su plazo de adelanto siga vivo', function () {
    F::habitacion('estandar', 80, 100, ['numero' => '201']);
    F::reserva([
        'fecha_llegada' => '2026-10-20', 'noches' => 2, 'estado' => 'solicitada',
        'fecha_limite_adelanto' => '2026-10-06 12:00:00',
    ]);

    expect($this->tarifario->inventario($this->llegada, $this->salida)['estandar']['libres'])->toBe(0);
});

test('vencido el plazo del adelanto, la solicitada libera el cupo pero no se cancela', function () {
    F::habitacion('estandar', 80, 100, ['numero' => '201']);
    $r = F::reserva([
        'fecha_llegada' => '2026-10-20', 'noches' => 2, 'estado' => 'solicitada',
        'fecha_limite_adelanto' => '2026-10-04 12:00:00',
    ]);

    expect($this->tarifario->inventario($this->llegada, $this->salida)['estandar']['libres'])->toBe(1);
    expect($r->fresh()->estado)->toBe('solicitada', 'sigue viva para que recepción decida');
});

test('una solicitada sin plazo definido sigue bloqueando', function () {
    F::habitacion('estandar', 80, 100, ['numero' => '201']);
    F::reserva(['fecha_llegada' => '2026-10-20', 'noches' => 2, 'estado' => 'solicitada', 'fecha_limite_adelanto' => null]);

    expect($this->tarifario->inventario($this->llegada, $this->salida)['estandar']['libres'])->toBe(0);
});

test('las canceladas, no-show y con check-in no bloquean', function () {
    F::habitacion('estandar', 80, 100, ['numero' => '201']);
    foreach (['cancelada_con_cargo', 'cancelada_sin_cargo', 'no_show', 'llego'] as $estado) {
        F::reserva(['fecha_llegada' => '2026-10-20', 'noches' => 2, 'estado' => $estado]);
    }

    expect($this->tarifario->inventario($this->llegada, $this->salida)['estandar']['libres'])->toBe(1);
});

/* ── Tramos sin cupo (lo que se exporta a Booking) ─────────────── */

test('los tramos sin cupo agrupan días consecutivos cerrados', function () {
    F::habitacion('estandar', 80, 100, ['numero' => '201']);
    F::reserva(['fecha_llegada' => '2026-10-20', 'noches' => 3, 'estado' => 'confirmada']);

    $tramos = $this->tarifario->tramosSinCupo('estandar', Carbon::parse('2026-10-15'), Carbon::parse('2026-10-31'));

    expect($tramos)->toHaveCount(1);
    expect($tramos[0]['inicio']->toDateString())->toBe('2026-10-20');
    expect($tramos[0]['fin']->toDateString())->toBe('2026-10-23'); // fin exclusiva: 20, 21 y 22
});

test('con dos habitaciones solo cierra cuando ambas están tomadas', function () {
    F::habitacion('estandar', 80, 100, ['numero' => '201']);
    F::habitacion('estandar', 80, 100, ['numero' => '202']);
    F::reserva(['fecha_llegada' => '2026-10-20', 'noches' => 3, 'estado' => 'confirmada']);
    F::reserva(['fecha_llegada' => '2026-10-21', 'noches' => 1, 'estado' => 'confirmada']);

    $tramos = $this->tarifario->tramosSinCupo('estandar', Carbon::parse('2026-10-15'), Carbon::parse('2026-10-31'));

    expect($tramos)->toHaveCount(1);
    expect($tramos[0]['inicio']->toDateString())->toBe('2026-10-21');
    expect($tramos[0]['fin']->toDateString())->toBe('2026-10-22');
});

test('una estancia alojada también cierra el tipo', function () {
    $hab = F::habitacion('estandar', 80, 100, ['numero' => '201']);
    F::estancia($hab, [
        'checkin_fecha' => '2026-10-05', 'checkout_fecha' => '2026-10-08',
        'noches' => 3, 'estado' => 'ocupada',
    ]);

    $tramos = $this->tarifario->tramosSinCupo('estandar', Carbon::parse('2026-10-05'), Carbon::parse('2026-10-12'));

    expect($tramos)->toHaveCount(1);
    expect($tramos[0]['inicio']->toDateString())->toBe('2026-10-05');
    expect($tramos[0]['fin']->toDateString())->toBe('2026-10-08');
});

test('un tipo sin habitaciones vendibles se cierra entero', function () {
    F::habitacion('estandar', 80, 100, ['numero' => '201', 'estado' => 'no_disponible']);

    $tramos = $this->tarifario->tramosSinCupo('estandar', Carbon::parse('2026-10-05'), Carbon::parse('2026-10-08'));

    expect($tramos)->toHaveCount(1);
    expect($tramos[0]['inicio']->toDateString())->toBe('2026-10-05');
    expect($tramos[0]['fin']->toDateString())->toBe('2026-10-09');
});

test('sin nada reservado no hay tramos que exportar', function () {
    F::habitacion('estandar', 80, 100, ['numero' => '201']);

    expect($this->tarifario->tramosSinCupo('estandar', Carbon::parse('2026-10-15'), Carbon::parse('2026-10-31')))->toBe([]);
});

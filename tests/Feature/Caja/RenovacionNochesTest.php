<?php

use App\Models\Estancia;
use App\Models\Historial;
use App\Services\TarifarioService;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-01 12:00:00', 'America/Lima'));
    $this->user = F::usuario();
    $this->hab  = F::habitacion('estandar', 80, 100, ['numero' => '201']);
});

afterEach(fn () => Carbon::setTestNow());

test('renovar actualiza las noches, no solo la fecha de salida', function () {
    $e = F::estancia($this->hab, [
        'checkin_fecha' => '2026-10-01', 'checkout_fecha' => '2026-10-02',
        'noches' => 1, 'tipo_llegada' => 'walkin', 'estado' => 'ocupada',
    ]);

    $this->actingAs($this->user)->post(route('estancias.renovar', $e), [
        'dias' => 3, 'monto_adicional' => 240, 'metodo_pago' => 'efectivo',
    ])->assertRedirect();

    $e->refresh();
    expect($e->checkout_fecha->toDateString())->toBe('2026-10-05');
    expect((int) $e->noches)->toBe(4, 'del 1 al 5 son 4 noches');
});

test('una renovación por horas no toca las noches', function () {
    $e = F::estancia($this->hab, [
        'checkin_fecha' => '2026-10-01', 'checkout_fecha' => '2026-10-01',
        'checkout_hora' => '18:00:00', 'noches' => 1, 'tipo_llegada' => 'horas', 'estado' => 'ocupada',
    ]);

    $this->actingAs($this->user)->post(route('estancias.renovar', $e), [
        'horas' => 3, 'monto_adicional' => 30, 'metodo_pago' => 'efectivo',
    ])->assertRedirect();

    expect((int) $e->fresh()->noches)->toBe(1);
});

test('la disponibilidad respeta la salida real de una estancia renovada', function () {
    // El caso que abría el hueco: noches=1 pero el huésped se queda hasta el 6
    $e = F::estancia($this->hab, [
        'checkin_fecha' => '2026-10-01', 'checkout_fecha' => '2026-10-06',
        'noches' => 1, 'tipo_llegada' => 'walkin', 'estado' => 'ocupada',
    ]);

    $tarifario = app(TarifarioService::class);

    // Noche del 4 al 5: la habitación está ocupada, no puede figurar libre
    $inv = $tarifario->inventario(Carbon::parse('2026-10-04'), Carbon::parse('2026-10-05'));
    expect($inv['estandar']['libres'])->toBe(0);

    // Y el calendario que se exporta a Booking la da por cerrada
    $tramos = $tarifario->tramosSinCupo('estandar', Carbon::parse('2026-10-01'), Carbon::parse('2026-10-10'));
    expect($tramos)->toHaveCount(1);
    expect($tramos[0]['inicio']->toDateString())->toBe('2026-10-01');
    expect($tramos[0]['fin']->toDateString())->toBe('2026-10-06');

    // Tras la salida vuelve a estar libre
    $inv = $tarifario->inventario(Carbon::parse('2026-10-06'), Carbon::parse('2026-10-07'));
    expect($inv['estandar']['libres'])->toBe(1);
});

test('una estancia por horas sigue bloqueando su día', function () {
    F::estancia($this->hab, [
        'checkin_fecha' => '2026-10-01', 'checkout_fecha' => '2026-10-01',
        'noches' => 1, 'tipo_llegada' => 'horas', 'estado' => 'ocupada',
    ]);

    $inv = app(TarifarioService::class)->inventario(Carbon::parse('2026-10-01'), Carbon::parse('2026-10-02'));

    expect($inv['estandar']['libres'])->toBe(0);
});

/**
 * Caso real: hab. 304, un recepcionista envió el formulario de renovar sin
 * días ni horas (quizás tras reabrir el formulario con el botón "Editar").
 * La salida se quedaba igual pero se registraba una "renovación" igual,
 * así que la 304 aparecía con 2 renovaciones ese día siendo solo 1.
 */
test('renovar sin días ni horas se rechaza y no mueve la salida', function () {
    $e = F::estancia($this->hab, [
        'checkin_fecha' => '2026-10-01', 'checkout_fecha' => '2026-10-02',
        'noches' => 1, 'tipo_llegada' => 'walkin', 'estado' => 'ocupada',
    ]);

    $this->actingAs($this->user)
        ->post(route('estancias.renovar', $e), [])
        ->assertSessionHasErrors(['dias', 'horas']);

    expect($e->fresh()->checkout_fecha->toDateString())->toBe('2026-10-02');
    expect(Historial::where('entidad_id', $e->id)->where('accion', 'renovacion')->count())->toBe(0);
});

test('enviar monto adicional sin días ni horas también se rechaza', function () {
    // El monto solo no es una renovación: para registrar un pago sin mover
    // la salida existe /estancias/{estancia}/pagos.
    $e = F::estancia($this->hab, [
        'checkin_fecha' => '2026-10-01', 'checkout_fecha' => '2026-10-02',
        'noches' => 1, 'tipo_llegada' => 'walkin', 'estado' => 'ocupada',
    ]);

    $this->actingAs($this->user)
        ->post(route('estancias.renovar', $e), ['monto_adicional' => 50, 'metodo_pago' => 'efectivo'])
        ->assertSessionHasErrors(['dias', 'horas']);

    expect($e->fresh()->pagos()->count())->toBe(0);
});

test('dos renovaciones reales el mismo día sí cuentan como dos', function () {
    $e = F::estancia($this->hab, [
        'checkin_fecha' => '2026-10-01', 'checkout_fecha' => '2026-10-02',
        'noches' => 1, 'tipo_llegada' => 'walkin', 'estado' => 'ocupada',
    ]);

    $this->actingAs($this->user)->post(route('estancias.renovar', $e), ['dias' => 1])->assertRedirect();
    $this->actingAs($this->user)->post(route('estancias.renovar', $e), ['horas' => 2])->assertRedirect();

    expect(Historial::where('entidad_id', $e->id)->where('accion', 'renovacion')->count())->toBe(2);
});

test('el comando corrige las noches de las estancias ya desfasadas', function () {
    $desfasada = F::estancia($this->hab, [
        'checkin_fecha' => '2026-09-20', 'checkout_fecha' => '2026-09-25',
        'noches' => 1, 'tipo_llegada' => 'walkin', 'estado' => 'finalizada',
    ]);
    $correcta = F::estancia($this->hab, [
        'checkin_fecha' => '2026-09-10', 'checkout_fecha' => '2026-09-12',
        'noches' => 2, 'tipo_llegada' => 'walkin', 'estado' => 'finalizada',
    ]);
    $porHoras = F::estancia($this->hab, [
        'checkin_fecha' => '2026-09-05', 'checkout_fecha' => '2026-09-06',
        'noches' => 1, 'tipo_llegada' => 'horas', 'estado' => 'finalizada',
    ]);

    $this->artisan('estancias:recalcular-noches')->assertSuccessful();
    expect((int) $desfasada->fresh()->noches)->toBe(1, 'sin --aplicar no cambia nada');

    $this->artisan('estancias:recalcular-noches', ['--aplicar' => true])->assertSuccessful();

    expect((int) $desfasada->fresh()->noches)->toBe(5);
    expect((int) $correcta->fresh()->noches)->toBe(2);
    expect((int) $porHoras->fresh()->noches)->toBe(1, 'las de horas no se tocan');
});

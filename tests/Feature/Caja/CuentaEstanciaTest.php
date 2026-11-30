<?php

use App\Models\CargoEstancia;
use App\Models\Estancia;
use App\Models\Historial;
use App\Models\Reserva;
use App\Services\ReservaLifecycle;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * La deuda de una estancia sale de su cuenta: lo que vale (cargos) menos lo
 * que pagó (pagos, por cualquier vía). Antes era un número que solo bajaba
 * con "Cobrar deuda": el huésped que paga su reserva noche a noche quedaba
 * con deuda fantasma si el pago entraba por otro lado, y una renovación que
 * añadía noches no subía la deuda. Caso real: hab. 201, estancia #1057.
 */
beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-07 23:30:00', 'America/Lima'));
    $this->user = F::usuario('recepcionista', 'Jorge');
    $this->hab  = F::habitacion('estandar', 80, 100, ['numero' => '201']);
});

afterEach(fn () => Carbon::setTestNow());

/** Reserva de 5 noches a S/ 80 con S/ 80 de adelanto, convertida a check-in. */
function llegadaConReserva($test): Estancia
{
    $r = F::reserva([
        'fecha_llegada' => '2026-10-07', 'hora_llegada' => '23:30:00',
        'noches' => 5, 'precio_noche' => 80, 'total' => 400,
        'habitacion_id' => $test->hab->id,
    ]);
    app(ReservaLifecycle::class)->agregarAbono($r, 80, 'yape_plin', null, $test->user);

    $test->actingAs($test->user)->post(route('reservas.convertirCheckin', $r), [
        'tipo_llegada' => 'walkin',
    ])->assertRedirect();

    return Estancia::find($r->fresh()->estancia_id);
}

function cobrar($test, Estancia $e, float $monto, string $metodo = 'pos')
{
    return $test->actingAs($test->user)->post(route('estancias.cobrarDeuda', $e), [
        'monto' => $monto, 'metodo_pago' => $metodo,
    ]);
}

test('la reserva abre la cuenta por su total y el adelanto ya la baja', function () {
    $e = llegadaConReserva($this);

    expect($e->totalCargos())->toBe(400.0);
    expect($e->saldo())->toBe(320.0);
    expect($e->tipo_deuda)->toBe('cliente_debe');
    expect((float) $e->monto_deuda)->toBe(320.0);
    // El adelanto cubre la primera noche: pagado hasta la mañana del 08/10.
    expect($e->pagadoHasta()->toDateString())->toBe('2026-10-08');
});

test('pagando noche a noche la deuda baja con cada cobro y avanza el "pagado hasta"', function () {
    $e = llegadaConReserva($this);

    cobrar($this, $e, 80);
    cobrar($this, $e, 80);
    $e->refresh();

    expect((float) $e->monto_deuda)->toBe(160.0);
    expect($e->pagadoHasta()->toDateString())->toBe('2026-10-10');
});

test('un pago registrado por "Agregar pago" también baja la deuda', function () {
    $e = llegadaConReserva($this);

    $this->actingAs($this->user)->post(route('estancias.pagos.store', $e), [
        'metodo_pago' => 'efectivo', 'monto' => 80,
    ])->assertRedirect();

    expect((float) $e->fresh()->monto_deuda)->toBe(240.0);
});

test('caso hab. 201: renovar pagando la noche nueva no deja deuda fantasma ni invita a cobrar doble', function () {
    $e = llegadaConReserva($this);
    cobrar($this, $e, 80);                // 08/10
    cobrar($this, $e, 80);                // 09/10
    cobrar($this, $e, 80);                // 10/10 — antes se registró como "renovación"

    // 11/10: se queda una noche más y la paga al renovar.
    $this->actingAs($this->user)->post(route('estancias.renovar', $e), [
        'dias' => 1, 'monto_adicional' => 80, 'metodo_pago' => 'pos',
    ])->assertSessionHasNoErrors();
    $e->refresh();
    expect($e->checkout_fecha->toDateString())->toBe('2026-10-13');
    expect($e->totalCargos())->toBe(480.0);
    // Quedan las noches del 11/10 (reservada) — no la nueva, que ya pagó.
    expect((float) $e->monto_deuda)->toBe(80.0);

    cobrar($this, $e, 80);                // 12/10
    $e->refresh();
    expect($e->monto_deuda)->toBeNull();
    expect($e->tipo_deuda)->toBeNull();

    // Ya no se puede "cobrar deuda" otra vez: no hay deuda.
    cobrar($this, $e, 80)->assertStatus(422);
});

test('un cobro de más queda a la vista como "el hotel debe"', function () {
    $e = llegadaConReserva($this);
    cobrar($this, $e, 320);

    $this->actingAs($this->user)->post(route('estancias.pagos.store', $e), [
        'metodo_pago' => 'pos', 'monto' => 80,
    ]);
    $e->refresh();

    expect($e->tipo_deuda)->toBe('hotel_debe');
    expect((float) $e->monto_deuda)->toBe(80.0);
});

test('renovar "lo paga después" suma la noche a la deuda sin registrar cobro', function () {
    $e = llegadaConReserva($this);

    $this->actingAs($this->user)->post(route('estancias.renovar', $e), [
        'dias' => 1, 'monto_adicional' => 80, 'paga_despues' => 1,
    ])->assertSessionHasNoErrors();
    $e->refresh();

    expect((float) $e->monto_deuda)->toBe(400.0);
    expect((float) $e->monto_cancelado)->toBe(80.0); // solo el adelanto
});

test('renovar con monto pero sin método ni "paga después" se rechaza', function () {
    $e = llegadaConReserva($this);

    $this->actingAs($this->user)->post(route('estancias.renovar', $e), [
        'dias' => 1, 'monto_adicional' => 80,
    ])->assertSessionHasErrors('metodo_pago');

    expect($e->fresh()->checkout_fecha->toDateString())->toBe('2026-10-12');
});

test('editar el monto de una renovación pagada mueve precio y pago juntos', function () {
    $e = llegadaConReserva($this);
    $this->actingAs($this->user)->post(route('estancias.renovar', $e), [
        'dias' => 1, 'monto_adicional' => 80, 'metodo_pago' => 'efectivo',
    ]);
    $h = Historial::where('accion', 'renovacion')->latest('id')->first();

    $this->actingAs($this->user)->post(route('renovaciones.editar', $h), [
        'checkout_fecha' => '2026-10-13', 'checkout_hora' => '12:00', 'monto' => 100, 'metodo_pago' => 'efectivo',
    ])->assertRedirect();
    $e->refresh();

    expect($e->totalCargos())->toBe(500.0);
    expect((float) $e->monto_deuda)->toBe(320.0); // sin cambio: pagó lo que vale
});

test('editar una renovación que quedó a pagar después no inventa un cobro', function () {
    $e = llegadaConReserva($this);
    $this->actingAs($this->user)->post(route('estancias.renovar', $e), [
        'dias' => 1, 'monto_adicional' => 80, 'paga_despues' => 1,
    ]);
    $h = Historial::where('accion', 'renovacion')->latest('id')->first();

    $this->actingAs($this->user)->post(route('renovaciones.editar', $h), [
        'checkout_fecha' => '2026-10-13', 'checkout_hora' => '12:00', 'monto' => 90,
    ]);
    $e->refresh();

    expect((float) $e->monto_cancelado)->toBe(80.0);
    expect((float) $e->monto_deuda)->toBe(410.0);
});

test('eliminar una renovación quita su precio y su pago: la deuda queda igual que antes', function () {
    $e = llegadaConReserva($this);
    $this->actingAs($this->user)->post(route('estancias.renovar', $e), [
        'dias' => 1, 'monto_adicional' => 80, 'metodo_pago' => 'efectivo',
    ]);
    $h = Historial::where('accion', 'renovacion')->latest('id')->first();

    $this->actingAs($this->user)->delete(route('renovaciones.eliminar', $h))->assertRedirect();
    $e->refresh();

    expect($e->checkout_fecha->toDateString())->toBe('2026-10-12');
    expect($e->totalCargos())->toBe(400.0);
    expect((float) $e->monto_deuda)->toBe(320.0);
});

test('eliminar una renovación anterior a la cuenta descuenta solo lo suyo', function () {
    // Estancia "antigua": su renovación pagada quedó dentro del cargo inicial.
    $e = F::estancia($this->hab, ['noches' => 2, 'checkout_fecha' => '2026-10-09']);
    \App\Models\Pago::create(['estancia_id' => $e->id, 'recepcionista_id' => $this->user->id, 'metodo_pago' => 'efectivo', 'monto' => 80]);
    $this->actingAs($this->user);
    $h = Historial::log('renovacion', 'x — hab. 201 · Noche · prev:2026-10-08 12:00 · hasta 09/10/2026 12:00', 'Estancia', $e->id);
    \App\Models\Pago::create(['estancia_id' => $e->id, 'recepcionista_id' => $this->user->id, 'metodo_pago' => 'efectivo', 'monto' => 80]);
    $e->update(['tipo_deuda' => 'cliente_debe', 'monto_deuda' => 20]);
    $e->abrirCuenta(); // como el relleno de la migración: 160 pagados + 20 de deuda
    expect($e->saldo())->toBe(20.0);

    $this->delete(route('renovaciones.eliminar', $h))->assertRedirect();
    $e->refresh();

    expect($e->totalCargos())->toBe(100.0);
    expect($e->saldo())->toBe(20.0);
});

test('check-in normal: la deuda declarada es el saldo, y un pago posterior la salda', function () {
    $this->actingAs($this->user)->post(route('estancias.store'), [
        'tipo_llegada' => 'walkin', 'nombre' => 'Rosa Quispe', 'numero_documento' => '41234567',
        'nacionalidad' => 'Peruana', 'num_huespedes' => 1, 'noches' => 2,
        'habitacion_id' => $this->hab->id,
        'checkout_fecha' => '2026-10-09', 'checkout_hora' => '12:00',
        'monto_cancelado' => 100, 'metodo_pago' => 'efectivo',
        'tipo_deuda' => 'cliente_debe', 'monto_deuda' => 80,
    ])->assertSessionHasNoErrors();
    $e = Estancia::latest('id')->first();

    expect($e->totalCargos())->toBe(180.0);
    expect((float) $e->monto_deuda)->toBe(80.0);

    $this->post(route('estancias.pagos.store', $e), ['metodo_pago' => 'yape_plin', 'monto' => 80]);
    expect($e->fresh()->monto_deuda)->toBeNull();
});

test('al salir, lo cobrado por encima del saldo (late checkout) cierra la cuenta en cero', function () {
    $e = llegadaConReserva($this);
    cobrar($this, $e, 320);

    $this->actingAs($this->user)->post(route('estancias.checkout', $e), [
        'pago_checkout' => 20, 'metodo_pago_checkout' => 'efectivo',
    ])->assertRedirect();
    $e->refresh();

    expect($e->estado)->toBe('finalizada');
    expect($e->saldo())->toBe(0.0);
    expect($e->cargos()->where('concepto', CargoEstancia::CHECKOUT)->sum('monto'))->toEqual(20);
});

test('cambio de habitación: el saldo pasa a la nueva y la anterior queda en cero', function () {
    $e = llegadaConReserva($this);
    $nueva = F::habitacion('estandar', 80, 100, ['numero' => '202']);

    $this->actingAs($this->user)->post(route('estancias.aplicarCambio', $e), [
        'habitacion_nueva_id' => $nueva->id,
    ])->assertRedirect();

    $otra = Estancia::where('habitacion_id', $nueva->id)->first();
    expect($otra->saldo())->toBe(320.0);
    expect((float) $otra->monto_deuda)->toBe(320.0);
    expect($e->fresh()->saldo())->toBe(0.0);
});

test('tiempo adicional cobrado al momento no cambia la deuda', function () {
    $e = llegadaConReserva($this);

    $this->actingAs($this->user)->post(route('estancias.tiempoAdicional', $e), [
        'horas' => 2, 'metodo_pago' => 'efectivo',
    ])->assertRedirect();

    expect((float) $e->fresh()->monto_deuda)->toBe(320.0);
});

test('una estancia sin cuenta sigue funcionando como antes al cobrar deuda', function () {
    $e = F::estancia($this->hab, ['tipo_deuda' => 'cliente_debe', 'monto_deuda' => 100]);

    cobrar($this, $e, 60);
    $e->refresh();

    expect($e->tieneCuenta())->toBeFalse();
    expect((float) $e->monto_deuda)->toBe(40.0);
});

test('las pantallas muestran el saldo, el "pagado hasta" y el cobro de una noche', function () {
    $e = llegadaConReserva($this);
    cobrar($this, $e, 80);

    $this->actingAs($this->user)->get(route('habitaciones.checkout'))
        ->assertOk()->assertSee('pagado hasta el 09/10')->assertSee('1 noche · S/. 80.00');
    $this->get(route('estancias.renovaciones'))
        ->assertOk()->assertSee('Debe S/. 240.00')->assertSee('Renovar es solo para añadir noches nuevas', false)
        ->assertSee('Lo paga después');
    $this->get(route('estancias.detalle', $e))
        ->assertOk()->assertSee('Vale la estancia')->assertSee('pagado hasta el 09/10');
});

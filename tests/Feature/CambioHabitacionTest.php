<?php

use App\Models\Estancia;
use App\Models\Historial;
use App\Models\Pago;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * Cambio de habitación. Caso real (17/10): el huésped de la 306 pasó a la
 * 307 y se quedó una noche más pagando S/ 90. Antes ese cobro se guardaba
 * sin pago ni método (no llegaba a caja ni a check-ins por día) y la nueva
 * estancia heredaba como salida la hora del cambio.
 */
beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-17 13:21:00', 'America/Lima'));
    $this->recep = F::usuario('recepcionista', 'Pedro Ramos');
    $this->admin = F::usuario('admin', 'Mario');
    $this->h306  = F::habitacion('estandar', 80, 100, ['numero' => '306', 'estado' => 'ocupada']);
    $this->h307  = F::habitacion('estandar', 90, 100, ['numero' => '307']);
    $this->e = F::estancia($this->h306, [
        'checkin_fecha' => '2026-10-16', 'checkin_hora' => '18:19:00',
        'checkout_fecha' => '2026-10-17', 'checkout_hora' => '12:00:00',
        'recepcionista_id' => $this->recep->id,
    ]);
    Carbon::setTestNow(Carbon::parse('2026-10-16 18:19:00', 'America/Lima'));
    Pago::create(['estancia_id' => $this->e->id, 'recepcionista_id' => $this->recep->id, 'metodo_pago' => 'efectivo', 'monto' => 80]);
    $this->e->abrirCuenta();
    Carbon::setTestNow(Carbon::parse('2026-10-17 13:21:00', 'America/Lima'));
});

afterEach(fn () => Carbon::setTestNow());

function cambiar($test, array $datos)
{
    return $test->actingAs($test->recep)->post(route('estancias.aplicarCambio', $test->e), array_merge([
        'habitacion_nueva_id' => $test->h307->id,
    ], $datos));
}

test('cambiarse y quedarse una noche más: renovación cobrada y salida al día siguiente', function () {
    cambiar($this, ['noches_extra' => 1, 'monto_nueva_noche' => 90, 'metodo_pago' => 'efectivo'])->assertSessionHasNoErrors();

    $nueva = Estancia::where('habitacion_id', $this->h307->id)->first();
    expect($nueva->checkout_fecha->toDateString())->toBe('2026-10-18');
    expect(substr($nueva->checkout_hora, 0, 5))->toBe('12:00');
    expect((int) $nueva->noches)->toBe(1);

    // El cobro es un pago real: entra a caja con su método.
    $pago = Pago::where('estancia_id', $nueva->id)->first();
    expect((float) $pago->monto)->toBe(90.0);
    expect($pago->metodo_pago)->toBe('efectivo');
    expect($pago->recepcionista_id)->toBe($this->recep->id);
    expect($nueva->saldo())->toBe(0.0);

    // Y queda como renovación de la nueva estancia.
    expect(Historial::where('accion', 'renovacion')->where('entidad_id', $nueva->id)->exists())->toBeTrue();
});

test('aparece en check-ins por día como renovación con su precio', function () {
    cambiar($this, ['noches_extra' => 1, 'monto_nueva_noche' => 90, 'metodo_pago' => 'yape_plin']);

    $dia = collect($this->actingAs($this->admin)->get(route('estancias.reporteCheckins', ['desde' => '2026-10-17', 'hasta' => '2026-10-17']))
        ->assertOk()->viewData('porDia'))->firstWhere('fecha', '2026-10-17');

    expect($dia['renovaciones'])->toBe(1);
    expect((float) $dia['renov_bruto'])->toBe(90.0);
    expect((float) $dia['bruto'])->toBe(90.0);
});

test('solo cambiarse de habitación mantiene la salida que tenía', function () {
    Carbon::setTestNow(Carbon::parse('2026-10-17 09:00:00', 'America/Lima'));
    cambiar($this, ['noches_extra' => 0, 'motivo' => 'ruido'])->assertSessionHasNoErrors();

    $nueva = Estancia::where('habitacion_id', $this->h307->id)->first();
    expect($nueva->checkout_fecha->toDateString())->toBe('2026-10-17');
    expect(substr($nueva->checkout_hora, 0, 5))->toBe('12:00');
    expect(Pago::where('estancia_id', $nueva->id)->exists())->toBeFalse();
});

test('si se cobra algo hay que decir cómo pagó', function () {
    cambiar($this, ['noches_extra' => 1, 'monto_nueva_noche' => 90])->assertSessionHasErrors('metodo_pago');

    expect(Estancia::where('habitacion_id', $this->h307->id)->exists())->toBeFalse();
    expect($this->e->fresh()->estado)->toBe('ocupada');
});

<?php

use App\Models\Estancia;
use App\Models\Pago;
use App\Models\Turno;
use App\Services\ReservaLifecycle;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * Corregir un pago (monto o método) sin borrarlo. Casos reales del 01/11:
 * - 407: el check-in se cargó como S/ 380 por Yape, pero pagó S/ 100. Se
 *   borró el pago y la estancia quedó "debe 380".
 * - 203: un cobro de S/ 200 por Yape quedó en efectivo como "cobro de deuda"
 *   y no había cómo cambiarle el método.
 */
beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-11-01 09:45:00', 'America/Lima'));
    $this->rosa = F::usuario('recepcionista', 'Rosa');
    $this->hab   = F::habitacion('doble_2_1', 130, null, ['numero' => '407']);
});

afterEach(fn () => Carbon::setTestNow());

function estanciaConPago($test, float $monto, string $metodo, ?string $tipo = null): array
{
    $e = F::estancia($test->hab, ['cliente' => F::cliente(['nombre' => 'Karen Quispe']), 'noches' => 3]);
    $p = Pago::create(['estancia_id' => $e->id, 'recepcionista_id' => $test->rosa->id, 'metodo_pago' => $metodo, 'monto' => $monto, 'tipo' => $tipo]);
    $e->recalcularTotalPagado();
    $e->abrirCuenta();

    return [$e, $p];
}

test('corregir el monto del pago del check-in ajustando el precio no deja deuda falsa', function () {
    [$e, $p] = estanciaConPago($this, 380, 'yape_plin');

    $this->actingAs($this->rosa)->patch(route('estancias.pagos.update', [$e, $p->id]), [
        'monto' => 100, 'metodo_pago' => 'yape_plin', 'ajustar_precio' => 1, 'motivo' => 'Pagó 100, no 380',
    ])->assertSessionHas('success', fn ($m) => str_contains($m, 'La cuenta queda saldada'));

    $e->refresh();
    expect((float) $e->monto_cancelado)->toBe(100.0);
    expect($e->saldo())->toBe(0.0);
    expect($e->totalCargos())->toBe(100.0);
    expect(\App\Models\Historial::where('accion', 'pago_corregido')->value('detalle'))
        ->toContain('yape plin S/ 380.00 → yape plin S/ 100.00')->toContain('Pagó 100, no 380');
});

test('cambiar solo el método de un cobro de deuda no toca el saldo y mueve la caja', function () {
    [$e, $p] = estanciaConPago($this, 200, 'efectivo', 'cobro_deuda');
    $turno = Turno::create(['usuario_id' => $this->rosa->id, 'estado' => 'abierto', 'inicio_turno' => '2026-11-01 07:00:00']);

    $this->actingAs($this->rosa)->patch(route('estancias.pagos.update', [$e, $p->id]), [
        'monto' => 200, 'metodo_pago' => 'yape_plin', 'motivo' => 'Fue por Yape, no en efectivo',
    ])->assertSessionHasNoErrors();

    expect($p->fresh()->metodo_pago)->toBe('yape_plin');
    expect($e->fresh()->saldo())->toBe(0.0);

    $mi = $this->get(route('turno.mi'))->assertOk();
    expect((float) $mi->viewData('ingresosEfectivo'))->toBe(0.0);
    expect((float) $mi->viewData('ingresosYape'))->toBe(200.0);
});

test('sin marcar "ajustar el precio", bajar el monto deja la diferencia como saldo', function () {
    [$e, $p] = estanciaConPago($this, 380, 'yape_plin');

    $this->actingAs($this->rosa)->patch(route('estancias.pagos.update', [$e, $p->id]), [
        'monto' => 300, 'metodo_pago' => 'yape_plin', 'motivo' => 'Faltaron 80, los paga luego',
    ]);

    expect($e->fresh()->saldo())->toBe(80.0);
});

test('hace falta motivo y un adelanto de reserva no se corrige desde aquí', function () {
    [$e, $p] = estanciaConPago($this, 100, 'efectivo');
    $this->actingAs($this->rosa)->patch(route('estancias.pagos.update', [$e, $p->id]), [
        'monto' => 50, 'metodo_pago' => 'efectivo',
    ])->assertSessionHasErrors('motivo');
    expect((float) $p->fresh()->monto)->toBe(100.0);

    $abono = Pago::withoutGlobalScope(Pago::SCOPE_CAJA)->create([
        'estancia_id' => $e->id, 'recepcionista_id' => $this->rosa->id, 'metodo_pago' => 'yape_plin', 'monto' => 40, 'tipo' => Pago::TIPO_ABONO_RESERVA,
    ]);
    $this->patch(route('estancias.pagos.update', [$e, $abono->id]), [
        'monto' => 10, 'metodo_pago' => 'efectivo', 'motivo' => 'intento de cambio',
    ])->assertSessionHasErrors('motivo');
    expect((float) $abono->fresh()->monto)->toBe(40.0);
});

test('la ficha de edición ofrece corregir cada pago', function () {
    [$e, $p] = estanciaConPago($this, 380, 'yape_plin');

    $this->actingAs(F::usuario('admin', 'Mario'))->get(route('estancias.edit', $e))->assertOk()
        ->assertSee('Guardar corrección')->assertSee('La estadía también costaba ese monto');
});

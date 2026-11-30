<?php

use App\Enums\EstadoReserva;
use App\Models\Turno;
use App\Services\ReservaLifecycle;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * Caso real (18/10, reserva LL-MRVD): la huésped abonó S/ 40 por Plin y
 * luego completó con S/ 40 en efectivo, antes de llegar. Recepción tiene
 * que poder registrar ese segundo abono sin convertir la reserva en check-in.
 */
beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-18 12:30:00', 'America/Lima'));
    $this->recep = F::usuario('recepcionista', 'Rosa');
    F::habitacion('estandar', 80, 100, ['numero' => '302']);
    $this->r = F::reserva(['nombre_huesped' => 'Sara Elena Díaz', 'fecha_llegada' => '2026-10-18', 'noches' => 1, 'total' => 80]);
    app(ReservaLifecycle::class)->agregarAbono($this->r, 40, 'yape_plin', null, $this->recep);
});

afterEach(fn () => Carbon::setTestNow());

test('la ficha ofrece registrar el abono que falta sin hacer check-in', function () {
    $this->actingAs($this->recep)->get(route('reservas.show', $this->r))->assertOk()
        ->assertSee('Registrar abono · falta S/ 40.00')
        ->assertSee('id="abono-monto"', false);

    $this->get(route('reservas.index'))->assertOk()->assertSee('+ Abonar');
});

test('el segundo abono en efectivo completa el pago y la reserva sigue sin check-in', function () {
    $this->actingAs($this->recep)->post(route('reservas.agregarAbono', $this->r), [
        'monto' => 40, 'metodo_pago' => 'efectivo',
    ])->assertSessionHas('success');

    $r = $this->r->fresh();
    expect($r->estado)->toBe(EstadoReserva::Confirmada->value);
    expect($r->estancia_id)->toBeNull();
    expect((float) $r->por_pagar)->toBe(0.0);
    expect($r->abonos()->pluck('metodo_pago')->all())->toBe(['yape_plin', 'efectivo']);
});

test('el abono en efectivo entra a la caja del turno de quien lo recibe', function () {
    $turno = Turno::create(['usuario_id' => $this->recep->id, 'estado' => 'abierto', 'inicio_turno' => '2026-10-18 07:00:00']);
    $this->actingAs($this->recep)->post(route('reservas.agregarAbono', $this->r), ['monto' => 40, 'metodo_pago' => 'efectivo']);

    $res = $this->actingAs($this->recep)->get(route('turno.mi'))->assertOk();
    expect((float) $res->viewData('ingresosEfectivo'))->toBe(40.0);
    expect((float) $res->viewData('ingresosYape'))->toBe(40.0);
});

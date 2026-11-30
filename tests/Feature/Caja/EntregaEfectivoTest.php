<?php

use App\Models\Gasto;
use App\Models\Pago;
use App\Models\Turno;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * Recepción entrega a administración el efectivo de la caja ("Dani tomó el
 * efectivo del turno tarde, 180"). Sale del cajón, así que el cuadre lo
 * descuenta, pero NO es un gasto: no baja el ingreso neto ni aparece en los
 * totales de gastos.
 */
beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-16 19:30:00', 'America/Lima'));
    $this->recep = F::usuario('recepcionista', 'Pedro Ramos');
    $this->admin = F::usuario('admin', 'Mario');
    $this->hab   = F::habitacion('estandar', 80, 100, ['numero' => '302']);

    // Turno tarde con S/ 200 cobrados en efectivo y un gasto real de S/ 20.
    $this->turno = Turno::create([
        'usuario_id' => $this->recep->id, 'estado' => 'cerrado',
        'inicio_turno' => '2026-10-16 13:00:00', 'fin_turno' => '2026-10-16 19:59:00',
    ]);
    $e = F::estancia($this->hab);
    Carbon::setTestNow(Carbon::parse('2026-10-16 14:00:00', 'America/Lima'));
    Pago::create(['estancia_id' => $e->id, 'recepcionista_id' => $this->recep->id, 'metodo_pago' => 'efectivo', 'monto' => 200]);
    Gasto::create(['empresa_id' => 1, 'usuario_id' => $this->recep->id, 'categoria' => 'limpieza', 'monto' => 20, 'metodo_pago' => 'efectivo', 'fecha' => '2026-10-16']);
    Carbon::setTestNow(Carbon::parse('2026-10-16 19:23:00', 'America/Lima'));
});

afterEach(fn () => Carbon::setTestNow());

function entregar($test, float $monto = 180, string $nota = 'efectivo del turno tarde')
{
    return $test->actingAs($test->recep)->post(route('gastos.entrega'), [
        'monto' => $monto, 'recibido_por_id' => $test->admin->id, 'nota' => $nota,
    ]);
}

test('recepción registra la entrega con quién la recibe', function () {
    entregar($this)->assertRedirect()->assertSessionHas('success');

    $en = Gasto::entregas()->first();
    expect((float) $en->monto)->toBe(180.0);
    expect($en->recibido_por_id)->toBe($this->admin->id);
    expect($en->usuario_id)->toBe($this->recep->id);
    expect($en->metodo_pago)->toBe('efectivo');
    expect($en->descripcion)->toBe('Entregado a Mario · efectivo del turno tarde');
});

test('la entrega no aparece como gasto en ninguna consulta de gastos', function () {
    entregar($this);

    expect(Gasto::count())->toBe(1);                       // solo el gasto real
    expect((float) Gasto::sum('monto'))->toBe(20.0);
    expect(Gasto::entregas()->count())->toBe(1);
});

test('el cierre de turno descuenta la entrega del cajón pero no del ingreso neto', function () {
    entregar($this);

    $res = $this->actingAs($this->recep)->get(route('turno.reporte', $this->turno))->assertOk();

    expect((float) $res->viewData('gastosTotal'))->toBe(20.0, 'la entrega no es gasto');
    expect((float) $res->viewData('ingresoNeto'))->toBe(180.0, '200 cobrados − 20 de gasto');
    expect((float) $res->viewData('entregasTotal'))->toBe(180.0);
    expect((float) $res->viewData('efectivoTurno'))->toBe(0.0, '200 − 20 de gasto − 180 entregados: el cajón queda vacío');
    $res->assertSee('Entregado a administración');
});

test('mi turno descuenta la entrega del efectivo esperado', function () {
    $this->turno->update(['estado' => 'abierto', 'fin_turno' => null]);
    entregar($this);

    $res = $this->actingAs($this->recep)->get(route('turno.mi'))->assertOk();

    expect((float) $res->viewData('efectivoNeto'))->toBe(0.0);
    expect((float) $res->viewData('gastosTotal'))->toBe(20.0);
    $res->assertSee('Entregado a administración');
});

test('el día en check-in: la entrega baja el efectivo, no los gastos', function () {
    entregar($this);

    $res = $this->actingAs($this->admin)->get(route('clientes.index'))->assertOk();

    expect((float) $res->viewData('gastosDia'))->toBe(20.0);
    expect((float) $res->viewData('entregasDiaTotal'))->toBe(180.0);
});

test('check-ins por día y el resumen del día no la cuentan como gasto', function () {
    entregar($this);

    $dia = collect($this->actingAs($this->admin)->get(route('estancias.reporteCheckins', ['desde' => '2026-10-16', 'hasta' => '2026-10-16']))
        ->assertOk()->viewData('porDia'))->firstWhere('fecha', '2026-10-16');
    expect((float) $dia['gastos'])->toBe(20.0);

    $this->actingAs($this->admin)->get(route('turno.resumenDia', '2026-10-16'))
        ->assertOk()->assertSee('Efectivo entregado a administración')->assertSee('TOTAL ENTREGADO');
});

test('la página de gastos la muestra aparte y se puede eliminar', function () {
    entregar($this);
    $en = Gasto::entregas()->first();

    $res = $this->actingAs($this->recep)->get(route('gastos.index'))->assertOk();
    expect((float) $res->viewData('gastosTotal'))->toBe(20.0);
    expect((float) $res->viewData('entregasTotal'))->toBe(180.0);
    $res->assertSee('Entregado a Mario');

    $this->actingAs($this->recep)->delete(route('gastos.destroy', $en))->assertRedirect();
    expect(Gasto::entregas()->count())->toBe(0);
});

test('hay que indicar monto y quién la recibe', function () {
    $this->actingAs($this->recep)->post(route('gastos.entrega'), ['monto' => 50])
        ->assertSessionHasErrors('recibido_por_id');
    $this->actingAs($this->recep)->post(route('gastos.entrega'), ['monto' => 0, 'recibido_por_id' => $this->admin->id])
        ->assertSessionHasErrors('monto');
    expect(Gasto::entregas()->count())->toBe(0);
});

test('queda en el historial', function () {
    entregar($this);

    expect(\App\Models\Historial::where('accion', 'efectivo_entregado')->value('detalle'))
        ->toBe('Pedro Ramos entregó S/ 180.00 en efectivo a Mario (efectivo del turno tarde)');
});

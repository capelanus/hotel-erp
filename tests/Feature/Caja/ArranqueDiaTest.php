<?php

use App\Models\Gasto;
use App\Models\Pago;
use App\Models\Turno;
use App\Services\MovimientosDinero;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * El primer turno del día (07:00) recibe todo el efectivo de los turnos del
 * día anterior, pero lo guarda para entregárselo a administración: su cuenta
 * empieza siempre de cero. Dentro del mismo día, cada turno sí recibe lo que
 * contó el anterior. Caso real: Andrés, 03/11.
 */
beforeEach(function () {
    $this->tony    = F::usuario('recepcionista', 'Jorge');
    $this->andres = F::usuario('recepcionista', 'Andrés');
    $this->luis    = F::usuario('recepcionista', 'Pedro Ramos');
    $this->daniel  = F::usuario('admin', 'Mario');
    $this->hab     = F::habitacion('estandar', 80, 100, ['numero' => '202']);

    // Jorge cerró la noche contando S/ 215.
    Turno::create(['usuario_id' => $this->tony->id, 'estado' => 'cerrado', 'cerrado_manual' => true, 'efectivo_anterior' => 215,
        'inicio_turno' => '2026-11-02 19:31:12', 'fin_turno' => '2026-11-03 06:51:36']);
    $this->manana = Turno::create(['usuario_id' => $this->andres->id, 'estado' => 'abierto', 'inicio_turno' => '2026-11-03 06:59:21']);

    Carbon::setTestNow(Carbon::parse('2026-11-03 07:05:00', 'America/Lima'));
    $this->entrega = Gasto::create(['empresa_id' => 1, 'usuario_id' => $this->andres->id, 'recibido_por_id' => $this->daniel->id,
        'categoria' => Gasto::ENTREGA, 'descripcion' => 'Entregado a Mario · lo de ayer', 'monto' => 210, 'metodo_pago' => 'efectivo', 'fecha' => '2026-11-03']);
    Carbon::setTestNow(Carbon::parse('2026-11-03 10:46:00', 'America/Lima'));
    $e = F::estancia($this->hab, ['recepcionista_id' => $this->andres->id]);
    Pago::create(['estancia_id' => $e->id, 'recepcionista_id' => $this->andres->id, 'metodo_pago' => 'efectivo', 'monto' => 200]);
    Gasto::create(['empresa_id' => 1, 'usuario_id' => $this->andres->id, 'categoria' => 'comision_taxi', 'descripcion' => 'taxi', 'monto' => 40, 'metodo_pago' => 'efectivo', 'fecha' => '2026-11-03']);
    Carbon::setTestNow(Carbon::parse('2026-11-03 12:59:00', 'America/Lima'));
});

afterEach(fn () => Carbon::setTestNow());

test('el primer turno del día arranca de cero y lo de ayer queda guardado para administración', function () {
    $arr = app(MovimientosDinero::class)->arranque(Carbon::parse($this->manana->inicio_turno), $this->manana->id);

    expect($arr['recibido'])->toBe(0.0);
    expect($arr['guardado'])->toBe(215.0);
});

test('la entrega a administración sale primero de lo guardado, no de la cuenta del turno', function () {
    $c = app(MovimientosDinero::class)->delTurno($this->manana, 0.0, null, 215.0);

    expect($c['efectivo_final'])->toBe(160.0, '200 cobrados − 40 comisión; los 210 entregados eran de ayer');
    expect($c['guardado_entregado'])->toBe(210.0);
    expect($c['guardado_pendiente'])->toBe(5.0);
    expect($c['movimientos']->firstWhere('clave', 'gasto:' . $this->entrega->id)['de_guardado'])->toBe(210.0);
});

test('si entrega más de lo guardado, el exceso sí sale de su cuenta', function () {
    $this->entrega->update(['monto' => 250]);

    $c = app(MovimientosDinero::class)->delTurno($this->manana, 0.0, null, 215.0);

    expect($c['efectivo_final'])->toBe(125.0, '160 − 35 de exceso');
    expect($c['guardado_pendiente'])->toBe(0.0);
});

test('Mi turno y el cierre esperan la cuenta propia: 160, y el cierre lo guarda', function () {
    $res = $this->actingAs($this->andres)->get(route('turno.mi'))->assertOk()
        ->assertSee('Guardado para administración')->assertSee('falta S/. 5.00');
    expect((float) $res->viewData('efectivoEsperado'))->toBe(160.0);

    $this->post(route('turno.cerrar'), ['efectivo_anterior' => 160, 'efectivo_caja_tienda' => 0,
        'check_conteo' => 1, 'check_gastos' => 1, 'check_habitaciones' => 1, 'check_pendientes' => 1])
        ->assertRedirect(route('turno.reporte', $this->manana));

    expect((float) $this->manana->fresh()->efectivo_esperado_cierre)->toBe(160.0);
    $this->actingAs($this->daniel)->get(route('turno.reporte', $this->manana))->assertOk()
        ->assertSee('Primer turno del día: empieza de 0')->assertSee('falta entregar S/ 5.00');
});

test('el segundo turno del mismo día sí recibe lo que contó el primero', function () {
    $this->manana->update(['estado' => 'cerrado', 'cerrado_manual' => true, 'efectivo_anterior' => 160, 'fin_turno' => '2026-11-03 13:00:40']);
    $tarde = Turno::create(['usuario_id' => $this->luis->id, 'estado' => 'abierto', 'inicio_turno' => '2026-11-03 13:01:00']);

    $arr = app(MovimientosDinero::class)->arranque(Carbon::parse($tarde->inicio_turno), $tarde->id);

    expect($arr['recibido'])->toBe(160.0);
    expect($arr['guardado'])->toBe(0.0);
});

test('la caja de ahora en Clientes separa lo guardado de lo del turno', function () {
    $caja = app(MovimientosDinero::class)->cajaEnCurso();

    expect($caja['efectivo_final'])->toBe(160.0);
    expect($caja['guardado'])->toBe(215.0);
    expect($caja['guardado_pendiente'])->toBe(5.0);
});

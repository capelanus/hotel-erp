<?php

use App\Models\AbonoReserva;
use App\Models\Gasto;
use App\Models\Historial;
use App\Models\IngresoCaja;
use App\Models\Pago;
use App\Models\Turno;
use App\Models\Venta;
use App\Services\MovimientosDinero;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * Movimientos de dinero: cada entrada y salida en orden de hora, con su
 * método, y el efectivo que debería haber en el cajón después de cada una.
 * Se ven en el resumen financiero del día (por turno), en el cierre de turno
 * y en «Mi turno».
 */
function a($hora) { Carbon::setTestNow(Carbon::parse('2026-10-17 ' . $hora, 'America/Lima')); }

beforeEach(function () {
    $this->recep = F::usuario('recepcionista', 'Pedro Ramos');
    $this->otro  = F::usuario('recepcionista', 'Andrés');
    $this->admin = F::usuario('admin', 'Mario');
    $hab = F::habitacion('estandar', 80, 100, ['numero' => '302']);

    // Turno mañana de Andrés: al cerrar contó S/ 50 en caja.
    Turno::create(['usuario_id' => $this->otro->id, 'estado' => 'cerrado', 'efectivo_anterior' => 50,
        'inicio_turno' => '2026-10-17 07:00:00', 'fin_turno' => '2026-10-17 13:00:00']);
    $this->turno = Turno::create(['usuario_id' => $this->recep->id, 'estado' => 'cerrado', 'efectivo_anterior' => 65,
        'inicio_turno' => '2026-10-17 13:00:00', 'fin_turno' => '2026-10-17 19:59:00']);

    a('14:00:00');
    $e = F::estancia($hab, ['recepcionista_id' => $this->recep->id]);
    Pago::create(['estancia_id' => $e->id, 'recepcionista_id' => $this->recep->id, 'metodo_pago' => 'efectivo', 'monto' => 100]);

    a('15:00:00');
    $r = F::reserva(['codigo' => 'LL-AB12', 'nombre_huesped' => 'Kevin Ortiz']);
    AbonoReserva::create(['reserva_id' => $r->id, 'usuario_id' => $this->recep->id, 'monto' => 80, 'metodo_pago' => 'yape_plin']);
    // Su reproducción en la estancia no es dinero nuevo: no debe aparecer.
    Pago::create(['estancia_id' => $e->id, 'recepcionista_id' => $this->recep->id, 'metodo_pago' => 'yape_plin', 'monto' => 80, 'tipo' => Pago::TIPO_ABONO_RESERVA]);

    a('16:00:00');
    Venta::create(['empresa_id' => 1, 'usuario_id' => $this->recep->id, 'total' => 10, 'metodo_pago' => 'efectivo', 'fecha' => '2026-10-17']);
    a('16:30:00');
    IngresoCaja::create(['empresa_id' => 1, 'usuario_id' => $this->recep->id, 'descripcion' => 'sencillo', 'monto' => 20]);

    a('17:00:00');
    Gasto::create(['empresa_id' => 1, 'usuario_id' => $this->recep->id, 'categoria' => 'comision_taxi', 'descripcion' => 'Hab. 302',
        'monto' => 30, 'metodo_pago' => 'yape_plin', 'fecha' => '2026-10-17']);
    Gasto::create(['empresa_id' => 1, 'usuario_id' => $this->recep->id, 'categoria' => 'limpieza', 'descripcion' => 'lejía',
        'monto' => 15, 'metodo_pago' => 'efectivo', 'fecha' => '2026-10-17']);

    a('18:00:00');
    Pago::create(['estancia_id' => $e->id, 'recepcionista_id' => $this->recep->id, 'metodo_pago' => 'pos', 'monto' => 80]);
    Historial::create(['empresa_id' => 1, 'usuario_id' => $this->recep->id, 'accion' => 'renovacion', 'detalle' => 'x', 'entidad' => 'Estancia', 'entidad_id' => $e->id]);

    a('19:23:00');
    Gasto::create(['empresa_id' => 1, 'usuario_id' => $this->recep->id, 'recibido_por_id' => $this->admin->id, 'categoria' => Gasto::ENTREGA,
        'descripcion' => 'Entregado a Mario', 'monto' => 100, 'metodo_pago' => 'efectivo', 'fecha' => '2026-10-17']);

    // Administración registra un gasto fuera de cualquier turno de recepción.
    a('21:00:00');
    Gasto::create(['empresa_id' => 1, 'usuario_id' => $this->admin->id, 'categoria' => 'mantenimiento', 'descripcion' => 'gasfitero',
        'monto' => 40, 'metodo_pago' => 'efectivo', 'fecha' => '2026-10-17']);

    a('22:00:00');
    $this->md = app(MovimientosDinero::class);
});

afterEach(fn () => Carbon::setTestNow());

test('lista cada entrada y salida del turno en orden de hora, sin repetir adelantos', function () {
    $movs = $this->md->entre(Carbon::parse('2026-10-17 13:00'), Carbon::parse('2026-10-17 19:59'), $this->recep->id);

    expect($movs->map(fn ($m) => $m['at']->format('H:i') . ' ' . $m['tipo'] . ' ' . $m['concepto'] . ' ' . $m['metodo'] . ' ' . $m['monto'])->all())->toBe([
        '14:00 entrada Check-in efectivo 100',
        '15:00 entrada Adelanto de reserva yape_plin 80',
        '16:00 entrada Tienda efectivo 10',
        '16:30 entrada Ingreso a caja efectivo 20',
        '17:00 salida Comisión taxi yape_plin 30',
        '17:00 salida Productos de limpieza efectivo 15',
        '18:00 entrada Renovación pos 80',
        '19:23 salida Entregado a administración efectivo 100',
    ]);
    expect($movs[1]['detalle'])->toBe('LL-AB12 — Kevin Ortiz');
});

test('lleva el efectivo en caja después de cada movimiento', function () {
    $b = $this->md->delTurno($this->turno, 50);

    expect($b['movimientos']->pluck('efectivo_en_caja')->all())->toBe([150.0, 150.0, 160.0, 180.0, 180.0, 165.0, 165.0, 65.0]);
    expect($b['efectivo_final'])->toBe(65.0);
    expect($b['totales']['yape_plin'])->toBe(['entrada' => 80.0, 'salida' => 30.0]);
    expect($b['totales']['pos'])->toBe(['entrada' => 80.0, 'salida' => 0.0]);
    expect($b['totales']['total'])->toBe(['entrada' => 290.0, 'salida' => 145.0]);
});

test('el efectivo final coincide con lo que el cierre de turno espera', function () {
    $res = $this->actingAs($this->admin)->get(route('turno.reporte', $this->turno))->assertOk();

    expect($res->viewData('movimientos')['efectivo_final'])->toBe((float) $res->viewData('efectivoEsperado'));
    $res->assertSee('Movimientos de dinero del turno')->assertSee('Entregado a administración')->assertSee('Cuadra');
});

test('el resumen del día los muestra por turno y aparte lo de fuera de turno', function () {
    $res = $this->actingAs($this->admin)->get(route('turno.resumenDia', '2026-10-17'))->assertOk();

    $porTurno = $res->viewData('movimientosTurnos');
    expect($porTurno)->toHaveCount(1);
    expect($porTurno[0]['turno']->id)->toBe($this->turno->id);
    expect($porTurno[0]['bloque']['recibido'])->toBe(50.0);

    $fuera = $res->viewData('fueraDeTurno')['movimientos'];
    expect($fuera)->toHaveCount(1);
    expect($fuera[0]['detalle'])->toBe('gasfitero');

    $res->assertSee('Movimientos de dinero por turno')->assertSee('Turno de Pedro Ramos')
        ->assertSee('Registrado fuera de los turnos de recepción')->assertSee('Yape / Plin');
});

test('mi turno muestra los movimientos del turno en curso', function () {
    $this->turno->update(['estado' => 'abierto', 'fin_turno' => null]);

    $res = $this->actingAs($this->recep)->get(route('turno.mi'))->assertOk();

    expect($res->viewData('movimientos')['movimientos'])->toHaveCount(8);
    $res->assertSee('Movimientos de dinero del turno');
});

test('un turno que cruza las 07:00 se muestra completo en el resumen del día', function () {
    $rosa = F::usuario('recepcionista', 'Rosa');
    $noche = Turno::create(['usuario_id' => $rosa->id, 'estado' => 'cerrado', 'efectivo_anterior' => 25,
        'inicio_turno' => '2026-10-16 19:00:00', 'fin_turno' => '2026-10-17 07:30:00']);
    a('06:00:00');
    Gasto::create(['empresa_id' => 1, 'usuario_id' => $rosa->id, 'categoria' => 'otros', 'descripcion' => 'pan',
        'monto' => 5, 'metodo_pago' => 'efectivo', 'fecha' => '2026-10-17']);
    a('22:00:00');

    $res = $this->actingAs($this->admin)->get(route('turno.resumenDia', '2026-10-17'))->assertOk();
    $bloque = collect($res->viewData('movimientosTurnos'))->firstWhere(fn ($x) => $x['turno']->id === $noche->id);

    expect($bloque)->not->toBeNull();
    expect($bloque['bloque']['movimientos']->pluck('detalle')->all())->toBe(['pan']);
    $res->assertSee('Turno de Rosa · 16/10 19:00 – 17/10 07:30', false);
});

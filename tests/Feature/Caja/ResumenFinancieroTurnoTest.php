<?php

use App\Models\AbonoReserva;
use App\Models\Gasto;
use App\Models\Pago;
use App\Models\Turno;
use App\Models\Venta;
use App\Services\MovimientosDinero;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * Resumen financiero de cada turno: cuánto ingresó en efectivo, Yape/Plin y
 * POS desde que empezó (cada turno arranca de 0). El turno de la noche lleva
 * además el del día completo: los tres turnos y el total de las 24 horas.
 */
beforeEach(function () {
    $this->andres = F::usuario('recepcionista', 'Andrés');
    $this->luis    = F::usuario('recepcionista', 'Pedro Ramos');
    $this->rosa   = F::usuario('recepcionista', 'Rosa');
    $this->admin   = F::usuario('admin', 'Mario');
    $this->hab     = F::habitacion('estandar', 80, 100, ['numero' => '302']);

    $this->cobro = function ($usuario, string $metodo, float $monto, string $cuando) {
        Carbon::setTestNow(Carbon::parse($cuando, 'America/Lima'));
        $e = F::estancia($this->hab, ['recepcionista_id' => $usuario->id]);
        Pago::create(['estancia_id' => $e->id, 'recepcionista_id' => $usuario->id, 'metodo_pago' => $metodo, 'monto' => $monto]);
    };

    // Mañana (Andrés, entra 06:58): 100 efectivo + 50 Yape.
    $this->manana = Turno::create(['usuario_id' => $this->andres->id, 'estado' => 'cerrado', 'turno_tipo' => 'manana',
        'efectivo_anterior' => 100, 'inicio_turno' => '2026-11-12 06:58:00', 'fin_turno' => '2026-11-12 13:02:00']);
    ($this->cobro)($this->andres, 'efectivo', 100, '2026-11-12 08:00:00');
    ($this->cobro)($this->andres, 'yape_plin', 50, '2026-11-12 11:00:00');

    // Tarde (Pedro Ramos): 80 POS + 20 efectivo de tienda + adelanto 60 por transferencia; gasto 15 en efectivo.
    $this->tarde = Turno::create(['usuario_id' => $this->luis->id, 'estado' => 'cerrado', 'turno_tipo' => 'tarde',
        'efectivo_anterior' => 105, 'inicio_turno' => '2026-11-12 13:02:00', 'fin_turno' => '2026-11-12 19:01:00']);
    ($this->cobro)($this->luis, 'pos', 80, '2026-11-12 14:00:00');
    Carbon::setTestNow(Carbon::parse('2026-11-12 15:00:00', 'America/Lima'));
    Venta::create(['empresa_id' => 1, 'usuario_id' => $this->luis->id, 'total' => 20, 'metodo_pago' => 'efectivo', 'fecha' => '2026-11-12']);
    $r = F::reserva(['codigo' => 'LL-ZZ99', 'nombre_huesped' => 'Ana Ruiz']);
    AbonoReserva::create(['reserva_id' => $r->id, 'usuario_id' => $this->luis->id, 'monto' => 60, 'metodo_pago' => 'transferencia']);
    Gasto::create(['empresa_id' => 1, 'usuario_id' => $this->luis->id, 'categoria' => 'limpieza', 'descripcion' => 'lejía',
        'monto' => 15, 'metodo_pago' => 'efectivo', 'fecha' => '2026-11-12']);

    // Administración cobra S/ 30 por Yape sin turno de recepción.
    ($this->cobro)($this->admin, 'yape_plin', 30, '2026-11-12 16:00:00');

    // Noche (Rosa, entra 18:55): 70 efectivo + 40 Yape + 90 POS de madrugada.
    $this->noche = Turno::create(['usuario_id' => $this->rosa->id, 'estado' => 'abierto', 'turno_tipo' => 'noche',
        'inicio_turno' => '2026-11-12 18:55:00']);
    ($this->cobro)($this->rosa, 'efectivo', 70, '2026-11-12 21:00:00');
    ($this->cobro)($this->rosa, 'yape_plin', 40, '2026-11-12 23:30:00');
    ($this->cobro)($this->rosa, 'pos', 90, '2026-11-13 02:00:00');

    Carbon::setTestNow(Carbon::parse('2026-11-13 03:00:00', 'America/Lima'));
});

afterEach(fn () => Carbon::setTestNow());

test('el turno de la mañana empieza de 0 y acumula por medio de pago', function () {
    $res = $this->actingAs($this->admin)->get(route('turno.reporte', $this->manana))->assertOk();

    expect($res->viewData('finanzas'))->toBe(['efectivo' => 100.0, 'yape_plin' => 50.0, 'pos' => 0.0, 'total' => 150.0])
        ->and($res->viewData('finanzasDia'))->toBeNull();
    $res->assertSee('Resumen financiero del turno · Mañana')
        ->assertSee('Empieza de 0 a las 06:58')
        ->assertDontSee('Resumen financiero del día');
});

test('el turno de la tarde cuenta solo lo suyo: tienda y adelantos incluidos, los gastos no restan', function () {
    $res = $this->actingAs($this->admin)->get(route('turno.reporte', $this->tarde))->assertOk();

    // 20 efectivo (tienda) · 60 transferencia va con Yape · 80 POS
    expect($res->viewData('finanzas'))->toBe(['efectivo' => 20.0, 'yape_plin' => 60.0, 'pos' => 80.0, 'total' => 160.0])
        ->and($res->viewData('finanzasDia'))->toBeNull();
});

test('el turno de la noche lleva además el total de las 24 horas de los tres turnos', function () {
    $res = $this->actingAs($this->rosa)->get(route('turno.mi'))->assertOk();

    expect($res->viewData('finanzas'))->toBe(['efectivo' => 70.0, 'yape_plin' => 40.0, 'pos' => 90.0, 'total' => 200.0]);

    $dia = $res->viewData('finanzasDia');
    expect($dia['turnos']->pluck('nombre')->all())->toBe(['Andrés', 'Pedro Ramos', 'Rosa'])
        ->and($dia['turnos']->pluck('total')->all())->toBe([150.0, 160.0, 200.0])
        ->and($dia['fuera'])->toBe(['efectivo' => 0.0, 'yape_plin' => 30.0, 'pos' => 0.0, 'total' => 30.0])
        ->and($dia['total'])->toBe(['efectivo' => 190.0, 'yape_plin' => 180.0, 'pos' => 170.0, 'total' => 540.0]);

    $res->assertSee('Resumen financiero del día · 24 horas')
        ->assertSee('TOTAL DEL DÍA')
        ->assertSee('S/ 540.00')
        ->assertSee('Fuera de turno');
});

test('el reporte de cierre de la noche muestra el mismo total del día', function () {
    $this->noche->update(['estado' => 'cerrado', 'fin_turno' => '2026-11-13 07:00:00', 'efectivo_anterior' => 70]);
    Carbon::setTestNow(Carbon::parse('2026-11-13 07:05:00', 'America/Lima'));

    $res = $this->actingAs($this->admin)->get(route('turno.reporte', $this->noche))->assertOk();

    expect($res->viewData('finanzasDia')['total'])->toBe(['efectivo' => 190.0, 'yape_plin' => 180.0, 'pos' => 170.0, 'total' => 540.0]);
    $res->assertSee('acumulado hasta el cierre (07:00)')->assertSee('TOTAL DEL DÍA');
});

test('el día no arrastra lo del turno noche anterior ni lo del día siguiente', function () {
    $previo = F::usuario('recepcionista', 'Jorge');
    Turno::create(['usuario_id' => $previo->id, 'estado' => 'cerrado', 'turno_tipo' => 'noche', 'efectivo_anterior' => 0,
        'inicio_turno' => '2026-11-11 19:00:00', 'fin_turno' => '2026-11-12 07:00:00']);
    ($this->cobro)($previo, 'efectivo', 500, '2026-11-12 03:00:00');
    Carbon::setTestNow(Carbon::parse('2026-11-13 03:00:00', 'America/Lima'));

    $dia = app(MovimientosDinero::class)->resumenDia(Carbon::parse('2026-11-12 07:00:00', 'America/Lima'));

    expect($dia['turnos'])->toHaveCount(3)
        ->and($dia['total']['efectivo'])->toBe(190.0);
});

test('en Check-in, lo que registra administración fuera de turno sale con su nombre, no como «sin turno asignado»', function () {
    $this->actingAs($this->admin)->get(route('clientes.index', ['fecha' => '2026-11-12']))->assertOk()
        ->assertSee('Administración')
        ->assertSee('registrado fuera de un turno de recepción')
        ->assertDontSee('Sin turno asignado');
});

<?php

use App\Models\Gasto;
use App\Models\Pago;
use App\Models\Turno;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * El formulario de cierre pide «Efectivo en caja (contado): lo que
 * físicamente hay en caja», y se guarda en turnos.efectivo_anterior. El
 * reporte lo leía como «efectivo del turno anterior» y le volvía a sumar el
 * efectivo del turno.
 *
 * Caso real (turno 634, Pedro Ramos, 08/10): Andrés dejó S/50, Pedro Ramos
 * cobró S/160 en efectivo y contó S/210 al cerrar. El reporte decía «turno
 * anterior S/210» y «total en caja S/370».
 */
beforeEach(function () {
    $this->andres = F::usuario('recepcionista', 'Andrés');
    $this->luis    = F::usuario('recepcionista', 'Pedro Ramos');
    $this->hab     = F::habitacion('estandar', 80, 100, ['numero' => '302']);
});

afterEach(fn () => Carbon::setTestNow());

function cobroEfectivo($usuario, $hab, float $monto, string $cuando): void
{
    Carbon::setTestNow(Carbon::parse($cuando, 'America/Lima'));
    $e = F::estancia($hab, ['recepcionista_id' => $usuario->id]);
    Pago::create([
        'estancia_id' => $e->id, 'recepcionista_id' => $usuario->id,
        'metodo_pago' => 'efectivo', 'monto' => $monto,
    ]);
}

test('el reporte toma el efectivo anterior del cierre del turno previo, no del contado propio', function () {
    Turno::create([
        'usuario_id' => $this->andres->id, 'estado' => 'cerrado',
        'inicio_turno' => '2026-10-08 07:10:23', 'fin_turno' => '2026-10-08 12:57:49',
        'efectivo_anterior' => 50,   // Andrés contó S/50 al cerrar
    ]);

    cobroEfectivo($this->luis, $this->hab, 100, '2026-10-08 14:15:00');
    cobroEfectivo($this->luis, $this->hab, 70, '2026-10-08 17:52:00');
    Gasto::create([
        'empresa_id' => 1, 'usuario_id' => $this->luis->id, 'categoria' => 'otros',
        'descripcion' => 'Tomé 10 soles', 'monto' => 10, 'fecha' => '2026-10-08',
    ]);

    Carbon::setTestNow(Carbon::parse('2026-10-08 19:31:00', 'America/Lima'));
    $turno = Turno::create([
        'usuario_id' => $this->luis->id, 'estado' => 'cerrado',
        'inicio_turno' => '2026-10-08 12:57:49', 'fin_turno' => '2026-10-08 19:30:38',
        'efectivo_anterior' => 210,  // lo que Pedro Ramos contó en caja
    ]);

    $res = $this->actingAs($this->luis)->get(route('turno.reporte', $turno))->assertOk();

    expect((float) $res->viewData('efectivoTurno'))->toBe(160.0);
    expect((float) $res->viewData('efectivoRecibido'))->toBe(50.0, 'lo que dejó Andrés');
    expect((float) $res->viewData('efectivoEsperado'))->toBe(210.0);
    expect((float) $res->viewData('efectivoContado'))->toBe(210.0);
    expect((float) $res->viewData('diferenciaCaja'))->toBe(0.0);
});

test('si falta dinero la diferencia sale negativa', function () {
    Turno::create([
        'usuario_id' => $this->andres->id, 'estado' => 'cerrado',
        'inicio_turno' => '2026-10-08 07:00:00', 'fin_turno' => '2026-10-08 13:00:00',
        'efectivo_anterior' => 50,
    ]);
    cobroEfectivo($this->luis, $this->hab, 100, '2026-10-08 14:00:00');

    Carbon::setTestNow(Carbon::parse('2026-10-08 20:00:00', 'America/Lima'));
    $turno = Turno::create([
        'usuario_id' => $this->luis->id, 'estado' => 'cerrado',
        'inicio_turno' => '2026-10-08 13:00:00', 'fin_turno' => '2026-10-08 19:30:00',
        'efectivo_anterior' => 120,
    ]);

    $res = $this->actingAs($this->luis)->get(route('turno.reporte', $turno))->assertOk();

    expect((float) $res->viewData('efectivoEsperado'))->toBe(150.0);
    expect((float) $res->viewData('diferenciaCaja'))->toBe(-30.0);
    $res->assertSee('Falta', false);
});

test('el primer turno sin cierre previo arranca de cero', function () {
    cobroEfectivo($this->luis, $this->hab, 80, '2026-10-08 09:00:00');

    Carbon::setTestNow(Carbon::parse('2026-10-08 14:00:00', 'America/Lima'));
    $turno = Turno::create([
        'usuario_id' => $this->luis->id, 'estado' => 'cerrado',
        'inicio_turno' => '2026-10-08 07:00:00', 'fin_turno' => '2026-10-08 13:00:00',
        'efectivo_anterior' => 80,
    ]);

    $res = $this->actingAs($this->luis)->get(route('turno.reporte', $turno))->assertOk();

    expect((float) $res->viewData('efectivoRecibido'))->toBe(0.0);
    expect((float) $res->viewData('diferenciaCaja'))->toBe(0.0);
});

test('el turno de un administrador o de limpieza no cuenta como turno anterior', function () {
    $admin = F::usuario('admin', 'Mario');
    Turno::create([
        'usuario_id' => $this->andres->id, 'estado' => 'cerrado',
        'inicio_turno' => '2026-10-08 07:00:00', 'fin_turno' => '2026-10-08 12:50:00',
        'efectivo_anterior' => 50,
    ]);
    // El admin abre y cierra un "turno" entre medio, sin contar caja.
    Turno::create([
        'usuario_id' => $admin->id, 'estado' => 'cerrado',
        'inicio_turno' => '2026-10-08 09:55:00', 'fin_turno' => '2026-10-08 12:55:00',
        'efectivo_anterior' => 0,
    ]);

    Carbon::setTestNow(Carbon::parse('2026-10-08 20:00:00', 'America/Lima'));
    $turno = Turno::create([
        'usuario_id' => $this->luis->id, 'estado' => 'cerrado',
        'inicio_turno' => '2026-10-08 12:57:00', 'fin_turno' => '2026-10-08 19:30:00',
        'efectivo_anterior' => 50,
    ]);

    $res = $this->actingAs($this->luis)->get(route('turno.reporte', $turno))->assertOk();
    expect((float) $res->viewData('efectivoRecibido'))->toBe(50.0);
});

test('mi turno compara el contado con lo recibido más lo cobrado', function () {
    Turno::create([
        'usuario_id' => $this->andres->id, 'estado' => 'cerrado',
        'inicio_turno' => '2026-10-08 07:00:00', 'fin_turno' => '2026-10-08 12:57:00',
        'efectivo_anterior' => 50,
    ]);
    Turno::create([
        'usuario_id' => $this->luis->id, 'estado' => 'abierto',
        'inicio_turno' => '2026-10-08 12:57:00',
    ]);
    cobroEfectivo($this->luis, $this->hab, 160, '2026-10-08 15:00:00');

    $res = $this->actingAs($this->luis)->get(route('turno.mi'))->assertOk();

    expect((float) $res->viewData('efectivoRecibido'))->toBe(50.0);
    expect((float) $res->viewData('efectivoEsperado'))->toBe(210.0);
});

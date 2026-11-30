<?php

use App\Models\Historial;
use App\Models\Pago;
use App\Models\Turno;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * Cada mañana el registro arranca de cero. Un turno de recepción que nadie
 * cerró se corta a las 07:00 (cambio de día hotelero), lo cierre el
 * programador o el inicio de sesión del siguiente recepcionista. Caso real:
 * el turno de Rosa duró del 31/10 19:21 al 02/11 07:38 y juntó S/ 1.090
 * de dos días.
 */
beforeEach(function () {
    $this->rosa   = F::usuario('recepcionista', 'Rosa');
    $this->andres = F::usuario('recepcionista', 'Andrés');
    $this->hab     = F::habitacion('estandar', 80, 100, ['numero' => '302']);
    // Noche del 31/10 que nadie cerró.
    $this->noche = Turno::create(['usuario_id' => $this->rosa->id, 'estado' => 'abierto', 'inicio_turno' => '2026-10-31 19:21:49']);
    Carbon::setTestNow(Carbon::parse('2026-10-31 23:00:00', 'America/Lima'));
    $e = F::estancia($this->hab, ['recepcionista_id' => $this->rosa->id]);
    Pago::create(['estancia_id' => $e->id, 'recepcionista_id' => $this->rosa->id, 'metodo_pago' => 'efectivo', 'monto' => 90]);
});

afterEach(fn () => Carbon::setTestNow());

test('el programador deja terminados a las 07:00 los turnos que vienen del día anterior', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-01 09:00:05', 'America/Lima'));

    $this->artisan('turnos:cortar-dia')->assertSuccessful();

    $t = $this->noche->fresh();
    expect($t->estado)->toBe('cerrado');
    expect(Carbon::parse($t->fin_turno)->format('Y-m-d H:i'))->toBe('2026-11-01 07:00');
    expect($t->cerrado_manual)->toBeFalse();
    expect(Historial::where('accion', 'turno_cortado')->where('entidad_id', $t->id)->exists())->toBeTrue();
});

test('no corta un turno que empezó hoy ni los de limpieza o administración', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-01 09:30:00', 'America/Lima'));
    $hoy    = Turno::create(['usuario_id' => $this->andres->id, 'estado' => 'abierto', 'inicio_turno' => '2026-11-01 07:10:00']);
    $admin  = Turno::create(['usuario_id' => F::usuario('admin', 'Mario')->id, 'estado' => 'abierto', 'inicio_turno' => '2026-10-31 09:00:00']);

    $this->artisan('turnos:cortar-dia');

    expect($hoy->fresh()->estado)->toBe('abierto');
    expect($admin->fresh()->estado)->toBe('abierto');
    expect($this->noche->fresh()->estado)->toBe('cerrado');
});

test('si el de la mañana inicia sesión, el turno de la noche termina a las 07:00, no a esa hora', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-01 07:38:00', 'America/Lima'));

    event(new \Illuminate\Auth\Events\Login('web', $this->andres, false));

    expect(Carbon::parse($this->noche->fresh()->fin_turno)->format('H:i'))->toBe('07:00');
    expect(Turno::where('usuario_id', $this->andres->id)->where('estado', 'abierto')->exists())->toBeTrue();
});

test('la mañana arranca de cero: Mi turno del siguiente no trae lo de la noche', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-01 09:00:05', 'America/Lima'));
    $this->artisan('turnos:cortar-dia');
    Carbon::setTestNow(Carbon::parse('2026-11-01 09:40:00', 'America/Lima'));
    Turno::create(['usuario_id' => $this->andres->id, 'estado' => 'abierto', 'inicio_turno' => '2026-11-01 07:38:00']);

    $res = $this->actingAs($this->andres)->get(route('turno.mi'))->assertOk();

    expect((float) $res->viewData('ingresosEfectivo'))->toBe(0.0);
    expect($res->viewData('movimientos')['movimientos'])->toHaveCount(0);
});

test('el de la noche todavía puede mandar su conteo después del corte', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-01 09:00:05', 'America/Lima'));
    $this->artisan('turnos:cortar-dia');
    Carbon::setTestNow(Carbon::parse('2026-11-01 09:20:00', 'America/Lima'));

    $this->actingAs($this->rosa)->post(route('turno.cerrar'), [
        'efectivo_anterior' => 90, 'efectivo_caja_tienda' => 0,
        'check_conteo' => 1, 'check_gastos' => 1, 'check_habitaciones' => 1, 'check_pendientes' => 1,
    ])->assertRedirect(route('turno.reporte', $this->noche));

    $t = $this->noche->fresh();
    expect($t->cerrado_manual)->toBeTrue();
    expect((float) $t->efectivo_esperado_cierre)->toBe(90.0);
    expect(Carbon::parse($t->fin_turno)->format('H:i'))->toBe('07:00', 'el corte se respeta: el conteo no mueve la hora de fin');
});

test('Mi turno avisa cuando el turno abierto cruzó las 07:00', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-01 08:00:00', 'America/Lima'));

    $this->actingAs($this->rosa)->get(route('turno.mi'))->assertOk()
        ->assertSee('empezó antes del cambio de día (07:00) y sigue abierto');
});

/* ── Caso real 03/11: Andrés entró a las 06:59 y el corte le cerró el turno a las 07:00 ── */

test('el corte no toca al recepcionista de la mañana que entró minutos antes de las 07:00', function () {
    $temprano = Turno::create(['usuario_id' => $this->andres->id, 'estado' => 'abierto', 'inicio_turno' => '2026-11-01 06:59:21']);
    Carbon::setTestNow(Carbon::parse('2026-11-01 09:00:05', 'America/Lima'));

    $this->artisan('turnos:cortar-dia')->assertSuccessful();

    expect($temprano->fresh()->estado)->toBe('abierto');
    expect($this->noche->fresh()->estado)->toBe('cerrado');
});

test('iniciar sesión a las 06:59 y de nuevo a las 09:00 conserva el mismo turno', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-01 06:59:21', 'America/Lima'));
    event(new \Illuminate\Auth\Events\Login('web', $this->andres, false));
    $t = Turno::where('usuario_id', $this->andres->id)->where('estado', 'abierto')->firstOrFail();

    Carbon::setTestNow(Carbon::parse('2026-11-01 09:40:00', 'America/Lima'));
    event(new \Illuminate\Auth\Events\Login('web', $this->andres, false));

    expect($t->fresh()->estado)->toBe('abierto');
    expect(Turno::where('usuario_id', $this->andres->id)->where('estado', 'abierto')->count())->toBe(1);
});

test('si a alguien le cortaron el turno y sigue trabajando, Mi turno le abre uno desde las 07:00', function () {
    // Turno cortado a las 07:00 (así quedó Andrés el 03/11 con el código anterior).
    Turno::create(['usuario_id' => $this->andres->id, 'estado' => 'cerrado', 'cerrado_manual' => false,
        'inicio_turno' => '2026-11-01 06:59:21', 'fin_turno' => '2026-11-01 07:00:00']);
    $this->noche->update(['estado' => 'cerrado', 'cerrado_manual' => false, 'fin_turno' => '2026-11-01 07:00:00']);
    Carbon::setTestNow(Carbon::parse('2026-11-01 10:46:00', 'America/Lima'));
    $e = F::estancia($this->hab, ['recepcionista_id' => $this->andres->id]);
    Pago::create(['estancia_id' => $e->id, 'recepcionista_id' => $this->andres->id, 'metodo_pago' => 'efectivo', 'monto' => 100]);

    $res = $this->actingAs($this->andres)->get(route('turno.mi'))->assertOk();

    $nuevo = Turno::where('usuario_id', $this->andres->id)->where('estado', 'abierto')->first();
    expect($nuevo)->not->toBeNull();
    expect(Carbon::parse($nuevo->inicio_turno)->format('Y-m-d H:i'))->toBe('2026-11-01 07:00');
    expect((float) $res->viewData('ingresosEfectivo'))->toBe(100.0, 'lo cobrado desde las 07:00 cae en su turno');
});

test('no se reabre si ya hay otro recepcionista con turno abierto', function () {
    Turno::create(['usuario_id' => $this->andres->id, 'estado' => 'cerrado', 'cerrado_manual' => false,
        'inicio_turno' => '2026-11-01 06:59:21', 'fin_turno' => '2026-11-01 07:00:00']);
    $this->noche->update(['estado' => 'cerrado', 'cerrado_manual' => false, 'fin_turno' => '2026-11-01 07:00:00']);
    Turno::create(['usuario_id' => $this->rosa->id, 'estado' => 'abierto', 'inicio_turno' => '2026-11-01 13:19:00']);
    Carbon::setTestNow(Carbon::parse('2026-11-01 14:00:00', 'America/Lima'));

    $this->actingAs($this->andres)->get(route('turno.mi'))->assertOk();

    expect(Turno::where('usuario_id', $this->andres->id)->where('estado', 'abierto')->exists())->toBeFalse();
});

/* ── Caso real 22/11: a Jorge el corte le cerró el turno a las 07:00:03 y ya no pudo cerrarlo él ── */

test('a las 07:00 el turno de la noche sigue abierto: tiene hasta las 09:00 para cerrarlo él', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-01 07:00:05', 'America/Lima'));
    $this->artisan('turnos:cortar-dia')->assertSuccessful();
    expect($this->noche->fresh()->estado)->toBe('abierto');

    // Vuelve a iniciar sesión a las 07:10: sigue siendo su turno, no uno nuevo.
    Carbon::setTestNow(Carbon::parse('2026-11-01 07:10:00', 'America/Lima'));
    event(new \Illuminate\Auth\Events\Login('web', $this->rosa, false));
    expect(Turno::where('usuario_id', $this->rosa->id)->count())->toBe(1);

    // Cobra algo a las 07:12 y cierra a las 07:15 con su conteo: todo entra en su turno.
    Carbon::setTestNow(Carbon::parse('2026-11-01 07:12:00', 'America/Lima'));
    $e = F::estancia($this->hab, ['recepcionista_id' => $this->rosa->id]);
    Pago::create(['estancia_id' => $e->id, 'recepcionista_id' => $this->rosa->id, 'metodo_pago' => 'efectivo', 'monto' => 40]);
    Carbon::setTestNow(Carbon::parse('2026-11-01 07:15:00', 'America/Lima'));

    $this->actingAs($this->rosa)->get(route('turno.mi'))->assertOk()->assertSee('Fin turno')->assertSee('tienes hasta las 09:00');
    $this->post(route('turno.cerrar'), [
        'efectivo_anterior' => 130, 'efectivo_caja_tienda' => 0, 'proximo_recepcionista_id' => $this->andres->id,
        'check_conteo' => 1, 'check_gastos' => 1, 'check_habitaciones' => 1, 'check_pendientes' => 1,
    ])->assertRedirect(route('turno.reporte', $this->noche));

    $t = $this->noche->fresh();
    expect($t->cerrado_manual)->toBeTrue()
        ->and((float) $t->efectivo_esperado_cierre)->toBe(130.0)
        ->and(Carbon::parse($t->fin_turno)->format('H:i'))->toBe('07:15');

    // El de la mañana arranca de cero: lo de la noche queda guardado para administración.
    $manana = Turno::where('usuario_id', $this->andres->id)->where('estado', 'abierto')->firstOrFail();
    $arr = app(\App\Services\MovimientosDinero::class)->arranque(Carbon::parse($manana->inicio_turno), $manana->id);
    expect($arr['recibido'])->toBe(0.0)->and($arr['guardado'])->toBe(130.0);
});

test('si el sistema le cerró el turno, Mi turno le muestra ese turno y le deja contarlo', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-01 09:00:05', 'America/Lima'));
    $this->artisan('turnos:cortar-dia');
    Carbon::setTestNow(Carbon::parse('2026-11-01 09:30:00', 'America/Lima'));

    $res = $this->actingAs($this->rosa)->get(route('turno.mi'))->assertOk()
        ->assertSee('El sistema cerró tu turno a las 07:00 sin que contaras la caja')
        ->assertSee('Contar caja y cerrar turno');

    expect($res->viewData('pendiente')->id)->toBe($this->noche->id)
        ->and((float) $res->viewData('efectivoEsperado'))->toBe(90.0);

    // Una vez contado ya no queda pendiente.
    $this->post(route('turno.cerrar'), [
        'efectivo_anterior' => 90, 'efectivo_caja_tienda' => 0,
        'check_conteo' => 1, 'check_gastos' => 1, 'check_habitaciones' => 1, 'check_pendientes' => 1,
    ])->assertRedirect(route('turno.reporte', $this->noche));
    expect(Turno::pendienteDeConteo($this->rosa))->toBeNull();
});

test('un recepcionista sin turno abierto puede empezar uno desde Mi turno', function () {
    $this->noche->update(['estado' => 'cerrado', 'cerrado_manual' => true, 'fin_turno' => '2026-11-01 06:50:00']);
    Carbon::setTestNow(Carbon::parse('2026-11-01 20:30:00', 'America/Lima'));

    $this->actingAs($this->rosa)->get(route('turno.mi'))->assertOk()->assertSee('No tienes un turno abierto');
    $this->post(route('turno.iniciar'))->assertRedirect();

    $nuevo = Turno::where('usuario_id', $this->rosa->id)->where('estado', 'abierto')->firstOrFail();
    expect($nuevo->turno_tipo)->toBe('noche');
    $this->get(route('turno.mi'))->assertOk()->assertDontSee('No tienes un turno abierto');
});

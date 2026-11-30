<?php

use App\Models\Estancia;
use App\Models\Turno;
use App\Services\ReservaLifecycle;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * Un adelanto de reserva es plata que entra a caja en el momento en que se
 * cobra, en el turno de quien lo cobra. «Mi turno» ya lo sumaba, pero el
 * reporte de fin de turno y el resumen del día no leían los adelantos, así
 * que el cierre esperaba menos efectivo del que había en el cajón.
 *
 * Cuando la reserva hace check-in, los adelantos se reproducen en la estancia
 * como pagos fuera de caja: el turno del check-in no debe volver a sumarlos.
 */
beforeEach(function () {
    $this->recep = F::usuario('recepcionista', 'Andrés');
    $this->hab   = F::habitacion('estandar', 80, 100, ['numero' => '304']);
});

afterEach(fn () => Carbon::setTestNow());

function turnoCerrado($usuario, string $desde, string $hasta): Turno
{
    return Turno::create([
        'usuario_id'   => $usuario->id,
        'inicio_turno' => Carbon::parse($desde),
        'fin_turno'    => Carbon::parse($hasta),
        'estado'       => 'cerrado',
    ]);
}

test('el adelanto cobrado en el turno suma en el cierre de ese turno', function () {
    Carbon::setTestNow(Carbon::parse('2026-10-02 09:08:00', 'America/Lima'));
    $r = F::reserva(['fecha_llegada' => '2026-10-05', 'total' => 240]);
    app(ReservaLifecycle::class)->agregarAbono($r, 240, 'efectivo', null, $this->recep);
    Carbon::setTestNow(Carbon::parse('2026-10-02 15:00:00', 'America/Lima'));

    $turno = turnoCerrado($this->recep, '2026-10-02 07:00:00', '2026-10-02 14:00:00');

    $res = $this->actingAs($this->recep)->get(route('turno.reporte', $turno))->assertOk()
        ->assertSee('Incluye adelantos de reservas', false)
        ->assertSee($r->codigo);

    expect((float) $res->viewData('hotelEfectivo'))->toBe(240.0);
    expect((float) $res->viewData('ingresoBruto'))->toBe(240.0);
    expect((float) $res->viewData('efectivoTurno'))->toBe(240.0, 'es lo que hay en el cajón');
    expect((float) $res->viewData('adelantosTotal'))->toBe(240.0);
    expect($res->viewData('transacciones')->pluck('obs')->implode(' '))->toContain('Adelanto');
});

test('los adelantos por Yape suman en Yape, no en efectivo', function () {
    Carbon::setTestNow(Carbon::parse('2026-10-04 14:54:00', 'America/Lima'));
    $r = F::reserva(['fecha_llegada' => '2026-10-06', 'total' => 80]);
    app(ReservaLifecycle::class)->agregarAbono($r, 40, 'yape_plin', null, $this->recep);
    Carbon::setTestNow(Carbon::parse('2026-10-04 20:00:00', 'America/Lima'));

    $turno = turnoCerrado($this->recep, '2026-10-04 14:00:00', '2026-10-04 19:00:00');
    $res = $this->actingAs($this->recep)->get(route('turno.reporte', $turno))->assertOk();

    expect((float) $res->viewData('hotelYape'))->toBe(40.0);
    expect((float) $res->viewData('hotelEfectivo'))->toBe(0.0);
    expect((float) $res->viewData('efectivoTurno'))->toBe(0.0);
});

test('el adelanto no se vuelve a sumar en el turno del check-in', function () {
    $otro = F::usuario('recepcionista', 'Jorge');

    // Día 1, turno de Andrés: cobra S/40 de adelanto.
    Carbon::setTestNow(Carbon::parse('2026-10-07 11:46:00', 'America/Lima'));
    $r = F::reserva(['fecha_llegada' => '2026-10-08', 'hora_llegada' => '14:00:00', 'total' => 80]);
    app(ReservaLifecycle::class)->agregarAbono($r, 40, 'yape_plin', null, $this->recep);
    $turnoAbono = turnoCerrado($this->recep, '2026-10-07 07:00:00', '2026-10-07 14:00:00');

    // Día 2, turno de Jorge: hace el check-in y cobra el saldo de S/40.
    Carbon::setTestNow(Carbon::parse('2026-10-08 14:10:00', 'America/Lima'));
    $this->actingAs($otro)->post(route('reservas.convertirCheckin', $r), [
        'habitacion_id' => $this->hab->id, 'tipo_llegada' => 'walkin',
        'pago_ahora' => 40, 'metodo_pago_ahora' => 'efectivo',
    ])->assertRedirect();
    $turnoCheckin = turnoCerrado($otro, '2026-10-08 14:00:00', '2026-10-08 19:00:00');
    Carbon::setTestNow(Carbon::parse('2026-10-08 20:00:00', 'America/Lima'));

    $resAbono   = $this->actingAs($this->recep)->get(route('turno.reporte', $turnoAbono))->assertOk();
    $resCheckin = $this->actingAs($otro)->get(route('turno.reporte', $turnoCheckin))->assertOk();

    expect((float) $resAbono->viewData('ingresoBruto'))->toBe(40.0);
    expect((float) $resCheckin->viewData('ingresoBruto'))->toBe(40.0, 'solo el saldo, el adelanto ya se contó');

    // Y la estancia, como cuenta del huésped, sí muestra los S/80 pagados.
    $e = Estancia::find($r->fresh()->estancia_id);
    expect((float) $e->monto_cancelado)->toBe(80.0);
});

test('el resumen del día suma los adelantos cobrados ese día', function () {
    Carbon::setTestNow(Carbon::parse('2026-10-02 09:08:00', 'America/Lima'));
    $r = F::reserva(['fecha_llegada' => '2026-10-05', 'total' => 240]);
    app(ReservaLifecycle::class)->agregarAbono($r, 240, 'efectivo', null, $this->recep);
    Carbon::setTestNow(Carbon::parse('2026-10-02 15:00:00', 'America/Lima'));

    turnoCerrado($this->recep, '2026-10-02 07:00:00', '2026-10-02 14:00:00');

    $res = $this->actingAs(F::usuario('admin'))->get(route('turno.resumenDia', '2026-10-02'))->assertOk();
    $resumen  = $res->viewData('resumen');
    $detalles = $res->viewData('detallesTurnos');

    expect((float) $resumen['hotel_efectivo'])->toBe(240.0);
    expect((float) $resumen['ingreso_bruto'])->toBe(240.0);
    expect((float) $detalles->first()['ingreso_bruto'])->toBe(240.0, 'el desglose por turno cuadra con el total');
});

test('una devolución de adelanto sale como gasto y el neto queda en cero', function () {
    Carbon::setTestNow(Carbon::parse('2026-10-02 09:00:00', 'America/Lima'));
    $r = F::reserva(['fecha_llegada' => '2026-10-05', 'total' => 80]);
    app(ReservaLifecycle::class)->agregarAbono($r, 80, 'efectivo', null, $this->recep);
    Carbon::setTestNow(Carbon::parse('2026-10-02 10:00:00', 'America/Lima'));
    app(ReservaLifecycle::class)->cancelar($r->fresh(), false, $this->recep, 'cambio de planes');
    Carbon::setTestNow(Carbon::parse('2026-10-02 15:00:00', 'America/Lima'));

    $turno = turnoCerrado($this->recep, '2026-10-02 07:00:00', '2026-10-02 14:00:00');
    $res = $this->actingAs($this->recep)->get(route('turno.reporte', $turno))->assertOk();

    expect((float) $res->viewData('ingresoBruto'))->toBe(80.0);
    expect((float) $res->viewData('gastosEfectivo'))->toBe(80.0);
    expect((float) $res->viewData('efectivoTurno'))->toBe(0.0);
});

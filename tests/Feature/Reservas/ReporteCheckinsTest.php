<?php

use App\Models\Estancia;
use App\Models\Pago;
use App\Services\ReservaLifecycle;
use Tests\Support\ReservaFixtures as F;

beforeEach(function () {
    $this->user = F::usuario();
    $this->hab  = F::habitacion();
});

/**
 * Caso real: la reserva #78 de Eva Paredes. S/40 de adelanto dos días antes,
 * S/40 más el mismo día del check-in y S/20 de saldo al llegar. El detalle del
 * día mostraba S/100 y la columna «Walkin» del resumen mostraba S/20, porque
 * los pagos que reproducen el adelanto están fuera del alcance de caja.
 */
test('la columna del tipo muestra lo que entró en caja hoy y, aparte, lo pagado antes', function () {
    $reserva = F::reserva(['fecha_llegada' => today()->toDateString(), 'total' => 100]);

    // Adelanto cobrado hace dos días.
    Carbon\Carbon::setTestNow(now()->subDays(2));
    app(ReservaLifecycle::class)->agregarAbono($reserva, 40, 'yape_plin', null, $this->user);
    Carbon\Carbon::setTestNow();

    // Segundo adelanto, hoy, poco antes del check-in.
    app(ReservaLifecycle::class)->agregarAbono($reserva->fresh(), 40, 'efectivo', null, $this->user);

    $this->actingAs($this->user)->post(route('estancias.store'), [
        'tipo_llegada' => 'walkin', 'nombre' => 'Eva Paredes Soto', 'numero_documento' => '44556677',
        'habitacion_id' => $this->hab->id, 'num_huespedes' => 1, 'noches' => 1,
        'checkout_fecha' => today()->addDay()->toDateString(), 'checkout_hora' => '12:00',
        'metodo_pago' => 'efectivo', 'monto_cancelado' => 20, 'nacionalidad' => 'Peruana',
        'reserva_id' => $reserva->id,
    ])->assertRedirect();

    $estancia = Estancia::latest('id')->first();
    expect((float) $estancia->monto_cancelado)->toBe(100.0);

    $hoy = today()->toDateString();
    $res = $this->actingAs($this->user)->get(route('estancias.reporteCheckins', ['desde' => $hoy, 'hasta' => $hoy]));
    $res->assertOk();

    $dia = collect($res->viewData('porDia'))->firstWhere('fecha', $hoy);

    // Walk-in: solo el saldo cobrado al llegar; los dos adelantos (80) van como «pagado antes».
    // Así los tipos suman el bruto: 20 (walk-in) + 40 (reservas de hoy) = 60.
    expect((float) $dia['walkin_bruto'])->toBe(20.0);
    expect((float) $dia['walkin_previo'])->toBe(80.0);
    expect((float) $dia['walkin_bruto'] + (float) $dia['reservas_bruto'])->toBe((float) $dia['bruto']);

    // Caja del día: el adelanto de hoy (S/40) más el saldo cobrado al llegar
    // (S/20). Los S/40 de hace dos días entraron en su propio día.
    expect((float) $dia['bruto'])->toBe(60.0);
    expect((float) $dia['reservas_bruto'])->toBe(40.0);
});

test('una estadía sin reserva cuenta igual en el tipo y en la caja del día', function () {
    $this->actingAs($this->user)->post(route('estancias.store'), [
        'tipo_llegada' => 'walkin', 'nombre' => 'Huésped Directo', 'numero_documento' => '11223344',
        'habitacion_id' => $this->hab->id, 'num_huespedes' => 1, 'noches' => 1,
        'checkout_fecha' => today()->addDay()->toDateString(), 'checkout_hora' => '12:00',
        'metodo_pago' => 'efectivo', 'monto_cancelado' => 80, 'nacionalidad' => 'Peruana',
    ])->assertRedirect();

    $hoy = today()->toDateString();
    $res = $this->actingAs($this->user)->get(route('estancias.reporteCheckins', ['desde' => $hoy, 'hasta' => $hoy]));
    $dia = collect($res->viewData('porDia'))->firstWhere('fecha', $hoy);

    expect((float) $dia['walkin_bruto'])->toBe(80.0);
    expect((float) $dia['bruto'])->toBe(80.0);
});

test('una noche guardada va como pagado antes y no infla la caja del día', function () {
    $noche = app(App\Services\NochesGuardadas::class)->crear([
        'nombre_huesped' => 'Huésped Prueba', 'documento_huesped' => '55667788',
        'monto' => 70, 'motivo' => 'Salió antes y se le guardó la noche',
    ], $this->user);

    $this->actingAs($this->user)->post(route('estancias.store'), [
        'tipo_llegada' => 'walkin', 'nombre' => 'Huésped Prueba', 'numero_documento' => '55667788',
        'habitacion_id' => $this->hab->id, 'num_huespedes' => 1, 'noches' => 1,
        'checkout_fecha' => today()->addDay()->toDateString(), 'checkout_hora' => '12:00',
        'metodo_pago' => 'efectivo', 'monto_cancelado' => 10, 'nacionalidad' => 'Peruana',
        'noche_guardada_id' => $noche->id,
    ])->assertRedirect();

    $hoy = today()->toDateString();
    $res = $this->actingAs($this->user)->get(route('estancias.reporteCheckins', ['desde' => $hoy, 'hasta' => $hoy]));
    $dia = collect($res->viewData('porDia'))->firstWhere('fecha', $hoy);

    expect((float) $dia['walkin_bruto'])->toBe(10.0);  // solo lo cobrado hoy
    expect((float) $dia['walkin_previo'])->toBe(70.0); // la noche guardada
    expect((float) $dia['bruto'])->toBe(10.0);         // solo lo que entró hoy
});

test('el reporte y el detalle del día muestran las reservas hechas ese día en dinero', function () {
    $admin = F::usuario('admin', 'Mario');
    $r1 = F::reserva(['fecha_llegada' => today()->addDays(3)->toDateString(), 'total' => 160, 'nombre_huesped' => 'Diana Vega']);
    app(ReservaLifecycle::class)->agregarAbono($r1, 80, 'yape_plin', null, $this->user);
    F::reserva(['fecha_llegada' => today()->addDays(5)->toDateString(), 'total' => 100, 'nombre_huesped' => 'Sin Abono']);
    F::reserva(['fecha_llegada' => today()->addDays(6)->toDateString(), 'total' => 500, 'estado' => 'cancelada']);

    $hoy = (now()->hour < 7 ? today()->subDay() : today())->toDateString();
    $res = $this->actingAs($admin)->get(route('estancias.reporteCheckins', ['desde' => $hoy, 'hasta' => $hoy]))->assertOk();
    $dia = collect($res->viewData('porDia'))->firstWhere('fecha', $hoy);

    expect($dia['reservas_nuevas'])->toBe(2);            // la cancelada no cuenta
    expect($dia['reservas_valor'])->toBe(260.0);
    expect($dia['reservas_abonado'])->toBe(80.0);
    expect($dia['reservas_por_cobrar'])->toBe(180.0);
    $res->assertSee('reservas hechas');

    $this->get(route('estancias.detalleCheckinsDia', $hoy))->assertOk()
        ->assertSee('Reservas hechas este día')->assertSee('Diana Vega')
        ->assertSee('Adelantos cobrados este día')
        ->assertSee('Resumen del día')->assertSee('Total ingresos')->assertSee('Adelanto de reserva');
});

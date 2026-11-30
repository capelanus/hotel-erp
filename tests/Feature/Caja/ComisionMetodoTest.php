<?php

use App\Models\Gasto;
use App\Models\Taxista;
use App\Models\Turno;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * La comisión del taxista se puede pagar por un medio distinto al que usó el
 * huésped: paga con Yape y al taxista se le da efectivo, o al revés. Antes la
 * comisión no tenía medio de pago y el cierre la descontaba siempre del
 * efectivo: si se le pagaba por Yape, el sistema esperaba en el cajón menos
 * dinero del que había.
 */
beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-13 15:00:00', 'America/Lima'));
    $this->user    = F::usuario('recepcionista', 'Jorge');
    $this->hab     = F::habitacion('estandar', 80, 100, ['numero' => '302', 'precio_taxi' => 100, 'comision_taxi' => 40]);
    $this->taxista = Taxista::create(['empresa_id' => 1, 'nombre' => 'Tomás Castro']);
});

afterEach(fn () => Carbon::setTestNow());

function checkinConTaxi(array $extra = []): array
{
    return array_merge([
        'tipo_llegada' => 'taxi', 'nombre' => 'Julio Peña', 'numero_documento' => '45678912',
        'nacionalidad' => 'Peruana', 'num_huespedes' => 1, 'noches' => 1,
        'checkout_fecha' => '2026-10-14', 'checkout_hora' => '12:00',
        'monto_cancelado' => 100, 'comision_taxi' => 40,
    ], $extra);
}

function turnoDeTony($user): Turno
{
    return Turno::create([
        'usuario_id' => $user->id, 'estado' => 'cerrado',
        'inicio_turno' => '2026-10-13 13:00:00', 'fin_turno' => '2026-10-13 19:00:00',
    ]);
}

test('se registra cómo se le pagó la comisión, aunque el huésped pagara con otro medio', function () {
    $this->actingAs($this->user)->post(route('estancias.store'), checkinConTaxi([
        'habitacion_id' => $this->hab->id, 'metodo_pago' => 'yape_plin',
        'comision_metodo' => 'efectivo', 'taxista_id' => $this->taxista->id,
    ]))->assertRedirect();

    $g = Gasto::where('categoria', 'comision_taxi')->first();
    expect($g->metodo_pago)->toBe('efectivo');
    expect($g->descripcion)->toContain('efectivo');
});

test('si no se indica, la comisión se paga en efectivo, como hasta ahora', function () {
    $this->actingAs($this->user)->post(route('estancias.store'), checkinConTaxi([
        'habitacion_id' => $this->hab->id, 'metodo_pago' => 'efectivo',
    ]))->assertRedirect();

    expect(Gasto::where('categoria', 'comision_taxi')->value('metodo_pago'))->toBe('efectivo');
});

test('si el taxista cobra y se queda la comisión, va por el mismo medio con que entrega el resto', function () {
    // El taxista cobra 100, se queda 40 y entrega 60 por Yape.
    $this->actingAs($this->user)->post(route('estancias.store'), checkinConTaxi([
        'habitacion_id' => $this->hab->id, 'metodo_pago' => 'yape_plin', 'taxista_paga' => 1,
        'comision_metodo' => 'efectivo', 'taxista_id' => $this->taxista->id,
    ]))->assertRedirect();

    expect(Gasto::where('categoria', 'comision_taxi')->value('metodo_pago'))->toBe('yape_plin');
});

test('no se acepta un medio de pago inventado', function () {
    $this->actingAs($this->user)->post(route('estancias.store'), checkinConTaxi([
        'habitacion_id' => $this->hab->id, 'metodo_pago' => 'efectivo', 'comision_metodo' => 'cheque',
    ]))->assertSessionHasErrors('comision_metodo');
});

test('huésped paga con Yape y al taxista se le da efectivo: el cajón baja 40', function () {
    $turno = turnoDeTony($this->user);
    $this->actingAs($this->user)->post(route('estancias.store'), checkinConTaxi([
        'habitacion_id' => $this->hab->id, 'metodo_pago' => 'yape_plin', 'comision_metodo' => 'efectivo',
    ]))->assertRedirect();

    $res = $this->actingAs($this->user)->get(route('turno.reporte', $turno))->assertOk();

    expect((float) $res->viewData('efectivoTurno'))->toBe(-40.0, 'salieron 40 del cajón y no entró efectivo');
    expect((float) $res->viewData('gastosEfectivo'))->toBe(40.0);
    expect((float) $res->viewData('gastosTotal'))->toBe(40.0);
    expect((float) $res->viewData('ingresoNeto'))->toBe(60.0);
});

test('huésped paga en efectivo y al taxista se le paga por Yape: el cajón no baja', function () {
    $turno = turnoDeTony($this->user);
    $this->actingAs($this->user)->post(route('estancias.store'), checkinConTaxi([
        'habitacion_id' => $this->hab->id, 'metodo_pago' => 'efectivo', 'comision_metodo' => 'yape_plin',
    ]))->assertRedirect();

    $res = $this->actingAs($this->user)->get(route('turno.reporte', $turno))->assertOk();

    expect((float) $res->viewData('efectivoTurno'))->toBe(100.0, 'los 100 siguen en el cajón');
    expect((float) $res->viewData('gastosEfectivo'))->toBe(0.0);
    expect((float) $res->viewData('gastosYape'))->toBe(40.0);
    expect((float) $res->viewData('ingresoNeto'))->toBe(60.0, 'el neto sí descuenta la comisión');
    $res->assertSee('por Yape', false);
});

test('mi turno espera en el cajón solo lo que se pagó en efectivo', function () {
    Turno::create(['usuario_id' => $this->user->id, 'estado' => 'abierto', 'inicio_turno' => '2026-10-13 13:00:00']);
    $this->actingAs($this->user)->post(route('estancias.store'), checkinConTaxi([
        'habitacion_id' => $this->hab->id, 'metodo_pago' => 'efectivo', 'comision_metodo' => 'yape_plin',
    ]))->assertRedirect();

    $res = $this->actingAs($this->user)->get(route('turno.mi'))->assertOk();

    expect((float) $res->viewData('efectivoNeto'))->toBe(100.0);
});

test('un gasto manual también puede pagarse por Yape y no sale del cajón', function () {
    $turno = turnoDeTony($this->user);
    $this->actingAs($this->user)->post(route('gastos.store'), [
        'categoria' => 'comision_taxi', 'monto' => 30, 'taxista_id' => $this->taxista->id,
        'metodo_pago' => 'yape_plin', 'descripcion' => 'comisión carrera nocturna',
    ])->assertRedirect();

    expect(Gasto::first()->metodo_pago)->toBe('yape_plin');

    $res = $this->actingAs($this->user)->get(route('turno.reporte', $turno))->assertOk();
    expect((float) $res->viewData('gastosEfectivo'))->toBe(0.0);
    expect((float) $res->viewData('gastosTotal'))->toBe(30.0);
});

test('el resumen del día en check-in descuenta del efectivo solo los gastos en efectivo', function () {
    $this->actingAs($this->user)->post(route('estancias.store'), checkinConTaxi([
        'habitacion_id' => $this->hab->id, 'metodo_pago' => 'efectivo', 'comision_metodo' => 'yape_plin',
    ]))->assertRedirect();

    $res = $this->actingAs($this->user)->get(route('clientes.index'))->assertOk();

    expect((float) $res->viewData('gastosDia'))->toBe(40.0);
    expect((float) $res->viewData('gastosEfectivoDia'))->toBe(0.0);
});

test('la cuenta del taxista muestra cómo se le pagó cada comisión', function () {
    $this->actingAs($this->user)->post(route('estancias.store'), checkinConTaxi([
        'habitacion_id' => $this->hab->id, 'metodo_pago' => 'efectivo',
        'comision_metodo' => 'yape_plin', 'taxista_id' => $this->taxista->id,
    ]))->assertRedirect();

    $this->actingAs(F::usuario('admin'))
        ->get(route('taxistas.comisiones', $this->taxista))
        ->assertOk()->assertSee('Yape');
});

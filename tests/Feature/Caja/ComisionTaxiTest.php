<?php

use App\Models\Estancia;
use App\Models\Gasto;
use App\Models\Pago;
use App\Models\Taxista;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-01 15:00:00', 'America/Lima'));
    $this->user = F::usuario('recepcionista', 'Jorge');
    $this->hab  = F::habitacion('estandar', 80, 100, [
        'numero' => '302', 'precio_taxi' => 100, 'comision_taxi' => 40,
    ]);
    $this->taxista = Taxista::create(['empresa_id' => 1, 'nombre' => 'Tomás Castro']);
});

afterEach(fn () => Carbon::setTestNow());

function checkinTaxi(array $extra = []): array
{
    return array_merge([
        'tipo_llegada'    => 'taxi',
        'nombre'          => 'Julio Peña',
        'numero_documento'=> '45678912',
        'nacionalidad'    => 'Peruana',
        'habitacion_id'   => null, // se rellena en el test
        'num_huespedes'   => 1,
        'noches'          => 1,
        'checkout_fecha'  => '2026-10-02',
        'checkout_hora'   => '12:00',
        'metodo_pago'     => 'efectivo',
    ], $extra);
}

test('cuando el taxista paga se registra el precio completo como ingreso y la comisión como gasto', function () {
    // El huésped paga S/100 al taxista, que se queda 40 y entrega 60 al hotel.
    $this->actingAs($this->user)->post(route('estancias.store'), checkinTaxi([
        'habitacion_id'   => $this->hab->id,
        'monto_cancelado' => 100,          // bruto, como ahora lo pone el formulario
        'comision_taxi'   => 40,
        'taxista_paga'    => 1,
        'taxista_id'      => $this->taxista->id,
    ]))->assertRedirect();

    $e = Estancia::latest('id')->first();

    expect((float) $e->pagos()->sum('monto'))->toBe(100.0, 'el ingreso es lo que pagó el huésped');
    expect((float) $e->comision_taxi)->toBe(40.0);

    $gasto = Gasto::where('categoria', 'comision_taxi')->latest('id')->first();
    expect($gasto)->not->toBeNull();
    expect((float) $gasto->monto)->toBe(40.0);
    expect($gasto->taxista_id)->toBe($this->taxista->id);
    expect($gasto->descripcion)->toContain('302');

    // Lo que debe quedar en caja: 100 cobrados − 40 de comisión = 60
    expect((float) $e->pagos()->sum('monto') - (float) $gasto->monto)->toBe(60.0);
});

test('cuando paga el huésped la comisión también queda registrada como gasto', function () {
    // Antes solo se creaba el gasto si marcaban "el taxista paga", así que la
    // comisión no aparecía en la cuenta del taxista.
    $this->actingAs($this->user)->post(route('estancias.store'), checkinTaxi([
        'habitacion_id'   => $this->hab->id,
        'monto_cancelado' => 100,
        'comision_taxi'   => 40,
        'taxista_id'      => $this->taxista->id,
    ]))->assertRedirect();

    $gasto = Gasto::where('categoria', 'comision_taxi')->latest('id')->first();
    expect($gasto)->not->toBeNull();
    expect((float) $gasto->monto)->toBe(40.0);
    expect($gasto->descripcion)->not->toContain('la retuvo el taxista');
});

test('un check-in que no es de taxi no genera comisión', function () {
    $this->actingAs($this->user)->post(route('estancias.store'), checkinTaxi([
        'tipo_llegada'    => 'walkin',
        'habitacion_id'   => $this->hab->id,
        'monto_cancelado' => 100,
        'comision_taxi'   => 40,
    ]))->assertRedirect();

    expect(Gasto::where('categoria', 'comision_taxi')->count())->toBe(0);
});

test('el reporte de turno ya no descuenta la comisión dos veces', function () {
    $turno = \App\Models\Turno::create([
        'usuario_id' => $this->user->id,
        'inicio_turno' => Carbon::parse('2026-10-01 14:00:00'),
        'fin_turno' => Carbon::parse('2026-10-01 22:00:00'),
        'estado' => 'cerrado',
    ]);

    $this->actingAs($this->user)->post(route('estancias.store'), checkinTaxi([
        'habitacion_id'   => $this->hab->id,
        'monto_cancelado' => 100,
        'comision_taxi'   => 40,
        'taxista_paga'    => 1,
        'taxista_id'      => $this->taxista->id,
    ]))->assertRedirect();

    $res = $this->actingAs($this->user)->get(route('turno.reporte', $turno))->assertOk();

    // bruto 100 − gastos 40 = 60 (la comisión se resta UNA vez, dentro de gastos)
    expect($res->viewData('ingresoBruto'))->toBe(100.0);
    expect((float) $res->viewData('gastosEfectivo'))->toBe(40.0);
    expect((float) $res->viewData('ingresoNeto'))->toBe(60.0);
    expect((float) $res->viewData('efectivoTurno'))->toBe(60.0);
    // Y se sigue mostrando como referencia
    expect((float) $res->viewData('comisionesTotal'))->toBe(40.0);
});

test('el neto del turno y el del día hotelero coinciden con un solo turno', function () {
    $turno = \App\Models\Turno::create([
        'usuario_id' => $this->user->id,
        'inicio_turno' => Carbon::parse('2026-10-01 08:00:00'),
        'fin_turno' => Carbon::parse('2026-10-01 20:00:00'),
        'estado' => 'cerrado',
    ]);

    $this->actingAs($this->user)->post(route('estancias.store'), checkinTaxi([
        'habitacion_id'   => $this->hab->id,
        'monto_cancelado' => 100,
        'comision_taxi'   => 40,
        'taxista_paga'    => 1,
        'taxista_id'      => $this->taxista->id,
    ]))->assertRedirect();

    // El resumen del día solo lo ve un admin (o con la clave de check-ins)
    $res = $this->actingAs(F::usuario('admin'))->get(route('turno.resumenDia', '2026-10-01'))->assertOk();
    $resumen = $res->viewData('resumen');

    expect((float) $resumen['ingreso_bruto'])->toBe(100.0);
    expect((float) $resumen['gastos'])->toBe(40.0);
    expect((float) $resumen['ingreso_neto'])->toBe(60.0);
});

test('no se aceptan cobros simbólicos como S/ 0.01', function () {
    $this->actingAs($this->user)->post(route('estancias.store'), checkinTaxi([
        'tipo_llegada'    => 'horas',
        'habitacion_id'   => $this->hab->id,
        'monto_cancelado' => 0.01,
    ]))->assertSessionHasErrors('monto_cancelado');

    expect(Estancia::count())->toBe(0);
});

test('un cobro de cero sigue permitido (cortesía o pago posterior)', function () {
    $this->actingAs($this->user)->post(route('estancias.store'), checkinTaxi([
        'habitacion_id'   => $this->hab->id,
        'monto_cancelado' => 0,
    ]))->assertRedirect()->assertSessionHasNoErrors();

    expect(Estancia::count())->toBe(1);
    expect(Pago::withoutGlobalScopes()->count())->toBe(0);
});

test('eliminar un pago exige motivo y lo deja en el historial', function () {
    $hab = $this->hab;
    $estancia = F::estancia($hab, ['tipo_llegada' => 'walkin']);
    $pago = Pago::create([
        'estancia_id' => $estancia->id, 'recepcionista_id' => $this->user->id,
        'metodo_pago' => 'efectivo', 'monto' => 50,
    ]);

    $this->actingAs($this->user)
        ->delete(route('estancias.pagos.destroy', [$estancia, $pago]))
        ->assertSessionHasErrors('motivo');
    expect(Pago::withoutGlobalScopes()->find($pago->id))->not->toBeNull();

    $this->actingAs($this->user)
        ->delete(route('estancias.pagos.destroy', [$estancia, $pago]), ['motivo' => 'Se cobró dos veces por error'])
        ->assertRedirect();

    expect(Pago::withoutGlobalScopes()->find($pago->id))->toBeNull();
    $log = \App\Models\Historial::where('accion', 'pago_eliminado')->latest('id')->first();
    expect($log->detalle)->toContain('Se cobró dos veces por error');
    expect($log->usuario_id)->toBe($this->user->id);
});

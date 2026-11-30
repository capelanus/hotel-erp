<?php

use App\Models\AbonoReserva;
use App\Models\Estancia;
use App\Models\Pago;
use App\Models\Reserva;
use App\Models\ReservaTransicion;
use Tests\Support\ReservaFixtures as F;

function rcDatos(array $extra = []): array
{
    return array_merge([
        'nombre_huesped'   => 'Inés Navarro',
        'telefono_huesped' => '999 888 777',
        'num_pax'          => 2,
        'tipo_habitacion'  => 'estandar',
        'origen'           => 'whatsapp',
        'fecha_llegada'    => today()->addDays(3)->toDateString(),
        'hora_llegada'     => '13:00',
        'noches'           => 2,
        'precio_noche'     => 80,
        'total'            => 160,
        'adelanto'         => 0,
    ], $extra);
}

beforeEach(function () {
    $this->user = F::usuario();
    F::habitacion();
});

test('crear una reserva exige teléfono, tipo y origen', function () {
    $this->actingAs($this->user)
        ->post(route('reservas.store'), rcDatos(['telefono_huesped' => '', 'tipo_habitacion' => '', 'origen' => '']))
        ->assertSessionHasErrors(['telefono_huesped', 'tipo_habitacion', 'origen']);

    expect(Reserva::count())->toBe(0);
});

test('un teléfono inválido se rechaza y uno válido se guarda en E.164', function () {
    $this->actingAs($this->user)
        ->post(route('reservas.store'), rcDatos(['telefono_huesped' => '12']))
        ->assertSessionHasErrors('telefono_huesped');

    $this->actingAs($this->user)
        ->post(route('reservas.store'), rcDatos())
        ->assertRedirect();

    $r = Reserva::first();
    expect($r->telefono_huesped)->toBe('+51999888777');
    expect($r->estado)->toBe('solicitada');
    expect($r->origen)->toBe('whatsapp');
    expect($r->fecha_limite_adelanto)->not->toBeNull();
    expect(ReservaTransicion::where('reserva_id', $r->id)->count())->toBe(1);
});

test('con adelanto la reserva nace confirmada con su abono', function () {
    $this->actingAs($this->user)
        ->post(route('reservas.store'), rcDatos(['adelanto' => 40, 'metodo_adelanto' => 'yape']))
        ->assertRedirect();

    $r = Reserva::first();
    expect($r->estado)->toBe('confirmada');
    expect((float) $r->adelanto)->toBe(40.0);
    expect((float) AbonoReserva::where('reserva_id', $r->id)->sum('monto'))->toBe(40.0);
    expect($r->fecha_limite_adelanto)->toBeNull();
});

test('una fecha absurda exige confirmación explícita', function () {
    $this->actingAs($this->user)
        ->post(route('reservas.store'), rcDatos(['fecha_llegada' => '2030-01-01']))
        ->assertSessionHasErrors('fecha_llegada')
        ->assertSessionHas('confirmar_fecha_requerida');
    expect(Reserva::count())->toBe(0);

    $this->actingAs($this->user)
        ->post(route('reservas.store'), rcDatos(['fecha_llegada' => '2030-01-01', 'confirmar_fecha' => 1]))
        ->assertRedirect();
    expect(Reserva::count())->toBe(1);
});

test('un duplicado exige confirmación explícita', function () {
    // Dos habitaciones: así el freno que se prueba aquí es el de duplicados,
    // no el de sobreventa (que tiene su propio test).
    F::habitacion('estandar', 80, 100, ['numero' => '202']);
    F::reserva(['telefono_huesped' => '+51999888777', 'fecha_llegada' => today()->addDays(3)->toDateString(), 'noches' => 2]);

    $this->actingAs($this->user)
        ->post(route('reservas.store'), rcDatos())
        ->assertSessionHasErrors('duplicado')
        ->assertSessionHas('duplicados');
    expect(Reserva::count())->toBe(1);

    $this->actingAs($this->user)
        ->post(route('reservas.store'), rcDatos(['confirmar_duplicado' => 1]))
        ->assertRedirect();
    expect(Reserva::count())->toBe(2);
});

test('editar no cambia el estado ni el adelanto', function () {
    $r = F::reserva(['estado' => 'confirmada', 'adelanto' => 40]);

    $this->actingAs($this->user)
        ->put(route('reservas.update', $r), [
            'nombre_huesped' => 'Nombre Nuevo', 'telefono_huesped' => '+51900000000', 'num_pax' => 3,
            'tipo_habitacion' => 'estandar', 'origen' => 'llamada', 'precio_noche' => 90, 'total' => 180,
            'adelanto' => 0, 'estado' => 'cancelada_sin_cargo',
        ])->assertRedirect();

    $r->refresh();
    expect($r->nombre_huesped)->toBe('Nombre Nuevo');
    expect($r->estado)->toBe('confirmada');
    expect((float) $r->adelanto)->toBe(40.0);
});

test('convertir a check-in crea la estancia vinculada con los abonos aplicados', function () {
    $hab = \App\Models\Habitacion::first();
    $r   = F::reserva(['total' => 160]);
    app(\App\Services\ReservaLifecycle::class)->agregarAbono($r, 40, 'yape_plin', null, $this->user);

    $this->actingAs($this->user)
        ->post(route('reservas.convertirCheckin', $r), [
            'habitacion_id' => $hab->id, 'tipo_llegada' => 'booking',
            'pago_ahora' => 120, 'metodo_pago_ahora' => 'efectivo',
        ])->assertRedirect(route('habitaciones.checkout'));

    $r->refresh();
    $e = Estancia::find($r->estancia_id);
    expect($r->estado)->toBe('llego');
    expect($e)->not->toBeNull();
    expect($e->reserva_id)->toBe($r->id);
    expect((float) $e->monto_cancelado)->toBe(160.0);
    expect($e->monto_deuda)->toBeNull();
    expect((float) Pago::where('estancia_id', $e->id)->sum('monto'))->toBe(120.0); // caja
    expect((float) $e->pagos()->sum('monto'))->toBe(160.0);                            // cuenta huésped
    expect($hab->fresh()->estado)->toBe('ocupada');
    expect($e->cliente->nombre)->toBe('Huésped Prueba');
});

test('cancelar con y sin cargo desde el controlador', function () {
    $r1 = F::reserva();
    $r2 = F::reserva();

    $this->actingAs($this->user)->delete(route('reservas.cancelar', $r1), ['con_cargo' => 1, 'motivo' => 'tarde'])->assertRedirect();
    $this->actingAs($this->user)->delete(route('reservas.cancelar', $r2), ['con_cargo' => 0])->assertRedirect();

    expect($r1->fresh()->estado)->toBe('cancelada_con_cargo');
    expect($r2->fresh()->estado)->toBe('cancelada_sin_cargo');
});

test('el check-in normal con reserva_id vincula y aplica abonos; ignorarla deja rastro', function () {
    $hab = \App\Models\Habitacion::first();
    $r   = F::reserva(['fecha_llegada' => today()->toDateString(), 'total' => 160]);
    app(\App\Services\ReservaLifecycle::class)->agregarAbono($r, 40, 'efectivo', null, $this->user);

    $datos = [
        'tipo_llegada' => 'walkin', 'nombre' => 'Huésped Prueba', 'numero_documento' => '11223344',
        'habitacion_id' => $hab->id, 'num_huespedes' => 2, 'noches' => 2,
        'checkout_fecha' => today()->addDays(2)->toDateString(), 'checkout_hora' => '12:00',
        'metodo_pago' => 'efectivo', 'monto_cancelado' => 120, 'nacionalidad' => 'Peruana',
    ];

    $this->actingAs($this->user)->post(route('estancias.store'), $datos + ['reserva_id' => $r->id])->assertRedirect();

    $r->refresh();
    $e = Estancia::latest('id')->first();
    expect($r->estado)->toBe('llego');
    expect($e->reserva_id)->toBe($r->id);
    expect((float) $e->monto_cancelado)->toBe(160.0);

    // segunda reserva ignorada
    $hab2 = F::habitacion('estandar', 80, 100, ['numero' => '999']);
    $r2   = F::reserva(['fecha_llegada' => today()->toDateString()]);
    $this->actingAs($this->user)->post(route('estancias.store'), array_merge($datos, [
        'habitacion_id' => $hab2->id, 'numero_documento' => '55667788', 'reserva_ignorada_id' => $r2->id,
    ]))->assertRedirect();

    $r2->refresh();
    expect($r2->estado)->toBe('solicitada');
    expect($r2->seguimientos->first()->nota)->toContain('SIN vincular');
    expect($r2->seguimientos->first()->nota)->toContain($this->user->nombre);
});

test('un check-in con reserva_id de una reserva ya cerrada se rechaza antes de crear nada', function () {
    $hab = \App\Models\Habitacion::first();
    $r   = F::reserva(['estado' => 'llego']);

    $this->actingAs($this->user)->post(route('estancias.store'), [
        'tipo_llegada' => 'walkin', 'nombre' => 'Huésped Prueba', 'numero_documento' => '11223344',
        'habitacion_id' => $hab->id, 'num_huespedes' => 1,
        'checkout_fecha' => today()->addDay()->toDateString(), 'checkout_hora' => '12:00',
        'metodo_pago' => 'efectivo', 'monto_cancelado' => 80, 'reserva_id' => $r->id,
    ])->assertSessionHasErrors('reserva_id');

    expect(Estancia::count())->toBe(0);
});

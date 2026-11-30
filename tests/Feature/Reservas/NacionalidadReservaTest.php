<?php

use App\Models\Cliente;
use App\Models\Estancia;
use App\Models\Habitacion;
use App\Models\Reserva;
use Tests\Support\ReservaFixtures as F;

/*
 * La nacionalidad se anota desde la reserva y llega sola al cliente cuando
 * se hace el check-in; lo que ya sabemos de un huésped se rellena por su
 * documento.
 */

beforeEach(function () {
    $this->user = F::usuario();
    $this->hab  = F::habitacion();
});

function nrDatos(array $extra = []): array
{
    return array_merge([
        'nombre_huesped' => 'Camila Rojas', 'telefono_huesped' => '999888777', 'num_pax' => 2,
        'tipo_habitacion' => 'estandar', 'origen' => 'whatsapp',
        'fecha_llegada' => today()->addDays(3)->toDateString(), 'hora_llegada' => '14:00',
        'noches' => 2, 'precio_noche' => 80, 'total' => 160,
    ], $extra);
}

test('la reserva guarda la nacionalidad del huésped', function () {
    $this->actingAs($this->user)
        ->post(route('reservas.store'), nrDatos(['documento_huesped' => 'ab123456', 'nacionalidad_huesped' => 'Chilena']))
        ->assertRedirect();

    $r = Reserva::first();
    expect($r->nacionalidad_huesped)->toBe('Chilena');
    expect($r->documento_huesped)->toBe('AB123456');

    $this->actingAs($this->user)->get(route('reservas.show', $r))->assertOk()->assertSee('Chilena');
});

test('una nacionalidad que no está en la lista se rechaza', function () {
    $this->actingAs($this->user)
        ->post(route('reservas.store'), nrDatos(['nacionalidad_huesped' => 'Marciana']))
        ->assertSessionHasErrors('nacionalidad_huesped');
});

test('la nacionalidad se puede corregir al editar la reserva', function () {
    $r = F::reserva();

    $this->actingAs($this->user)->put(route('reservas.update', $r), [
        'nombre_huesped' => $r->nombre_huesped, 'telefono_huesped' => $r->telefono_huesped,
        'num_pax' => 2, 'tipo_habitacion' => 'estandar', 'origen' => 'whatsapp',
        'precio_noche' => 80, 'total' => 160, 'nacionalidad_huesped' => 'Argentina',
    ])->assertRedirect();

    expect($r->fresh()->nacionalidad_huesped)->toBe('Argentina');
});

test('buscar por documento devuelve lo que ya sabemos del huésped', function () {
    $c = Cliente::create([
        'empresa_id' => 1, 'nombre' => 'Eva Paredes', 'numero_documento' => '40000002',
        'tipo_documento' => 'dni', 'nacionalidad' => 'Peruana', 'whatsapp' => '+51987654321',
    ]);

    $res = $this->actingAs($this->user)->getJson(route('clientes.buscarDni', ['dni' => ' 40000002 ']));

    $res->assertOk();
    expect($res->json('encontrado'))->toBeTrue();
    expect($res->json('cliente.nombre'))->toBe('Eva Paredes');
    expect($res->json('cliente.nacionalidad'))->toBe('Peruana');
    expect($res->json('visitas'))->toBe(0);

    $this->actingAs($this->user)->getJson(route('clientes.buscarDni', ['dni' => '00000000']))
        ->assertJson(['encontrado' => false]);
});

test('el check-in desde la reserva deja al cliente con documento y nacionalidad', function () {
    $r = F::reserva(['fecha_llegada' => today()->toDateString()]);

    $this->actingAs($this->user)->post(route('reservas.convertirCheckin', $r), [
        'habitacion_id' => $this->hab->id, 'tipo_llegada' => 'booking', 'pago_ahora' => 0,
        'documento_huesped' => 'p1234567', 'nacionalidad_huesped' => 'Colombiana',
    ])->assertRedirect(route('habitaciones.checkout'));

    $r->refresh();
    $cliente = Estancia::find($r->estancia_id)->cliente;

    expect($r->nacionalidad_huesped)->toBe('Colombiana');
    expect($cliente->nacionalidad)->toBe('Colombiana');
    expect($cliente->numero_documento)->toBe('P1234567');
    expect($cliente->tipo_documento)->toBe('otro');
});

test('la nacionalidad anotada en la reserva pasa al cliente aunque no se repita en el check-in', function () {
    $r = F::reserva(['fecha_llegada' => today()->toDateString(), 'documento_huesped' => '40000002', 'nacionalidad_huesped' => 'Peruana']);

    $this->actingAs($this->user)->post(route('reservas.convertirCheckin', $r), [
        'habitacion_id' => $this->hab->id, 'tipo_llegada' => 'booking', 'pago_ahora' => 0,
    ])->assertRedirect(route('habitaciones.checkout'));

    $cliente = Estancia::find($r->fresh()->estancia_id)->cliente;
    expect($cliente->nacionalidad)->toBe('Peruana');
    expect($cliente->tipo_documento)->toBe('dni');
});

test('a un huésped conocido el check-in le propone su nacionalidad', function () {
    Cliente::create(['empresa_id' => 1, 'nombre' => 'Hans Müller', 'numero_documento' => 'C01X00T47', 'nacionalidad' => 'Alemana']);
    $r = F::reserva(['fecha_llegada' => today()->toDateString(), 'documento_huesped' => 'C01X00T47']);

    $html = $this->actingAs($this->user)->get(route('reservas.show', $r))->assertOk()->getContent();

    expect($html)->toContain('<option value="Alemana" selected>');
});

test('el check-in normal recibe la nacionalidad de la reserva', function () {
    $r = F::reserva(['fecha_llegada' => today()->toDateString(), 'nacionalidad_huesped' => 'Mexicana']);

    $res = $this->actingAs($this->user)->getJson(route('reservas.porCodigo', ['codigo' => $r->codigo]));

    expect($res->json('reserva.nacionalidad'))->toBe('Mexicana');
});

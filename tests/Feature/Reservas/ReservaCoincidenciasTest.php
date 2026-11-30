<?php

use App\Services\ReservaCoincidencias;
use App\Support\Nombre;
use App\Support\Telefono;
use Tests\Support\ReservaFixtures as F;

test('normaliza teléfonos peruanos a E.164', function () {
    expect(Telefono::normalizar('999 888 777'))->toBe('+51999888777');
    expect(Telefono::normalizar('+51 999-888-777'))->toBe('+51999888777');
    expect(Telefono::normalizar('51999888777'))->toBe('+51999888777');
    expect(Telefono::normalizar('0034 600 11 22 33'))->toBe('+34600112233');
    expect(Telefono::normalizar(''))->toBeNull();
    expect(Telefono::esValido('+51999888777'))->toBeTrue();
    expect(Telefono::esValido('999'))->toBeFalse();
});

test('compara nombres sin tildes ni mayúsculas', function () {
    expect(Nombre::coinciden('José Herrera', 'jose herrera perez'))->toBeTrue();
    expect(Nombre::coinciden('Kateryne Fiorela Quispe', 'QUISPE KATERYNE'))->toBeTrue();
    expect(Nombre::coinciden('Juan Perez', 'Maria Lopez'))->toBeFalse();
    expect(Nombre::coinciden('', 'Maria'))->toBeFalse();
});

test('encuentra la reserva del huésped que llega hoy por DNI, teléfono o nombre', function () {
    $svc = app(ReservaCoincidencias::class);
    $hoy = F::reserva(['nombre_huesped' => 'Kateryne Fiorela Quispe', 'documento_huesped' => '12345678', 'telefono_huesped' => '+51987654321', 'fecha_llegada' => today()->toDateString()]);
    F::reserva(['nombre_huesped' => 'Otro Huésped', 'fecha_llegada' => today()->addDays(7)->toDateString()]);
    F::reserva(['nombre_huesped' => 'Kateryne Fiorela Quispe', 'fecha_llegada' => today()->toDateString(), 'estado' => 'cancelada_sin_cargo']);

    expect($svc->paraCheckin('12345678', null, null)->pluck('id')->all())->toBe([$hoy->id]);
    expect($svc->paraCheckin(null, '987 654 321', null)->pluck('id')->all())->toBe([$hoy->id]);
    expect($svc->paraCheckin(null, null, 'QUISPE KATERYNE')->pluck('id')->all())->toBe([$hoy->id]);
    expect($svc->paraCheckin('99999999', '900000000', 'Nadie Conocido'))->toHaveCount(0);
});

test('detecta duplicados por DNI o teléfono con fechas cruzadas', function () {
    $svc = app(ReservaCoincidencias::class);
    $base = F::reserva(['documento_huesped' => '44556677', 'telefono_huesped' => '+51911111111', 'fecha_llegada' => today()->addDays(3)->toDateString(), 'noches' => 3]);

    expect($svc->duplicados('44556677', null, 'X', today()->addDays(4), 1)->pluck('id')->all())->toBe([$base->id]);
    expect($svc->duplicados(null, '911111111', 'X', today()->addDays(5), 1)->pluck('id')->all())->toBe([$base->id]);
    // mismas credenciales pero fechas que no se cruzan
    expect($svc->duplicados('44556677', null, 'X', today()->addDays(10), 1))->toHaveCount(0);
    // se excluye a sí misma
    expect($svc->duplicados('44556677', null, 'X', today()->addDays(3), 3, $base->id))->toHaveCount(0);
});

test('el endpoint de coincidencias responde JSON con lo que necesita el formulario', function () {
    $u = F::usuario();
    $r = F::reserva(['nombre_huesped' => 'Omar Prueba', 'documento_huesped' => '70707070', 'fecha_llegada' => today()->toDateString(), 'total' => 160]);
    app(\App\Services\ReservaLifecycle::class)->agregarAbono($r, 40, 'efectivo', null, $u);

    $this->actingAs($u)
        ->getJson(route('reservas.coincidencias', ['documento' => '70707070']))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $r->id)
        ->assertJsonPath('0.abonado', 40)
        ->assertJsonPath('0.por_pagar', 120)
        ->assertJsonPath('0.motivo', 'documento');
});

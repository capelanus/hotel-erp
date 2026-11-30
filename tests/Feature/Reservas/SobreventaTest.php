<?php

use App\Models\Historial;
use App\Models\Reserva;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-05 12:00:00', 'America/Lima'));
    F::habitacion('estandar', 80, 100, ['numero' => '201']);
    // La única estándar ya está vendida para el 20 y 21 de octubre
    F::reserva(['nombre_huesped' => 'Ya Reservada', 'fecha_llegada' => '2026-10-20', 'noches' => 2, 'estado' => 'confirmada']);
});

afterEach(fn () => Carbon::setTestNow());

function datosSobreventa(array $extra = []): array
{
    return array_merge([
        'nombre_huesped'   => 'Segunda Persona',
        // Distinto del huésped ya reservado: si no, salta antes el aviso de duplicado
        'telefono_huesped' => '987 111 222',
        'num_pax'          => 2,
        'tipo_habitacion'  => 'estandar',
        'origen'           => 'whatsapp',
        'fecha_llegada'    => '2026-10-20',
        'hora_llegada'     => '13:00',
        'noches'           => 2,
        'precio_noche'     => 80,
        'total'            => 160,
        'adelanto'         => 0,
    ], $extra);
}

test('un recepcionista no puede reservar por encima de la disponibilidad', function () {
    $recep = F::usuario('recepcionista');

    $this->actingAs($recep)->post(route('reservas.store'), datosSobreventa())
        ->assertSessionHasErrors('tipo_habitacion');

    expect(Reserva::where('nombre_huesped', 'Segunda Persona')->exists())->toBeFalse();
});

test('un admin sin motivo tampoco pasa: se le pide explicarlo', function () {
    $admin = F::usuario('admin');

    $this->actingAs($admin)->post(route('reservas.store'), datosSobreventa())
        ->assertSessionHasErrors('override_motivo')
        ->assertSessionHas('confirmar_overbooking_requerido');

    expect(Reserva::where('nombre_huesped', 'Segunda Persona')->exists())->toBeFalse();
});

test('un admin con motivo la registra y queda anotado', function () {
    $admin = F::usuario('admin', 'Mario Admin');

    $this->actingAs($admin)
        ->post(route('reservas.store'), datosSobreventa(['override_motivo' => 'La 305 se libera antes']))
        ->assertRedirect();

    $r = Reserva::where('nombre_huesped', 'Segunda Persona')->firstOrFail();
    expect($r->estado)->toBe('solicitada');
    expect($r->seguimientos->first()->nota)->toContain('SIN cupo')->toContain('Mario Admin');
    expect($r->transiciones->first()->meta['sobreventa_motivo'])->toBe('La 305 se libera antes');
    expect(Historial::where('accion', 'reserva_sobreventa')->where('entidad_id', $r->id)->exists())->toBeTrue();
});

test('con cupo libre no se pide ningún motivo', function () {
    $recep = F::usuario('recepcionista');

    $this->actingAs($recep)->post(route('reservas.store'), datosSobreventa(['fecha_llegada' => '2026-11-10']))
        ->assertRedirect()->assertSessionHasNoErrors();

    expect(Reserva::where('nombre_huesped', 'Segunda Persona')->exists())->toBeTrue();
});

test('la web pública nunca sobrevende, ni con trampa', function () {
    $this->post('/reservar', [
        'fecha_llegada' => '2026-10-20', 'noches' => 2, 'tipo_habitacion' => 'estandar',
        'num_pax' => 2, 'nombre_huesped' => 'Desde La Web', 'telefono_huesped' => '999111222',
        'override_motivo' => 'intento de saltarse el control',
    ])->assertSessionHasErrors('tipo_habitacion');

    expect(Reserva::where('nombre_huesped', 'Desde La Web')->exists())->toBeFalse();
});

test('reprogramar a unas fechas llenas pide autorización y la registra', function () {
    $admin = F::usuario('admin');
    $otra  = F::reserva(['nombre_huesped' => 'La Que Se Mueve', 'fecha_llegada' => '2026-11-15', 'noches' => 2, 'estado' => 'confirmada']);

    $this->actingAs($admin)->post(route('reservas.reprogramar', $otra), [
        'fecha_llegada' => '2026-10-20', 'hora_llegada' => '13:00', 'noches' => 2,
    ])->assertSessionHasErrors('override_motivo')->assertSessionHas('confirmar_overbooking_requerido');

    expect($otra->fresh()->fecha_llegada->toDateString())->toBe('2026-11-15');

    $this->actingAs($admin)->post(route('reservas.reprogramar', $otra), [
        'fecha_llegada' => '2026-10-20', 'hora_llegada' => '13:00', 'noches' => 2,
        'override_motivo' => 'El huésped insiste y hay una salida anticipada',
    ])->assertRedirect();

    $otra->refresh();
    expect($otra->fecha_llegada->toDateString())->toBe('2026-10-20');
    expect($otra->seguimientos->pluck('nota')->join(' '))->toContain('Reprogramada SIN cupo');
});

test('un recepcionista no puede forzar una reprogramación', function () {
    $recep = F::usuario('recepcionista');
    $otra  = F::reserva(['fecha_llegada' => '2026-11-15', 'noches' => 2, 'estado' => 'confirmada']);

    $this->actingAs($recep)->post(route('reservas.reprogramar', $otra), [
        'fecha_llegada' => '2026-10-20', 'hora_llegada' => '13:00', 'noches' => 2,
        'override_motivo' => 'lo intento igual',
    ])->assertSessionHas('error');

    expect($otra->fresh()->fecha_llegada->toDateString())->toBe('2026-11-15');
});

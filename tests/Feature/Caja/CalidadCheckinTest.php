<?php

use App\Models\Cliente;
use App\Models\Estancia;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-12 15:00:00', 'America/Lima'));
    $this->user = F::usuario('recepcionista', 'Andrés');
    $this->hab  = F::habitacion('estandar', 80, 100, ['numero' => '201', 'precio_hora' => 40]);
});

afterEach(fn () => Carbon::setTestNow());

function checkin(array $extra = []): array
{
    return array_merge([
        'tipo_llegada'    => 'walkin',
        'nombre'          => 'Luis Jiménez',
        'numero_documento'=> '45678912',
        'nacionalidad'    => 'Peruana',
        'num_huespedes'   => 1,
        'noches'          => 1,
        'checkout_fecha'  => '2026-10-13',
        'checkout_hora'   => '12:00',
        'metodo_pago'     => 'efectivo',
        'monto_cancelado' => 80,
    ], $extra);
}

test('una estadía por noche no se registra sin documento', function () {
    $this->actingAs($this->user)
        ->post(route('estancias.store'), checkin(['habitacion_id' => $this->hab->id, 'numero_documento' => '']))
        ->assertSessionHasErrors('numero_documento');

    expect(Estancia::count())->toBe(0);
});

test('una estadía por horas sí puede ir sin documento', function () {
    $this->actingAs($this->user)->post(route('estancias.store'), checkin([
        'habitacion_id'   => $this->hab->id,
        'tipo_llegada'    => 'horas',
        'numero_documento'=> '',
        'checkout_fecha'  => '2026-10-12',
        'checkout_hora'   => '18:00',
        'monto_cancelado' => 40,
    ]))->assertRedirect()->assertSessionHasNoErrors();

    expect(Estancia::count())->toBe(1);
});

test('no se aceptan nombres que no identifican a nadie', function () {
    foreach (['Huésped', 'xxx', '45678912', 'ab'] as $malo) {
        $this->actingAs($this->user)
            ->post(route('estancias.store'), checkin(['habitacion_id' => $this->hab->id, 'nombre' => $malo]))
            ->assertSessionHasErrors('nombre');
    }

    expect(Estancia::count())->toBe(0);
});

test('un nombre y documento completos pasan sin problema', function () {
    $this->actingAs($this->user)
        ->post(route('estancias.store'), checkin(['habitacion_id' => $this->hab->id]))
        ->assertRedirect()->assertSessionHasNoErrors();

    expect(Estancia::count())->toBe(1);
    expect(Cliente::where('numero_documento', '45678912')->first()->nombre)->toBe('Luis Jiménez');
});

test('el panel lista lo que quedó incompleto y lo reparte por recepcionista', function () {
    // Datos viejos, cargados antes de la validación
    $malo = F::cliente(['nombre' => 'Huesped', 'numero_documento' => 'xxx']);
    F::estancia($this->hab, ['cliente' => $malo, 'recepcionista_id' => $this->user->id, 'tipo_llegada' => 'walkin']);

    $this->actingAs(F::usuario('admin'))->get(route('panel.index'))
        ->assertOk()
        ->assertSee('Registros incompletos')
        ->assertSee('sin documento')
        ->assertSee('Andrés');
});

test('el panel dice qué rango está comparando', function () {
    $this->actingAs(F::usuario('admin'))->get(route('panel.index'))
        ->assertOk()
        ->assertSee('del 1 al 12')
        ->assertSee('1–12 del mes anterior', false)
        ->assertSee('Qué deja cada canal')
        ->assertSee('ADR')
        ->assertSee('RevPAR');
});

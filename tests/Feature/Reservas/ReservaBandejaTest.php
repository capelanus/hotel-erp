<?php

use App\Models\Ajuste;
use App\Models\Reserva;
use App\Services\ReservaLifecycle;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-05 16:00:00', 'America/Lima'));
    $this->user = F::usuario();
    F::habitacion('estandar', 80, 100, ['numero' => '201']);
});

afterEach(fn () => Carbon::setTestNow());

/* ── Pestañas de /reservas ──────────────────────────────────────── */

test('cada pestaña trae su propio conjunto de reservas', function () {
    $activa    = F::reserva(['nombre_huesped' => 'Futura Activa', 'fecha_llegada' => '2026-10-20']);
    $deHoy     = F::reserva(['nombre_huesped' => 'Llega Hoy', 'fecha_llegada' => '2026-10-05', 'hora_llegada' => '22:00:00']);
    $porCerrar = F::reserva(['nombre_huesped' => 'Paso La Hora', 'fecha_llegada' => '2026-10-04', 'hora_llegada' => '13:00:00']);
    $cerrada   = F::reserva(['nombre_huesped' => 'Ya Llego', 'fecha_llegada' => '2026-10-01', 'estado' => 'llego']);

    $this->actingAs($this->user)->get(route('reservas.index'))
        ->assertOk()->assertSee('Futura Activa')->assertSee('Llega Hoy')
        ->assertDontSee('Paso La Hora')->assertDontSee('Ya Llego');

    $this->actingAs($this->user)->get(route('reservas.index', ['tab' => 'hoy']))
        ->assertOk()->assertSee('Llega Hoy')->assertDontSee('Futura Activa');

    $this->actingAs($this->user)->get(route('reservas.index', ['tab' => 'por_cerrar']))
        ->assertOk()->assertSee('Paso La Hora')->assertDontSee('Futura Activa');

    $this->actingAs($this->user)->get(route('reservas.index', ['tab' => 'historial']))
        ->assertOk()->assertSee('Ya Llego')->assertDontSee('Futura Activa');
});

test('la pestaña activas nunca muestra reservas vencidas', function () {
    F::reserva(['nombre_huesped' => 'Vencida Junio', 'fecha_llegada' => '2026-06-10', 'estado' => 'confirmada']);

    $this->actingAs($this->user)->get(route('reservas.index'))
        ->assertOk()
        ->assertDontSee('Vencida Junio');
});

test('sin adelanto deja fuera a quien ya abonó', function () {
    $conAbono = F::reserva(['nombre_huesped' => 'Ya Abono', 'fecha_llegada' => '2026-10-15']);
    app(ReservaLifecycle::class)->agregarAbono($conAbono, 50, 'yape_plin', null, $this->user);
    F::reserva(['nombre_huesped' => 'Debe Todo', 'fecha_llegada' => '2026-10-16']);

    $this->actingAs($this->user)->get(route('reservas.index', ['tab' => 'sin_adelanto']))
        ->assertOk()->assertSee('Debe Todo')->assertDontSee('Ya Abono');
});

test('la búsqueda filtra por teléfono aunque esté escrito distinto', function () {
    F::reserva(['nombre_huesped' => 'Buscada Aqui', 'telefono_huesped' => '+51987654321', 'fecha_llegada' => '2026-10-18']);
    F::reserva(['nombre_huesped' => 'Otra Persona', 'telefono_huesped' => '+51911111111', 'fecha_llegada' => '2026-10-19']);

    $this->actingAs($this->user)->get(route('reservas.index', ['q' => '987 654 321']))
        ->assertOk()->assertSee('Buscada Aqui')->assertDontSee('Otra Persona');
});

test('el listado pagina de 30 en 30', function () {
    Reserva::query()->delete();
    for ($i = 0; $i < 32; $i++) {
        F::reserva(['nombre_huesped' => 'Huesped ' . $i, 'fecha_llegada' => '2026-10-20']);
    }

    $r1 = $this->actingAs($this->user)->get(route('reservas.index'));
    $r1->assertOk()->assertSee('32 reservas')->assertSee('Siguientes');

    $this->actingAs($this->user)->get(route('reservas.index', ['page' => 2]))
        ->assertOk()->assertSee('31–32 de 32');
});

/* ── Bloque de seguimiento en Hoy ───────────────────────────────── */

test('hoy muestra la bandeja con lo que hay que atender', function () {
    F::reserva(['nombre_huesped' => 'Paso Su Hora', 'fecha_llegada' => '2026-10-04', 'hora_llegada' => '13:00:00']);
    F::reserva(['nombre_huesped' => 'Llega Manana', 'fecha_llegada' => '2026-10-06']);

    $this->actingAs($this->user)->get(route('hoy.index'))
        ->assertOk()
        ->assertSee('Seguimiento de reservas')
        ->assertSee('Pasó la hora sin check-in')
        ->assertSee('PASO SU HORA')
        ->assertSee('Llegan mañana sin recordatorio')
        ->assertSee('LLEGA MANANA')
        ->assertSee('2 por atender');
});

test('hoy avisa cuando no queda nada por atender', function () {
    F::reserva(['fecha_llegada' => '2026-10-20']);

    $this->actingAs($this->user)->get(route('hoy.index'))
        ->assertOk()
        ->assertSee('Todo al día')
        ->assertSee('Sin reservas por atender');
});

/* ── Widget del dashboard ───────────────────────────────────────── */

test('el dashboard lista las próximas llegadas reales', function () {
    F::reserva(['nombre_huesped' => 'Proxima Llegada', 'fecha_llegada' => '2026-10-09', 'estado' => 'confirmada']);
    F::reserva(['nombre_huesped' => 'Vieja Vencida', 'fecha_llegada' => '2026-09-01', 'estado' => 'confirmada']);

    $this->actingAs($this->user)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Próximas llegadas')
        ->assertSee('Proxima Llegada')
        ->assertDontSee('No hay reservas activas')
        ->assertDontSee('Vieja Vencida');
});

/* ── Ajustes ────────────────────────────────────────────────────── */

test('un admin guarda los datos de cobro y se usan en la plantilla de adelanto', function () {
    $r = F::reserva(['fecha_llegada' => '2026-10-20']);

    $this->actingAs($this->user)->post(route('ajustes.update'), [
        'yape_numero' => '987 111 222', 'yape_titular' => 'Mi Hostal SAC',
        'banco_cuenta' => '191-123456-0-11',
    ])->assertRedirect(route('ajustes.index'));

    expect(Ajuste::get('yape_numero'))->toBe('987 111 222');
    expect(Ajuste::tieneDatosDeCobro())->toBeTrue();

    $this->actingAs($this->user)->get(route('reservas.show', $r))
        ->assertOk()
        ->assertSee('987 111 222')
        ->assertSee('191-123456-0-11');
});

test('las horas de no-show configuradas mandan sobre el valor por defecto', function () {
    config(['reservas.no_show_horas' => 6]);
    $r = F::reserva(['fecha_llegada' => '2026-10-05', 'hora_llegada' => '13:00:00', 'estado' => 'confirmada']);

    // Con 6 h de tolerancia (13:00 + 6 = 19:00) todavía no toca: son las 16:00
    $this->artisan('reservas:no-show')->assertSuccessful();
    expect($r->fresh()->estado)->toBe('confirmada');

    Ajuste::set('no_show_horas', 2);

    $this->artisan('reservas:no-show')->assertSuccessful();
    expect($r->fresh()->estado)->toBe('no_show');
});

test('un recepcionista no entra a ajustes', function () {
    $recep = F::usuario('recepcionista');

    $this->actingAs($recep)->get(route('ajustes.index'))->assertRedirect(route('dashboard'));
    $this->actingAs($recep)->post(route('ajustes.update'), ['yape_numero' => '999'])->assertRedirect(route('dashboard'));

    expect(Ajuste::get('yape_numero'))->toBeNull();
});

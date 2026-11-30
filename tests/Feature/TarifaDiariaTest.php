<?php

use App\Models\Reserva;
use App\Models\TarifaDia;
use App\Services\ReservaLifecycle;
use App\Services\TarifaDiaria;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * Precio por día y tipo de habitación, como el extranet de Booking, para
 * manejar temporadas altas y bajas.
 *
 * Regla: si una noche tiene precio propio, esa noche se cobra exactamente
 * ese precio, sea primera noche o no. Las noches sin precio propio siguen
 * con la tarifa de siempre (precio por noche y, donde aplica, el recargo de
 * primera noche).
 */
beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-11 10:00:00', 'America/Lima'));
    $this->admin = F::usuario('admin', 'Mario');
    $this->recep = F::usuario('recepcionista', 'Pedro Ramos');
    F::habitacion('estandar', 80, 100, ['numero' => '301']);
    F::habitacion('estandar', 80, 100, ['numero' => '302']);
    F::habitacion('doble_2_2', 140, null, ['numero' => '401']);
    $this->svc = app(TarifaDiaria::class);
});

afterEach(fn () => Carbon::setTestNow());

/* ── Cálculo ────────────────────────────────────────────────────── */

test('sin precios de temporada el total es el de siempre', function () {
    $c = $this->svc->cotizar('estandar', Carbon::parse('2026-12-29'), 3, 80, 100);

    expect($c['total'])->toBe(260.0);   // 100 + 80 + 80
    expect($c['con_temporada'])->toBeFalse();
});

test('una noche con precio propio se cobra a ese precio, también si es la primera', function () {
    TarifaDia::create(['empresa_id' => 1, 'tipo' => 'estandar', 'fecha' => '2026-12-31', 'precio' => 150]);

    // Llega el 30: 30 primera (100), 31 temporada (150), 1/1 normal (80)
    $c = $this->svc->cotizar('estandar', Carbon::parse('2026-12-30'), 3, 80, 100);
    expect($c['total'])->toBe(330.0);
    expect(collect($c['noches'])->pluck('precio')->all())->toBe([100.0, 150.0, 80.0]);
    expect($c['con_temporada'])->toBeTrue();

    // Llega el 31: la primera noche es de temporada y no lleva recargo encima
    $c = $this->svc->cotizar('estandar', Carbon::parse('2026-12-31'), 2, 80, 100);
    expect($c['total'])->toBe(230.0);   // 150 + 80
});

test('el precio de un tipo no afecta a los otros tipos', function () {
    TarifaDia::create(['empresa_id' => 1, 'tipo' => 'estandar', 'fecha' => '2026-12-31', 'precio' => 150]);

    expect($this->svc->cotizar('doble_2_2', Carbon::parse('2026-12-31'), 1, 140, null)['total'])->toBe(140.0);
});

test('una temporada baja también baja el precio', function () {
    TarifaDia::create(['empresa_id' => 1, 'tipo' => 'doble_2_2', 'fecha' => '2027-02-10', 'precio' => 110]);

    expect($this->svc->cotizar('doble_2_2', Carbon::parse('2027-02-10'), 2, 140, null)['total'])->toBe(250.0);
});

/* ── Edición desde el calendario ───────────────────────────────── */

test('el administrador fija el precio de un día y lo puede devolver a la tarifa base', function () {
    $this->actingAs($this->admin)
        ->postJson(route('tarifas.dia'), ['tipo' => 'estandar', 'fecha' => '2026-12-31', 'precio' => 150])
        ->assertOk()->assertJson(['precio' => 150, 'temporada' => true]);

    expect((float) TarifaDia::where('tipo', 'estandar')->whereDate('fecha', '2026-12-31')->value('precio'))->toBe(150.0);

    // Vacío = volver a la tarifa base
    $this->actingAs($this->admin)
        ->postJson(route('tarifas.dia'), ['tipo' => 'estandar', 'fecha' => '2026-12-31', 'precio' => null])
        ->assertOk()->assertJson(['temporada' => false]);

    expect(TarifaDia::count())->toBe(0);
});

test('recepción ve los precios pero no los puede cambiar', function () {
    $this->actingAs($this->recep)
        ->postJson(route('tarifas.dia'), ['tipo' => 'estandar', 'fecha' => '2026-12-31', 'precio' => 10])
        ->assertForbidden();

    expect(TarifaDia::count())->toBe(0);
});

test('no se aceptan precios absurdos, tipos inexistentes ni fechas pasadas', function () {
    foreach ([
        ['tipo' => 'estandar', 'fecha' => '2026-12-31', 'precio' => 0],
        ['tipo' => 'estandar', 'fecha' => '2026-12-31', 'precio' => 5000],
        ['tipo' => 'suite',    'fecha' => '2026-12-31', 'precio' => 100],
        ['tipo' => 'estandar', 'fecha' => '2026-10-01', 'precio' => 100],
    ] as $datos) {
        $this->actingAs($this->admin)->postJson(route('tarifas.dia'), $datos)->assertUnprocessable();
    }
    expect(TarifaDia::count())->toBe(0);
});

test('en bloque se fija una temporada entera, opcionalmente solo algunos días de la semana', function () {
    // Del lunes 14 al domingo 20 de diciembre, solo viernes y sábado
    $this->actingAs($this->admin)->postJson(route('tarifas.bloque'), [
        'tipos' => ['estandar', 'doble_2_2'], 'desde' => '2026-12-14', 'hasta' => '2026-12-20',
        'dias' => [5, 6], 'precio' => 120,
    ])->assertOk()->assertJson(['dias' => 4]);

    expect(TarifaDia::where('tipo', 'estandar')->orderBy('fecha')->pluck('fecha')->map->toDateString()->all())
        ->toBe(['2026-12-18', '2026-12-19']);

    // Quitar la temporada del bloque
    $this->actingAs($this->admin)->postJson(route('tarifas.bloque'), [
        'tipos' => ['estandar'], 'desde' => '2026-12-14', 'hasta' => '2026-12-20', 'precio' => null,
    ])->assertOk();

    expect(TarifaDia::where('tipo', 'estandar')->count())->toBe(0);
    expect(TarifaDia::where('tipo', 'doble_2_2')->count())->toBe(2);
});

test('un bloque no puede pasar de un año', function () {
    $this->actingAs($this->admin)->postJson(route('tarifas.bloque'), [
        'tipos' => ['estandar'], 'desde' => '2026-12-01', 'hasta' => '2028-01-01', 'precio' => 120,
    ])->assertUnprocessable();
});

test('cada cambio de precio queda en el historial con quién lo hizo', function () {
    $this->actingAs($this->admin)
        ->postJson(route('tarifas.dia'), ['tipo' => 'estandar', 'fecha' => '2026-12-31', 'precio' => 150])->assertOk();

    $h = \App\Models\Historial::where('accion', 'tarifa_editada')->latest('id')->first();
    expect($h->usuario_id)->toBe($this->admin->id);
    expect($h->detalle)->toContain('Estándar')->toContain('31/12/2026')->toContain('150');
});

/* ── El precio llega a todos lados ──────────────────────────────── */

test('el calendario muestra el precio de temporada y marca el día', function () {
    TarifaDia::create(['empresa_id' => 1, 'tipo' => 'estandar', 'fecha' => '2026-10-13', 'precio' => 150]);

    $cal = app(\App\Services\CalendarioDisponibilidad::class)->rango(Carbon::parse('2026-10-11'), 5);
    $est = collect($cal['tipos'])->firstWhere('tipo', 'estandar')['dias'];

    expect($est['2026-10-13']['precio'])->toBe(150.0);
    expect($est['2026-10-13']['temporada'])->toBeTrue();
    expect($est['2026-10-12']['precio'])->toBe(80.0);
    expect($est['2026-10-12']['temporada'])->toBeFalse();
});

test('la web cobra la temporada y su total coincide con el que muestra', function () {
    TarifaDia::create(['empresa_id' => 1, 'tipo' => 'estandar', 'fecha' => '2026-12-31', 'precio' => 150]);

    // Lo que ve el huésped en la página de reservas (llega el 30, 3 noches)
    $json = $this->postJson(route('booking.disponibilidad'), ['fecha_llegada' => '2026-12-30', 'noches' => 3, 'pax' => 2])
        ->assertOk()->json('estandar');

    // La página calcula: (primera ?? precio) + precio * (noches - 1)
    $primera = $json['precio_primera_noche'] ?? $json['precio_min'];
    $mostrado = round($primera + $json['precio_min'] * 2, 2);
    expect($mostrado)->toBe((float) $json['total_estadia']);

    // Y lo que se graba al reservar es ese mismo total
    $this->post(route('booking.store'), [
        'tipo_habitacion' => 'estandar', 'fecha_llegada' => '2026-12-30', 'hora_llegada' => '14:00',
        'noches' => 3, 'num_pax' => 2, 'nombre_huesped' => 'Ana Torres',
        'telefono_huesped' => '987654321',
    ]);
    $r = Reserva::where('origen', 'web')->latest('id')->first();
    expect($r)->not->toBeNull();
    expect((float) $r->total)->toBe((float) $json['total_estadia']);
});

test('sin temporada la web responde exactamente igual que antes', function () {
    $json = $this->postJson(route('booking.disponibilidad'), ['fecha_llegada' => '2026-12-01', 'noches' => 2, 'pax' => 2])
        ->assertOk()->json('estandar');

    expect($json['precio_min'])->toEqual(80);
    expect($json['tarifa_temporada'] ?? false)->toBeFalse();
});

test('recepción obtiene la cotización con temporada para el formulario', function () {
    TarifaDia::create(['empresa_id' => 1, 'tipo' => 'estandar', 'fecha' => '2026-12-31', 'precio' => 150]);

    $this->actingAs($this->recep)
        ->getJson(route('tarifas.cotizar', ['tipo' => 'estandar', 'llegada' => '2026-12-30', 'noches' => 3]))
        ->assertOk()
        ->assertJson(['total' => 330, 'con_temporada' => true]);
});

test('al reprogramar con otra cantidad de noches el total usa los precios de las nuevas fechas', function () {
    TarifaDia::create(['empresa_id' => 1, 'tipo' => 'estandar', 'fecha' => '2026-12-31', 'precio' => 150]);
    $r = F::reserva(['fecha_llegada' => '2026-12-20', 'noches' => 1, 'precio_noche' => 80,
                     'precio_primera_noche' => 100, 'total' => 100]);

    app(ReservaLifecycle::class)->reprogramar($r, Carbon::parse('2026-12-30'), '14:00', 3, $this->admin, 'cambio', true);

    expect((float) $r->fresh()->total)->toBe(330.0);
});

test('en el calendario solo administración ve los precios como editables', function () {
    TarifaDia::create(['empresa_id' => 1, 'tipo' => 'estandar', 'fecha' => '2026-10-13', 'precio' => 150]);

    $admin = $this->actingAs($this->admin)->get(route('calendario.index'))->assertOk()->getContent();
    expect($admin)->toContain('editarPrecio(this)')->toContain('Editar en bloque')->toContain('temporada');

    $recep = $this->actingAs($this->recep)->get(route('calendario.index'))->assertOk()->getContent();
    expect($recep)->not->toContain('editarPrecio(this)')->not->toContain('Editar precios en bloque')
        ->toContain('S/ 150');
});

test('el check-in propone el precio de temporada de esta noche', function () {
    TarifaDia::create(['empresa_id' => 1, 'tipo' => 'estandar', 'fecha' => '2026-10-11', 'precio' => 130]);

    $html = $this->actingAs($this->recep)->get(route('clientes.create'))->assertOk()->getContent();

    expect($html)->toContain('data-precio-noche="130"');   // estándar con temporada
    expect($html)->toContain('data-precio-noche="140');    // doble 2+2 sin temporada, tarifa base
});

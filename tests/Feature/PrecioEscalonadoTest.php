<?php

use App\Models\Empresa;
use App\Models\Habitacion;
use App\Models\Reserva;
use App\Services\TarifarioService;
use Carbon\Carbon;

function empresaBase(): Empresa
{
    $e = Empresa::find(1);
    if (! $e) {
        $e = new Empresa(['nombre' => 'Mi Hostal Test']);
        $e->id = 1;
        $e->save();
    }
    return $e;
}

function cuarto(string $tipo, float $noche, ?float $primera = null): Habitacion
{
    empresaBase();
    return Habitacion::factory()->create([
        'empresa_id' => 1, 'tipo' => $tipo, 'estado' => 'disponible',
        'precio_noche' => $noche, 'precio_primera_noche' => $primera,
    ]);
}

/* ── El calculo puro ──────────────────────────────────────────────── */

test('con recargo: 1 noche cobra solo la primera noche', function () {
    expect((new TarifarioService())->totalEstadia(80, 100, 1))->toBe(100.0);
});

test('con recargo: 3 noches son 100 + 80 + 80', function () {
    expect((new TarifarioService())->totalEstadia(80, 100, 3))->toBe(260.0);
});

test('sin recargo el total es plano', function () {
    $t = new TarifarioService();
    expect($t->totalEstadia(120, null, 3))->toBe(360.0);
    expect($t->totalEstadia(140, null, 1))->toBe(140.0);
});

test('noches invalidas se normalizan a 1', function () {
    $t = new TarifarioService();
    expect($t->totalEstadia(80, 100, 0))->toBe(100.0);
    expect($t->totalEstadia(80, 100, -5))->toBe(100.0);
});

test('el recargo nunca se cobra dos veces', function () {
    // 10 noches = 1 primera + 9 normales, no 10 primeras
    expect((new TarifarioService())->totalEstadia(80, 100, 10))->toBe(820.0);
});

/* ── Separacion por canal (decision del 2026-10-06) ────────────────
   La columna habitaciones.precio_primera_noche sigue teniendo el recargo y
   recepcion lo sigue cobrando. El canal publico (web y motor /reservar) lo
   ignora: cobra tarifa plana desde la primera noche. Estos tests son el
   guardian de que esa separacion no se pierda. */

test('paraWeb NO expone el recargo de primera noche', function () {
    cuarto('estandar', 80, 100);
    $tipos = collect((new TarifarioService())->paraWeb())->keyBy('tipo');

    expect($tipos['estandar']['precio_desde'])->toBe(80.0);
    expect($tipos['estandar'])->not->toHaveKey('precio_primera_noche');
    expect($tipos['estandar'])->not->toHaveKey('precio_primera_noche_promo');
});

test('inventario (canal interno) SI devuelve el recargo', function () {
    cuarto('estandar', 80, 100);
    $inv = (new TarifarioService())->inventario(Carbon::tomorrow(), Carbon::tomorrow()->addDay());

    expect($inv['estandar']['precio_min'])->toBe(80.0);
    expect($inv['estandar']['precio_primera_min'])->toBe(100.0);
});

test('inventarioPublico (canal web) lo anula', function () {
    cuarto('estandar', 80, 100);
    $inv = (new TarifarioService())->inventarioPublico(Carbon::tomorrow(), Carbon::tomorrow()->addDay());

    expect($inv['estandar']['precio_min'])->toBe(80.0);
    expect($inv['estandar']['precio_primera_min'])->toBeNull();
    expect($inv['estandar']['precio_primera_promo_min'])->toBeNull();
});

/* ── El motor de reservas cobra bien ──────────────────────────────── */

test('una reserva web de 3 noches cobra 240: tarifa plana, no 260', function () {
    cuarto('estandar', 80, 100);   // la columna conserva el recargo

    $this->post('/reservar', [
        'fecha_llegada' => Carbon::tomorrow()->toDateString(),
        'noches' => 3, 'tipo_habitacion' => 'estandar',
        'num_pax' => 2, 'nombre_huesped' => 'Prueba Plana', 'telefono_huesped' => '999888777',
    ])->assertRedirect();

    $r = Reserva::where('nombre_huesped', 'Prueba Plana')->firstOrFail();
    expect((float) $r->total)->toBe(240.0);
    expect((float) $r->precio_noche)->toBe(80.0);
    expect($r->precio_primera_noche)->toBeNull();
});

test('una reserva web de 1 noche cobra 80', function () {
    cuarto('estandar', 80, 100);

    $this->post('/reservar', [
        'fecha_llegada' => Carbon::tomorrow()->toDateString(),
        'noches' => 1, 'tipo_habitacion' => 'estandar',
        'num_pax' => 2, 'nombre_huesped' => 'Una Noche', 'telefono_huesped' => '999888777',
    ])->assertRedirect();

    expect((float) Reserva::where('nombre_huesped', 'Una Noche')->firstOrFail()->total)->toBe(80.0);
});

test('un tipo sin recargo sigue cobrando plano', function () {
    cuarto('doble_2_1', 120);

    $this->post('/reservar', [
        'fecha_llegada' => Carbon::tomorrow()->toDateString(),
        'noches' => 3, 'tipo_habitacion' => 'doble_2_1',
        'num_pax' => 3, 'nombre_huesped' => 'Sin Recargo', 'telefono_huesped' => '999888777',
    ])->assertRedirect();

    $r = Reserva::where('nombre_huesped', 'Sin Recargo')->firstOrFail();
    expect((float) $r->total)->toBe(360.0);
    expect($r->precio_primera_noche)->toBeNull();
});

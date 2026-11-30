<?php

use App\Models\Empresa;
use App\Models\Habitacion;
use App\Models\Reserva;
use App\Models\TarifaDia;
use App\Services\TarifarioService;
use Carbon\Carbon;

/**
 * Habitación con ventana a la calle: la opción con recargo del motor de
 * reservas. No es un tipo de habitación, es un atributo de la habitación
 * (hoy solo la 307), así que se vende fijando esa habitación concreta.
 *
 * Lo que vigilan estos tests:
 *   - que el recargo se cobre una vez por noche y no se pierda,
 *   - que no se pueda vender la misma ventana dos veces,
 *   - que fijar la ventana no sobrevenda el tipo.
 */
function empresaVentana(): Empresa
{
    $e = Empresa::find(1);
    if (! $e) {
        $e = new Empresa(['nombre' => 'Mi Hostal Test']);
        $e->id = 1;
        $e->save();
    }

    return $e;
}

function cuartoVentana(string $numero, string $tipo, float $noche, bool $ventana): Habitacion
{
    empresaVentana();

    return Habitacion::factory()->create([
        'empresa_id'    => 1,
        'numero'        => $numero,
        'tipo'          => $tipo,
        'estado'        => 'disponible',
        'precio_noche'  => $noche,
        'ventana_calle' => $ventana,
    ]);
}

function reservar(array $extra = []): \Illuminate\Testing\TestResponse
{
    return test()->post('/reservar', array_merge([
        'fecha_llegada'    => Carbon::tomorrow()->toDateString(),
        'noches'           => 3,
        'tipo_habitacion'  => 'estandar',
        'num_pax'          => 2,
        'nombre_huesped'   => 'Huésped Ventana',
        'telefono_huesped' => '999888777',
    ], $extra));
}

/* ── El inventario de ventanas ─────────────────────────────────────── */

test('ventanaCalle solo cuenta las habitaciones marcadas', function () {
    cuartoVentana('302', 'estandar', 80, false);
    cuartoVentana('307', 'estandar', 90, true);

    $v = (new TarifarioService())->ventanaCalle(Carbon::tomorrow(), Carbon::tomorrow()->addDays(3));

    expect($v['capacidad'])->toBe(1);
    expect($v['libres'])->toBe(1);
    expect($v['numeros'])->toBe(['307']);
    expect($v['por_tipo']['estandar']['libres'])->toBe(1);
});

test('sin ninguna habitacion marcada no hay opcion que ofrecer', function () {
    cuartoVentana('302', 'estandar', 80, false);

    $v = (new TarifarioService())->ventanaCalle(Carbon::tomorrow(), Carbon::tomorrow()->addDays(3));

    expect($v['capacidad'])->toBe(0);
    expect($v['libres'])->toBe(0);
    expect($v['por_tipo'])->toBe([]);
});

test('una reserva que ya fijo la ventana la deja sin cupo', function () {
    cuartoVentana('302', 'estandar', 80, false);
    $v307 = cuartoVentana('307', 'estandar', 90, true);

    Reserva::create([
        'empresa_id' => 1, 'habitacion_id' => $v307->id, 'tipo_habitacion' => 'estandar',
        'nombre_huesped' => 'Ya la tiene', 'telefono_huesped' => '999000111', 'num_pax' => 2,
        'fecha_reserva' => now()->toDateString(), 'hora_reserva' => now()->format('H:i'), 'fecha_llegada' => Carbon::tomorrow()->toDateString(),
        'noches' => 3, 'precio_noche' => 80, 'total' => 270, 'adelanto' => 0,
        'estado' => \App\Enums\EstadoReserva::Confirmada->value, 'origen' => 'web',
    ]);

    $t = new TarifarioService();
    $v = $t->ventanaCalle(Carbon::tomorrow(), Carbon::tomorrow()->addDays(3));

    expect($v['libres'])->toBe(0);
    expect($t->ventanaAsignable('estandar', Carbon::tomorrow(), Carbon::tomorrow()->addDays(3)))->toBeNull();
});

/**
 * Desde el 31/10/2026 la 307 se lleva aparte (decisión del dueño): no forma
 * parte del cupo de las estándar. Una reserva que solo aparta el tipo no se
 * come la ventana, y la ventana se asigna con solo estar libre.
 */
test('la ventana se lleva aparte: no cuenta en el cupo de su tipo', function () {
    $v307 = cuartoVentana('307', 'estandar', 90, true);

    Reserva::create([
        'empresa_id' => 1, 'tipo_habitacion' => 'estandar',
        'nombre_huesped' => 'Sin habitacion fijada', 'telefono_huesped' => '999000222', 'num_pax' => 2,
        'fecha_reserva' => now()->toDateString(), 'hora_reserva' => now()->format('H:i'), 'fecha_llegada' => Carbon::tomorrow()->toDateString(),
        'noches' => 3, 'precio_noche' => 80, 'total' => 240, 'adelanto' => 0,
        'estado' => \App\Enums\EstadoReserva::Confirmada->value, 'origen' => 'web',
    ]);

    $t = new TarifarioService();
    $inv = $t->inventario(Carbon::tomorrow(), Carbon::tomorrow()->addDays(3));

    // La única estándar es la de la ventana: el tipo no tiene cupo propio.
    expect($inv['estandar']['capacidad'] ?? 0)->toBe(0);
    // La reserva del tipo no aparta la ventana: sigue libre y se puede asignar.
    expect($t->ventanaCalle(Carbon::tomorrow(), Carbon::tomorrow()->addDays(3))['libres'])->toBe(1);
    expect($t->ventanaAsignable('estandar', Carbon::tomorrow(), Carbon::tomorrow()->addDays(3)))->toBe($v307->id);
});

test('con 11 estándar y una de ellas con ventana, el tipo cuenta 10', function () {
    foreach (range(1, 10) as $n) {
        cuartoVentana((string) (400 + $n), 'estandar', 80, false);
    }
    cuartoVentana('307', 'estandar', 90, true);

    $inv = (new TarifarioService())->inventario(Carbon::tomorrow(), Carbon::tomorrow()->addDay());

    expect($inv['estandar']['capacidad'])->toBe(10);
    expect($inv['estandar']['libres'])->toBe(10);
    expect((float) $inv['estandar']['precio_min'])->toBe(80.0);
});

/* ── El cobro ──────────────────────────────────────────────────────── */

test('sin marcar la opcion no hay recargo ni habitacion fijada', function () {
    cuartoVentana('302', 'estandar', 80, false);
    cuartoVentana('307', 'estandar', 90, true);

    reservar()->assertRedirect();

    $r = Reserva::where('nombre_huesped', 'Huésped Ventana')->firstOrFail();
    expect((float) $r->total)->toBe(240.0);
    expect($r->recargo_ventana)->toBeNull();
    expect($r->habitacion_id)->toBeNull();
});

test('marcando la opcion cobra 10 por noche y fija la habitacion', function () {
    cuartoVentana('302', 'estandar', 80, false);
    $v307 = cuartoVentana('307', 'estandar', 90, true);

    reservar(['ventana_calle' => 1])->assertRedirect();

    $r = Reserva::where('nombre_huesped', 'Huésped Ventana')->firstOrFail();
    // 3 noches x 80 = 240, mas 3 x 10 de recargo
    expect((float) $r->total)->toBe(270.0);
    expect((float) $r->recargo_ventana)->toBe(30.0);
    expect($r->habitacion_id)->toBe($v307->id);
    // El precio por noche sigue siendo el del tipo: el recargo va aparte.
    expect((float) $r->precio_noche)->toBe(80.0);
});

test('el recargo se cobra una vez por noche, no una vez por estadia', function () {
    cuartoVentana('307', 'estandar', 90, true);
    cuartoVentana('302', 'estandar', 80, false);

    reservar(['noches' => 1, 'ventana_calle' => 1])->assertRedirect();

    $r = Reserva::where('nombre_huesped', 'Huésped Ventana')->firstOrFail();
    expect((float) $r->total)->toBe(90.0);
    expect((float) $r->recargo_ventana)->toBe(10.0);
});

test('el recargo sobrevive al precio de temporada', function () {
    // Es la razon de que el recargo viva en su propia columna: una noche con
    // precio de temporada sobreescribe el precio del tipo por completo (ver
    // TarifaDiaria::cotizar), y un recargo metido dentro se perderia.
    cuartoVentana('307', 'estandar', 90, true);
    cuartoVentana('302', 'estandar', 80, false);

    TarifaDia::create([
        'empresa_id' => 1, 'tipo' => 'estandar',
        'fecha' => Carbon::tomorrow()->toDateString(), 'precio' => 150,
    ]);

    reservar(['noches' => 1, 'ventana_calle' => 1])->assertRedirect();

    expect((float) Reserva::where('nombre_huesped', 'Huésped Ventana')->firstOrFail()->total)->toBe(160.0);
});

test('pedir la ventana cuando no hay ninguna no crea la reserva', function () {
    cuartoVentana('302', 'estandar', 80, false);

    reservar(['ventana_calle' => 1])->assertSessionHasErrors('ventana_calle');

    expect(Reserva::where('nombre_huesped', 'Huésped Ventana')->exists())->toBeFalse();
});

test('una habitacion fuera de servicio no se vende como ventana', function () {
    cuartoVentana('302', 'estandar', 80, false);
    cuartoVentana('307', 'estandar', 90, true)->update(['estado' => 'no_disponible']);

    $t = new TarifarioService();
    expect($t->ventanaCalle(Carbon::tomorrow(), Carbon::tomorrow()->addDays(3))['libres'])->toBe(0);

    reservar(['ventana_calle' => 1])->assertSessionHasErrors('ventana_calle');
});

/* ── Lo que ve el motor ────────────────────────────────────────────── */

test('la disponibilidad ofrece la opcion dentro del tipo que la tiene', function () {
    cuartoVentana('302', 'estandar', 80, false);
    cuartoVentana('307', 'estandar', 90, true);
    cuartoVentana('407', 'doble_2_1', 120, false);

    $json = test()->postJson('/reservar/disponibilidad', [
        'fecha_llegada' => Carbon::tomorrow()->toDateString(),
        'noches'        => 2,
        'pax'           => 2,
    ])->assertOk()->json();

    expect($json['estandar']['ventana_calle']['libres'])->toBe(1);
    expect((float) $json['estandar']['ventana_calle']['recargo'])->toBe(10.0);
    // El tipo que no tiene ninguna no ofrece la opcion.
    expect($json['doble_2_1']['ventana_calle'])->toBeNull();
});

test('en el calendario la fila Estándar no cuenta la 307 ni a quien la ocupa', function () {
    cuartoVentana('302', 'estandar', 80, false);
    $v307 = cuartoVentana('307', 'estandar', 90, true);
    $v307->update(['estado' => 'ocupada']);
    \Tests\Support\ReservaFixtures::estancia($v307, [
        'checkin_fecha' => Carbon::today()->toDateString(), 'checkout_fecha' => Carbon::today()->addDays(2)->toDateString(),
    ]);

    $cal = app(\App\Services\CalendarioDisponibilidad::class)->rango(Carbon::today(), 2);
    $est = collect($cal['tipos'])->firstWhere('tipo', 'estandar');

    expect($est['habitaciones'])->toBe(1);
    expect($est['ventana_num'])->toBe(['307']);
    $hoy = $est['dias'][Carbon::today()->toDateString()];
    expect($hoy['capacidad'])->toBe(1);
    expect($hoy['alojados'])->toBe([]);
    expect($hoy['libres'])->toBe(1);
    expect($est['ventana'][Carbon::today()->toDateString()]['libres'])->toBe(0);
});

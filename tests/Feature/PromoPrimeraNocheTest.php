<?php

use App\Models\Empresa;
use App\Models\Habitacion;
use App\Models\Reserva;
use App\Services\TarifarioService;
use Carbon\Carbon;

function cuartoPromo(string $tipo, float $noche, ?float $primera = null): Habitacion
{
    $e = Empresa::find(1);
    if (! $e) {
        $e = new Empresa(['nombre' => 'Mi Hostal Test']);
        $e->id = 1;
        $e->save();
    }
    return Habitacion::factory()->create([
        'empresa_id' => 1, 'tipo' => $tipo, 'estado' => 'disponible',
        'precio_noche' => $noche, 'precio_primera_noche' => $primera,
    ]);
}

test('con la promo activa, la primera noche se descuenta pero nunca baja del precio normal', function () {
    config(['promociones.primera_noche.activo' => true, 'promociones.primera_noche.monto' => 20]);
    cuartoPromo('estandar', 80, 100);

    $inv = (new TarifarioService())->inventario(Carbon::tomorrow(), Carbon::tomorrow()->addDay());

    expect($inv['estandar']['precio_primera_min'])->toBe(100.0);       // precio real, intacto
    expect($inv['estandar']['precio_primera_promo_min'])->toBe(80.0);  // 100 - 20
});

test('el descuento no puede dejar la primera noche mas barata que una noche normal', function () {
    config(['promociones.primera_noche.activo' => true, 'promociones.primera_noche.monto' => 50]);
    cuartoPromo('estandar', 80, 100); // 100 - 50 = 50, pero el piso es 80

    $inv = (new TarifarioService())->inventario(Carbon::tomorrow(), Carbon::tomorrow()->addDay());

    expect($inv['estandar']['precio_primera_promo_min'])->toBe(80.0);
});

test('con la promo apagada no hay descuento', function () {
    config(['promociones.primera_noche.activo' => false]);
    cuartoPromo('estandar', 80, 100);

    $inv = (new TarifarioService())->inventario(Carbon::tomorrow(), Carbon::tomorrow()->addDay());

    expect($inv['estandar']['precio_primera_promo_min'])->toBeNull();
});

test('un tipo sin recargo de primera noche no recibe promo', function () {
    config(['promociones.primera_noche.activo' => true, 'promociones.primera_noche.monto' => 20]);
    cuartoPromo('doble_2_1', 120); // sin precio_primera_noche

    $inv = (new TarifarioService())->inventario(Carbon::tomorrow(), Carbon::tomorrow()->addDay());

    expect($inv['doble_2_1']['precio_primera_min'])->toBeNull();
    expect($inv['doble_2_1']['precio_primera_promo_min'])->toBeNull();
});

test('la promo ya NO altera el precio del canal web, encendida o apagada', function () {
    // El motivo del cambio del 2026-10-06: el 80 tenia que salir de la tarifa,
    // no de una promo que cualquiera pudiera apagar. Este test es ese contrato.
    cuartoPromo('estandar', 80, 100);

    foreach ([true, false] as $i => $activa) {
        config(['promociones.primera_noche.activo' => $activa, 'promociones.primera_noche.monto' => 20]);
        $nombre = 'Promo ' . ($activa ? 'On' : 'Off');

        $this->post('/reservar', [
            'fecha_llegada' => Carbon::tomorrow()->addDays($i * 10)->toDateString(),
            'noches' => 3, 'tipo_habitacion' => 'estandar',
            'num_pax' => 2, 'nombre_huesped' => $nombre, 'telefono_huesped' => '999888777',
        ])->assertRedirect();

        $r = Reserva::where('nombre_huesped', $nombre)->firstOrFail();
        expect((float) $r->total)->toBe(240.0);
        expect($r->precio_primera_noche)->toBeNull();
    }
});

test('paraWeb no filtra ningun precio de promo al canal publico', function () {
    config(['promociones.primera_noche.activo' => true, 'promociones.primera_noche.monto' => 20]);
    cuartoPromo('estandar', 80, 100);

    $tipos = collect((new TarifarioService())->paraWeb())->keyBy('tipo');

    expect($tipos['estandar']['precio_desde'])->toBe(80.0);
    expect($tipos['estandar'])->not->toHaveKey('precio_primera_noche');
    expect($tipos['estandar'])->not->toHaveKey('precio_primera_noche_promo');
});

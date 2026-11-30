<?php

use App\Http\Controllers\LlegadaTransporteController;
use App\Models\Empresa;
use App\Models\LlegadaTransporte;

/**
 * Registro de cómo llegó cada huésped del aeropuerto.
 *
 * Lo que vigila esto es el resumen: que use MEDIANA y no media. Es la razón de
 * ser del módulo — la web promete publicar rangos reales, y un solo cobro
 * abusivo de S/ 100 desviaría una media y acabaríamos publicando una cifra
 * que no paga casi nadie.
 */
function empresaLT(): Empresa
{
    $e = Empresa::find(1);
    if (! $e) {
        $e = new Empresa(['nombre' => 'Mi Hostal Test']);
        $e->id = 1;
        $e->save();
    }

    return $e;
}

function llegada(string $medio, ?float $monto, string $fecha = '2026-10-20'): LlegadaTransporte
{
    empresaLT();

    return LlegadaTransporte::create([
        'empresa_id' => 1, 'fecha' => $fecha, 'medio' => $medio, 'monto' => $monto,
    ]);
}

/** El resumen es privado: se llega a él por el controlador, como en la pantalla. */
function resumenDe(): array
{
    $r = app(LlegadaTransporteController::class)->index(new Illuminate\Http\Request());

    return $r->getData()['resumen'];
}

test('la mediana no se deja arrastrar por un cobro abusivo', function () {
    // Cuatro carreras normales y una de S/ 100: la media saldría ~52, la
    // mediana 45. Lo que se publica tiene que ser 45.
    foreach ([40, 45, 45, 48, 100] as $m) {
        llegada('uber', $m);
    }

    $r = resumenDe()['uber'];

    expect($r['n'])->toBe(5);
    expect($r['mediana'])->toBe(45.0);
    expect($r['min'])->toBe(40.0);
    expect($r['max'])->toBe(100.0);
});

test('con un número par de casos la mediana es el promedio de los dos centrales', function () {
    foreach ([40, 50, 60, 70] as $m) {
        llegada('cabify', $m);
    }

    expect(resumenDe()['cabify']['mediana'])->toBe(55.0);
});

test('las llegadas sin importe no cuentan para el resumen', function () {
    llegada('aerodirecto', null);
    llegada('aerodirecto', null);
    llegada('uber', 50);

    $r = resumenDe();

    expect($r)->not->toHaveKey('aerodirecto');
    expect($r['uber']['n'])->toBe(1);
});

test('los medios se ordenan por número de casos', function () {
    llegada('uber', 50);
    foreach ([40, 42, 44] as $m) {
        llegada('indrive', $m);
    }

    expect(array_key_first(resumenDe()))->toBe('indrive');
});

test('recepción puede anotar una llegada desde la pantalla', function () {
    empresaLT();
    $u = Tests\Support\ReservaFixtures::usuario('recepcionista');

    $this->actingAs($u)->post('/llegadas', [
        'fecha' => '2026-10-20', 'hora' => '23:40', 'medio' => 'taxi_aeropuerto',
        'monto' => 95, 'notas' => 'Le cobraron de más en la vereda',
    ])->assertRedirect();

    $l = LlegadaTransporte::firstOrFail();
    expect($l->medio)->toBe('taxi_aeropuerto');
    expect((float) $l->monto)->toBe(95.0);
    expect($l->origen)->toBe('aeropuerto');
    expect($l->created_by)->toBe($u->id);
});

test('no se aceptan medios inventados ni fechas futuras', function () {
    empresaLT();
    $u = Tests\Support\ReservaFixtures::usuario('recepcionista');

    $this->actingAs($u)->post('/llegadas', [
        'fecha' => '2026-10-20', 'medio' => 'teletransporte', 'monto' => 10,
    ])->assertSessionHasErrors('medio');

    $this->actingAs($u)->post('/llegadas', [
        'fecha' => now()->addDays(3)->toDateString(), 'medio' => 'uber', 'monto' => 10,
    ])->assertSessionHasErrors('fecha');

    expect(LlegadaTransporte::count())->toBe(0);
});

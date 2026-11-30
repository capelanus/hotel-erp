<?php

use App\Models\Empresa;
use App\Models\Habitacion;
use App\Models\WebTipoOverride;
use App\Services\TarifarioService;

function crearHabitacionVendible(string $tipo, float $precio = 100): Habitacion
{
    $empresa = Empresa::find(1);
    if (! $empresa) {
        $empresa = new Empresa(['nombre' => 'Mi Hostal Test']);
        $empresa->id = 1;
        $empresa->save();
    }

    return Habitacion::factory()->create([
        'empresa_id'   => $empresa->id,
        'tipo'         => $tipo,
        'estado'       => 'disponible',
        'precio_noche' => $precio,
    ]);
}

test('paraWeb incluye un tipo con stock y sin override', function () {
    crearHabitacionVendible('estandar', 70);

    $tipos = (new TarifarioService())->paraWeb();

    expect(collect($tipos)->pluck('tipo'))->toContain('estandar');
});

test('paraWeb excluye un tipo oculto manualmente aunque tenga stock', function () {
    crearHabitacionVendible('doble_2_1', 90);
    WebTipoOverride::create(['tipo' => 'doble_2_1', 'oculto' => true, 'actualizado_por' => 'Admin Test']);

    $tipos = (new TarifarioService())->paraWeb();

    expect(collect($tipos)->pluck('tipo'))->not->toContain('doble_2_1');
});

test('paraWeb vuelve a incluir un tipo cuando el override se desactiva', function () {
    crearHabitacionVendible('doble_2_2', 120);
    $override = WebTipoOverride::create(['tipo' => 'doble_2_2', 'oculto' => true]);
    $override->update(['oculto' => false]);

    $tipos = (new TarifarioService())->paraWeb();

    expect(collect($tipos)->pluck('tipo'))->toContain('doble_2_2');
});

test('tiposOcultosManualmente solo devuelve los tipos con oculto=true', function () {
    WebTipoOverride::create(['tipo' => 'doble_2_1', 'oculto' => true]);
    WebTipoOverride::create(['tipo' => 'doble_2_2', 'oculto' => false]);

    expect((new TarifarioService())->tiposOcultosManualmente())
        ->toBe(['doble_2_1']);
});

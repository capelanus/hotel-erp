<?php

use App\Models\Empresa;
use App\Models\Habitacion;
use App\Models\Usuario;
use App\Models\WebTipoOverride;
use Illuminate\Support\Facades\Cache;

function crearAdmin(string $rol = 'admin'): Usuario
{
    $empresa = Empresa::find(1);
    if (! $empresa) {
        $empresa = new Empresa(['nombre' => 'Mi Hostal Test']);
        $empresa->id = 1;
        $empresa->save();
    }

    return Usuario::create([
        'empresa_id' => $empresa->id,
        'nombre'     => 'Admin Test',
        'email'      => uniqid('admin').'@test.local',
        'password'   => bcrypt('secret'),
        'rol'        => $rol,
    ]);
}

test('un admin puede ocultar un tipo desde la torre de control', function () {
    $admin = crearAdmin();
    Habitacion::factory()->create(['empresa_id' => 1, 'tipo' => 'estandar', 'estado' => 'disponible']);

    $this->actingAs($admin)
        ->post(route('web.tipos.toggle', 'estandar'))
        ->assertRedirect(route('web.index'))
        ->assertSessionHas('status');

    $override = WebTipoOverride::where('tipo', 'estandar')->first();
    expect($override->oculto)->toBeTrue();
    expect($override->actualizado_por)->toBe('Admin Test');
});

test('un segundo toggle vuelve a mostrar el tipo', function () {
    $admin = crearAdmin();
    WebTipoOverride::create(['tipo' => 'estandar', 'oculto' => true]);

    $this->actingAs($admin)->post(route('web.tipos.toggle', 'estandar'));

    expect(WebTipoOverride::where('tipo', 'estandar')->first()->oculto)->toBeFalse();
});

test('ocultar un tipo invalida la cache publica del tarifario de inmediato', function () {
    $admin = crearAdmin();
    Habitacion::factory()->create(['empresa_id' => 1, 'tipo' => 'estandar', 'estado' => 'disponible']);
    Cache::put('tarifario_web', ['tipos' => [['tipo' => 'estandar']]], 60);

    $this->actingAs($admin)->post(route('web.tipos.toggle', 'estandar'));

    expect(Cache::has('tarifario_web'))->toBeFalse();
});

test('un tipo inexistente devuelve 404', function () {
    $admin = crearAdmin();

    $this->actingAs($admin)
        ->post(route('web.tipos.toggle', 'no_existe'))
        ->assertNotFound();
});

test('un usuario no autenticado no puede togglear', function () {
    $this->post(route('web.tipos.toggle', 'estandar'))->assertRedirect(route('login'));
});

test('un recepcionista sin permiso de admin es redirigido', function () {
    $recepcionista = crearAdmin('recepcionista');

    $this->actingAs($recepcionista)
        ->post(route('web.tipos.toggle', 'estandar'))
        ->assertRedirect(route('dashboard'));

    expect(WebTipoOverride::where('tipo', 'estandar')->exists())->toBeFalse();
});

test('la torre de control muestra quien oculto un tipo y cuando', function () {
    $admin = crearAdmin();
    Habitacion::factory()->create(['empresa_id' => 1, 'tipo' => 'estandar', 'estado' => 'disponible']);
    WebTipoOverride::create(['tipo' => 'estandar', 'oculto' => true, 'actualizado_por' => 'Admin Test']);

    $this->actingAs($admin)
        ->get(route('web.index'))
        ->assertOk()
        ->assertSee('Oculto manualmente')
        ->assertSee('Admin Test')
        ->assertSee('Mostrar en la web');
});

test('un tipo oculto manualmente no aparece en el endpoint publico', function () {
    crearAdmin();
    Habitacion::factory()->create(['empresa_id' => 1, 'tipo' => 'estandar', 'estado' => 'disponible']);
    WebTipoOverride::create(['tipo' => 'estandar', 'oculto' => true]);

    $this->get('/api/web/tarifario')
        ->assertOk()
        ->assertJsonMissing(['tipo' => 'estandar']);
});

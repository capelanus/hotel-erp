<?php

use App\Models\Empresa;
use App\Models\IcalFeed;
use App\Models\Usuario;
use Illuminate\Support\Facades\Http;

function crearAdminIcal(): Usuario
{
    $empresa = Empresa::find(1);
    if (! $empresa) {
        $empresa = new Empresa(['nombre' => 'Mi Hostal Test']);
        $empresa->id = 1;
        $empresa->save();
    }

    return Usuario::create([
        'empresa_id' => $empresa->id, 'nombre' => 'Admin Test',
        'email' => uniqid('admin').'@test.local', 'password' => bcrypt('secret'), 'rol' => 'admin',
    ]);
}

test('un admin puede guardar la url de un feed', function () {
    $admin = crearAdminIcal();

    $this->actingAs($admin)
        ->post(route('web.ical.guardar', 'estandar'), ['url' => 'https://admin.booking.com/estandar.ics', 'activo' => '1'])
        ->assertRedirect(route('web.index'));

    $feed = IcalFeed::where('tipo', 'estandar')->first();
    expect($feed->url)->toBe('https://admin.booking.com/estandar.ics');
    expect($feed->activo)->toBeTrue();
});

test('guardar con url vacia elimina el feed existente', function () {
    $admin = crearAdminIcal();
    IcalFeed::create(['tipo' => 'estandar', 'url' => 'https://old.test/x.ics', 'activo' => true]);

    $this->actingAs($admin)->post(route('web.ical.guardar', 'estandar'), ['url' => '']);

    expect(IcalFeed::where('tipo', 'estandar')->exists())->toBeFalse();
});

test('una url invalida es rechazada', function () {
    $admin = crearAdminIcal();

    $this->actingAs($admin)
        ->post(route('web.ical.guardar', 'estandar'), ['url' => 'no-es-una-url'])
        ->assertSessionHasErrors('url');
});

test('un tipo inexistente devuelve 404 al guardar', function () {
    $admin = crearAdminIcal();

    $this->actingAs($admin)
        ->post(route('web.ical.guardar', 'no_existe'), ['url' => 'https://x.test/a.ics'])
        ->assertNotFound();
});

test('sincronizar ahora ejecuta el comando para ese feed', function () {
    Http::fake(['*' => Http::response("BEGIN:VCALENDAR\nEND:VCALENDAR", 200)]);
    $admin = crearAdminIcal();
    $feed  = IcalFeed::create(['tipo' => 'estandar', 'url' => 'https://x.test/a.ics', 'activo' => true]);

    $this->actingAs($admin)
        ->post(route('web.ical.sincronizar', 'estandar'))
        ->assertRedirect(route('web.index'));

    expect($feed->fresh()->ultimo_intento_at)->not->toBeNull();
});

test('un recepcionista no puede guardar feeds', function () {
    $recepcionista = Usuario::create([
        'empresa_id' => tap(Empresa::find(1) ?? new Empresa(['nombre' => 'x']), function ($e) {
            if (! $e->id) { $e->id = 1; $e->save(); }
        })->id,
        'nombre' => 'Recep', 'email' => uniqid('r').'@test.local', 'password' => bcrypt('secret'), 'rol' => 'recepcionista',
    ]);

    $this->actingAs($recepcionista)
        ->post(route('web.ical.guardar', 'estandar'), ['url' => 'https://x.test/a.ics'])
        ->assertRedirect(route('dashboard'));

    expect(IcalFeed::where('tipo', 'estandar')->exists())->toBeFalse();
});

<?php

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Estancia;
use App\Models\Habitacion;
use App\Models\Usuario;

function crearEmpresaYUsuario(): Usuario
{
    $empresa = Empresa::find(1);
    if (! $empresa) {
        $empresa = new Empresa(['nombre' => 'Mi Hostal Test']);
        $empresa->id = 1;
        $empresa->save();
    }

    return Usuario::create([
        'empresa_id' => $empresa->id,
        'nombre'     => 'Recepcion Test',
        'email'      => uniqid('user').'@test.local',
        'password'   => bcrypt('secret'),
        'rol'        => 'recepcionista',
    ]);
}

function crearEstanciaFinalizada(array $overrides = []): Estancia
{
    $habitacion = Habitacion::factory()->create(['empresa_id' => 1]);
    $cliente    = Cliente::create(array_merge([
        'empresa_id' => 1,
        'nombre'     => 'Juan Perez',
        'whatsapp'   => '+51 987 654 321',
    ], $overrides['cliente'] ?? []));

    return Estancia::create(array_merge([
        'empresa_id'     => 1,
        'cliente_id'     => $cliente->id,
        'habitacion_id'  => $habitacion->id,
        'checkin_fecha'  => now()->subDays(2)->toDateString(),
        'checkout_fecha' => now()->subDays(1)->toDateString(),
        'checkout_hora'  => '11:00:00',
        'estado'         => 'finalizada',
        'noches'         => 1,
    ], collect($overrides)->except('cliente')->all()));
}

test('una estancia finalizada hace mas de 24h aparece en la cola', function () {
    $user = crearEmpresaYUsuario();
    crearEstanciaFinalizada();

    $this->actingAs($user)
        ->get(route('resenas.index'))
        ->assertOk()
        ->assertSee('Juan Perez')
        ->assertSee('Enviar por WhatsApp');
});

test('una estancia con checkout de hace menos de 24h no aparece', function () {
    $user = crearEmpresaYUsuario();
    crearEstanciaFinalizada([
        'checkout_fecha' => now()->toDateString(),
        'checkout_hora'  => now()->subHours(2)->format('H:i:s'),
    ]);

    $this->actingAs($user)
        ->get(route('resenas.index'))
        ->assertOk()
        ->assertDontSee('Juan Perez');
});

test('una estancia ya marcada como enviada no vuelve a aparecer', function () {
    $user = crearEmpresaYUsuario();
    crearEstanciaFinalizada(['resena_solicitada_at' => now()]);

    $this->actingAs($user)
        ->get(route('resenas.index'))
        ->assertOk()
        ->assertDontSee('Juan Perez');
});

test('una estancia no finalizada (aun ocupada) no aparece', function () {
    $user = crearEmpresaYUsuario();
    crearEstanciaFinalizada(['estado' => 'ocupada']);

    $this->actingAs($user)
        ->get(route('resenas.index'))
        ->assertOk()
        ->assertDontSee('Juan Perez');
});

test('un checkout de hace mas de 14 dias ya no aparece', function () {
    $user = crearEmpresaYUsuario();
    crearEstanciaFinalizada([
        'checkin_fecha'  => now()->subDays(20)->toDateString(),
        'checkout_fecha' => now()->subDays(18)->toDateString(),
    ]);

    $this->actingAs($user)
        ->get(route('resenas.index'))
        ->assertOk()
        ->assertDontSee('Juan Perez');
});

test('sin telefono valido no muestra boton de whatsapp', function () {
    $user = crearEmpresaYUsuario();
    crearEstanciaFinalizada(['cliente' => ['whatsapp' => null, 'telefono' => null]]);

    $this->actingAs($user)
        ->get(route('resenas.index'))
        ->assertOk()
        ->assertSee('Sin teléfono válido');
});

test('marcar como enviada la saca de la cola', function () {
    $user     = crearEmpresaYUsuario();
    $estancia = crearEstanciaFinalizada();

    $this->actingAs($user)
        ->post(route('resenas.marcarEnviada', $estancia))
        ->assertRedirect(route('resenas.index'));

    expect($estancia->fresh()->resena_solicitada_at)->not->toBeNull();

    $this->actingAs($user)
        ->get(route('resenas.index'))
        ->assertDontSee('Juan Perez');
});

test('el link de whatsapp incluye el mensaje y el telefono limpio', function () {
    $user = crearEmpresaYUsuario();
    crearEstanciaFinalizada(['cliente' => ['whatsapp' => '+51 987-654 321']]);

    $response = $this->actingAs($user)->get(route('resenas.index'));

    $response->assertOk();
    $response->assertSee('https://wa.me/51987654321?text=', false);
});

test('un usuario no autenticado es redirigido al login', function () {
    $this->get(route('resenas.index'))->assertRedirect(route('login'));
});

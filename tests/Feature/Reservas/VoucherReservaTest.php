<?php

use App\Models\Ajuste;
use App\Models\Reserva;
use App\Services\ReservaLifecycle;
use App\Services\ReservaMensajes;
use App\Support\CodigoReserva;
use Tests\Support\ReservaFixtures as F;

beforeEach(function () {
    $this->user = F::usuario();
    F::habitacion();
});

/* ── El código ──────────────────────────────────────────────────── */

test('toda reserva nace con un código legible y único', function () {
    $a = F::reserva();
    $b = F::reserva();

    expect($a->codigo)->toStartWith('LL-');
    expect($a->codigo)->not->toBe($b->codigo);

    // Sin caracteres que se confundan al dictarlos por teléfono.
    expect(substr($a->codigo, 3))->not->toMatch('/[OIL0125SBZ]/');
});

test('el código se respeta si viene dado y no se pisa al guardar', function () {
    $r = F::reserva(['codigo' => 'LL-TEST']);
    expect($r->codigo)->toBe('LL-TEST');

    $r->update(['num_pax' => 3]);
    expect($r->fresh()->codigo)->toBe('LL-TEST');
});

test('se reconoce el código escrito de cualquier forma', function () {
    expect(CodigoReserva::normalizar('ll-4k7q'))->toBe('LL-4K7Q');
    expect(CodigoReserva::normalizar('4K7Q'))->toBe('LL-4K7Q');
    expect(CodigoReserva::normalizar('LL 4k7q'))->toBe('LL-4K7Q');

    expect(CodigoReserva::pareceCodigo('LL-4K7Q'))->toBeTrue();
    expect(CodigoReserva::pareceCodigo('4K7Q'))->toBeTrue();
    // Un documento o un teléfono no es un código.
    expect(CodigoReserva::pareceCodigo('40000002'))->toBeFalse();
    expect(CodigoReserva::pareceCodigo('999888777'))->toBeFalse();
    expect(CodigoReserva::pareceCodigo('Ana'))->toBeFalse();
});

/* ── El voucher ─────────────────────────────────────────────────── */

test('el voucher se descarga como PDF con el nombre del huésped', function () {
    $r = F::reserva(['nombre_huesped' => 'Eva Paredes']);

    $res = $this->actingAs($this->user)->get(route('reservas.voucher', $r));

    $res->assertOk();
    $res->assertHeader('content-type', 'application/pdf');
    expect($res->headers->get('content-disposition'))
        ->toContain('Reserva-' . $r->codigo . '-Eva-Paredes.pdf');

    // Un PDF de verdad, no una página de error con cabecera de PDF.
    expect(substr($res->getContent(), 0, 4))->toBe('%PDF');
});

test('el voucher muestra el código, la dirección y los enlaces para llegar', function () {
    Ajuste::set('hotel_direccion', 'Av. Ejemplo 123, Lima');
    Ajuste::set('hotel_maps_url', 'https://maps.app.goo.gl/ejemplo');

    $r = F::reserva(['total' => 160]);
    app(ReservaLifecycle::class)->agregarAbono($r, 40, 'yape_plin', null, $this->user);

    $datos = app(App\Services\VoucherReserva::class)->datos($r->fresh());

    expect($datos['codigo'])->toBe($r->codigo);
    expect($datos['direccion'])->toBe('Av. Ejemplo 123, Lima');
    expect($datos['mapsUrl'])->toBe('https://maps.app.goo.gl/ejemplo');
    expect($datos['wazeUrl'])->toContain('waze.com');
    expect($datos['pagado'])->toBe(40.0);
    expect($datos['porPagar'])->toBe(120.0);
});

test('sin enlace de mapas configurado se arma una búsqueda por dirección', function () {
    Ajuste::set('hotel_direccion', 'Av. Ejemplo 123, Lima');
    Ajuste::set('hotel_maps_url', null);

    expect(Ajuste::mapsUrl())
        ->toContain('google.com/maps')
        ->toContain(urlencode('Av. Ejemplo 123, Lima'));
});

/* ── Llegar con el código ───────────────────────────────────────── */

test('recepción encuentra la reserva por el código, en minúscula y sin prefijo', function () {
    $r = F::reserva(['nombre_huesped' => 'Eva Paredes', 'fecha_llegada' => today()->toDateString()]);
    $cuerpo = substr($r->codigo, 3);

    foreach ([$r->codigo, strtolower($r->codigo), $cuerpo, strtolower($cuerpo)] as $tecleado) {
        $res = $this->actingAs($this->user)
            ->getJson(route('reservas.porCodigo', ['codigo' => $tecleado]));

        $res->assertOk();
        expect($res->json('reserva.id'))->toBe($r->id);
        expect($res->json('reserva.codigo'))->toBe($r->codigo);
        expect($res->json('usable'))->toBeTrue();
    }
});

test('un código que no existe responde sin reserva y sin reventar', function () {
    $res = $this->actingAs($this->user)->getJson(route('reservas.porCodigo', ['codigo' => 'LL-ZZZZ']));

    $res->assertOk();
    expect($res->json('reserva'))->toBeNull();
    expect($res->json('error'))->not->toBeNull();
});

test('una reserva ya cerrada se encuentra pero avisa que no admite check-in', function () {
    $r = F::reserva(['estado' => 'llego']);

    $res = $this->actingAs($this->user)->getJson(route('reservas.porCodigo', ['codigo' => $r->codigo]));

    $res->assertOk();
    expect($res->json('reserva.id'))->toBe($r->id);
    expect($res->json('usable'))->toBeFalse();
});

test('el buscador de /reservas encuentra por código sin confundirlo con un documento', function () {
    $r    = F::reserva(['nombre_huesped' => 'Eva Paredes']);
    $otra = F::reserva(['nombre_huesped' => 'Otro Huésped']);

    $res = $this->actingAs($this->user)->get(route('reservas.index', ['q' => $r->codigo, 'tab' => 'activas']));

    $res->assertOk()->assertSee('Eva Paredes')->assertDontSee('Otro Huésped');
});

/* ── El mensaje de WhatsApp ─────────────────────────────────────── */

test('la confirmación y el recordatorio llevan el código', function () {
    $r = F::reserva();
    $mensajes = app(ReservaMensajes::class);

    expect($mensajes->confirmacion($r))->toContain($r->codigo);
    expect($mensajes->recordatorio($r))->toContain($r->codigo);
});

test('los mensajes usan la dirección de Ajustes', function () {
    Ajuste::set('hotel_direccion', 'Nueva Dirección 123, Lima');

    expect(app(ReservaMensajes::class)->confirmacion(F::reserva()))
        ->toContain('Nueva Dirección 123, Lima');
});

/* ── Ajustes ────────────────────────────────────────────────────── */

test('guardar ajustes no borra los datos del hostel', function () {
    // El controlador recorre Ajuste::CAMPOS y guarda null para la clave que no
    // llegó validada: si alguien agrega un campo y olvida la regla, se borra
    // en el primer guardado. Este test lo caza.
    Ajuste::set('hotel_direccion', 'Av. Ejemplo 123, Lima');
    Ajuste::set('hotel_telefono', '+51 999 999 999');

    $this->actingAs($this->user)->post(route('ajustes.update'), [
        'hotel_direccion' => 'Av. Ejemplo 123, Lima',
        'hotel_telefono'  => '+51 999 999 999',
        'hotel_checkin'   => '13:00',
        'hotel_checkout'  => '12:00',
        'yape_numero'     => '987654321',
    ])->assertRedirect();

    expect(Ajuste::direccion())->toBe('Av. Ejemplo 123, Lima');
    expect(Ajuste::telefonoHotel())->toBe('+51 999 999 999');
    expect(Ajuste::horaCheckin())->toBe('13:00');
});

test('las pantallas que tocan el código y el voucher cargan bien', function () {
    $r = F::reserva();

    $this->actingAs($this->user)->get(route('clientes.create', ['tipo' => 'walkin']))
        ->assertOk()->assertSee('Trae código de reserva', false);

    $this->actingAs($this->user)->get(route('reservas.show', $r))
        ->assertOk()->assertSee($r->codigo)->assertSee('Voucher PDF', false);

    $this->actingAs($this->user)->get(route('ajustes.index'))
        ->assertOk()->assertSee('Datos del hostel', false);
});

<?php

use App\Models\Ajuste;
use App\Models\MensajeWhatsapp;
use App\Services\WhatsappCloud;
use Carbon\Carbon;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\ReservaFixtures as F;

/**
 * Cuando una habitación pasa a limpieza (check-out o cambio de habitación)
 * se manda un WhatsApp a limpieza por la Cloud API de Meta, como plantilla.
 * Nunca debe frenar el check-out: si Meta falla, queda en cola y se reintenta.
 */
beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-17 11:40:00', 'America/Lima'));
    $this->recep = F::usuario('recepcionista', 'Pedro Ramos');
    $this->admin = F::usuario('admin', 'Mario');
    $this->h306  = F::habitacion('estandar', 80, 100, ['numero' => '306', 'estado' => 'ocupada']);
    $this->e = F::estancia($this->h306, [
        'tipo_llegada' => 'walkin', 'cliente' => F::cliente(['nombre' => 'Iván José Campos']),
        'checkout_fecha' => '2026-10-17', 'checkout_hora' => '12:00:00',
    ]);

    app(WhatsappCloud::class)->guardarToken('EAAG' . str_repeat('x', 40));
    Ajuste::set('whatsapp_activo', '1');
    Ajuste::set('whatsapp_phone_number_id', '123456789012345');
    Ajuste::set('whatsapp_destinos_limpieza', '+51 987 654 321, 912345678');
});

afterEach(fn () => Carbon::setTestNow());

function metaOk()
{
    Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.ABC']]], 200)]);
}

test('al hacer check-out se manda la plantilla a cada número de limpieza', function () {
    metaOk();

    $this->actingAs($this->recep)->post(route('estancias.checkout', $this->e))->assertRedirect();

    $msgs = MensajeWhatsapp::orderBy('id')->get();
    expect($msgs->pluck('destino')->all())->toBe(['51987654321', '51912345678']);
    expect($msgs->every(fn ($m) => $m->estado === 'enviado' && $m->wamid === 'wamid.ABC'))->toBeTrue();
    expect($msgs[0]->parametros)->toBe(['306', '11:40', 'check-out · walk-in', 'Iván José Campos']);

    Http::assertSent(function (HttpRequest $r) {
        return $r->url() === 'https://graph.facebook.com/' . WhatsappCloud::VERSION_API . '/123456789012345/messages'
            && $r->hasHeader('Authorization', 'Bearer EAAG' . str_repeat('x', 40))
            && $r['type'] === 'template'
            && $r['template']['name'] === 'limpieza_pendiente'
            && $r['template']['language']['code'] === 'es'
            && $r['template']['components'][0]['parameters'][3]['text'] === 'Iván José Campos';
    });
});

test('al cambiar de habitación se avisa que la anterior quedó para limpiar', function () {
    metaOk();
    $h307 = F::habitacion('estandar', 90, 100, ['numero' => '307']);

    $this->actingAs($this->recep)->post(route('estancias.aplicarCambio', $this->e), [
        'habitacion_nueva_id' => $h307->id, 'noches_extra' => 0,
    ])->assertSessionHasNoErrors();

    $m = MensajeWhatsapp::first();
    expect($m->parametros[0])->toBe('306');
    expect($m->parametros[2])->toBe('cambio a la hab. 307 · walk-in');
});

test('si Meta no responde, el check-out se hace igual y el aviso queda para reintentar', function () {
    $metaCaida = true;
    Http::fake(['graph.facebook.com/*' => function () use (&$metaCaida) {
        return $metaCaida
            ? Http::response(['error' => ['message' => 'Service unavailable']], 503)
            : Http::response(['messages' => [['id' => 'wamid.ABC']]], 200);
    }]);

    $this->actingAs($this->recep)->post(route('estancias.checkout', $this->e))->assertRedirect();

    expect($this->e->fresh()->estado)->toBe('finalizada');
    $m = MensajeWhatsapp::first();
    expect($m->estado)->toBe('pendiente');
    expect($m->intentos)->toBe(1);
    expect($m->ultimo_error)->toContain('503');
    expect($m->proximo_intento_at->gt(now()))->toBeTrue();

    // Cuando Meta vuelve, el scheduler lo manda.
    $metaCaida = false;
    Carbon::setTestNow(now()->addMinutes(2));
    $this->artisan('whatsapp:enviar')->assertSuccessful();
    expect(MensajeWhatsapp::where('estado', 'enviado')->count())->toBe(2);
});

test('un error de configuración (token o plantilla) no se reintenta', function () {
    Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['message' => 'Template name does not exist']], 404)]);

    $this->actingAs($this->recep)->post(route('estancias.checkout', $this->e))->assertRedirect();

    $m = MensajeWhatsapp::first();
    expect($m->estado)->toBe('fallido');
    expect($m->ultimo_error)->toContain('Template name does not exist');
});

test('apagado no encola nada', function () {
    Http::fake();
    Ajuste::set('whatsapp_activo', '');

    $this->actingAs($this->recep)->post(route('estancias.checkout', $this->e))->assertRedirect();

    expect(MensajeWhatsapp::count())->toBe(0);
    Http::assertNothingSent();
});

test('el token se guarda cifrado y no se muestra en Ajustes', function () {
    $this->actingAs($this->admin)->post(route('ajustes.whatsapp.update'), [
        'whatsapp_activo' => 1, 'whatsapp_token' => 'EAAGnuevo' . str_repeat('y', 30),
        'whatsapp_phone_number_id' => '999888777666', 'whatsapp_plantilla_limpieza' => 'limpieza_pendiente',
        'whatsapp_idioma' => 'es', 'whatsapp_destinos_limpieza' => '+51 987 654 321',
    ])->assertRedirect(route('ajustes.index'));

    $guardado = Ajuste::where('clave', 'whatsapp_token')->value('valor');
    expect($guardado)->not->toContain('EAAGnuevo');
    expect(app(WhatsappCloud::class)->token())->toBe('EAAGnuevo' . str_repeat('y', 30));

    $this->get(route('ajustes.index'))->assertOk()
        ->assertSee('WhatsApp · avisos a limpieza')->assertDontSee('EAAGnuevo');

    // Guardar sin escribir token no lo borra.
    $this->post(route('ajustes.whatsapp.update'), [
        'whatsapp_activo' => 1, 'whatsapp_phone_number_id' => '999888777666', 'whatsapp_destinos_limpieza' => '+51 987 654 321',
    ]);
    expect(app(WhatsappCloud::class)->token())->toBe('EAAGnuevo' . str_repeat('y', 30));
});

test('un número mal escrito se rechaza', function () {
    $this->actingAs($this->admin)->post(route('ajustes.whatsapp.update'), [
        'whatsapp_activo' => 1, 'whatsapp_phone_number_id' => '999888777666', 'whatsapp_destinos_limpieza' => '+51 987 654 321, abc',
    ])->assertSessionHasErrors('whatsapp_destinos_limpieza');
});

test('el botón de prueba manda la plantilla y muestra el resultado', function () {
    metaOk();

    $this->actingAs($this->admin)->post(route('ajustes.whatsapp.probar'))
        ->assertRedirect(route('ajustes.index'))
        ->assertSessionHas('success', fn ($m) => str_contains($m, '+51987654321: enviado'));

    expect(MensajeWhatsapp::where('evento', 'prueba')->count())->toBe(2);
});

test('solo el administrador configura WhatsApp', function () {
    $this->actingAs($this->recep)->post(route('ajustes.whatsapp.update'), ['whatsapp_activo' => 0])->assertRedirect();
    expect(Ajuste::get('whatsapp_activo'))->toBe('1');
});

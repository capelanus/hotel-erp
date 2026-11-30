<?php

use App\Models\Ajuste;
use App\Models\Notificacion;
use App\Models\WebhookEntrega;
use App\Services\ReservaLifecycle;
use App\Services\Webhooks;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\Support\ReservaFixtures as F;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-05 12:00:00', 'America/Lima'));
    Ajuste::set('webhook_url', 'https://n8n.test/webhook/hostal');
    Ajuste::set('webhook_secret', 'secreto-de-prueba');
    $this->wh = app(Webhooks::class);
    $this->lc = app(ReservaLifecycle::class);
    $this->user = F::usuario();
    F::habitacion('estandar', 80, 100);
});

afterEach(fn () => Carbon::setTestNow());

/* ── Qué se encola ──────────────────────────────────────────────── */

test('sin URL o sin secreto no se encola nada', function () {
    Ajuste::set('webhook_url', null);

    $this->lc->registrarCreacion(F::reserva(), $this->user);

    expect(WebhookEntrega::count())->toBe(0);
    expect($this->wh->activo())->toBeFalse();
});

test('crear, abonar y confirmar encolan sus eventos', function () {
    $r = F::reserva();
    $this->lc->registrarCreacion($r, $this->user);
    $this->lc->agregarAbono($r, 40, 'yape_plin', null, $this->user);

    $eventos = WebhookEntrega::orderBy('id')->pluck('evento')->all();

    expect($eventos)->toBe([
        'reserva.creada',
        'reserva.adelanto_registrado',
        'reserva.confirmada',
    ]);
});

test('el check-in, el no-show y la cancelación encolan su evento', function () {
    $hab = \App\Models\Habitacion::first();

    $llego = F::reserva(['estado' => 'confirmada']);
    $this->lc->registrarLlegada($llego, F::estancia($hab), $this->user);

    $noShow = F::reserva(['estado' => 'confirmada']);
    $this->lc->marcarNoShow($noShow, null, 'Automático');

    $cancelada = F::reserva(['estado' => 'confirmada']);
    $this->lc->cancelar($cancelada, true, $this->user, 'Cancelación tardía');

    expect(WebhookEntrega::pluck('evento')->all())
        ->toEqualCanonicalizing(['reserva.llego', 'reserva.no_show', 'reserva.cancelada']);

    $cancel = WebhookEntrega::where('evento', 'reserva.cancelada')->first();
    expect($cancel->payload['detalle']['con_cargo'])->toBeTrue();
    expect($cancel->payload['detalle']['motivo'])->toBe('Cancelación tardía');
});

test('el payload lleva lo que n8n necesita para escribir al huésped', function () {
    $r = F::reserva(['telefono_huesped' => '+51987654321', 'total' => 260, 'noches' => 3]);
    $this->lc->registrarCreacion($r, $this->user);

    $payload = WebhookEntrega::first()->payload;

    expect($payload['evento'])->toBe('reserva.creada');
    expect($payload['hotel'])->toBe('Mi Hostal Hostel');
    expect($payload['reserva']['huesped']['whatsapp'])->toBe('51987654321');
    expect($payload['reserva']['estadia']['noches'])->toBe(3);
    expect($payload['reserva']['dinero'])->toMatchArray(['total' => 260.0, 'abonado' => 0.0, 'por_pagar' => 260.0, 'moneda' => 'PEN']);
    expect($payload['reserva']['url'])->toContain('/reservas/' . $r->id);
});

test('si la transacción se cae, el aviso no queda encolado', function () {
    $r = F::reserva(['estado' => 'confirmada']);

    try {
        \Illuminate\Support\Facades\DB::transaction(function () use ($r) {
            $this->lc->marcarNoShow($r, null, 'Automático');
            throw new \RuntimeException('algo falló después');
        });
    } catch (\RuntimeException) {
        // esperado
    }

    expect(WebhookEntrega::count())->toBe(0);
    expect($r->fresh()->estado)->toBe('confirmada');
});

/* ── Entrega ────────────────────────────────────────────────────── */

test('la entrega va firmada y con las cabeceras de trazabilidad', function () {
    Http::fake(['*' => Http::response('ok', 200)]);
    $r = F::reserva();
    $this->lc->registrarCreacion($r, $this->user);
    $entrega = WebhookEntrega::first();

    $this->artisan('webhooks:enviar')->assertSuccessful();

    Http::assertSent(function ($request) use ($entrega) {
        $firma = 'sha256=' . hash_hmac('sha256', $request->body(), 'secreto-de-prueba');

        return $request->url() === 'https://n8n.test/webhook/hostal'
            && $request->header('X-Llama-Event')[0] === 'reserva.creada'
            && $request->header('X-Llama-Delivery')[0] === $entrega->uuid
            && $request->header('X-Llama-Signature')[0] === $firma;
    });

    $entrega->refresh();
    expect($entrega->estado)->toBe('enviado');
    expect($entrega->respuesta_http)->toBe(200);
    expect($entrega->enviado_at)->not->toBeNull();
});

test('un fallo reprograma con espera creciente y conserva el mismo uuid', function () {
    Http::fake(['*' => Http::response('boom', 500)]);
    $this->lc->registrarCreacion(F::reserva(), $this->user);
    $uuid = WebhookEntrega::first()->uuid;

    $this->artisan('webhooks:enviar')->assertSuccessful();

    $e = WebhookEntrega::first();
    expect($e->estado)->toBe('pendiente');
    expect($e->intentos)->toBe(1);
    expect($e->ultimo_error)->toContain('HTTP 500');
    expect($e->proximo_intento_at->toDateTimeString())->toBe(now()->addSeconds(60)->toDateTimeString());
    expect($e->uuid)->toBe($uuid);

    // Aún no toca reintentar
    $this->artisan('webhooks:enviar')->assertSuccessful();
    expect(WebhookEntrega::first()->intentos)->toBe(1);
});

test('agotados los reintentos queda fallido y avisa en la campana', function () {
    Http::fake(['*' => Http::response('boom', 500)]);
    $this->lc->registrarCreacion(F::reserva(), $this->user);

    // Cada pasada avanza más que la espera más larga (6 h), así siempre toca reintentar
    for ($i = 0; $i < 6; $i++) {
        Carbon::setTestNow(now()->addHours(7));
        $this->artisan('webhooks:enviar')->assertSuccessful();
    }

    $e = WebhookEntrega::first();
    expect($e->estado)->toBe('fallido');
    expect($e->intentos)->toBe(6);
    expect($e->proximo_intento_at)->toBeNull();
    expect(Notificacion::where('tipo', 'webhook_fallido')->count())->toBe(1);
});

test('un timeout de red también se reintenta', function () {
    Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('Connection timed out'));
    $this->lc->registrarCreacion(F::reserva(), $this->user);

    $this->artisan('webhooks:enviar')->assertSuccessful();

    $e = WebhookEntrega::first();
    expect($e->estado)->toBe('pendiente');
    expect($e->ultimo_error)->toContain('timed out');
});

/* ── Configuración desde Ajustes ────────────────────────────────── */

test('el evento de prueba se entrega al instante', function () {
    Http::fake(['*' => Http::response('ok', 200)]);

    $this->actingAs($this->user)->post(route('ajustes.webhook.probar'))
        ->assertRedirect(route('ajustes.index'))
        ->assertSessionHas('success');

    expect(WebhookEntrega::where('evento', 'prueba')->first()->estado)->toBe('enviado');
});

test('regenerar el secreto cambia la firma', function () {
    $anterior = $this->wh->secreto();

    $this->actingAs($this->user)->post(route('ajustes.webhook.secreto'))->assertRedirect();

    expect($this->wh->secreto())->not->toBe($anterior);
    expect(strlen($this->wh->secreto()))->toBe(48);
});

test('un recepcionista no toca la configuración de webhooks', function () {
    $recep = F::usuario('recepcionista');

    $this->actingAs($recep)->post(route('ajustes.webhook.secreto'))->assertRedirect(route('dashboard'));
    $this->actingAs($recep)->post(route('ajustes.webhook.probar'))->assertRedirect(route('dashboard'));
});

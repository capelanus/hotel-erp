<?php

use App\Models\Reserva;
use App\Services\ReservaLifecycle;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-05 16:00:00', 'America/Lima'));
    $this->user  = F::usuario();
    $this->token = $this->user->createToken('n8n test')->plainTextToken;
    F::habitacion('estandar', 80, 100);
});

afterEach(fn () => Carbon::setTestNow());

function conToken(string $token): array
{
    return ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json'];
}

/**
 * Sanctum mira primero la sesión del guard web y solo después el Bearer, así
 * que tras un actingAs hay que soltar la sesión para probar el token de verdad.
 */
function soloToken($test): void
{
    $test->flushSession();
    app('auth')->forgetGuards();
}

/* ── Autenticación ──────────────────────────────────────────────── */

test('sin token no se entra', function () {
    $this->getJson('/api/reservas/seguimiento')->assertUnauthorized();
});

test('con un token revocado tampoco', function () {
    $this->user->tokens()->delete();

    $this->getJson('/api/reservas/seguimiento', conToken($this->token))->assertUnauthorized();
});

/* ── Seguimiento ────────────────────────────────────────────────── */

test('devuelve las listas de la bandeja con sus contadores', function () {
    F::reserva(['nombre_huesped' => 'Llega Manana', 'fecha_llegada' => '2026-10-06']);
    F::reserva(['nombre_huesped' => 'Paso La Hora', 'fecha_llegada' => '2026-10-04', 'hora_llegada' => '13:00:00']);

    $res = $this->getJson('/api/reservas/seguimiento', conToken($this->token))->assertOk();

    $res->assertJsonStructure([
        'generado_en',
        'contadores' => ['llegadas_hoy', 'sin_adelanto', 'manana_sin_recordar', 'por_cerrar', 'seguimientos_hoy', 'activas'],
        'listas' => ['llegan_hoy', 'sin_adelanto', 'sin_adelanto_vencido', 'manana_sin_recordar', 'paso_la_hora', 'seguimientos_hoy'],
    ]);

    expect($res->json('listas.manana_sin_recordar.0.huesped.nombre'))->toBe('Llega Manana');
    expect($res->json('listas.paso_la_hora.0.huesped.nombre'))->toBe('Paso La Hora');
    expect($res->json('contadores.manana_sin_recordar'))->toBe(1);
});

test('se puede pedir una sola lista y limitar el tamaño', function () {
    for ($i = 0; $i < 3; $i++) {
        F::reserva(['nombre_huesped' => "Huesped {$i}", 'fecha_llegada' => '2026-10-06']);
    }

    $res = $this->getJson('/api/reservas/seguimiento?lista=manana_sin_recordar&limite=2', conToken($this->token))->assertOk();

    expect(array_keys($res->json('listas')))->toBe(['manana_sin_recordar']);
    expect($res->json('listas.manana_sin_recordar'))->toHaveCount(2);
    expect($res->json('contadores.manana_sin_recordar'))->toBe(3, 'el contador no se recorta');
});

test('una lista inexistente se rechaza', function () {
    $this->getJson('/api/reservas/seguimiento?lista=inventada', conToken($this->token))
        ->assertStatus(422)->assertJsonValidationErrors('lista');
});

test('las de Booking no salen en las listas de cobro ni de recordatorio', function () {
    $feed = \App\Models\IcalFeed::create(['tipo' => 'estandar', 'url' => 'https://b.test/e.ics', 'activo' => true]);
    app(\App\Services\IcalReservas::class)->sincronizar($feed, [[
        'uid' => 'evt-1', 'inicio' => Carbon::parse('2026-10-06'), 'fin' => Carbon::parse('2026-10-08'), 'resumen' => null,
    ]]);

    $res = $this->getJson('/api/reservas/seguimiento', conToken($this->token))->assertOk();

    expect($res->json('listas.manana_sin_recordar'))->toHaveCount(0);
    expect($res->json('listas.sin_adelanto'))->toHaveCount(0);
});

/* ── Detalle ────────────────────────────────────────────────────── */

test('el detalle trae el mismo formato que el webhook', function () {
    $r = F::reserva(['telefono_huesped' => '+51987654321', 'total' => 260, 'noches' => 3]);
    app(ReservaLifecycle::class)->agregarAbono($r, 100, 'yape_plin', null, $this->user);

    $res = $this->getJson("/api/reservas/{$r->id}", conToken($this->token))->assertOk();

    expect($res->json('reserva.id'))->toBe($r->id);
    expect($res->json('reserva.estado'))->toBe('confirmada');
    expect($res->json('reserva.huesped.whatsapp'))->toBe('51987654321');
    expect($res->json('reserva.dinero'))->toMatchArray(['total' => 260.0, 'abonado' => 100.0, 'por_pagar' => 160.0]);
});

test('una reserva que no existe da 404', function () {
    $this->getJson('/api/reservas/999999', conToken($this->token))->assertNotFound();
});

/* ── Bitácora ───────────────────────────────────────────────────── */

test('n8n registra lo que envió y puede marcar la reserva como contactada', function () {
    $r = F::reserva(['estado' => 'confirmada', 'fecha_llegada' => '2026-10-06']);

    $res = $this->postJson("/api/reservas/{$r->id}/bitacora", [
        'canal' => 'whatsapp',
        'nota'  => 'Recordatorio de llegada enviado automáticamente',
        'proximo_seguimiento_at' => '2026-10-05T20:00:00-05:00',
        'marcar_recordada' => true,
    ], conToken($this->token))->assertCreated();

    expect($res->json('ok'))->toBeTrue();
    expect($res->json('marcada_recordada'))->toBeTrue();
    expect($res->json('reserva.estado'))->toBe('recordada');

    $r->refresh();
    expect($r->seguimientos)->toHaveCount(1);
    expect($r->seguimientos->first()->canal)->toBe('whatsapp');
    expect($r->seguimientos->first()->usuario_id)->toBeNull();
    expect($r->proximo_seguimiento_at)->not->toBeNull();
    expect($r->recordada_at)->not->toBeNull();
});

test('al marcarla contactada deja de salir en la lista de mañana', function () {
    $r = F::reserva(['estado' => 'confirmada', 'fecha_llegada' => '2026-10-06']);

    expect($this->getJson('/api/reservas/seguimiento?lista=manana_sin_recordar', conToken($this->token))
        ->json('listas.manana_sin_recordar'))->toHaveCount(1);

    $this->postJson("/api/reservas/{$r->id}/bitacora", [
        'canal' => 'whatsapp', 'nota' => 'Enviado', 'marcar_recordada' => true,
    ], conToken($this->token))->assertCreated();

    expect($this->getJson('/api/reservas/seguimiento?lista=manana_sin_recordar', conToken($this->token))
        ->json('listas.manana_sin_recordar'))->toHaveCount(0);
});

test('la nota es obligatoria y el canal tiene que ser válido', function () {
    $r = F::reserva();

    $this->postJson("/api/reservas/{$r->id}/bitacora", ['canal' => 'humo'], conToken($this->token))
        ->assertStatus(422)->assertJsonValidationErrors(['canal', 'nota']);

    expect($r->fresh()->seguimientos)->toHaveCount(0);
});

test('sobre una reserva ya cerrada la nota se guarda pero no cambia el estado', function () {
    $r = F::reserva(['estado' => 'cancelada_sin_cargo']);

    $res = $this->postJson("/api/reservas/{$r->id}/bitacora", [
        'canal' => 'llamada', 'nota' => 'Llamé para avisar', 'marcar_recordada' => true,
    ], conToken($this->token))->assertCreated();

    expect($res->json('marcada_recordada'))->toBeFalse();
    expect($r->fresh()->estado)->toBe('cancelada_sin_cargo');
    expect($r->fresh()->seguimientos)->toHaveCount(1);
});

/* ── Gestión de tokens ──────────────────────────────────────────── */

test('un admin crea el token y se muestra una sola vez', function () {
    $this->actingAs($this->user)->post(route('ajustes.tokens.store'), ['nombre' => 'n8n recordatorios'])
        ->assertRedirect(route('ajustes.index'))
        ->assertSessionHas('token_nuevo');

    $plano = session('token_nuevo');
    expect($plano)->toContain('|');

    // Se ve al volver a la pantalla…
    $this->actingAs($this->user)->get(route('ajustes.index'))->assertOk()->assertSee($plano, false);
    // …y ya no la siguiente vez
    $this->actingAs($this->user)->get(route('ajustes.index'))->assertOk()->assertDontSee($plano, false);

    // Y sirve de verdad contra la API
    soloToken($this);
    $this->getJson('/api/reservas/seguimiento', conToken($plano))->assertOk();
});

test('revocar el token corta el acceso', function () {
    $id = $this->user->tokens()->first()->id;

    $this->actingAs($this->user)->delete(route('ajustes.tokens.destroy', $id))->assertRedirect();

    soloToken($this);
    $this->getJson('/api/reservas/seguimiento', conToken($this->token))->assertUnauthorized();
});

test('un recepcionista no crea tokens', function () {
    $this->actingAs(F::usuario('recepcionista'))
        ->post(route('ajustes.tokens.store'), ['nombre' => 'mío'])
        ->assertRedirect(route('dashboard'));
});

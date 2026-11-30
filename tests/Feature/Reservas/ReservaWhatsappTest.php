<?php

use App\Models\Ajuste;
use App\Services\ReservaMensajes;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-05 10:00:00', 'America/Lima'));
    $this->user = F::usuario();
});

afterEach(fn () => Carbon::setTestNow());

test('enviar una plantilla abre wa.me y deja constancia en la bitácora', function () {
    $r = F::reserva(['telefono_huesped' => '+51987654321', 'fecha_llegada' => '2026-10-20']);

    $res = $this->actingAs($this->user)->post(route('reservas.whatsapp', [$r->id, 'confirmacion']));

    $res->assertRedirect();
    expect($res->headers->get('Location'))->toStartWith('https://wa.me/51987654321?text=');

    $r->refresh();
    expect($r->seguimientos)->toHaveCount(1);
    expect($r->seguimientos->first()->canal)->toBe('whatsapp');
    expect($r->seguimientos->first()->nota)->toContain('Confirmación');
    expect($r->estado)->toBe('solicitada', 'la confirmación no cambia el estado');
});

test('el recordatorio marca la reserva como contactada', function () {
    $r = F::reserva(['estado' => 'confirmada', 'fecha_llegada' => '2026-10-06']);

    $this->actingAs($this->user)->post(route('reservas.whatsapp', [$r->id, 'recordatorio']))->assertRedirect();

    $r->refresh();
    expect($r->estado)->toBe('recordada');
    expect($r->recordada_at)->not->toBeNull();
    expect($r->transiciones->last()->motivo)->toContain('WhatsApp');
});

test('«sigue en pie» también cuenta como contacto', function () {
    $r = F::reserva(['estado' => 'confirmada', 'fecha_llegada' => '2026-10-05', 'hora_llegada' => '08:00:00']);

    $this->actingAs($this->user)->post(route('reservas.whatsapp', [$r->id, 'sigue_en_pie']))->assertRedirect();

    expect($r->fresh()->estado)->toBe('recordada');
});

test('una reserva sin teléfono válido no puede enviar y avisa', function () {
    $r = F::reserva(['telefono_huesped' => null]);

    $this->actingAs($this->user)->post(route('reservas.whatsapp', [$r->id, 'confirmacion']))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($r->fresh()->seguimientos)->toHaveCount(0);
});

test('una plantilla inexistente devuelve 404', function () {
    $r = F::reserva();

    $this->actingAs($this->user)->post(route('reservas.whatsapp', [$r->id, 'inventada']))->assertNotFound();
});

test('la plantilla de adelanto incluye los datos de cobro y el plazo', function () {
    Ajuste::set('yape_numero', '987111222');
    Ajuste::set('yape_titular', 'Mi Hostal SAC');
    Ajuste::set('banco_cci', '00219100123456789012');

    $r = F::reserva(['fecha_llegada' => '2026-10-20', 'total' => 240, 'noches' => 3, 'fecha_limite_adelanto' => '2026-10-06 18:00:00']);
    $texto = app(ReservaMensajes::class)->texto($r, 'adelanto');

    expect($texto)->toContain('987111222')
        ->toContain('Mi Hostal SAC')
        ->toContain('00219100123456789012')
        ->toContain('240.00')
        ->toContain('06/10/2026');
});

test('sin datos de cobro la plantilla no inventa nada', function () {
    $r = F::reserva();
    $texto = app(ReservaMensajes::class)->texto($r, 'adelanto');

    expect($texto)->toContain('le pasamos los datos para el abono')
        ->not->toContain('Yape / Plin:');
});

test('la confirmación usa el total abonado real, no la columna adelanto', function () {
    $r = F::reserva(['total' => 160, 'adelanto' => 0]);
    app(\App\Services\ReservaLifecycle::class)->agregarAbono($r, 40, 'efectivo', null, $this->user);
    // Desincronizamos la columna a mano: los abonos deben mandar sobre ella.
    \App\Models\Reserva::where('id', $r->id)->update(['adelanto' => 999]);

    $texto = app(ReservaMensajes::class)->texto($r->fresh(), 'confirmacion');

    expect($texto)->toContain('ADELANTO    :   S/. 40.00')
        ->toContain('POR PAGAR   :   S/. 120.00');
});

/* ── Asignar habitación ─────────────────────────────────────────── */

test('asignar una habitación libre la vincula y lo anota', function () {
    $hab = F::habitacion('estandar', 80, 100, ['numero' => '201']);
    $r   = F::reserva(['fecha_llegada' => '2026-10-20', 'noches' => 2]);

    $this->actingAs($this->user)
        ->post(route('reservas.asignarHabitacion', $r), ['habitacion_id' => $hab->id])
        ->assertRedirect()->assertSessionHas('success');

    $r->refresh();
    expect($r->habitacion_id)->toBe($hab->id);
    expect($r->seguimientos->first()->nota)->toContain('201');
});

test('no deja asignar una habitación ya reservada en esas fechas', function () {
    $hab = F::habitacion('estandar', 80, 100, ['numero' => '201']);
    F::reserva(['nombre_huesped' => 'Primero', 'fecha_llegada' => '2026-10-20', 'noches' => 3, 'habitacion_id' => $hab->id, 'estado' => 'confirmada']);
    $segunda = F::reserva(['fecha_llegada' => '2026-10-21', 'noches' => 2]);

    $this->actingAs($this->user)
        ->post(route('reservas.asignarHabitacion', $segunda), ['habitacion_id' => $hab->id])
        ->assertRedirect()->assertSessionHas('error');

    expect($segunda->fresh()->habitacion_id)->toBeNull();
});

test('se puede liberar la habitación de una reserva', function () {
    $hab = F::habitacion('estandar', 80, 100, ['numero' => '201']);
    $r   = F::reserva(['fecha_llegada' => '2026-10-20', 'habitacion_id' => $hab->id]);

    $this->actingAs($this->user)
        ->post(route('reservas.asignarHabitacion', $r), ['habitacion_id' => ''])
        ->assertRedirect()->assertSessionHas('success');

    expect($r->fresh()->habitacion_id)->toBeNull();
});

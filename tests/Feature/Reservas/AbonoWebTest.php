<?php

use App\Models\Reserva;
use App\Services\ReservaLifecycle;
use App\Support\AdelantoWeb;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * Quien reserva por la web tiene que saber que para separar la habitación
 * debe abonar la primera noche con recepción; si no, su check-in queda
 * sujeto a disponibilidad. Antes la web decía "sin pagar nada ahora".
 */
beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-31 15:00:00', 'America/Lima'));
    F::habitacion('estandar', 80, 100, ['numero' => '302']);
    F::habitacion('estandar', 80, 100, ['numero' => '303']);
});

afterEach(fn () => Carbon::setTestNow());

function reservarWeb($test, array $extra = []): Reserva
{
    $test->post(route('booking.store'), array_merge([
        'tipo_habitacion' => 'estandar', 'fecha_llegada' => '2026-11-05', 'hora_llegada' => '14:00',
        'noches' => 3, 'num_pax' => 1, 'nombre_huesped' => 'Ana Torres', 'telefono_huesped' => '987654321',
    ], $extra))->assertRedirect();

    return Reserva::latest('id')->first();
}

test('el formulario avisa que se separa abonando la primera noche', function () {
    $this->get(route('booking.index'))->assertOk()
        ->assertSee('debes abonar el precio de la <strong>primera noche</strong>', false)
        ->assertSee('sujeto a disponibilidad')
        ->assertDontSee('sin pagar nada ahora')
        ->assertDontSee('Nada por adelantado');
});

test('la confirmación pide abonar la primera noche, con el monto y el WhatsApp de recepción', function () {
    $r = reservarWeb($this);
    $primera = AdelantoWeb::primeraNoche($r);

    expect($primera)->toBeLessThan((float) $r->total);   // 3 noches: solo se pide la primera

    $this->get(route('booking.confirmacion', $r->token_confirmacion))->assertOk()
        ->assertSee('Separa tu habitación abonando S/ ' . number_format($primera, 2) . ' (la primera noche)')
        ->assertSee('tu check-in queda sujeto a disponibilidad', false)
        ->assertSee('https://wa.me/51999999999?text=', false)
        ->assertSee(rawurlencode($r->token_confirmacion), false)
        ->assertDontSee('Nada por adelantado');
});

test('con código de descuento la primera noche también lleva el descuento', function () {
    $c = app(\App\Services\CodigosDescuento::class)->generar(50, 1, null, null, F::usuario('admin'))->first();
    $sin = AdelantoWeb::primeraNoche(reservarWeb($this, ['nombre_huesped' => 'Sin Codigo', 'telefono_huesped' => '912345678']));
    $con = AdelantoWeb::primeraNoche(reservarWeb($this, ['codigo_descuento' => $c->codigo]));

    expect($con)->toBe(round($sin / 2, 2));
});

test('cuando ya abonó la primera noche, el aviso desaparece', function () {
    $r = reservarWeb($this);
    app(ReservaLifecycle::class)->agregarAbono($r, AdelantoWeb::primeraNoche($r), 'yape_plin', null, F::usuario('recepcionista'));

    $this->get(route('booking.confirmacion', $r->token_confirmacion))->assertOk()
        ->assertDontSee('Falta un paso');
});

/* ── Pendiente en recepción ────────────────────────────────────────── */

test('una reserva web nueva crea un pendiente en recepción para pedir el abono de la 1.ª noche', function () {
    $r = reservarWeb($this);
    $seg = app(\App\Services\ReservaSeguimientoService::class);

    $b = $seg->bandeja();
    expect($b['web_por_abonar']['reservas']->pluck('id')->all())->toBe([$r->id]);
    expect($b['web_por_abonar']['reservas']->first()->pedir)->toBe(AdelantoWeb::primeraNoche($r));
    expect($seg->contadores()['web_por_abonar'])->toBe(1);

    $this->actingAs(F::usuario('recepcionista', 'Rosa'))->get(route('hoy.index'))->assertOk()
        ->assertSee('Reserva web nueva: pedir el abono de la 1.ª noche')
        ->assertSee('pedir S/ ' . number_format(AdelantoWeb::primeraNoche($r), 2) . ' · 1.ª noche')
        ->assertSee('Web por abonar');
});

test('al registrar el contacto con el huésped, el pendiente desaparece', function () {
    $r = reservarWeb($this);

    $this->actingAs(F::usuario('recepcionista', 'Rosa'))->post(route('reservas.seguimientos.store', $r), [
        'canal' => 'whatsapp', 'nota' => 'Le escribí para que abone la primera noche',
    ])->assertSessionHasNoErrors();

    expect(app(\App\Services\ReservaSeguimientoService::class)->contadores()['web_por_abonar'])->toBe(0);
});

test('al registrar el abono, el pendiente desaparece', function () {
    $r = reservarWeb($this);
    app(ReservaLifecycle::class)->agregarAbono($r, AdelantoWeb::primeraNoche($r), 'yape_plin', null, F::usuario('recepcionista'));

    expect(app(\App\Services\ReservaSeguimientoService::class)->contadores()['web_por_abonar'])->toBe(0);
});

test('las reservas que crea recepción no entran en este pendiente', function () {
    F::reserva(['origen' => 'whatsapp', 'fecha_llegada' => '2026-11-05']);

    expect(app(\App\Services\ReservaSeguimientoService::class)->contadores()['web_por_abonar'])->toBe(0);
});

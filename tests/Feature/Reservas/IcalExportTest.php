<?php

use App\Models\Ajuste;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-05 12:00:00', 'America/Lima'));
    $this->token = Ajuste::tokenIcal();
});

afterEach(fn () => Carbon::setTestNow());

test('el calendario público se sirve como iCal válido', function () {
    F::habitacion('estandar', 80, 100);

    $res = $this->get("/ical/estandar/{$this->token}.ics");

    $res->assertOk();
    expect($res->headers->get('Content-Type'))->toContain('text/calendar');
    $cuerpo = $res->getContent();
    expect($cuerpo)->toStartWith("BEGIN:VCALENDAR\r\n");
    expect($cuerpo)->toContain('PRODID:-//Mi Hostal Hostel//ERP//ES');
    expect($cuerpo)->toEndWith("END:VCALENDAR\r\n");
});

test('exporta un evento por cada tramo sin disponibilidad', function () {
    F::habitacion('estandar', 80, 100);
    F::reserva(['fecha_llegada' => '2026-10-20', 'noches' => 3, 'estado' => 'confirmada']);

    $cuerpo = $this->get("/ical/estandar/{$this->token}.ics")->getContent();

    expect($cuerpo)->toContain('DTSTART;VALUE=DATE:20261020');
    expect($cuerpo)->toContain('DTEND;VALUE=DATE:20261023');
    expect($cuerpo)->toContain('SUMMARY:CLOSED - Not available');
    expect(substr_count($cuerpo, 'BEGIN:VEVENT'))->toBe(1);
});

test('mientras quede una habitación libre no se exporta nada', function () {
    F::habitacion('estandar', 80, 100, ['numero' => '201']);
    F::habitacion('estandar', 80, 100, ['numero' => '202']);
    F::reserva(['fecha_llegada' => '2026-10-20', 'noches' => 3, 'estado' => 'confirmada']);

    $cuerpo = $this->get("/ical/estandar/{$this->token}.ics")->getContent();

    expect($cuerpo)->not->toContain('BEGIN:VEVENT');
});

test('un token equivocado o un tipo inexistente no revelan nada', function () {
    F::habitacion('estandar', 80, 100);

    $this->get('/ical/estandar/tokenequivocado123.ics')->assertNotFound();
    $this->get("/ical/no_existe/{$this->token}.ics")->assertNotFound();
});

test('regenerar el token invalida la URL anterior', function () {
    F::habitacion('estandar', 80, 100);
    $admin = F::usuario();
    $anterior = $this->token;

    $this->actingAs($admin)->post(route('web.ical.token'))->assertRedirect(route('web.index'));

    $this->get("/ical/estandar/{$anterior}.ics")->assertNotFound();
    $this->get('/ical/estandar/' . Ajuste::tokenIcal() . '.ics')->assertOk();
});

test('la torre de control muestra las URLs para pegar en Booking', function () {
    F::habitacion('estandar', 80, 100);
    $admin = F::usuario();

    $this->actingAs($admin)->get(route('web.index'))
        ->assertOk()
        ->assertSee('Sale hacia Booking.com')
        ->assertSee("/ical/estandar/{$this->token}.ics", false);
});

test('un recepcionista no ve la torre de control', function () {
    $this->actingAs(F::usuario('recepcionista'))->get(route('web.index'))->assertRedirect(route('dashboard'));
});

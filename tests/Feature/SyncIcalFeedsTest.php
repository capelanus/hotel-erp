<?php

use App\Models\IcalBloqueo;
use App\Models\IcalFeed;
use Illuminate\Support\Facades\Http;

function icsDeEjemplo(): string
{
    return <<<ICS
    BEGIN:VCALENDAR
    VERSION:2.0
    PRODID:-//Booking.com//iCal Service//EN
    BEGIN:VEVENT
    DTSTART;VALUE=DATE:20260315
    DTEND;VALUE=DATE:20260318
    UID:res-aaa@booking.com
    SUMMARY:CLOSED
    END:VEVENT
    BEGIN:VEVENT
    DTSTART;VALUE=DATE:20260401
    DTEND;VALUE=DATE:20260402
    UID:res-bbb@booking.com
    SUMMARY:CLOSED
    END:VEVENT
    END:VCALENDAR
    ICS;
}

test('una sincronizacion exitosa crea los bloqueos y limpia el error previo', function () {
    Http::fake(['*' => Http::response(icsDeEjemplo(), 200)]);
    $feed = IcalFeed::create([
        'tipo' => 'queen', 'url' => 'https://example.test/queen.ics', 'activo' => true,
        'ultimo_error' => 'error viejo de una corrida anterior',
    ]);

    $this->artisan('ical:sync')->assertExitCode(0);

    $feed->refresh();
    expect($feed->bloqueos)->toHaveCount(2);
    expect($feed->ultimo_error)->toBeNull();
    expect($feed->ultima_sync_ok_at)->not->toBeNull();
});

test('una segunda sincronizacion reemplaza los bloqueos anteriores (no los duplica)', function () {
    Http::fake(['*' => Http::response(icsDeEjemplo(), 200)]);
    $feed = IcalFeed::create(['tipo' => 'queen', 'url' => 'https://example.test/queen.ics', 'activo' => true]);

    $this->artisan('ical:sync');
    $this->artisan('ical:sync');

    expect($feed->bloqueos()->count())->toBe(2);
});

test('un feed inactivo no se sincroniza', function () {
    Http::fake(['*' => Http::response(icsDeEjemplo(), 200)]);
    IcalFeed::create(['tipo' => 'queen', 'url' => 'https://example.test/queen.ics', 'activo' => false]);

    $this->artisan('ical:sync');

    expect(IcalBloqueo::count())->toBe(0);
});

test('un fallo HTTP no borra los bloqueos existentes y guarda el error', function () {
    Http::fake(['*' => Http::response('', 500)]);
    $feed = IcalFeed::create(['tipo' => 'queen', 'url' => 'https://example.test/queen.ics', 'activo' => true]);
    IcalBloqueo::create([
        'ical_feed_id' => $feed->id, 'uid' => 'previo', 'fecha_inicio' => now(), 'fecha_fin' => now()->addDay(),
    ]);

    $this->artisan('ical:sync')->assertExitCode(0);

    $feed->refresh();
    expect($feed->bloqueos()->count())->toBe(1);
    expect($feed->bloqueos()->first()->uid)->toBe('previo');
    expect($feed->ultimo_error)->not->toBeNull();
    expect($feed->ultima_sync_ok_at)->toBeNull();
});

test('una respuesta 200 que no parece iCal no borra los bloqueos existentes', function () {
    Http::fake(['*' => Http::response('<html>pagina de error disfrazada de 200</html>', 200)]);
    $feed = IcalFeed::create(['tipo' => 'queen', 'url' => 'https://example.test/queen.ics', 'activo' => true]);
    IcalBloqueo::create([
        'ical_feed_id' => $feed->id, 'uid' => 'previo', 'fecha_inicio' => now(), 'fecha_fin' => now()->addDay(),
    ]);

    $this->artisan('ical:sync');

    $feed->refresh();
    expect($feed->bloqueos()->count())->toBe(1);
    expect($feed->ultimo_error)->not->toBeNull();
});

test('un feed vacio de eventos pero con VCALENDAR valido si limpia los bloqueos', function () {
    Http::fake(['*' => Http::response("BEGIN:VCALENDAR\nVERSION:2.0\nEND:VCALENDAR", 200)]);
    $feed = IcalFeed::create(['tipo' => 'queen', 'url' => 'https://example.test/queen.ics', 'activo' => true]);
    IcalBloqueo::create([
        'ical_feed_id' => $feed->id, 'uid' => 'ya-no-esta', 'fecha_inicio' => now(), 'fecha_fin' => now()->addDay(),
    ]);

    $this->artisan('ical:sync');

    $feed->refresh();
    expect($feed->bloqueos()->count())->toBe(0);
    expect($feed->ultimo_error)->toBeNull();
});

test('el argumento tipo sincroniza solo ese feed', function () {
    Http::fake(['*' => Http::response(icsDeEjemplo(), 200)]);
    $queen = IcalFeed::create(['tipo' => 'queen', 'url' => 'https://example.test/queen.ics', 'activo' => true]);
    $king  = IcalFeed::create(['tipo' => 'king', 'url' => 'https://example.test/king.ics', 'activo' => true]);

    $this->artisan('ical:sync', ['tipo' => 'queen']);

    expect($queen->bloqueos()->count())->toBe(2);
    expect($king->bloqueos()->count())->toBe(0);
});

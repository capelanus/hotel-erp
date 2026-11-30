<?php

use App\Services\IcsParser;

test('parsea un feed simple estilo Booking.com con dos eventos', function () {
    $ics = <<<ICS
    BEGIN:VCALENDAR
    VERSION:2.0
    PRODID:-//Booking.com//iCal Service//EN
    CALSCALE:GREGORIAN
    METHOD:PUBLISH
    BEGIN:VEVENT
    DTSTART;VALUE=DATE:20260315
    DTEND;VALUE=DATE:20260318
    DTSTAMP:20260310T120000Z
    UID:res-1111@booking.com
    SUMMARY:CLOSED - Not available
    END:VEVENT
    BEGIN:VEVENT
    DTSTART;VALUE=DATE:20260401
    DTEND;VALUE=DATE:20260402
    DTSTAMP:20260310T120000Z
    UID:res-2222@booking.com
    SUMMARY:CLOSED - Not available
    END:VEVENT
    END:VCALENDAR
    ICS;

    $eventos = IcsParser::parse($ics);

    expect($eventos)->toHaveCount(2);
    expect($eventos[0]['uid'])->toBe('res-1111@booking.com');
    expect($eventos[0]['inicio']->toDateString())->toBe('2026-03-15');
    expect($eventos[0]['fin']->toDateString())->toBe('2026-03-18');
    expect($eventos[1]['uid'])->toBe('res-2222@booking.com');
});

test('reune lineas con folding (continuacion con espacio al inicio)', function () {
    $ics = "BEGIN:VEVENT\r\nDTSTART;VALUE=DATE:20260315\r\nDTEND;VALUE=DATE:20260316\r\nUID:res-larg\r\n o-3333@booking.com\r\nSUMMARY:CLOSED\r\nEND:VEVENT\r\n";

    $eventos = IcsParser::parse($ics);

    expect($eventos)->toHaveCount(1);
    expect($eventos[0]['uid'])->toBe('res-largo-3333@booking.com');
});

test('sin DTEND, bloquea una sola noche desde DTSTART', function () {
    $ics = "BEGIN:VEVENT\nDTSTART;VALUE=DATE:20260315\nUID:res-4444\nEND:VEVENT\n";

    $eventos = IcsParser::parse($ics);

    expect($eventos[0]['inicio']->toDateString())->toBe('2026-03-15');
    expect($eventos[0]['fin']->toDateString())->toBe('2026-03-16');
});

test('ignora un evento sin UID en vez de fallar', function () {
    $ics = "BEGIN:VEVENT\nDTSTART;VALUE=DATE:20260315\nDTEND;VALUE=DATE:20260316\nEND:VEVENT\n";

    expect(IcsParser::parse($ics))->toBe([]);
});

test('ignora un evento sin DTSTART en vez de fallar', function () {
    $ics = "BEGIN:VEVENT\nUID:res-5555\nDTEND;VALUE=DATE:20260316\nEND:VEVENT\n";

    expect(IcsParser::parse($ics))->toBe([]);
});

test('ignora un evento con DTEND igual o anterior a DTSTART', function () {
    $ics = "BEGIN:VEVENT\nUID:res-6666\nDTSTART;VALUE=DATE:20260316\nDTEND;VALUE=DATE:20260315\nEND:VEVENT\n";

    expect(IcsParser::parse($ics))->toBe([]);
});

test('contenido completamente vacio o basura no lanza excepcion', function () {
    expect(IcsParser::parse(''))->toBe([]);
    expect(IcsParser::parse('esto no es un ical valido en absoluto'))->toBe([]);
    expect(IcsParser::parse('<html>404 not found</html>'))->toBe([]);
});

test('acepta DTSTART/DTEND en formato DATE-TIME tomando solo la fecha', function () {
    $ics = "BEGIN:VEVENT\nUID:res-7777\nDTSTART:20260315T140000Z\nDTEND:20260317T110000Z\nEND:VEVENT\n";

    $eventos = IcsParser::parse($ics);

    expect($eventos[0]['inicio']->toDateString())->toBe('2026-03-15');
    expect($eventos[0]['fin']->toDateString())->toBe('2026-03-17');
});

test('varios VEVENT donde uno es invalido: los validos igual se devuelven', function () {
    $ics = <<<ICS
    BEGIN:VEVENT
    UID:res-valido
    DTSTART;VALUE=DATE:20260315
    DTEND;VALUE=DATE:20260316
    END:VEVENT
    BEGIN:VEVENT
    DTSTART;VALUE=DATE:20260320
    END:VEVENT
    BEGIN:VEVENT
    UID:res-tambien-valido
    DTSTART;VALUE=DATE:20260401
    DTEND;VALUE=DATE:20260403
    END:VEVENT
    ICS;

    $eventos = IcsParser::parse($ics);

    expect($eventos)->toHaveCount(2);
    expect(array_column($eventos, 'uid'))->toBe(['res-valido', 'res-tambien-valido']);
});

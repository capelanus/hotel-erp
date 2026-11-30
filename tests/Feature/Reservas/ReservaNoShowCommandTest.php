<?php

use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

afterEach(fn () => Carbon::setTestNow());

test('el job marca no-show solo las reservas cuya llegada pasó hace más de N horas', function () {
    config(['reservas.no_show_horas' => 6]);
    Carbon::setTestNow(Carbon::parse('2026-09-26 00:30:00', 'America/Lima'));

    $vencida   = F::reserva(['fecha_llegada' => '2026-09-25', 'hora_llegada' => '13:00:00', 'estado' => 'confirmada']); // 13:00 + 6h = 19:00 < 00:30
    $reciente  = F::reserva(['fecha_llegada' => '2026-09-25', 'hora_llegada' => '22:00:00', 'estado' => 'confirmada']); // 22:00 + 6h = 04:00 > 00:30
    $manana    = F::reserva(['fecha_llegada' => '2026-09-26', 'hora_llegada' => '13:00:00']);
    $llego     = F::reserva(['fecha_llegada' => '2026-09-25', 'hora_llegada' => '13:00:00', 'estado' => 'llego']);
    $vieja     = F::reserva(['fecha_llegada' => '2026-06-01', 'hora_llegada' => '13:00:00', 'estado' => 'solicitada']);

    $this->artisan('reservas:no-show')->assertSuccessful();

    expect($vencida->fresh()->estado)->toBe('no_show');
    expect($vieja->fresh()->estado)->toBe('no_show');
    expect($reciente->fresh()->estado)->toBe('confirmada');
    expect($manana->fresh()->estado)->toBe('solicitada');
    expect($llego->fresh()->estado)->toBe('llego');
});

test('en modo seco no cambia nada', function () {
    Carbon::setTestNow(Carbon::parse('2026-09-26 00:30:00', 'America/Lima'));
    $r = F::reserva(['fecha_llegada' => '2026-09-20', 'estado' => 'confirmada']);

    $this->artisan('reservas:no-show', ['--seco' => true])->assertSuccessful();

    expect($r->fresh()->estado)->toBe('confirmada');
});

<?php

use App\Services\ReservaLifecycle;
use App\Services\ReservaSeguimientoService;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-05 16:00:00', 'America/Lima'));
    $this->seg = app(ReservaSeguimientoService::class);
});

afterEach(fn () => Carbon::setTestNow());

test('llegan hoy incluye activas y las que ya hicieron check-in, nunca canceladas', function () {
    $activa    = F::reserva(['fecha_llegada' => '2026-10-05', 'hora_llegada' => '13:00:00']);
    $yaLlego   = F::reserva(['fecha_llegada' => '2026-10-05', 'estado' => 'llego']);
    $cancelada = F::reserva(['fecha_llegada' => '2026-10-05', 'estado' => 'cancelada_sin_cargo']);
    $manana    = F::reserva(['fecha_llegada' => '2026-10-06']);

    $ids = $this->seg->llegadasHoyQuery()->pluck('id')->all();

    expect($ids)->toContain($activa->id)->toContain($yaLlego->id);
    expect($ids)->not->toContain($cancelada->id)->not->toContain($manana->id);
});

test('sin adelanto solo lista activas sin dinero, y el vencido mira la fecha límite', function () {
    $u = F::usuario();
    $sinNada  = F::reserva(['fecha_llegada' => '2026-10-10', 'fecha_limite_adelanto' => '2026-10-04 12:00:00']);
    $aFuturo  = F::reserva(['fecha_llegada' => '2026-10-12', 'fecha_limite_adelanto' => '2026-10-09 12:00:00']);
    $conAbono = F::reserva(['fecha_llegada' => '2026-10-11', 'fecha_limite_adelanto' => '2026-10-04 12:00:00']);
    app(ReservaLifecycle::class)->agregarAbono($conAbono, 40, 'efectivo', null, $u);
    $legacy   = F::reserva(['fecha_llegada' => '2026-10-13', 'adelanto' => 50, 'estado' => 'confirmada']);

    $sinAdelanto = $this->seg->sinAdelantoQuery()->pluck('id')->all();
    expect($sinAdelanto)->toContain($sinNada->id)->toContain($aFuturo->id);
    expect($sinAdelanto)->not->toContain($conAbono->id, 'el que abonó no va')
        ->not->toContain($legacy->id, 'el adelanto legacy cuenta como dinero');

    expect($this->seg->sinAdelantoVencidoQuery()->pluck('id')->all())->toBe([$sinNada->id]);
});

test('mañana sin recordar excluye a los ya contactados', function () {
    $u = F::usuario();
    $pendiente = F::reserva(['fecha_llegada' => '2026-10-06']);
    $avisado   = F::reserva(['fecha_llegada' => '2026-10-06']);
    app(ReservaLifecycle::class)->marcarContactado($avisado, $u, 'whatsapp', 'Aviso');
    F::reserva(['fecha_llegada' => '2026-10-07']);

    expect($this->seg->mananaSinRecordarQuery()->pluck('id')->all())->toBe([$pendiente->id]);
});

test('por cerrar son las activas cuya hora ya pasó y siguen sin check-in', function () {
    $pasoHoy   = F::reserva(['fecha_llegada' => '2026-10-05', 'hora_llegada' => '13:00:00']);
    $vieja     = F::reserva(['fecha_llegada' => '2026-09-20', 'hora_llegada' => '13:00:00', 'estado' => 'confirmada']);
    $masTarde  = F::reserva(['fecha_llegada' => '2026-10-05', 'hora_llegada' => '22:00:00']);
    $conCheckin= F::reserva(['fecha_llegada' => '2026-10-04', 'hora_llegada' => '13:00:00', 'estado' => 'llego']);

    $ids = $this->seg->porCerrarQuery()->pluck('id')->all();

    expect($ids)->toContain($pasoHoy->id)->toContain($vieja->id);
    expect($ids)->not->toContain($masTarde->id)->not->toContain($conCheckin->id);
});

test('activas nunca incluye vencidas y el historial recoge lo cerrado', function () {
    $futura  = F::reserva(['fecha_llegada' => '2026-10-20']);
    $hoy     = F::reserva(['fecha_llegada' => '2026-10-05']);
    $vencida = F::reserva(['fecha_llegada' => '2026-09-30']);
    $noShow  = F::reserva(['fecha_llegada' => '2026-09-28', 'estado' => 'no_show']);

    $activas = $this->seg->activasQuery()->pluck('id')->all();
    expect($activas)->toContain($futura->id)->toContain($hoy->id)->not->toContain($vencida->id);

    expect($this->seg->historialQuery()->pluck('id')->all())->toContain($noShow->id);
});

test('los contadores cuadran con las listas', function () {
    F::reserva(['fecha_llegada' => '2026-10-05', 'hora_llegada' => '13:00:00']);   // hoy + por cerrar
    F::reserva(['fecha_llegada' => '2026-10-06']);                                  // mañana sin recordar
    F::reserva(['fecha_llegada' => '2026-10-20', 'fecha_limite_adelanto' => '2026-10-01 10:00:00']); // sin adelanto vencido

    $c = $this->seg->contadores();

    expect($c['llegadas_hoy'])->toBe(1);
    expect($c['por_cerrar'])->toBe(1);
    expect($c['manana_sin_recordar'])->toBe(1);
    expect($c['sin_adelanto'])->toBe(3);
    expect($c['sin_adelanto_vencido'])->toBe(1);
    expect($c['activas'])->toBe(3);
    expect($this->seg->totalPendiente())->toBe(3);
});

test('la búsqueda encuentra por nombre, documento y teléfono escrito de cualquier forma', function () {
    $r = F::reserva(['nombre_huesped' => 'Kateryne Fiorela Quispe', 'documento_huesped' => '12345678', 'telefono_huesped' => '+51987654321']);
    F::reserva(['nombre_huesped' => 'Otro Huésped', 'telefono_huesped' => '+51911111111']);

    foreach (['kateryne', 'QUISPE', '12345678', '987 654 321', '+51987654321', '987654321'] as $texto) {
        $ids = $this->seg->aplicarBusqueda($this->seg->activasQuery(), $texto)->pluck('id')->all();
        expect($ids)->toBe([$r->id], "buscando «{$texto}»");
    }

    expect($this->seg->aplicarBusqueda($this->seg->activasQuery(), '')->count())->toBe(2);
});

test('la bandeja agrupa solo lo que tiene filas', function () {
    F::reserva(['fecha_llegada' => '2026-10-05', 'hora_llegada' => '09:00:00']);

    $bandeja = $this->seg->bandeja();

    expect(array_keys($bandeja))->toBe(['por_cerrar']);
    expect($bandeja['por_cerrar']['total'])->toBe(1);
    expect($bandeja['por_cerrar']['reservas'])->toHaveCount(1);
});

/**
 * Una reserva web sin adelanto que además llega mañana salía dos veces en
 * la bandeja ("sin adelanto y vencido" y "llegan mañana sin recordatorio").
 * Ahora sale una vez, en la lista más urgente, con la otra tarea como etiqueta.
 */
test('una reserva que cumple dos condiciones sale una sola vez en la bandeja', function () {
    $doble = F::reserva(['nombre_huesped' => 'Claudia Lin', 'fecha_llegada' => '2026-10-06',
        'fecha_limite_adelanto' => '2026-10-04 12:00:00', 'origen' => 'web']);
    $soloManana = F::reserva(['nombre_huesped' => 'Solo Mañana', 'fecha_llegada' => '2026-10-06', 'adelanto' => 40, 'estado' => 'confirmada']);

    $b = $this->seg->bandeja();

    expect($b['sin_adelanto_vencido']['reservas']->pluck('id')->all())->toBe([$doble->id]);
    // Es web y nadie la contactó: también figura el pendiente de pedir el abono.
    expect($b['sin_adelanto_vencido']['reservas']->first()->tambien)->toBe(['pedir abono de la 1.ª noche', 'llega mañana sin recordatorio']);
    expect($b['manana_sin_recordar']['reservas']->pluck('id')->all())->toBe([$soloManana->id]);
    expect($b['manana_sin_recordar']['total'])->toBe(1);
    expect($this->seg->totalPendiente())->toBe(2);

    // Los contadores (y la API para n8n) siguen viendo las listas completas.
    expect($this->seg->contadores()['manana_sin_recordar'])->toBe(2);
});

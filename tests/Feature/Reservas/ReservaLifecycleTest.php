<?php

use App\Enums\EstadoReserva;
use App\Exceptions\TransicionInvalidaException;
use App\Models\ReservaTransicion;
use App\Services\ReservaLifecycle;
use Tests\Support\ReservaFixtures as F;

beforeEach(function () {
    $this->lc = app(ReservaLifecycle::class);
});

test('la matriz de transiciones permite y prohíbe lo esperado', function () {
    $ok = [
        ['solicitada', 'confirmada'], ['solicitada', 'recordada'], ['solicitada', 'llego'],
        ['solicitada', 'no_show'], ['solicitada', 'cancelada_con_cargo'], ['solicitada', 'cancelada_sin_cargo'],
        ['confirmada', 'recordada'], ['confirmada', 'llego'], ['confirmada', 'no_show'],
        ['recordada', 'llego'], ['recordada', 'no_show'], ['recordada', 'cancelada_con_cargo'],
        ['no_show', 'llego'],
    ];
    foreach ($ok as [$de, $a]) {
        expect(EstadoReserva::from($de)->puedeIrA(EstadoReserva::from($a)))->toBeTrue("{$de} → {$a}");
    }

    $mal = [
        ['confirmada', 'solicitada'], ['recordada', 'confirmada'], ['llego', 'no_show'],
        ['llego', 'cancelada_sin_cargo'], ['cancelada_con_cargo', 'llego'], ['cancelada_sin_cargo', 'solicitada'],
        ['no_show', 'confirmada'], ['no_show', 'cancelada_con_cargo'],
    ];
    foreach ($mal as [$de, $a]) {
        expect(EstadoReserva::from($de)->puedeIrA(EstadoReserva::from($a)))->toBeFalse("{$de} → {$a}");
    }

    expect(EstadoReserva::Llego->esTerminal())->toBeTrue();
    expect(EstadoReserva::CanceladaConCargo->esTerminal())->toBeTrue();
    expect(EstadoReserva::NoShow->esTerminal())->toBeFalse();
});

test('una transición inválida lanza excepción y no toca la reserva', function () {
    $r = F::reserva(['estado' => 'llego']);

    expect(fn () => $this->lc->transicionar($r, EstadoReserva::NoShow))
        ->toThrow(TransicionInvalidaException::class);

    expect($r->fresh()->estado)->toBe('llego');
    expect(ReservaTransicion::where('reserva_id', $r->id)->count())->toBe(0);
});

test('cada transición deja historial con usuario, fecha y motivo', function () {
    $u = F::usuario();
    $r = F::reserva();

    $this->lc->transicionar($r, EstadoReserva::Confirmada, $u, 'Yape recibido');
    $this->lc->transicionar($r, EstadoReserva::Recordada, $u, 'WhatsApp enviado');

    $t = ReservaTransicion::where('reserva_id', $r->id)->orderBy('id')->get();
    expect($t)->toHaveCount(2);
    expect($t[0]->de)->toBe('solicitada');
    expect($t[0]->a)->toBe('confirmada');
    expect($t[0]->usuario_id)->toBe($u->id);
    expect($t[0]->motivo)->toBe('Yape recibido');
    expect($t[1]->a)->toBe('recordada');
    expect($r->fresh()->recordada_at)->not->toBeNull();
});

test('el primer abono confirma una reserva solicitada y sincroniza adelanto', function () {
    $u = F::usuario();
    $r = F::reserva();

    $this->lc->agregarAbono($r, 40, 'yape_plin', 'Yape', $u);

    $r->refresh();
    expect($r->estado)->toBe('confirmada');
    expect((float) $r->adelanto)->toBe(40.0);
    expect($r->abonos)->toHaveCount(1);
    expect($r->abonos[0]->destino)->toBeNull();
});

test('marcar contactado pasa a recordada una sola vez y agrega seguimiento', function () {
    $u = F::usuario();
    $r = F::reserva(['estado' => 'confirmada']);

    $this->lc->marcarContactado($r, $u, 'whatsapp', 'Le recordé la llegada');
    $this->lc->marcarContactado($r, $u, 'llamada', 'Segunda llamada');

    $r->refresh();
    expect($r->estado)->toBe('recordada');
    expect(ReservaTransicion::where('reserva_id', $r->id)->where('a', 'recordada')->count())->toBe(1);
    expect($r->seguimientos)->toHaveCount(2);
    expect($r->seguimientos->pluck('canal')->all())->toEqualCanonicalizing(['whatsapp', 'llamada']);
});

test('no se puede abonar a una reserva cancelada', function () {
    $u = F::usuario();
    $r = F::reserva(['estado' => 'cancelada_sin_cargo']);

    expect(fn () => $this->lc->agregarAbono($r, 40, 'efectivo', null, $u))
        ->toThrow(TransicionInvalidaException::class);
});

test('reprogramar cambia fechas, recalcula el total y deja rastro', function () {
    F::habitacion('estandar', 80, 100);
    $u = F::usuario();
    $r = F::reserva(['estado' => 'confirmada', 'noches' => 2, 'total' => 160, 'precio_noche' => 80]);

    $nueva = today()->addDays(10);
    $this->lc->reprogramar($r, $nueva, '15:00', 3, $u, 'Cambio de vuelo');

    $r->refresh();
    expect($r->fecha_llegada->toDateString())->toBe($nueva->toDateString());
    expect($r->hora_llegada)->toBe('15:00:00');
    expect((int) $r->noches)->toBe(3);
    expect((float) $r->total)->toBe(240.0);
    expect($r->estado)->toBe('confirmada');
    expect($r->seguimientos->first()->nota)->toContain('Reprogramada');
});

test('reprogramar falla si el tipo no tiene cupo en las nuevas fechas', function () {
    F::habitacion('estandar', 80, 100);
    $u = F::usuario();
    $llegada = today()->addDays(5);
    F::reserva(['estado' => 'confirmada', 'fecha_llegada' => $llegada->toDateString(), 'noches' => 2]); // ocupa la única estándar
    $r = F::reserva(['estado' => 'confirmada', 'fecha_llegada' => today()->addDays(20)->toDateString()]);

    expect(fn () => $this->lc->reprogramar($r, $llegada, '13:00', 1, $u))
        ->toThrow(\App\Exceptions\SinDisponibilidadException::class);

    expect($r->fresh()->fecha_llegada->toDateString())->toBe(today()->addDays(20)->toDateString());
});

test('reprogramar no se bloquea a sí misma', function () {
    F::habitacion('estandar', 80, 100);
    $u = F::usuario();
    $r = F::reserva(['estado' => 'confirmada', 'fecha_llegada' => today()->addDays(5)->toDateString(), 'noches' => 2]);

    $this->lc->reprogramar($r, today()->addDays(6), '13:00', 2, $u);

    expect($r->fresh()->fecha_llegada->toDateString())->toBe(today()->addDays(6)->toDateString());
});

<?php

use App\Services\CalendarioOcupacion;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-05 10:00:00', 'America/Lima'));
    $this->desde = Carbon::parse('2026-10-01');
    $this->hasta = Carbon::parse('2026-10-31');
    $this->cal   = app(CalendarioOcupacion::class);
});

afterEach(fn () => Carbon::setTestNow());

/** Ningún par de segmentos de una fila puede pisarse. */
function sinSolapes(array $fila): bool
{
    $ocupado = [];
    foreach ($fila['segmentos'] as $s) {
        for ($i = $s['offset']; $i < $s['offset'] + $s['span']; $i++) {
            if (isset($ocupado[$i])) {
                return false;
            }
            $ocupado[$i] = true;
        }
    }
    return true;
}

function filaDe(array $cal, string $label): ?array
{
    foreach ($cal['filas'] as $f) {
        if ($f['label'] === $label) {
            return $f;
        }
    }
    return null;
}

test('una estancia de varias noches ocupa desde la llegada hasta la víspera de la salida', function () {
    $hab = F::habitacion('estandar', 80, 100, ['numero' => '201']);
    F::estancia($hab, [
        'checkin_fecha' => '2026-10-03', 'checkout_fecha' => '2026-10-06', 'estado' => 'ocupada',
    ]);

    $cal  = $this->cal->construir($this->desde, $this->hasta);
    $fila = filaDe($cal, '201');

    expect($fila['segmentos'])->toHaveCount(1);
    expect($fila['segmentos'][0]['offset'])->toBe(2);  // 3 de octubre
    expect($fila['segmentos'][0]['span'])->toBe(3);    // 3, 4 y 5
    expect($fila['segmentos'][0]['clase'])->toBe('estancia');
    expect($fila['segmentos'][0]['dashed'])->toBeFalse();
});

test('una reserva asignada se dibuja punteada en la fila de su habitación', function () {
    $hab = F::habitacion('estandar', 80, 100, ['numero' => '201']);
    $r = F::reserva([
        'fecha_llegada' => '2026-10-10', 'noches' => 2, 'habitacion_id' => $hab->id, 'estado' => 'confirmada',
    ]);

    $fila = filaDe($this->cal->construir($this->desde, $this->hasta), '201');

    expect($fila['segmentos'])->toHaveCount(1);
    expect($fila['segmentos'][0]['offset'])->toBe(9);
    expect($fila['segmentos'][0]['span'])->toBe(2);
    expect($fila['segmentos'][0]['clase'])->toBe('reserva');
    expect($fila['segmentos'][0]['dashed'])->toBeTrue();
    expect($fila['segmentos'][0]['url'])->toContain('/reservas/' . $r->id);
});

test('la estancia manda: una reserva encima de ella se recorta y no se solapan', function () {
    $hab = F::habitacion('estandar', 80, 100, ['numero' => '201']);
    F::estancia($hab, ['checkin_fecha' => '2026-10-10', 'checkout_fecha' => '2026-10-13', 'estado' => 'ocupada']);
    F::reserva(['fecha_llegada' => '2026-10-09', 'noches' => 5, 'habitacion_id' => $hab->id, 'estado' => 'confirmada']);

    $fila = filaDe($this->cal->construir($this->desde, $this->hasta), '201');

    expect(sinSolapes($fila))->toBeTrue();
    $reservas = array_values(array_filter($fila['segmentos'], fn ($s) => $s['clase'] === 'reserva'));
    // La reserva queda partida: el 9 (antes) y el 13 (después de la estancia)
    expect($reservas)->toHaveCount(2);
    expect($reservas[0]['offset'])->toBe(8);
    expect($reservas[0]['span'])->toBe(1);
    expect($reservas[1]['offset'])->toBe(12);
    expect($reservas[1]['span'])->toBe(1);
});

test('las reservas sin habitación van a filas Sin asignar por tipo', function () {
    F::habitacion('estandar', 80, 100, ['numero' => '201']);
    F::reserva(['fecha_llegada' => '2026-10-08', 'noches' => 2, 'tipo_habitacion' => 'estandar']);
    F::reserva(['fecha_llegada' => '2026-10-15', 'noches' => 1, 'tipo_habitacion' => 'doble_2_1']);

    $cal = $this->cal->construir($this->desde, $this->hasta);
    $sinAsignar = array_values(array_filter($cal['filas'], fn ($f) => $f['clase'] === 'sin_asignar'));

    expect($sinAsignar)->toHaveCount(2);
    expect(collect($sinAsignar)->pluck('sublabel')->all())->toEqualCanonicalizing(['Estándar', 'Doble 2+1']);
    expect($sinAsignar[0]['label'])->toBe('Sin asig.');
});

test('dos reservas sin asignar que se cruzan usan dos carriles del mismo tipo', function () {
    F::habitacion('estandar', 80, 100, ['numero' => '201']);
    F::reserva(['fecha_llegada' => '2026-10-08', 'noches' => 4, 'tipo_habitacion' => 'estandar']);
    F::reserva(['fecha_llegada' => '2026-10-09', 'noches' => 3, 'tipo_habitacion' => 'estandar']);
    F::reserva(['fecha_llegada' => '2026-10-20', 'noches' => 1, 'tipo_habitacion' => 'estandar']);

    $cal = $this->cal->construir($this->desde, $this->hasta);
    $filas = array_values(array_filter($cal['filas'], fn ($f) => $f['clase'] === 'sin_asignar'));

    expect($filas)->toHaveCount(2);
    expect($filas[0]['sublabel'])->toBe('Estándar (1)');
    expect($filas[1]['sublabel'])->toBe('Estándar (2)');
    // La tercera, que no se cruza con nadie, cabe en el primer carril
    expect($filas[0]['segmentos'])->toHaveCount(2);
    expect($filas[1]['segmentos'])->toHaveCount(1);
    foreach ($filas as $f) {
        expect(sinSolapes($f))->toBeTrue();
    }
});

test('las reservas canceladas y con check-in no aparecen en el calendario', function () {
    $hab = F::habitacion('estandar', 80, 100, ['numero' => '201']);
    F::reserva(['fecha_llegada' => '2026-10-10', 'habitacion_id' => $hab->id, 'estado' => 'cancelada_con_cargo']);
    F::reserva(['fecha_llegada' => '2026-10-12', 'habitacion_id' => $hab->id, 'estado' => 'llego']);
    F::reserva(['fecha_llegada' => '2026-10-14', 'tipo_habitacion' => 'estandar', 'estado' => 'no_show']);

    $cal = $this->cal->construir($this->desde, $this->hasta);

    expect(filaDe($cal, '201')['segmentos'])->toHaveCount(0);
    expect(array_filter($cal['filas'], fn ($f) => $f['clase'] === 'sin_asignar'))->toHaveCount(0);
});

test('una reserva en curso sin check-in se dibuja desde hoy, no sobre días pasados', function () {
    $hab = F::habitacion('estandar', 80, 100, ['numero' => '201']);
    F::reserva(['fecha_llegada' => '2026-10-03', 'noches' => 6, 'habitacion_id' => $hab->id, 'estado' => 'confirmada']);

    $fila = filaDe($this->cal->construir($this->desde, $this->hasta), '201');

    expect($fila['segmentos'])->toHaveCount(1);
    expect($fila['segmentos'][0]['offset'])->toBe(4);   // 5 de octubre (hoy)
    expect($fila['segmentos'][0]['span'])->toBe(4);     // 5, 6, 7 y 8
});

test('una reserva que ya terminó sin check-in no ensucia el calendario', function () {
    $hab = F::habitacion('estandar', 80, 100, ['numero' => '201']);
    F::reserva(['fecha_llegada' => '2026-09-20', 'noches' => 2, 'habitacion_id' => $hab->id, 'estado' => 'confirmada']);
    F::reserva(['fecha_llegada' => '2026-09-22', 'noches' => 1, 'tipo_habitacion' => 'estandar', 'estado' => 'confirmada']);

    $cal = $this->cal->construir($this->desde, $this->hasta);

    expect(filaDe($cal, '201')['segmentos'])->toHaveCount(0);
    expect(array_filter($cal['filas'], fn ($f) => $f['clase'] === 'sin_asignar'))->toHaveCount(0);
});

test('el índice de hoy apunta a la columna correcta', function () {
    $cal = $this->cal->construir($this->desde, $this->hasta);

    expect($cal['hoy_index'])->toBe(4); // 5 de octubre
    expect($cal['dias'][$cal['hoy_index']]->toDateString())->toBe('2026-10-05');
});

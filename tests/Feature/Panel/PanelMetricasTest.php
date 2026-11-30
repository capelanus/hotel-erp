<?php

use App\Models\Pago;
use App\Models\Reserva;
use App\Services\PanelMetricas;
use App\Services\ReservaLifecycle;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

beforeEach(function () {
    // 12 de octubre: mes en curso, 12 días transcurridos
    Carbon::setTestNow(Carbon::parse('2026-10-12 18:00:00', 'America/Lima'));
    $this->m = app(PanelMetricas::class);
});

afterEach(fn () => Carbon::setTestNow());

/* ── Rangos comparables ─────────────────────────────────────────── */

test('un mes en curso se compara contra el mismo número de días del mes anterior', function () {
    $r = $this->m->rangos(Carbon::parse('2026-10-01'));

    expect($r['parcial'])->toBeTrue();
    expect($r['inicio']->toDateString())->toBe('2026-10-01');
    expect($r['fin']->toDateString())->toBe('2026-10-12');
    expect($r['dias'])->toBe(12);
    expect($r['inicio_prev']->toDateString())->toBe('2026-09-01');
    expect($r['fin_prev']->toDateString())->toBe('2026-09-12');
    expect($r['dias_prev'])->toBe(12);
});

test('un mes ya cerrado se compara completo', function () {
    $r = $this->m->rangos(Carbon::parse('2026-09-01'));

    expect($r['parcial'])->toBeFalse();
    expect($r['fin']->toDateString())->toBe('2026-09-30');
    expect($r['dias'])->toBe(30);
    expect($r['fin_prev']->toDateString())->toBe('2026-08-30');
});

test('si el mes anterior es más corto, el rango se recorta', function () {
    Carbon::setTestNow(Carbon::parse('2026-03-30 10:00:00', 'America/Lima'));

    $r = $this->m->rangos(Carbon::parse('2026-03-01'));

    expect($r['dias'])->toBe(30);
    expect($r['dias_prev'])->toBe(28, 'febrero 2026 tiene 28 días');
    expect($r['fin_prev']->toDateString())->toBe('2026-02-28');
});

/* ── Ocupación, ADR y RevPAR ────────────────────────────────────── */

test('la ocupación se mide sobre los días transcurridos, no sobre el mes entero', function () {
    $hab = F::habitacion('estandar', 80, 100, ['numero' => '201']);
    // 6 noches vendidas del 1 al 7 de octubre
    $e = F::estancia($hab, [
        'checkin_fecha' => '2026-10-01', 'checkout_fecha' => '2026-10-07',
        'noches' => 6, 'tipo_llegada' => 'walkin', 'estado' => 'finalizada',
    ]);
    Pago::create(['estancia_id' => $e->id, 'metodo_pago' => 'efectivo', 'monto' => 480]);

    $r = $this->m->rangos(Carbon::parse('2026-10-01'));
    $res = $this->m->resumen($r['inicio'], $r['fin'], $r['dias'], 1);

    // 1 habitación × 12 días = 12 noches disponibles, 6 vendidas
    expect($res['room_nights'])->toBe(6);
    expect($res['capacidad'])->toBe(12);
    expect($res['ocupacion'])->toBe(50.0);
    expect($res['adr'])->toBe(80.0);                 // 480 / 6 noches
    expect($res['revpar'])->toBe(40.0);              // 480 / 12 disponibles
});

test('las estadías por horas no entran en la ocupación ni en el ADR', function () {
    $hab = F::habitacion('estandar', 80, 100, ['numero' => '201']);
    $horas = F::estancia($hab, [
        'checkin_fecha' => '2026-10-02', 'checkout_fecha' => '2026-10-02',
        'noches' => 1, 'tipo_llegada' => 'horas', 'estado' => 'finalizada',
    ]);
    Pago::create(['estancia_id' => $horas->id, 'metodo_pago' => 'efectivo', 'monto' => 50]);

    $r = $this->m->rangos(Carbon::parse('2026-10-01'));
    $res = $this->m->resumen($r['inicio'], $r['fin'], $r['dias'], 1);

    expect($res['room_nights'])->toBe(0);
    expect($res['checkins_horas'])->toBe(1);
    expect($res['ingreso_horas'])->toBe(50.0);
    expect($res['ingreso_noches'])->toBe(0.0);
    expect($res['adr'])->toBe(0.0);
    expect($res['hotel'])->toBe(50.0, 'el dinero de horas sí cuenta como ingreso');
});

/* ── Canales ────────────────────────────────────────────────────── */

test('cada canal muestra ingreso, comisión y neto', function () {
    $hab  = F::habitacion('estandar', 80, 100, ['numero' => '201']);
    $user = F::usuario();

    // Taxi: 100 cobrados, 40 de comisión
    $taxi = F::estancia($hab, ['tipo_llegada' => 'taxi', 'comision_taxi' => 40, 'estado' => 'finalizada']);
    Pago::create(['estancia_id' => $taxi->id, 'metodo_pago' => 'efectivo', 'monto' => 100]);

    // Walk-in: 80 sin comisión
    $walkin = F::estancia($hab, ['tipo_llegada' => 'walkin', 'estado' => 'finalizada']);
    Pago::create(['estancia_id' => $walkin->id, 'metodo_pago' => 'efectivo', 'monto' => 80]);

    // Reserva de WhatsApp con adelanto, convertida en estadía
    $reserva = F::reserva(['origen' => 'whatsapp', 'total' => 160]);
    app(ReservaLifecycle::class)->agregarAbono($reserva, 60, 'yape_plin', null, $user);
    $deReserva = F::estancia($hab, ['tipo_llegada' => 'booking', 'reserva_id' => $reserva->id, 'estado' => 'finalizada']);
    Pago::create(['estancia_id' => $deReserva->id, 'metodo_pago' => 'efectivo', 'monto' => 100]);

    $r = $this->m->rangos(Carbon::parse('2026-10-01'));
    $canales = collect($this->m->porCanal($r['inicio'], $r['fin']))->keyBy('canal');

    expect($canales['taxi']['ingresos'])->toBe(100.0);
    expect($canales['taxi']['comision'])->toBe(40.0);
    expect($canales['taxi']['neto'])->toBe(60.0);
    expect($canales['taxi']['comision_por_estancia'])->toBe(40.0);

    expect($canales['walkin']['ingresos'])->toBe(80.0);
    expect($canales['walkin']['neto'])->toBe(80.0);

    // El canal sale del origen de la reserva, no del tipo_llegada, y suma el adelanto
    expect($canales->has('whatsapp'))->toBeTrue();
    expect($canales['whatsapp']['ingresos'])->toBe(160.0, '100 del check-in + 60 de adelanto');
    expect($canales['whatsapp']['label'])->toBe('WhatsApp');
});

test('el dinero no se cuenta dos veces cuando el adelanto pasa a la estancia', function () {
    $hab  = F::habitacion('estandar', 80, 100, ['numero' => '201']);
    $user = F::usuario();
    $reserva = F::reserva(['origen' => 'web', 'total' => 160]);
    $lc = app(ReservaLifecycle::class);
    $lc->agregarAbono($reserva, 60, 'yape_plin', null, $user);

    $estancia = F::estancia($hab, ['tipo_llegada' => 'booking', 'estado' => 'ocupada']);
    Pago::create(['estancia_id' => $estancia->id, 'metodo_pago' => 'efectivo', 'monto' => 100]);
    // Al llegar, el abono se copia como pago de la estancia (fuera de caja)
    $lc->registrarLlegada($reserva, $estancia, $user);

    $r = $this->m->rangos(Carbon::parse('2026-10-01'));
    $res = $this->m->resumen($r['inicio'], $r['fin'], $r['dias'], 1);

    expect($res['hotel'])->toBe(160.0, '100 cobrados + 60 de adelanto, no 220');
});

/* ── KPIs de reservas ───────────────────────────────────────────── */

test('los KPIs de reservas cuentan adelanto, conversión, no-show y anticipación', function () {
    $user = F::usuario('recepcionista', 'Jorge');
    $hab  = F::habitacion('estandar', 80, 100, ['numero' => '201']);
    $lc   = app(ReservaLifecycle::class);

    // Con adelanto y llegó
    $a = F::reserva(['origen' => 'whatsapp', 'atendido_por_id' => $user->id, 'fecha_llegada' => '2026-10-15']);
    $lc->agregarAbono($a, 40, 'efectivo', null, $user);
    $lc->registrarLlegada($a, F::estancia($hab), $user);

    // Sin adelanto y no-show
    $b = F::reserva(['origen' => 'whatsapp', 'atendido_por_id' => $user->id, 'fecha_llegada' => '2026-10-05']);
    $lc->marcarNoShow($b, null, 'Automático');

    // Cancelada
    $c = F::reserva(['origen' => 'web', 'fecha_llegada' => '2026-10-20']);
    $lc->cancelar($c, false, $user, 'Cambió de planes');

    $r = $this->m->rangos(Carbon::parse('2026-10-01'));
    $k = $this->m->kpisReservas($r['inicio'], $r['fin']);

    expect($k['totales']['creadas'])->toBe(3);
    expect($k['totales']['con_adelanto'])->toBe(1);
    expect($k['totales']['pct_adelanto'])->toBe(33.3);
    expect($k['totales']['llegaron'])->toBe(1);
    expect($k['totales']['no_show'])->toBe(1);
    expect($k['totales']['canceladas'])->toBe(1);

    expect($k['por_origen']['whatsapp']['creadas'])->toBe(2);
    expect($k['por_origen']['whatsapp']['pct_no_show'])->toBe(50.0);
    expect($k['por_recepcionista']['Jorge']['creadas'])->toBe(2);
});

/* ── Calidad de datos ───────────────────────────────────────────── */

test('detecta los nombres que no identifican a nadie', function () {
    foreach (['Huésped', 'HUESPED', 'xxx', 'X', '45678912', 'ab', '', 'cliente', 'prueba'] as $malo) {
        expect($this->m->nombreSospechoso($malo))->toBeTrue("«{$malo}» debería ser sospechoso");
    }
    foreach (['Luis Jiménez', 'Ana', 'José Herrera Pinto', 'Bruno Silva'] as $bueno) {
        expect($this->m->nombreSospechoso($bueno))->toBeFalse("«{$bueno}» es un nombre válido");
    }
});

test('lista los check-ins por noche sin documento o con nombre incompleto, por recepcionista', function () {
    $hab  = F::habitacion('estandar', 80, 100, ['numero' => '201']);
    $jorge = F::usuario('recepcionista', 'Jorge');

    $sinDoc = F::cliente(['nombre' => 'Félix Prado', 'numero_documento' => 'XXXX', 'nacionalidad' => 'Peruana']);
    F::estancia($hab, ['cliente' => $sinDoc, 'recepcionista_id' => $jorge->id, 'tipo_llegada' => 'walkin']);

    $nombreMalo = F::cliente(['nombre' => 'Huesped', 'numero_documento' => '12345678', 'nacionalidad' => 'Peruana']);
    F::estancia($hab, ['cliente' => $nombreMalo, 'recepcionista_id' => $jorge->id, 'tipo_llegada' => 'walkin']);

    $completo = F::cliente(['nombre' => 'Luis Jiménez', 'numero_documento' => '98765432', 'nacionalidad' => 'Argentina']);
    F::estancia($hab, ['cliente' => $completo, 'recepcionista_id' => $jorge->id, 'tipo_llegada' => 'walkin']);

    // Las de horas no se exigen
    $porHoras = F::cliente(['nombre' => 'Eduardo', 'numero_documento' => null]);
    F::estancia($hab, ['cliente' => $porHoras, 'recepcionista_id' => $jorge->id, 'tipo_llegada' => 'horas']);

    $r = $this->m->rangos(Carbon::parse('2026-10-01'));
    $inc = $this->m->registrosIncompletos($r['inicio'], $r['fin']);

    expect($inc['total'])->toBe(2);
    expect($inc['por_recepcionista']['Jorge'])->toBe(2);
    expect($inc['casos']->pluck('huesped')->all())->toEqualCanonicalizing(['Félix Prado', 'Huesped']);
    expect($inc['casos']->firstWhere('huesped', 'Félix Prado')['faltas'])->toContain('sin documento');
});

/* ── Ocupación y comparación entre meses ─────────────────────────── */

test('la ocupación diaria cuenta cada noche ocupada y separa por tipo', function () {
    $std = F::habitacion('estandar', 80, 100, ['numero' => '301']);
    $dob = F::habitacion('doble_2_1', 130, null, ['numero' => '201']);
    $cal = F::habitacion('estandar', 90, null, ['numero' => '307', 'ventana_calle' => true]);
    // 3 noches (5→8), 1 noche (6→7), y una por horas que no cuenta.
    F::estancia($std, ['checkin_fecha' => '2026-10-05', 'checkout_fecha' => '2026-10-08', 'noches' => 3]);
    F::estancia($dob, ['checkin_fecha' => '2026-10-06', 'checkout_fecha' => '2026-10-07', 'noches' => 1]);
    F::estancia($cal, ['checkin_fecha' => '2026-10-06', 'checkout_fecha' => '2026-10-06', 'noches' => 0, 'tipo_llegada' => 'horas']);

    $o = $this->m->ocupacion($this->m->rangos(Carbon::parse('2026-10-01')), 3);
    $dia = collect($o['serie'])->keyBy('dia');

    expect($dia[5]['ocupadas'])->toBe(1);
    expect($dia[6]['ocupadas'])->toBe(2);
    expect($dia[6]['pct'])->toBe(66.7);
    expect($dia[8]['ocupadas'])->toBe(0, 'el día de salida no es noche ocupada');
    expect($o['por_tipo']['estandar']['noches'])->toBe(3);
    expect($o['por_tipo']['doble_2_1']['noches'])->toBe(1);
    expect($o['por_tipo']['ventana_calle']['noches'])->toBe(0);
    expect($o['por_tipo']['estandar']['capacidad'])->toBe(12); // 1 hab × 12 días
    // Día de la semana: últimas 8 semanas. El 6/10/2026 (martes) hubo 2 de 3; ningún domingo ocupado.
    expect($o['dow'][2]['dias'])->toBe(8);
    expect($o['dow'][2]['pct'])->toBeGreaterThan($o['dow'][7]['pct']);
});

test('la estadía promedio y la serie mensual salen de los datos, sin meses vacíos', function () {
    $std = F::habitacion('estandar', 80, 100, ['numero' => '301']);
    Carbon::setTestNow(Carbon::parse('2026-09-10 15:00:00', 'America/Lima'));
    $e = F::estancia($std, ['checkin_fecha' => '2026-09-10', 'checkout_fecha' => '2026-09-13', 'noches' => 3]);
    Pago::create(['estancia_id' => $e->id, 'recepcionista_id' => $e->recepcionista_id, 'metodo_pago' => 'efectivo', 'monto' => 240]);
    Carbon::setTestNow(Carbon::parse('2026-10-12 18:00:00', 'America/Lima'));
    $e2 = F::estancia($std, ['checkin_fecha' => '2026-10-12', 'checkout_fecha' => '2026-10-13', 'noches' => 1]);
    Pago::create(['estancia_id' => $e2->id, 'recepcionista_id' => $e2->recepcionista_id, 'metodo_pago' => 'efectivo', 'monto' => 80]);

    expect($this->m->estadiaPromedio(Carbon::parse('2026-09-01'), Carbon::parse('2026-09-30')->endOfDay()))->toBe(3.0);

    $meses = $this->m->serieMensual(Carbon::parse('2026-10-01'), 12, 1);
    expect(array_column($meses, 'mes'))->toBe(['2026-09', '2026-10']);
    expect($meses[0]['adr'])->toBe(80.0);
    expect($meses[1]['parcial'])->toBeTrue();
});

test('el panel dibuja la comparación, la ocupación y el mes a mes', function () {
    $admin = F::usuario('admin', 'Mario');
    $std = F::habitacion('estandar', 80, 100, ['numero' => '301']);
    Carbon::setTestNow(Carbon::parse('2026-09-10 15:00:00', 'America/Lima'));
    F::estancia($std, ['checkin_fecha' => '2026-09-10', 'checkout_fecha' => '2026-09-13', 'noches' => 3]);
    Carbon::setTestNow(Carbon::parse('2026-10-12 18:00:00', 'America/Lima'));
    F::estancia($std, ['checkin_fecha' => '2026-10-11', 'checkout_fecha' => '2026-10-13', 'noches' => 2]);

    $this->actingAs($admin)->get(route('panel.index'))->assertOk()
        ->assertSee('Este mes frente al anterior')->assertSee('Ocupación por día')
        ->assertSee('Qué días se llenó')->assertSee('Ocupación por día de la semana')
        ->assertSee('Ocupación por tipo de habitación')->assertSee('Mes a mes');
});

/* ── Tendencias, huéspedes y cuadre de caja ──────────────────────── */

test('huéspedes: cuenta personas, quién repite y de dónde son', function () {
    $std = F::habitacion('estandar', 80, 100, ['numero' => '301']);
    Carbon::setTestNow(Carbon::parse('2026-09-10 15:00:00', 'America/Lima'));
    $vieja = F::estancia($std);
    $vieja->cliente->update(['numero_documento' => '11111111', 'nacionalidad' => 'Peruana']);
    Carbon::setTestNow(Carbon::parse('2026-10-05 15:00:00', 'America/Lima'));
    F::estancia($std, ['cliente_id' => $vieja->cliente_id]);                // repite
    $nuevo = F::estancia($std);
    $nuevo->cliente->update(['numero_documento' => '22222222', 'nacionalidad' => 'Chilena']);
    $sinDoc = F::estancia($std);
    $sinDoc->cliente->update(['numero_documento' => 'XXXX']);
    Carbon::setTestNow(Carbon::parse('2026-10-12 18:00:00', 'America/Lima'));

    $h = $this->m->huespedes(Carbon::parse('2026-10-01'), Carbon::parse('2026-10-12')->endOfDay());

    expect($h['personas'])->toBe(2);
    expect($h['repiten'])->toBe(1);
    expect($h['nuevos'])->toBe(1);
    expect($h['pct_repiten'])->toBe(50.0);
    expect($h['sin_documento'])->toBe(1);
    expect($h['nacionalidades'])->toEqualCanonicalizing(['Peruana' => 1, 'Chilena' => 1]);
});

test('cuadre de caja: sobrantes y faltantes por recepcionista, sin contar los cierres del sistema', function () {
    $rosa = F::usuario('recepcionista', 'Rosa');
    $mk = fn ($dia, $contado, $esperado, $manual = true) => App\Models\Turno::create([
        'usuario_id' => $rosa->id, 'estado' => 'cerrado', 'cerrado_manual' => $manual,
        'inicio_turno' => "2026-10-$dia 07:00:00", 'fin_turno' => "2026-10-$dia 13:00:00",
        'efectivo_anterior' => $contado, 'efectivo_esperado_cierre' => $esperado]);
    $mk('02', 100, 100); $mk('03', 140, 100); $mk('04', 90, 100); $mk('05', 0, null, false);

    $c = $this->m->cuadresDeCaja(Carbon::parse('2026-10-01'), Carbon::parse('2026-10-12')->endOfDay());

    expect($c)->toHaveCount(1);
    expect($c[0])->toMatchArray(['nombre' => 'Rosa', 'turnos' => 3, 'cuadraron' => 1,
        'sobrante' => 40.0, 'faltante' => 10.0, 'neto' => 30.0, 'sin_conteo' => 1]);
});

test('el panel dibuja dinero mes a mes, canales, reservas, huéspedes y cuadre', function () {
    $admin = F::usuario('admin', 'Mario');
    $std = F::habitacion('estandar', 80, 100, ['numero' => '301']);
    foreach (['2026-09-10 15:00:00', '2026-10-11 15:00:00'] as $cuando) {
        Carbon::setTestNow(Carbon::parse($cuando, 'America/Lima'));
        $e = F::estancia($std, ['checkin_fecha' => substr($cuando, 0, 10), 'checkout_fecha' => Carbon::parse($cuando)->addDay()->toDateString(), 'noches' => 1]);
        Pago::create(['estancia_id' => $e->id, 'recepcionista_id' => $e->recepcionista_id, 'metodo_pago' => 'efectivo', 'monto' => 80]);
    }
    Carbon::setTestNow(Carbon::parse('2026-10-12 18:00:00', 'America/Lima'));

    $res = $this->actingAs($admin)->get(route('panel.index'))->assertOk()
        ->assertSee('Ingresos, gastos y utilidad por mes')->assertSee('De dónde viene el dinero')
        ->assertSee('Noches frente a horas')->assertSee('Reservas mes a mes')
        ->assertSee('Huéspedes')->assertSee('Cuadre de caja por recepcionista');
    expect($res->viewData('tendencias')['meses'])->toHaveCount(2);
});

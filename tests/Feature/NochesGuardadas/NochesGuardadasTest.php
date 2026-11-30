<?php

use App\Models\AbonoReserva;
use App\Models\Habitacion;
use App\Models\NocheGuardada;
use App\Models\Pago;
use App\Models\Reserva;
use App\Services\NochesGuardadas;
use App\Services\ReservaLifecycle;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

beforeEach(function () {
    $this->user = F::usuario();
    $this->hab  = F::habitacion();
    $this->svc  = app(NochesGuardadas::class);
});

/* ── Vigencia ───────────────────────────────────────────────────── */

test('la vigencia nunca pasa de 45 días, pida lo que pida recepción', function () {
    $n = $this->svc->crear([
        'nombre_huesped' => 'Samuel Ríos',
        'monto'          => 70,
        'motivo'         => 'Salió antes y se le guardó la noche',
        'dias_validez'   => 400,
    ], $this->user);

    expect($n->vence_at->toDateString())
        ->toBe(Carbon::today('America/Lima')->addDays(45)->toDateString());
});

test('una fecha de vencimiento explícita más allá del tope también se recorta', function () {
    $n = $this->svc->crear([
        'nombre_huesped' => 'Gloria Fuentes',
        'monto'          => 80,
        'motivo'         => 'Noche de Booking que no usó',
        'vence_at'       => '2030-01-19',
    ], $this->user);

    expect($n->vence_at->toDateString())
        ->toBe(Carbon::today('America/Lima')->addDays(45)->toDateString());
});

test('los días restantes y el estado reflejan la fecha real', function () {
    $n = $this->svc->crear([
        'nombre_huesped' => 'Aún Vigente', 'monto' => 70,
        'motivo' => 'Se le guardó una noche', 'dias_validez' => 10,
    ], $this->user);

    expect($n->diasRestantes())->toBe(10);
    expect($n->estaDisponible())->toBeTrue();

    // Pasada la fecha, está caducada aunque el barrido nocturno no haya corrido.
    $n->forceFill(['vence_at' => Carbon::yesterday('America/Lima')])->save();
    expect($n->fresh()->caducada())->toBeTrue();
    expect($n->fresh()->estaDisponible())->toBeFalse();
    expect($n->fresh()->estadoLabel())->toBe('Vencida');
});

/* ── La plata no se cuenta dos veces ────────────────────────────── */

test('al usarla se acredita en la cuenta del huésped pero no entra a caja', function () {
    $noche = $this->svc->crear([
        'nombre_huesped' => 'Huésped Prueba', 'documento_huesped' => '11223344',
        'monto' => 70, 'motivo' => 'Salió antes y se le guardó la noche',
    ], $this->user);

    $estancia = F::estancia($this->hab);
    Pago::create([
        'estancia_id' => $estancia->id, 'recepcionista_id' => $this->user->id,
        'metodo_pago' => 'efectivo', 'monto' => 10,
    ]);
    $estancia->recalcularTotalPagado();

    $this->svc->usar($noche, $estancia, $this->user);

    $estancia->refresh();
    // Cuenta del huésped: los S/10 de hoy + los S/70 guardados.
    expect((float) $estancia->pagos()->sum('monto'))->toBe(80.0);
    expect((float) $estancia->monto_cancelado)->toBe(80.0);
    // Caja del turno: solo los S/10 cobrados hoy.
    expect((float) Pago::where('estancia_id', $estancia->id)->sum('monto'))->toBe(10.0);

    $noche->refresh();
    expect($noche->estado)->toBe(NocheGuardada::USADA);
    expect($noche->usada_en_estancia_id)->toBe($estancia->id);
    expect($noche->pago_id)->not->toBeNull();
});

test('una noche guardada no se puede usar dos veces', function () {
    $noche = $this->svc->crear([
        'nombre_huesped' => 'Huésped Prueba', 'monto' => 70, 'motivo' => 'Se le guardó la noche',
    ], $this->user);

    $e1 = F::estancia($this->hab);
    $e2 = F::estancia(F::habitacion('estandar', 80, 100, ['numero' => '909']));

    $this->svc->usar($noche, $e1, $this->user);

    expect(fn () => $this->svc->usar($noche->fresh(), $e2, $this->user))
        ->toThrow(RuntimeException::class);

    expect((float) $e2->fresh()->pagos()->sum('monto'))->toBe(0.0);
});

test('una noche guardada vencida no se puede usar', function () {
    $noche = $this->svc->crear([
        'nombre_huesped' => 'Huésped Prueba', 'monto' => 70, 'motivo' => 'Se le guardó la noche',
    ], $this->user);
    $noche->forceFill(['vence_at' => Carbon::today('America/Lima')->subDay()])->save();

    $estancia = F::estancia($this->hab);

    expect(fn () => $this->svc->usar($noche->fresh(), $estancia, $this->user))
        ->toThrow(RuntimeException::class);
});

/* ── Barrido de vencimientos ────────────────────────────────────── */

test('el barrido vence las pasadas y deja intactas las vigentes', function () {
    $vieja = $this->svc->crear(['nombre_huesped' => 'Vieja', 'monto' => 70, 'motivo' => 'Se le guardó la noche'], $this->user);
    $vieja->forceFill(['vence_at' => Carbon::today('America/Lima')->subDays(3)])->save();

    $hoy = $this->svc->crear(['nombre_huesped' => 'Vence Hoy', 'monto' => 70, 'motivo' => 'Se le guardó la noche'], $this->user);
    $hoy->forceFill(['vence_at' => Carbon::today('America/Lima')])->save();

    $nueva = $this->svc->crear(['nombre_huesped' => 'Nueva', 'monto' => 70, 'motivo' => 'Se le guardó la noche'], $this->user);

    expect($this->svc->expirarVencidas())->toBe(1);
    expect($vieja->fresh()->estado)->toBe(NocheGuardada::VENCIDA);
    // La que vence hoy todavía se puede usar hoy.
    expect($hoy->fresh()->estado)->toBe(NocheGuardada::DISPONIBLE);
    expect($nueva->fresh()->estado)->toBe(NocheGuardada::DISPONIBLE);
});

test('vencer no borra el monto: la plata sigue auditable', function () {
    $n = $this->svc->crear(['nombre_huesped' => 'Vieja', 'monto' => 70, 'motivo' => 'Se le guardó la noche'], $this->user);
    $n->forceFill(['vence_at' => Carbon::today('America/Lima')->subDays(3)])->save();

    $this->svc->expirarVencidas();

    expect((float) $n->fresh()->monto)->toBe(70.0);
    expect($n->fresh()->cierre_motivo)->toContain('Vencida automáticamente');
    expect($this->svc->contadores()['monto_vencido'])->toBe(70.0);
});

/* ── Anular ─────────────────────────────────────────────────────── */

test('anular exige motivo y no se puede anular una ya usada', function () {
    $n = $this->svc->crear(['nombre_huesped' => 'Huésped Prueba', 'monto' => 70, 'motivo' => 'Se le guardó la noche'], $this->user);

    $this->actingAs($this->user)
        ->post(route('noches-guardadas.anular', $n), ['motivo' => 'ok'])
        ->assertSessionHasErrors('motivo');
    expect($n->fresh()->estado)->toBe(NocheGuardada::DISPONIBLE);

    $this->actingAs($this->user)
        ->post(route('noches-guardadas.anular', $n), ['motivo' => 'Se le devolvió en efectivo'])
        ->assertRedirect();
    expect($n->fresh()->estado)->toBe(NocheGuardada::ANULADA);

    $usada = $this->svc->crear(['nombre_huesped' => 'Otro', 'monto' => 70, 'motivo' => 'Se le guardó la noche'], $this->user);
    $this->svc->usar($usada, F::estancia($this->hab), $this->user);

    expect(fn () => $this->svc->anular($usada->fresh(), 'No debería poder', $this->user))
        ->toThrow(RuntimeException::class);
});

/* ── Búsqueda para el check-in ──────────────────────────────────── */

test('se encuentra al huésped por documento, teléfono o nombre', function () {
    $this->svc->crear([
        'nombre_huesped'   => 'Samuel Ríos Gil',
        'documento_huesped'=> '70123456',
        'telefono_huesped' => '999111222',
        'monto' => 70, 'motivo' => 'Se le guardó la noche',
    ], $this->user);

    expect($this->svc->paraHuesped('70123456'))->toHaveCount(1);
    expect($this->svc->paraHuesped(null, '999111222'))->toHaveCount(1);
    expect($this->svc->paraHuesped(null, null, 'Samuel Ríos'))->toHaveCount(1);
    expect($this->svc->paraHuesped('99999999'))->toHaveCount(0);
    expect($this->svc->paraHuesped(null, null, 'Otra Persona Distinta'))->toHaveCount(0);
});

test('las vencidas y las usadas no se ofrecen en el check-in', function () {
    $vencida = $this->svc->crear([
        'nombre_huesped' => 'Samuel Ríos', 'documento_huesped' => '70123456',
        'monto' => 70, 'motivo' => 'Se le guardó la noche',
    ], $this->user);
    $vencida->forceFill(['vence_at' => Carbon::today('America/Lima')->subDay()])->save();

    expect($this->svc->paraHuesped('70123456'))->toHaveCount(0);
});

/* ── Check-out que guarda la noche ──────────────────────────────── */

test('el check-out puede guardarle al huésped las noches que no usó', function () {
    $estancia = F::estancia($this->hab, [
        'checkout_fecha' => today()->addDays(3)->toDateString(),
        'noches'         => 3,
    ]);
    Pago::create([
        'estancia_id' => $estancia->id, 'recepcionista_id' => $this->user->id,
        'metodo_pago' => 'efectivo', 'monto' => 240,
    ]);
    $estancia->recalcularTotalPagado();

    $this->actingAs($this->user)
        ->post(route('estancias.checkout', $estancia), [
            'pago_checkout'           => 0,
            'guardar_noches'          => 1,
            'noches_guardadas'        => 2,
            'monto_noches_guardadas'  => 160,
            'motivo_noches_guardadas' => 'Se fue antes por viaje familiar',
            'dias_noches_guardadas'   => 30,
        ])->assertRedirect();

    expect($estancia->fresh()->estado)->toBe('finalizada');

    $n = NocheGuardada::latest('id')->first();
    expect($n)->not->toBeNull();
    expect($n->estancia_origen_id)->toBe($estancia->id);
    expect((int) $n->noches)->toBe(2);
    expect((float) $n->monto)->toBe(160.0);
    expect($n->documento_huesped)->toBe($estancia->cliente->numero_documento);
    expect($n->vence_at->toDateString())->toBe(Carbon::today('America/Lima')->addDays(30)->toDateString());
});

test('no se le puede guardar más plata de la que pagó', function () {
    $estancia = F::estancia($this->hab, ['checkout_fecha' => today()->addDays(3)->toDateString(), 'noches' => 3]);
    Pago::create([
        'estancia_id' => $estancia->id, 'recepcionista_id' => $this->user->id,
        'metodo_pago' => 'efectivo', 'monto' => 80,
    ]);
    $estancia->recalcularTotalPagado();

    $this->actingAs($this->user)
        ->post(route('estancias.checkout', $estancia), [
            'pago_checkout'           => 0,
            'guardar_noches'          => 1,
            'noches_guardadas'        => 2,
            'monto_noches_guardadas'  => 160,
            'motivo_noches_guardadas' => 'Se fue antes por viaje familiar',
        ])->assertSessionHasErrors('monto_noches_guardadas');

    // La estancia NO se cierra si el crédito no se pudo crear.
    expect($estancia->fresh()->estado)->toBe('ocupada');
    expect(NocheGuardada::count())->toBe(0);
});

test('el check-out exige motivo para guardar la noche', function () {
    $estancia = F::estancia($this->hab, ['checkout_fecha' => today()->addDays(3)->toDateString(), 'noches' => 3]);
    Pago::create([
        'estancia_id' => $estancia->id, 'recepcionista_id' => $this->user->id,
        'metodo_pago' => 'efectivo', 'monto' => 240,
    ]);
    $estancia->recalcularTotalPagado();

    $this->actingAs($this->user)
        ->post(route('estancias.checkout', $estancia), [
            'pago_checkout'          => 0,
            'guardar_noches'         => 1,
            'noches_guardadas'       => 2,
            'monto_noches_guardadas' => 160,
        ])->assertSessionHasErrors('motivo_noches_guardadas');

    expect($estancia->fresh()->estado)->toBe('ocupada');
});

/* ── Check-in que la canjea ─────────────────────────────────────── */

test('el check-in aplica la noche guardada y no la cobra de nuevo', function () {
    $noche = $this->svc->crear([
        'nombre_huesped' => 'Huésped Prueba', 'documento_huesped' => '11223344',
        'monto' => 80, 'motivo' => 'Se le guardó una noche',
    ], $this->user);

    $this->actingAs($this->user)->post(route('estancias.store'), [
        'tipo_llegada' => 'walkin', 'nombre' => 'Huésped Prueba', 'numero_documento' => '11223344',
        'habitacion_id' => $this->hab->id, 'num_huespedes' => 2, 'noches' => 1,
        'checkout_fecha' => today()->addDay()->toDateString(), 'checkout_hora' => '12:00',
        'metodo_pago' => 'efectivo', 'monto_cancelado' => 0, 'nacionalidad' => 'Peruana',
        'noche_guardada_id' => $noche->id,
    ])->assertRedirect();

    $estancia = \App\Models\Estancia::latest('id')->first();

    expect($noche->fresh()->estado)->toBe(NocheGuardada::USADA);
    expect((float) $estancia->pagos()->sum('monto'))->toBe(80.0);
    // No entró plata a la caja del turno: ya había entrado antes.
    expect((float) Pago::where('estancia_id', $estancia->id)->sum('monto'))->toBe(0.0);
});

test('el check-in rechaza una noche guardada ya usada sin crear la estancia', function () {
    $noche = $this->svc->crear([
        'nombre_huesped' => 'Huésped Prueba', 'monto' => 80, 'motivo' => 'Se le guardó una noche',
    ], $this->user);
    $this->svc->usar($noche, F::estancia($this->hab), $this->user);

    $hab2 = F::habitacion('estandar', 80, 100, ['numero' => '808']);
    $antes = \App\Models\Estancia::count();

    $this->actingAs($this->user)->post(route('estancias.store'), [
        'tipo_llegada' => 'walkin', 'nombre' => 'Huésped Prueba', 'numero_documento' => '99887766',
        'habitacion_id' => $hab2->id, 'num_huespedes' => 1, 'noches' => 1,
        'checkout_fecha' => today()->addDay()->toDateString(), 'checkout_hora' => '12:00',
        'metodo_pago' => 'efectivo', 'monto_cancelado' => 80, 'nacionalidad' => 'Peruana',
        'noche_guardada_id' => $noche->id,
    ])->assertSessionHasErrors('noche_guardada_id');

    expect(\App\Models\Estancia::count())->toBe($antes);
});

test('el pago de una noche guardada no se borra desde la estancia', function () {
    $noche = $this->svc->crear([
        'nombre_huesped' => 'Huésped Prueba', 'monto' => 80, 'motivo' => 'Se le guardó una noche',
    ], $this->user);
    $estancia = F::estancia($this->hab);
    $this->svc->usar($noche, $estancia, $this->user);

    $pagoId = $noche->fresh()->pago_id;

    $this->actingAs($this->user)
        ->delete(route('estancias.pagos.destroy', [$estancia, $pagoId]), ['motivo' => 'me equivoqué al aplicarla'])
        ->assertSessionHasErrors('motivo');

    expect(Pago::withoutGlobalScope(Pago::SCOPE_CAJA)->find($pagoId))->not->toBeNull();
    expect($noche->fresh()->estado)->toBe(NocheGuardada::USADA);
});

/* ── Migración de las reservas con fecha imposible ──────────────── */

test('una reserva fantasma de 2030 se convierte en noche guardada sin devolver plata', function () {
    $reserva = F::reserva([
        'fecha_llegada' => '2030-01-01',
        'noches'        => 1,
        'total'         => 70,
        'estado'        => 'confirmada',
        'notas_huesped' => 'HABITACION GUARDADA PARA UNA NOCHE COMO COMPENSACION',
    ]);
    app(ReservaLifecycle::class)->agregarAbono($reserva, 70, 'efectivo', null, $this->user);
    $reserva->refresh();

    $noche = $this->svc->desdeReservaFantasma($reserva, 20, $this->user);

    expect((float) $noche->monto)->toBe(70.0);
    expect($noche->reserva_origen_id)->toBe($reserva->id);
    expect($noche->motivo)->toContain('COMPENSACION');
    expect($noche->vence_at->toDateString())->toBe(Carbon::today('America/Lima')->addDays(20)->toDateString());

    // La reserva se cierra, pero el dinero NO se devuelve: no hay gasto.
    expect($reserva->fresh()->estado)->toBe('cancelada_sin_cargo');
    expect(AbonoReserva::where('reserva_id', $reserva->id)->first()->destino)
        ->toBe(AbonoReserva::DESTINO_NOCHE_GUARDADA);
    expect(\App\Models\Gasto::where('categoria', 'devolucion_reserva')->count())->toBe(0);
});

test('la reserva fantasma deja de bloquear cupo después de migrarse', function () {
    $reserva = F::reserva(['fecha_llegada' => '2030-01-01', 'noches' => 1, 'estado' => 'confirmada', 'total' => 70]);
    app(ReservaLifecycle::class)->agregarAbono($reserva, 70, 'efectivo', null, $this->user);

    expect(Reserva::bloqueanCupo()->whereKey($reserva->id)->exists())->toBeTrue();

    $this->svc->desdeReservaFantasma($reserva->fresh(), 20, $this->user);

    expect(Reserva::bloqueanCupo()->whereKey($reserva->id)->exists())->toBeFalse();
});

test('el comando de migración simula por defecto y solo cambia con --aplicar', function () {
    $reserva = F::reserva(['fecha_llegada' => '2030-01-01', 'noches' => 1, 'estado' => 'confirmada', 'total' => 70]);
    app(ReservaLifecycle::class)->agregarAbono($reserva, 70, 'efectivo', null, $this->user);

    $this->artisan('noches:migrar-reservas')->assertExitCode(0);
    expect(NocheGuardada::count())->toBe(0);
    expect($reserva->fresh()->estado)->toBe('confirmada');

    $this->artisan('noches:migrar-reservas --aplicar --sin-backup')->assertExitCode(0);
    expect(NocheGuardada::count())->toBe(1);
    expect($reserva->fresh()->estado)->toBe('cancelada_sin_cargo');
});

test('la migración no le regala 45 días nuevos a un crédito viejo', function () {
    $reserva = F::reserva(['fecha_llegada' => '2030-01-01', 'noches' => 1, 'estado' => 'confirmada', 'total' => 70]);
    app(ReservaLifecycle::class)->agregarAbono($reserva, 70, 'efectivo', null, $this->user);
    // Se creó hace 38 días: le quedan 7 de los 45.
    $reserva->forceFill(['created_at' => Carbon::today('America/Lima')->subDays(38)])->save();

    $this->artisan('noches:migrar-reservas --aplicar --sin-backup --gracia=1')->assertExitCode(0);

    $n = NocheGuardada::first();
    expect($n->diasRestantes())->toBe(7);
});

/* ── Contadores de la sección ───────────────────────────────────── */

test('los contadores separan vigentes, por vencer y deuda en estadías', function () {
    $this->svc->crear(['nombre_huesped' => 'Lejana', 'monto' => 70, 'motivo' => 'Se le guardó la noche', 'dias_validez' => 40], $this->user);
    $this->svc->crear(['nombre_huesped' => 'Cercana', 'monto' => 80, 'motivo' => 'Se le guardó la noche', 'dias_validez' => 3], $this->user);

    $c = $this->svc->contadores();
    expect($c['disponibles'])->toBe(2);
    expect($c['monto_disponible'])->toBe(150.0);
    expect($c['por_vencer'])->toBe(1);
});

test('la sección carga y muestra lo que el hotel debe en estadías', function () {
    $this->svc->crear(['nombre_huesped' => 'Samuel Ríos', 'monto' => 70, 'motivo' => 'Salió antes'], $this->user);

    $this->actingAs($this->user)
        ->get(route('noches-guardadas.index'))
        ->assertOk()
        ->assertSee('Samuel Ríos')
        ->assertSee('Deuda en estadías');
});

test('el alta manual rechaza vigencias por encima del tope', function () {
    $this->actingAs($this->user)
        ->post(route('noches-guardadas.store'), [
            'nombre_huesped' => 'Samuel Ríos', 'noches' => 1, 'monto' => 70,
            'motivo' => 'Salió antes y se le guardó', 'dias_validez' => 90,
        ])->assertSessionHasErrors('dias_validez');

    expect(NocheGuardada::count())->toBe(0);
});

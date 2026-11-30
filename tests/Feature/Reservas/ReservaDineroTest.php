<?php

use App\Models\AbonoReserva;
use App\Models\Gasto;
use App\Models\Pago;
use App\Services\ReservaLifecycle;
use Tests\Support\ReservaFixtures as F;

beforeEach(function () {
    $this->lc = app(ReservaLifecycle::class);
});

test('al llegar, cada abono se aplica a la estancia exactamente una vez y no se duplica en caja', function () {
    $u   = F::usuario();
    $hab = F::habitacion();
    $r   = F::reserva(['total' => 160]);
    $this->lc->agregarAbono($r, 40, 'yape_plin', null, $u);
    $this->lc->agregarAbono($r, 20, 'transferencia', null, $u);

    $estancia = F::estancia($hab, ['noches' => 2, 'checkout_fecha' => today()->addDays(2)->toDateString()]);
    Pago::create(['estancia_id' => $estancia->id, 'recepcionista_id' => $u->id, 'metodo_pago' => 'efectivo', 'monto' => 100]);

    $this->lc->registrarLlegada($r, $estancia, $u);

    $r->refresh();
    $estancia->refresh();

    expect($r->estado)->toBe('llego');
    expect($r->estancia_id)->toBe($estancia->id);
    expect($estancia->reserva_id)->toBe($r->id);

    // cuenta del huésped: 100 cobrados ahora + 60 de abonos
    expect((float) $estancia->monto_cancelado)->toBe(160.0);
    expect($estancia->pagos)->toHaveCount(3);
    expect($estancia->pagos->where('tipo', Pago::TIPO_ABONO_RESERVA)->sum('monto'))->toBe(60.0);

    // caja: solo el pago de hoy; los abonos ya entraron cuando se cobraron
    expect((float) Pago::where('estancia_id', $estancia->id)->sum('monto'))->toBe(100.0);

    // cada abono quedó con destino y pago
    $abonos = AbonoReserva::where('reserva_id', $r->id)->get();
    expect($abonos->every(fn ($a) => $a->destino === AbonoReserva::DESTINO_ESTANCIA && $a->pago_id !== null))->toBeTrue();

    // idempotencia: un segundo intento no admite la transición ni crea pagos
    expect(fn () => $this->lc->registrarLlegada($r, $estancia, $u))
        ->toThrow(\App\Exceptions\TransicionInvalidaException::class);
    expect($estancia->fresh()->pagos)->toHaveCount(3);
});

test('un adelanto legacy (solo en la columna adelanto) también viaja a la estancia', function () {
    $u   = F::usuario();
    $hab = F::habitacion();
    $r   = F::reserva(['estado' => 'confirmada', 'adelanto' => 50, 'metodo_adelanto' => 'yape']);
    expect(AbonoReserva::where('reserva_id', $r->id)->count())->toBe(0);

    $estancia = F::estancia($hab);
    $this->lc->registrarLlegada($r, $estancia, $u);

    $abono = AbonoReserva::where('reserva_id', $r->id)->first();
    expect($abono)->not->toBeNull();
    expect((float) $abono->monto)->toBe(50.0);
    expect($abono->metodo_pago)->toBe('yape_plin');
    expect($abono->destino)->toBe(AbonoReserva::DESTINO_ESTANCIA);
    expect((float) $estancia->fresh()->monto_cancelado)->toBe(50.0);
});

test('no-show retiene los abonos sin crear movimientos de caja', function () {
    $u = F::usuario();
    $r = F::reserva();
    $this->lc->agregarAbono($r, 40, 'efectivo', null, $u);
    $gastosAntes = Gasto::count();

    $this->lc->marcarNoShow($r, null, 'Automático');

    $r->refresh();
    expect($r->estado)->toBe('no_show');
    expect($r->no_show_at)->not->toBeNull();
    expect($r->abonos->first()->destino)->toBe(AbonoReserva::DESTINO_NO_SHOW);
    expect(Gasto::count())->toBe($gastosAntes);
    expect(Pago::withoutGlobalScopes()->count())->toBe(0);
});

test('un no-show que llega tarde hace check-in y sus abonos pasan a la estancia', function () {
    $u   = F::usuario();
    $hab = F::habitacion();
    $r   = F::reserva();
    $this->lc->agregarAbono($r, 40, 'efectivo', null, $u);
    $this->lc->marcarNoShow($r, null, 'Automático');

    $estancia = F::estancia($hab);
    $this->lc->registrarLlegada($r, $estancia, $u);

    expect($r->fresh()->estado)->toBe('llego');
    expect($r->abonos()->first()->destino)->toBe(AbonoReserva::DESTINO_ESTANCIA);
    expect((float) $estancia->fresh()->monto_cancelado)->toBe(40.0);
});

test('cancelar con cargo retiene el adelanto', function () {
    $u = F::usuario();
    $r = F::reserva();
    $this->lc->agregarAbono($r, 40, 'efectivo', null, $u);

    $this->lc->cancelar($r, true, $u, 'Cancelación tardía');

    $r->refresh();
    expect($r->estado)->toBe('cancelada_con_cargo');
    expect($r->motivo_cancelacion)->toBe('Cancelación tardía');
    expect($r->abonos->first()->destino)->toBe(AbonoReserva::DESTINO_CON_CARGO);
    expect(Gasto::where('categoria', 'devolucion_reserva')->count())->toBe(0);
});

test('cancelar sin cargo con adelanto registra la devolución como gasto', function () {
    $u = F::usuario();
    $r = F::reserva();
    $this->lc->agregarAbono($r, 40, 'yape_plin', null, $u);
    $this->lc->agregarAbono($r, 10, 'efectivo', null, $u);

    $this->lc->cancelar($r, false, $u, 'Avisó con tiempo');

    $r->refresh();
    expect($r->estado)->toBe('cancelada_sin_cargo');
    expect($r->abonos->every(fn ($a) => $a->destino === AbonoReserva::DESTINO_DEVUELTO))->toBeTrue();

    $gasto = Gasto::where('categoria', 'devolucion_reserva')->first();
    expect($gasto)->not->toBeNull();
    expect((float) $gasto->monto)->toBe(50.0);
    expect($gasto->usuario_id)->toBe($u->id);
});

test('cancelar sin cargo sin adelanto no genera gasto', function () {
    $u = F::usuario();
    $r = F::reserva();

    $this->lc->cancelar($r, false, $u);

    expect($r->fresh()->estado)->toBe('cancelada_sin_cargo');
    expect(Gasto::count())->toBe(0);
});

test('el reporte de turno excluye los pagos que reproducen abonos', function () {
    $u   = F::usuario();
    $hab = F::habitacion();
    $r   = F::reserva();
    $this->lc->agregarAbono($r, 40, 'efectivo', null, $u);
    $estancia = F::estancia($hab);
    $this->lc->registrarLlegada($r, $estancia, $u);

    // Lo que usa TurnoController: Pago::where(recepcionista) — scope global activo
    expect((float) Pago::where('recepcionista_id', $u->id)->sum('monto'))->toBe(0.0);
    // Lo que ve el huésped y el checkout: la relación de la estancia — sin scope
    expect((float) $estancia->pagos()->sum('monto'))->toBe(40.0);
});

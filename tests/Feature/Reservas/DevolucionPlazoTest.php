<?php

use App\Models\AbonoReserva;
use App\Models\Gasto;
use App\Services\ReservaLifecycle;
use App\Services\ReservaMensajes;
use App\Services\VoucherReserva;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/*
 * Regla del hotel: el dinero solo se devuelve hasta 24 horas antes del
 * check-in. Pasado el plazo recepción no puede registrar una devolución;
 * solo administración puede hacer la excepción.
 */

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-11-10 10:00:00', 'America/Lima'));
    $this->lc    = app(ReservaLifecycle::class);
    $this->admin = F::usuario('admin');
    $this->recep = F::usuario('recepcionista');
    F::habitacion();
});

afterEach(fn () => Carbon::setTestNow());

function reservaConAdelanto(string $llegada, string $hora = '13:00:00', float $monto = 80): App\Models\Reserva
{
    $r = F::reserva(['fecha_llegada' => $llegada, 'hora_llegada' => $hora]);
    app(ReservaLifecycle::class)->agregarAbono($r, $monto, 'yape_plin', null, test()->recep);

    return $r->fresh();
}

test('dentro del plazo recepción devuelve el adelanto', function () {
    // Llega el 12 a las 13:00 → plazo hasta el 11 a las 13:00.
    $r = reservaConAdelanto('2026-11-12');

    $this->lc->cancelar($r, false, $this->recep, 'Avisó con tiempo');

    expect($r->fresh()->estado)->toBe('cancelada_sin_cargo');
    expect((float) Gasto::where('categoria', 'devolucion_reserva')->sum('monto'))->toBe(80.0);
});

test('fuera del plazo recepción no puede devolver el adelanto', function () {
    // Llega mañana a las 09:00 → el plazo venció hoy a las 09:00.
    $r = reservaConAdelanto('2026-11-11', '09:00:00');

    expect(fn () => $this->lc->cancelar($r, false, $this->recep))
        ->toThrow(DomainException::class, '24 horas antes del check-in');

    $r->refresh();
    expect($r->esActiva())->toBeTrue();
    expect($r->abonos->first()->destino)->toBeNull();
    expect(Gasto::where('categoria', 'devolucion_reserva')->count())->toBe(0);
});

test('el plazo vence exactamente 24 horas antes de la hora de llegada', function () {
    $r = reservaConAdelanto('2026-11-11', '10:01:00');
    expect($r->puedeCancelarGratis())->toBeTrue();

    Carbon::setTestNow(Carbon::parse('2026-11-10 10:01:00', 'America/Lima'));
    expect($r->puedeCancelarGratis())->toBeFalse();
});

test('fuera del plazo se cancela con cargo y el adelanto queda retenido', function () {
    $r = reservaConAdelanto('2026-11-11', '09:00:00');

    $this->lc->cancelar($r, true, $this->recep, 'Canceló tarde');

    $r->refresh();
    expect($r->estado)->toBe('cancelada_con_cargo');
    expect($r->abonos->first()->destino)->toBe(AbonoReserva::DESTINO_CON_CARGO);
    expect(Gasto::where('categoria', 'devolucion_reserva')->count())->toBe(0);
});

test('fuera del plazo administración sí puede autorizar la devolución', function () {
    $r = reservaConAdelanto('2026-11-11', '09:00:00');

    $this->lc->cancelar($r, false, $this->admin, 'Excepción autorizada');

    expect($r->fresh()->estado)->toBe('cancelada_sin_cargo');
    expect((float) Gasto::where('categoria', 'devolucion_reserva')->sum('monto'))->toBe(80.0);
});

test('fuera del plazo una reserva sin adelanto se cancela sin cargo', function () {
    $r = F::reserva(['fecha_llegada' => '2026-11-11', 'hora_llegada' => '09:00:00']);

    $this->lc->cancelar($r, false, $this->recep);

    expect($r->fresh()->estado)->toBe('cancelada_sin_cargo');
});

test('desde la pantalla, recepción recibe el aviso y la reserva sigue activa', function () {
    $r = reservaConAdelanto('2026-11-11', '09:00:00');

    $this->actingAs($this->recep)
        ->delete(route('reservas.cancelar', $r), ['con_cargo' => 0])
        ->assertSessionHas('error');

    expect($r->fresh()->esActiva())->toBeTrue();

    $html = $this->actingAs($this->recep)->get(route('reservas.show', $r))->assertOk()->getContent();
    expect($html)->toContain('el plazo de devolución ya venció');
});

test('la confirmación por WhatsApp dice la regla con la fecha y hora límite', function () {
    $r = reservaConAdelanto('2026-11-12');
    $texto = app(ReservaMensajes::class)->confirmacion($r);

    expect($texto)
        ->toContain('solo procede hasta 24 horas antes del check-in')
        ->toContain('11/11/2026 a las 13:00 hrs')
        ->toContain('NO SE DEVUELVE el dinero abonado');
});

test('si reservó con menos de 24 horas, los mensajes dicen que ya no hay devolución', function () {
    $r = reservaConAdelanto('2026-11-11', '09:00:00');
    $m = app(ReservaMensajes::class);

    expect($m->confirmacion($r))->toContain('YA NO TIENE DEVOLUCIÓN');
    expect($m->adelanto($r))->toContain('este adelanto no tiene devolución');
});

test('el pedido de adelanto avisa hasta cuándo se devuelve', function () {
    $r = F::reserva(['fecha_llegada' => '2026-11-12']);
    $texto = app(ReservaMensajes::class)->adelanto($r);

    expect($texto)
        ->toContain('el adelanto solo se devuelve si cancela hasta el 11/11/2026 a las 13:00 hrs')
        ->toContain('no hay devolución');
});

test('el voucher lleva la regla de devoluciones', function () {
    $r = reservaConAdelanto('2026-11-12');
    $html = view('reservas.voucher', app(VoucherReserva::class)->datos($r))->render();

    expect($html)
        ->toContain('solo hasta 24 horas antes del check-in')
        ->toContain('11/11/2026 a las 13:00 hrs')
        ->toContain('NO SE DEVUELVE el dinero abonado');

    $tarde = reservaConAdelanto('2026-11-11', '09:00:00');
    $html  = view('reservas.voucher', app(VoucherReserva::class)->datos($tarde))->render();
    expect($html)->toContain('YA NO TIENE DEVOLUCIÓN');

    $this->actingAs($this->recep)->get(route('reservas.voucher', $tarde))
        ->assertOk()->assertHeader('content-type', 'application/pdf');
});

<?php

use App\Models\CodigoDescuento;
use App\Models\Reserva;
use App\Services\CodigosDescuento;
use App\Services\ReservaLifecycle;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * Códigos de descuento de un solo uso: el administrador los genera con el
 * porcentaje que elige y el huésped los aplica una sola vez al reservar por
 * la web. El descuento va sobre el total de la estadía.
 */
beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-16 10:00:00', 'America/Lima'));
    $this->admin = F::usuario('admin', 'Mario');
    $this->recep = F::usuario('recepcionista', 'Pedro Ramos');
    F::habitacion('estandar', 80, 100, ['numero' => '301']);
    F::habitacion('estandar', 80, 100, ['numero' => '302']);
    $this->svc = app(CodigosDescuento::class);
});

afterEach(fn () => Carbon::setTestNow());

function reservaWeb($test, array $extra = [])
{
    return $test->post(route('booking.store'), array_merge([
        'tipo_habitacion' => 'estandar', 'fecha_llegada' => '2026-10-20', 'hora_llegada' => '14:00',
        'noches' => 2, 'num_pax' => 1, 'nombre_huesped' => 'Ana Torres', 'telefono_huesped' => '987654321',
    ], $extra));
}

/** Total que la web cobra sin código, para comparar. */
function totalSinCodigo($test): float
{
    return (float) $test->postJson(route('booking.disponibilidad'), ['fecha_llegada' => '2026-10-20', 'noches' => 2, 'pax' => 1])
        ->assertOk()->json('estandar.total_estadia');
}

test('el admin genera códigos con el porcentaje que elige', function () {
    $this->actingAs($this->admin)->post(route('codigos-descuento.store'), [
        'porcentaje' => 15, 'cantidad' => 3, 'nota' => 'Sorteo Instagram',
    ])->assertRedirect(route('codigos-descuento.index'))->assertSessionHas('codigos_nuevos');

    $codigos = CodigoDescuento::all();
    expect($codigos)->toHaveCount(3);
    expect($codigos->pluck('codigo')->unique())->toHaveCount(3);
    expect($codigos->every(fn ($c) => (float) $c->porcentaje === 15.0 && str_starts_with($c->codigo, 'DESC-')))->toBeTrue();

    $this->get(route('codigos-descuento.index'))->assertOk()->assertSee($codigos->first()->codigo)->assertSee('Sorteo Instagram');
});

test('solo el administrador entra a los códigos', function () {
    $this->actingAs($this->recep)->get(route('codigos-descuento.index'))->assertRedirect();
    $this->actingAs($this->recep)->post(route('codigos-descuento.store'), ['porcentaje' => 50, 'cantidad' => 1])->assertRedirect();
    expect(CodigoDescuento::count())->toBe(0);
});

test('el porcentaje va de 1 a 100', function () {
    $this->actingAs($this->admin)->post(route('codigos-descuento.store'), ['porcentaje' => 120, 'cantidad' => 1])
        ->assertSessionHasErrors('porcentaje');
    $this->actingAs($this->admin)->post(route('codigos-descuento.store'), ['porcentaje' => 0, 'cantidad' => 1])
        ->assertSessionHasErrors('porcentaje');
});

test('reservar por la web con un código descuenta el porcentaje del total y lo consume', function () {
    $base = totalSinCodigo($this);
    $c = $this->svc->generar(20, 1, null, null, $this->admin)->first();

    reservaWeb($this, ['codigo_descuento' => strtolower($c->codigo)])->assertRedirect();

    $r = Reserva::where('origen', 'web')->latest('id')->first();
    expect((float) $r->total)->toBe(round($base * 0.8, 2));
    expect((float) $r->descuento_monto)->toBe(round($base * 0.2, 2));
    expect((float) $r->descuento_porcentaje)->toBe(20.0);
    expect($r->codigo_descuento_id)->toBe($c->id);

    $c->refresh();
    expect($c->estado())->toBe(CodigoDescuento::USADO);
    expect($c->reserva_id)->toBe($r->id);
});

test('un código ya usado no sirve una segunda vez y no se crea la reserva', function () {
    $c = $this->svc->generar(30, 1, null, null, $this->admin)->first();
    reservaWeb($this, ['codigo_descuento' => $c->codigo]);

    reservaWeb($this, ['codigo_descuento' => $c->codigo, 'nombre_huesped' => 'Pedro Ruiz', 'telefono_huesped' => '912345678'])
        ->assertSessionHasErrors(['codigo_descuento' => 'Ese código ya se usó.']);

    expect(Reserva::where('nombre_huesped', 'Pedro Ruiz')->exists())->toBeFalse();
});

test('códigos inexistentes, vencidos o anulados se rechazan', function () {
    reservaWeb($this, ['codigo_descuento' => 'DESC-NOEXIS'])->assertSessionHasErrors('codigo_descuento');

    $vencido = $this->svc->generar(10, 1, null, Carbon::parse('2026-10-15'), $this->admin)->first();
    reservaWeb($this, ['codigo_descuento' => $vencido->codigo])->assertSessionHasErrors(['codigo_descuento' => 'Ese código venció.']);

    $anulado = $this->svc->generar(10, 1, null, null, $this->admin)->first();
    $this->actingAs($this->admin)->post(route('codigos-descuento.anular', $anulado))->assertRedirect();
    auth()->logout();
    reservaWeb($this, ['codigo_descuento' => $anulado->codigo])->assertSessionHasErrors(['codigo_descuento' => 'Ese código ya no es válido.']);

    expect(Reserva::count())->toBe(0);
});

test('el código vence al terminar su día, no antes', function () {
    $c = $this->svc->generar(10, 1, null, Carbon::parse('2026-10-16'), $this->admin)->first();
    reservaWeb($this, ['codigo_descuento' => $c->codigo])->assertSessionHasNoErrors();
    expect($c->fresh()->estado())->toBe(CodigoDescuento::USADO);
});

test('si dos reservas intentan canjearlo, solo la primera lo consigue', function () {
    $c = $this->svc->generar(25, 1, null, null, $this->admin)->first();
    $r1 = F::reserva();
    $r2 = F::reserva(['nombre_huesped' => 'Otra persona']);

    $this->svc->canjear($c, $r1);
    expect(fn () => $this->svc->canjear($c, $r2))->toThrow(\App\Exceptions\CodigoDescuentoNoValido::class);
    expect($c->fresh()->reserva_id)->toBe($r1->id);
});

test('sin código la reserva web queda igual que siempre', function () {
    $base = totalSinCodigo($this);
    reservaWeb($this)->assertRedirect();

    $r = Reserva::latest('id')->first();
    expect((float) $r->total)->toBe($base);
    expect($r->codigo_descuento_id)->toBeNull();
    expect($r->descuento_monto)->toBeNull();
});

test('la página comprueba el código sin consumirlo', function () {
    $c = $this->svc->generar(12.5, 1, null, null, $this->admin)->first();

    $this->postJson(route('booking.codigo'), ['codigo' => ' desc ' . substr($c->codigo, 5)])
        ->assertOk()->assertJson(['ok' => true, 'codigo' => $c->codigo, 'porcentaje' => 12.5]);
    expect($c->fresh()->estado())->toBe(CodigoDescuento::DISPONIBLE);

    $this->postJson(route('booking.codigo'), ['codigo' => 'DESC-XXXXXX'])
        ->assertStatus(422)->assertJson(['ok' => false]);
});

test('un código usado no se puede anular', function () {
    $c = $this->svc->generar(10, 1, null, null, $this->admin)->first();
    reservaWeb($this, ['codigo_descuento' => $c->codigo]);

    $this->actingAs($this->admin)->post(route('codigos-descuento.anular', $c))->assertSessionHas('error');
    expect($c->fresh()->anulado_at)->toBeNull();
});

test('al reprogramar con otras noches se mantiene el porcentaje de descuento', function () {
    $c = $this->svc->generar(50, 1, null, null, $this->admin)->first();
    reservaWeb($this, ['codigo_descuento' => $c->codigo]);
    $r = Reserva::latest('id')->first();
    $precio = (float) $r->precio_noche;

    app(ReservaLifecycle::class)->reprogramar($r, Carbon::parse('2026-10-20'), '14:00', 3, $this->admin);
    $r->refresh();

    $lista = app(\App\Services\TarifaDiaria::class)->cotizar('estandar', Carbon::parse('2026-10-20'), 3, $precio,
        $r->precio_primera_noche !== null ? (float) $r->precio_primera_noche : null)['total'];
    expect((float) $r->total)->toBe(round($lista / 2, 2));
    expect((float) $r->descuento_monto)->toBe(round($lista / 2, 2));
});

test('la confirmación y la ficha de la reserva muestran el descuento', function () {
    $c = $this->svc->generar(10, 1, null, null, $this->admin)->first();
    reservaWeb($this, ['codigo_descuento' => $c->codigo]);
    $r = Reserva::latest('id')->first();

    $this->get(route('booking.confirmacion', $r->token_confirmacion))->assertOk()->assertSee('Descuento (10 %)');
    $this->actingAs($this->admin)->get(route('reservas.show', $r))->assertOk()->assertSee($c->codigo);
});

test('la página de reservas muestra el campo del código', function () {
    $this->get(route('booking.index'))->assertOk()->assertSee('¿Tienes un código de descuento?');
});

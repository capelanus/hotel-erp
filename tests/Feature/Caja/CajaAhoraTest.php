<?php

use App\Models\Gasto;
use App\Models\Pago;
use App\Models\Turno;
use App\Services\ReservaLifecycle;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * Caso real (18/10): a las 07:11 Mario se llevó S/ 351 de la noche
 * anterior; durante el día entraron S/ 270 en efectivo (S/ 230 cobrados por
 * Rosa y S/ 40 de un abono que registró Mario) y Mario también se los
 * llevó. La tarjeta del día restaba los 351 del día de hoy y mostraba
 * S/ -81. Lo que importa es el cajón: recibido + entró − salió en el turno
 * en curso, registre quien registre.
 */
function enHora(string $h) { Carbon::setTestNow(Carbon::parse('2026-10-18 ' . $h, 'America/Lima')); }

beforeEach(function () {
    $this->luis   = F::usuario('recepcionista', 'Pedro Ramos');
    $this->rosa  = F::usuario('recepcionista', 'Rosa');
    $this->daniel = F::usuario('admin', 'Mario');
    $hab = F::habitacion('estandar', 80, 100, ['numero' => '302']);

    // Turno noche de Luis: cerró contando 0 (Mario se llevó todo).
    Turno::create(['usuario_id' => $this->luis->id, 'estado' => 'cerrado', 'efectivo_anterior' => 0,
        'inicio_turno' => '2026-10-17 19:18:00', 'fin_turno' => '2026-10-18 07:12:34']);
    enHora('07:11:37');
    Gasto::create(['empresa_id' => 1, 'usuario_id' => $this->luis->id, 'recibido_por_id' => $this->daniel->id,
        'categoria' => Gasto::ENTREGA, 'descripcion' => 'sr Mario tomo el efectivo del turno', 'monto' => 351,
        'metodo_pago' => 'efectivo', 'fecha' => '2026-10-18']);

    $this->turno = Turno::create(['usuario_id' => $this->rosa->id, 'estado' => 'abierto', 'inicio_turno' => '2026-10-18 08:31:02']);
    $e = F::estancia($hab);
    enHora('09:49:49');
    Pago::create(['estancia_id' => $e->id, 'recepcionista_id' => $this->rosa->id, 'metodo_pago' => 'efectivo', 'monto' => 90]);
    enHora('10:00:29');
    Pago::create(['estancia_id' => $e->id, 'recepcionista_id' => $this->rosa->id, 'metodo_pago' => 'efectivo', 'monto' => 140]);
    enHora('13:20:06');
    $r = F::reserva(['fecha_llegada' => '2026-10-18', 'total' => 80]);
    app(ReservaLifecycle::class)->agregarAbono($r, 40, 'efectivo', null, $this->daniel);
    enHora('13:25:00');
});

afterEach(fn () => Carbon::setTestNow());

test('la tarjeta muestra el cajón del turno en curso, sin la plata de la noche anterior', function () {
    $res = $this->actingAs($this->daniel)->get(route('clientes.index'))->assertOk();

    expect($res->viewData('cajaAhora')['efectivo_final'])->toBe(270.0);
    $res->assertSee('Efectivo en caja ahora')->assertSee('turno de Rosa desde 08:31');
});

test('si administración registra la entrega, sale por defecto de la caja de quien está de turno', function () {
    $this->actingAs($this->daniel)->get(route('gastos.index'))->assertOk()
        ->assertViewHas('cajaPorDefecto', $this->rosa->id)->assertSee('De la caja de');

    $this->post(route('gastos.entrega'), [
        'monto' => 230, 'recibido_por_id' => $this->daniel->id, 'caja_de_id' => $this->rosa->id, 'nota' => 'efectivo del turno',
    ])->assertSessionHas('success');

    expect(Gasto::entregas()->latest('id')->first()->usuario_id)->toBe($this->rosa->id);
    expect(\App\Models\Historial::where('accion', 'efectivo_entregado')->latest('id')->value('detalle'))
        ->toContain('Salieron de la caja de Rosa')->toContain('registró Mario');

    // El cierre de Rosa descuenta lo que se llevó Mario.
    $rep = $this->get(route('turno.reporte', $this->turno))->assertOk();
    expect((float) $rep->viewData('efectivoTurno'))->toBe(0.0);
});

test('con las entregas de hoy registradas, en caja queda cero', function () {
    $this->actingAs($this->daniel)->post(route('gastos.entrega'), [
        'monto' => 230, 'recibido_por_id' => $this->daniel->id, 'caja_de_id' => $this->rosa->id,
    ]);
    $this->post(route('gastos.entrega'), [
        'monto' => 40, 'recibido_por_id' => $this->daniel->id, 'caja_de_id' => $this->daniel->id,
    ]);

    $res = $this->get(route('clientes.index'))->assertOk();
    expect($res->viewData('cajaAhora')['efectivo_final'])->toBe(0.0);
});

test('un día pasado no muestra "en caja ahora" y no resta las entregas del efectivo cobrado', function () {
    $res = $this->actingAs($this->daniel)->get(route('clientes.index', ['fecha' => '2026-10-17']))->assertOk();

    expect($res->viewData('cajaAhora'))->toBeNull();
    $res->assertDontSee('Efectivo en caja ahora');
});

test('lo entregado se cuenta en el turno y en el día del turno, no por la hora', function () {
    $this->actingAs($this->daniel)->post(route('gastos.entrega'), [
        'monto' => 230, 'recibido_por_id' => $this->daniel->id, 'caja_de_id' => $this->rosa->id,
    ]);
    $this->post(route('gastos.entrega'), [
        'monto' => 40, 'recibido_por_id' => $this->daniel->id, 'caja_de_id' => $this->daniel->id,
    ]);

    // Hoy: solo los 270 del turno de Rosa; los 351 de las 07:11 son del turno noche (día 17).
    $hoy = $this->get(route('clientes.index'))->assertOk();
    $hoy->assertSee('Entregado a administración en este turno: S/. 270.00');
    expect((float) $hoy->viewData('entregasDiaTotal'))->toBe(270.0);

    $ayer = $this->get(route('clientes.index', ['fecha' => '2026-10-17']))->assertOk();
    expect((float) $ayer->viewData('entregasDiaTotal'))->toBe(351.0);
});

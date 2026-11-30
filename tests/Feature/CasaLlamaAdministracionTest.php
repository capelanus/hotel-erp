<?php

use App\Models\CasaLlamaPago;
use App\Models\CasaLlamaReserva;
use App\Models\Usuario;
use App\Support\MenuPrincipal;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/*
 * Administración de Sala de Eventos: un rol propio que solo ve el salón, cobros
 * trazables uno a uno, y el personal del hostal viendo apenas los días con
 * evento.
 */

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-11-10 10:00:00', 'America/Lima'));
    $this->admin = F::usuario('admin');
    $this->recep = F::usuario('recepcionista');
    $this->casa  = F::usuario('casallama', 'Ana');
});

afterEach(fn () => Carbon::setTestNow());

function eventoCL(array $extra = []): CasaLlamaReserva
{
    F::empresa();
    $ag = app(App\Services\CasaLlamaAgenda::class);

    return CasaLlamaReserva::create(array_merge([
        'empresa_id' => 1, 'fecha' => '2026-11-15', 'hora_inicio' => '15:00:00', 'hora_fin' => '18:00:00',
        'titulo' => 'Taller de cerámica', 'facilitador' => 'Ana Torres', 'telefono' => '+51999888777',
        'modalidad' => 'hora', 'horas' => 3, 'horas_cobradas' => 3, 'precio_hora' => 80, 'total' => 240,
        'estado' => 'solicitada',
    ], $extra));
}

/* ── El rol ──────────────────────────────────────────────────────── */

test('el rol casallama entra a su agenda y no sale de su módulo', function () {
    $this->actingAs($this->casa)->get(route('casallama.index'))->assertOk()->assertSee('Cotizar');
    $this->actingAs($this->casa)->get(route('casallama.cotizar'))->assertOk();
    $this->actingAs($this->casa)->get(route('casallama.cobros'))->assertOk();
    $this->actingAs($this->casa)->get(route('casallama.reportes'))->assertOk();

    foreach (['hoy.index', 'reservas.index', 'clientes.index', 'turno.mi', 'panel.index', 'usuarios.index'] as $ruta) {
        $this->actingAs($this->casa)->get(route($ruta))->assertRedirect(route('casallama.index'));
    }
});

test('al iniciar sesión el rol casallama aterriza en su agenda y no abre turno', function () {
    $this->casa->forceFill(['password' => bcrypt('secreto1')])->save();

    $this->post(route('login'), ['email' => $this->casa->email, 'password' => 'secreto1'])
        ->assertRedirect(route('casallama.index'));

    expect(App\Models\Turno::where('usuario_id', $this->casa->id)->count())->toBe(0);
});

test('el menú del rol casallama solo tiene su módulo', function () {
    $rutas = collect(app(MenuPrincipal::class)->para($this->casa))->pluck('ruta')->filter()->values()->all();

    expect($rutas)->toBe(['casallama.index', 'casallama.cotizar', 'casallama.cobros', 'casallama.reportes', 'casallama.respuestas']);
});

test('un administrador puede crear el usuario con ese rol', function () {
    $this->actingAs($this->admin)->post(route('usuarios.store'), [
        'nombre' => 'Ana Gómez', 'email' => 'ana@test.local', 'password' => 'secreto1',
        'password_confirmation' => 'secreto1', 'rol' => 'casallama',
    ])->assertRedirect();

    expect(Usuario::where('email', 'ana@test.local')->value('rol'))->toBe('casallama');
});

/* ── Lo que ve el hostal ─────────────────────────────────────────── */

test('recepción ve los días con evento, sin dinero ni teléfonos', function () {
    eventoCL(['estado' => 'confirmada']);
    eventoCL(['fecha' => '2026-11-16', 'estado' => 'cancelada', 'titulo' => 'Evento cancelado']);

    $html = $this->actingAs($this->recep)->get(route('casallama.index'))->assertOk()->getContent();

    expect($html)->toContain('15:00 – 18:00')->toContain('Taller de cerámica')
        ->not->toContain('Evento cancelado')
        ->not->toContain('S/ 240')
        ->not->toContain('999888777')
        ->not->toContain('Ana Torres');

    foreach (['casallama.create', 'casallama.cotizar', 'casallama.cobros', 'casallama.reportes'] as $ruta) {
        $this->actingAs($this->recep)->get(route($ruta))->assertRedirect(route('casallama.index'));
    }
});

test('el admin del hostal sigue viendo la agenda completa', function () {
    eventoCL();
    $html = $this->actingAs($this->admin)->get(route('casallama.index'))->assertOk()->getContent();

    expect($html)->toContain('Ana Torres')->toContain('Cotizar')->toContain('Nueva reserva');
});

/* ── Cobros ──────────────────────────────────────────────────────── */

test('un cobro confirma la solicitud y actualiza lo cobrado', function () {
    $r = eventoCL();

    $this->actingAs($this->casa)->post(route('casallama.pagos.store', $r), [
        'monto' => 120, 'fecha' => '2026-11-10', 'metodo' => 'yape_plin', 'concepto' => 'adelanto', 'referencia' => 'OP-123',
    ])->assertRedirect(route('casallama.edit', $r));

    $r->refresh();
    expect($r->estado)->toBe('confirmada');
    expect((float) $r->adelanto)->toBe(120.0);
    expect($r->saldo())->toBe(120.0);
    expect($r->pagos()->count())->toBe(1);
});

test('anular un cobro lo conserva con motivo y baja lo cobrado', function () {
    $r = eventoCL();
    $this->actingAs($this->casa)->post(route('casallama.pagos.store', $r), ['monto' => 120, 'fecha' => '2026-11-10', 'metodo' => 'yape_plin', 'concepto' => 'adelanto']);
    $this->actingAs($this->casa)->post(route('casallama.pagos.store', $r), ['monto' => 120, 'fecha' => '2026-11-15', 'metodo' => 'efectivo', 'concepto' => 'saldo']);
    expect((float) $r->fresh()->adelanto)->toBe(240.0);

    $pago = $r->pagos()->latest('id')->first();
    $this->actingAs($this->casa)->post(route('casallama.pagos.anular', [$r, $pago]), ['motivo' => 'Se registró dos veces'])
        ->assertRedirect(route('casallama.edit', $r));

    expect((float) $r->fresh()->adelanto)->toBe(120.0);
    expect(CasaLlamaPago::count())->toBe(2);
    expect($pago->fresh()->anulado_motivo)->toBe('Se registró dos veces');
});

test('a una reserva cancelada no se le cobra', function () {
    $r = eventoCL(['estado' => 'cancelada']);

    $this->actingAs($this->casa)->post(route('casallama.pagos.store', $r), ['monto' => 50, 'fecha' => '2026-11-10', 'metodo' => 'efectivo', 'concepto' => 'otro'])
        ->assertSessionHas('error');

    expect(CasaLlamaPago::count())->toBe(0);
});

test('el adelanto escrito al crear la reserva queda como primer cobro', function () {
    F::empresa();
    $this->actingAs($this->casa)->post(route('casallama.store'), [
        'fecha' => '2026-11-20', 'hora_inicio' => '15:00', 'hora_fin' => '18:00', 'titulo' => 'Clase de yoga',
        'facilitador' => 'Luis', 'tipo_evento' => 'celebracion', 'modalidad' => 'hora', 'estado' => 'confirmada', 'adelanto' => 100, 'metodo_pago' => 'Yape',
    ])->assertRedirect();

    $r = CasaLlamaReserva::where('titulo', 'Clase de yoga')->first();
    expect((float) $r->total)->toBe(240.0);
    expect($r->tipo_evento)->toBe('celebracion');
    expect((float) $r->adelanto)->toBe(100.0);
    expect($r->pagos()->first()->metodo)->toBe('yape_plin');
});

test('la pantalla de cobros separa lo vencido de lo próximo', function () {
    eventoCL(['fecha' => '2026-11-01', 'estado' => 'realizada', 'titulo' => 'Evento pasado']);
    eventoCL(['fecha' => '2026-11-20', 'estado' => 'confirmada', 'titulo' => 'Evento futuro']);

    $html = $this->actingAs($this->casa)->get(route('casallama.cobros'))->assertOk()->getContent();

    expect($html)->toContain('Evento pasado')->toContain('Evento futuro')->toContain('Eventos realizados con saldo pendiente');
});

/* ── Cotizador ───────────────────────────────────────────────────── */

test('el cotizador devuelve precio, aviso de choque y el texto para WhatsApp', function () {
    eventoCL(['estado' => 'confirmada']);

    $res = $this->actingAs($this->casa)->getJson(route('casallama.cotizacion', [
        'fecha' => '2026-11-15', 'hora_inicio' => '16:00', 'hora_fin' => '19:00', 'modalidad' => 'hora',
        'personas' => 12, 'coffee_break' => 'dulce_salado', 'nombre' => 'Rosa',
    ]));

    $res->assertOk();
    expect((float) $res->json('cuota.total'))->toBe(324.0);      // 3 h × 60 + 12 × 12
    expect($res->json('cuota.descuento_coffee'))->toBeTrue();
    expect($res->json('ocupada.titulo'))->toBe('Taller de cerámica');
    expect($res->json('texto'))->toContain('Rosa')->toContain('S/ 324.00')->toContain('50 %');
});

test('la ficha de la reserva trae el mensaje de confirmación con el saldo', function () {
    $r = eventoCL(['estado' => 'confirmada']);
    $this->actingAs($this->casa)->post(route('casallama.pagos.store', $r), ['monto' => 120, 'fecha' => '2026-11-10', 'metodo' => 'yape_plin', 'concepto' => 'adelanto']);

    $html = $this->actingAs($this->casa)->get(route('casallama.edit', $r))->assertOk()->getContent();

    expect($html)->toContain('Saldo: *S/ 120.00*')->toContain('wa.me/51999888777')->toContain('Registrar cobro');
});

test('los reportes del mes suman facturado y cobrado', function () {
    $r = eventoCL(['estado' => 'confirmada']);
    $this->actingAs($this->casa)->post(route('casallama.pagos.store', $r), ['monto' => 120, 'fecha' => '2026-11-10', 'metodo' => 'yape_plin', 'concepto' => 'adelanto']);

    $html = $this->actingAs($this->casa)->get(route('casallama.reportes', ['mes' => '2026-11']))->assertOk()->getContent();

    expect($html)->toContain('S/ 240.00')->toContain('S/ 120.00')->toContain('Ana Torres');
});

test('la agenda dice qué periodo hay en pantalla y permite saltar de mes', function () {
    \Carbon\Carbon::setTestNow(\Carbon\Carbon::parse('2026-11-10 10:00', 'America/Lima'));

    $html = $this->actingAs($this->admin)->get(route('casallama.index'))->assertOk()->getContent();
    expect($html)->toContain('En pantalla:')
        ->toContain('9 de noviembre – 6 de diciembre de 2026')
        ->toContain('<option value="2026-12-01" >Diciembre 2026')
        ->toContain('selected>Noviembre 2026');

    $html = $this->actingAs($this->admin)->get(route('casallama.index', ['desde' => '2026-12-01']))->assertOk()->getContent();
    expect($html)->toContain('1 de diciembre – 28 de diciembre de 2026')
        ->toContain('selected>Diciembre 2026');

    \Carbon\Carbon::setTestNow();
});

test('el horario se elige en 24 h con hora de inicio y duración, y la salida va calculada', function () {
    $html = $this->actingAs($this->admin)->get(route('casallama.create', ['hora_inicio' => '15:00', 'hora_fin' => '18:30']))->assertOk()->getContent();
    expect($html)->toContain('<select id="hora_inicio"')
        ->toContain('<option value="15:00" selected>15:00</option>')
        ->toContain('<option value="210" selected>3 h 30</option>')
        ->toContain('<option value="23:30"')
        ->not->toContain('<option value="24:00"')
        ->toContain('name="hora_fin" value="18:30"')
        ->not->toContain('type="time"');

    $this->actingAs($this->admin)->get(route('casallama.cotizar'))->assertOk()->assertSee('Cuántas horas');
});

test('la administración tiene respuestas listas para WhatsApp y puede editarlas', function () {
    $html = $this->actingAs($this->admin)->get(route('casallama.respuestas'))->assertOk()->getContent();
    expect($html)->toContain('Precios de la sala')->toContain('S/ 80 la hora')->toContain('wa.me/?text=')->toContain('Ubicación');

    $this->actingAs($this->admin)->post(route('casallama.respuestas.guardar', 'ubicacion'), ['texto' => 'Estamos en Jr. Prueba 123'])
        ->assertRedirect();
    $this->actingAs($this->admin)->get(route('casallama.respuestas'))->assertSee('Estamos en Jr. Prueba 123')->assertSee('editada');

    $this->actingAs($this->admin)->post(route('casallama.respuestas.guardar', 'ubicacion'), ['restaurar' => 1])->assertRedirect();
    $this->actingAs($this->admin)->get(route('casallama.respuestas'))->assertDontSee('Jr. Prueba 123');

    $this->actingAs($this->admin)->post(route('casallama.respuestas.guardar', 'inventada'), ['texto' => 'x'])->assertNotFound();
});

test('la sala se puede reservar hasta la medianoche', function () {
    $this->actingAs($this->admin)->post(route('casallama.store'), [
        'fecha' => now()->addDays(3)->toDateString(), 'hora_inicio' => '20:00', 'hora_fin' => '24:00',
        'modalidad' => 'hora', 'tipo_evento' => 'celebracion', 'titulo' => 'Cumple', 'facilitador' => 'Ana', 'personas' => 20, 'estado' => 'confirmada',
    ])->assertSessionHasNoErrors();

    $r = \App\Models\CasaLlamaReserva::latest('id')->first();
    expect($r->franja())->toBe('20:00 – 24:00')->and((float) $r->horas)->toBe(4.0);

    $this->actingAs($this->admin)->get(route('casallama.cotizacion', [
        'fecha' => now()->addDays(4)->toDateString(), 'hora_inicio' => '22:00', 'hora_fin' => '24:00', 'modalidad' => 'hora', 'personas' => 10,
    ]))->assertOk()->assertJsonPath('cuota.horas', 2);
});

test('desde la reserva se genera el contrato con los datos del cliente y las cláusulas', function () {
    $this->actingAs($this->admin)->post(route('casallama.store'), [
        'fecha' => '2026-12-05', 'hora_inicio' => '16:00', 'hora_fin' => '20:00',
        'modalidad' => 'hora', 'tipo_evento' => 'celebracion', 'titulo' => 'Cumpleaños de Lucía',
        'facilitador' => 'Ana Torres', 'telefono' => '+51 999 888 777', 'documento_cliente' => '45678901',
        'personas' => 30, 'estado' => 'confirmada', 'adelanto' => 100, 'metodo_pago' => 'yape_plin',
    ])->assertSessionHasNoErrors();
    $r = \App\Models\CasaLlamaReserva::latest('id')->first();
    expect($r->documento_cliente)->toBe('45678901');

    $this->actingAs($this->admin)->get(route('casallama.edit', $r))->assertSee('Generar contrato');

    $html = $this->actingAs($this->admin)->get(route('casallama.contrato', $r))->assertOk()->getContent();
    expect($html)->toContain('CONTRATO DE USO TEMPORAL DE SALÓN')
        ->toContain('Ana Torres')->toContain('documento 45678901')
        ->toContain('Cumpleaños de Lucía')->toContain('16:00 – 20:00 (4 h)')
        ->toContain('S/ 320.00')->toContain('abonado S/ 100.00')->toContain('saldo de *S/ 220.00*')
        ->toContain('Nombre del Titular')->toContain('10000000001')
        ->toContain('CUARTA — CAMBIOS Y CANCELACIÓN')->toContain('wa.me/51999888777');

    // Ana (rol casallama) también puede generarlo.
    $this->actingAs($this->casa)->get(route('casallama.contrato', $r))->assertOk();
});

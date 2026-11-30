<?php

use App\Models\Gasto;
use App\Models\Historial;
use App\Models\Pago;
use App\Models\Turno;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * Cierre de turno verificado a mano. Antes el formulario traía el efectivo
 * contado en 0 y no pedía Yape ni POS: 95 de 153 turnos (oct-2026) cerraron
 * con «contado S/ 0» y el cuadre no servía. Ahora el recepcionista escribe
 * lo que cuenta y lo que ve en el celular y el POS, marca cuatro
 * comprobaciones y, si la caja no cuadra, explica por qué.
 */
beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-11-01 13:00:00', 'America/Lima'));
    $this->andres = F::usuario('recepcionista', 'Andrés');
    $this->rosa   = F::usuario('recepcionista', 'Rosa');
    $hab = F::habitacion('estandar', 80, 100, ['numero' => '302', 'estado' => 'ocupada']);

    // Andrés cerró dejando S/ 50; Rosa cobró 100 en efectivo, 80 por Yape y 60 por POS y gastó 10.
    Turno::create(['usuario_id' => $this->andres->id, 'estado' => 'cerrado', 'efectivo_anterior' => 50,
        'inicio_turno' => '2026-11-01 07:00:00', 'fin_turno' => '2026-11-01 13:00:00']);
    $this->turno = Turno::create(['usuario_id' => $this->rosa->id, 'estado' => 'abierto', 'inicio_turno' => '2026-11-01 13:00:00']);
    $e = F::estancia($hab, ['recepcionista_id' => $this->rosa->id, 'tipo_deuda' => 'cliente_debe', 'monto_deuda' => 40]);
    Carbon::setTestNow(Carbon::parse('2026-11-01 14:00:00', 'America/Lima'));
    foreach ([['efectivo', 100], ['yape_plin', 80], ['pos', 60]] as [$m, $monto]) {
        Pago::create(['estancia_id' => $e->id, 'recepcionista_id' => $this->rosa->id, 'metodo_pago' => $m, 'monto' => $monto]);
    }
    Gasto::create(['empresa_id' => 1, 'usuario_id' => $this->rosa->id, 'categoria' => 'otros', 'descripcion' => 'pilas', 'monto' => 10, 'metodo_pago' => 'efectivo', 'fecha' => '2026-11-01']);
    Carbon::setTestNow(Carbon::parse('2026-11-01 18:55:00', 'America/Lima'));
});

afterEach(fn () => Carbon::setTestNow());

function cierreCompleto(array $extra = []): array
{
    return array_merge([
        'efectivo_anterior' => 140, 'yape_turno' => 80, 'pos_turno' => 60, 'efectivo_caja_tienda' => 0,
        'check_conteo' => 1, 'check_gastos' => 1, 'check_habitaciones' => 1, 'check_pendientes' => 1,
    ], $extra);
}

test('el modal muestra lo esperado, lo que hay que comprobar y no trae el contado en cero', function () {
    $res = $this->actingAs($this->rosa)->get(route('turno.mi'))->assertOk();

    expect((float) $res->viewData('efectivoEsperado'))->toBe(140.0);   // 50 + 100 − 10
    expect($res->viewData('cierre')['yape_esperado'])->toBe(80.0);
    expect($res->viewData('cierre')['pos_esperado'])->toBe(60.0);
    expect($res->viewData('cierre')['ocupadas']->pluck('numero')->all())->toBe(['302']);
    expect($res->viewData('cierre')['con_saldo'])->toHaveCount(1);

    $res->assertSee('id="ct-efectivo" name="efectivo_anterior"', false)
        ->assertDontSee('name="efectivo_anterior" value="0"', false)
        ->assertSee('Conté el efectivo billete por billete')
        ->assertSee('1 gasto por S/ 10.00')
        ->assertSee('1 huésped con saldo por S/ 40.00');
});

test('con la caja cuadrada y las comprobaciones marcadas, cierra y guarda lo esperado', function () {
    $this->actingAs($this->rosa)->post(route('turno.cerrar'), cierreCompleto())
        ->assertRedirect(route('turno.reporte', $this->turno));

    $t = $this->turno->fresh();
    expect($t->estado)->toBe('cerrado');
    expect($t->cerrado_manual)->toBeTrue();
    expect((float) $t->efectivo_anterior)->toBe(140.0);
    expect((float) $t->efectivo_esperado_cierre)->toBe(140.0);
    expect((float) $t->yape_esperado_cierre)->toBe(80.0);
    expect((float) $t->pos_esperado_cierre)->toBe(60.0);
    expect($t->diferenciaCierre())->toBe(0.0);
    expect($t->motivo_diferencia)->toBeNull();
    // MySQL reordena las claves del JSON: se compara sin importar el orden.
    expect($t->cierre_checks)->toEqualCanonicalizing(['check_conteo' => true, 'check_gastos' => true, 'check_habitaciones' => true, 'check_pendientes' => true]);
    expect(Historial::where('accion', 'turno_cerrado')->value('detalle'))->toContain('caja S/ 140.00')->toContain('cuadra');
});

test('si falta una comprobación o un monto, no cierra', function () {
    $this->actingAs($this->rosa)->post(route('turno.cerrar'), cierreCompleto(['check_gastos' => null]))
        ->assertSessionHasErrors('check_gastos');
    $this->post(route('turno.cerrar'), cierreCompleto(['efectivo_anterior' => null]))->assertSessionHasErrors('efectivo_anterior');

    expect($this->turno->fresh()->estado)->toBe('abierto');
});

test('si la caja no cuadra exige el motivo, y lo guarda con la diferencia', function () {
    $this->actingAs($this->rosa)->post(route('turno.cerrar'), cierreCompleto(['efectivo_anterior' => 130]))
        ->assertSessionHasErrors('motivo_diferencia');
    expect(session('errors')->first('motivo_diferencia'))->toContain('faltan S/ 10.00');
    expect($this->turno->fresh()->estado)->toBe('abierto');

    $this->post(route('turno.cerrar'), cierreCompleto(['efectivo_anterior' => 130, 'motivo_diferencia' => 'Di S/ 10 de vuelto de más a la 302']))
        ->assertRedirect();

    $t = $this->turno->fresh();
    expect($t->diferenciaCierre())->toBe(-10.0);
    expect($t->motivo_diferencia)->toBe('Di S/ 10 de vuelto de más a la 302');

    $this->get(route('turno.reporte', $t))->assertOk()
        ->assertSee('Falta')->assertSee('Di S/ 10 de vuelto de más a la 302')
        ->assertSee('Yape/Plin según el celular')->assertSee('Comprobado al cerrar');
});

test('lo esperado queda fijado al cerrar: corregir un pago después no cambia el cuadre guardado', function () {
    $this->actingAs($this->rosa)->post(route('turno.cerrar'), cierreCompleto());
    Pago::where('metodo_pago', 'efectivo')->first()->update(['monto' => 300]);

    expect((float) $this->turno->fresh()->efectivo_esperado_cierre)->toBe(140.0);
});

test('un turno que cierra el sistema solo queda marcado como cerrado sin conteo y el reporte lo avisa', function () {
    // Andrés entra de nuevo: el listener cierra el turno abierto de Rosa.
    event(new \Illuminate\Auth\Events\Login('web', $this->andres, false));

    $t = $this->turno->fresh();
    expect($t->estado)->toBe('cerrado');
    expect($t->cerrado_manual)->toBeFalse();
    expect($t->cerradoSinConteo())->toBeTrue();

    $this->actingAs($this->andres)->get(route('turno.reporte', $t))->assertOk()
        ->assertSee('nadie contó la caja', false);
});

test('los turnos anteriores a este cambio no se marcan como cerrados sin conteo', function () {
    $viejo = Turno::where('usuario_id', $this->andres->id)->first();

    expect($viejo->cerrado_manual)->toBeNull();
    expect($viejo->cerradoSinConteo())->toBeFalse();
    $this->actingAs($this->andres)->get(route('turno.reporte', $viejo))->assertOk()->assertDontSee('nadie contó la caja');
});

test('Yape y POS son opcionales: sin declararlos cierra igual y el reporte lo dice', function () {
    $this->actingAs($this->rosa)->post(route('turno.cerrar'), cierreCompleto(['yape_turno' => null, 'pos_turno' => null]))
        ->assertRedirect(route('turno.reporte', $this->turno));

    $t = $this->turno->fresh();
    expect($t->estado)->toBe('cerrado');
    expect($t->yape_turno)->toBeNull();
    expect($t->pos_turno)->toBeNull();
    expect((float) $t->yape_esperado_cierre)->toBe(80.0);

    $this->get(route('turno.reporte', $t))->assertOk()->assertSee('no declarado');
});

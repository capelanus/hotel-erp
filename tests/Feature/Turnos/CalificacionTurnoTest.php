<?php

use App\Models\Gasto;
use App\Models\HorarioSemana;
use App\Models\Pago;
use App\Models\Tarea;
use App\Models\TareaCompletacion;
use App\Models\Turno;
use App\Services\CalificacionTurno;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * Al cerrar el turno, el recepcionista recibe una nota según lo que hizo y
 * no hizo en el turno que le tocaba: tareas, puntualidad, caja, registros y
 * cierre. Administración la ve por persona y por turno.
 */
beforeEach(function () {
    // Miércoles 4/11/2026
    Carbon::setTestNow(Carbon::parse('2026-11-04 07:12:00', 'America/Lima'));
    $this->andres = F::usuario('recepcionista', 'Andrés');
    $this->cal = app(CalificacionTurno::class);
    $mk = fn ($titulo, $tipo, $turno = null) => Tarea::create(['empresa_id' => 1, 'titulo' => $titulo, 'tipo' => $tipo, 'turno' => $turno, 'orden' => 1, 'activa' => true]);
    $this->t1 = $mk('Revisar reservas del día', 'al_llegar');
    $this->t2 = $mk('Regar las plantas', 'durante_turno', 'manana');
    $this->tNoche = $mk('Cerrar la puerta principal', 'durante_turno', 'noche');
    $this->t3 = $mk('Dejar la recepción ordenada', 'al_cerrar');
});

afterEach(fn () => Carbon::setTestNow());

function abrirTurno($usuario): Turno
{
    event(new \Illuminate\Auth\Events\Login('web', $usuario, false));

    return Turno::where('usuario_id', $usuario->id)->where('estado', 'abierto')->firstOrFail();
}

test('al iniciar sesión queda anotado qué turno es y cuántos minutos tarde entró', function () {
    $t = abrirTurno($this->andres);

    expect($t->turno_tipo)->toBe('manana');
    expect($t->hora_programada->format('Y-m-d H:i'))->toBe('2026-11-04 07:00');
    expect($t->minutos_tarde)->toBe(12);
});

test('quien entra antes de la hora no llega tarde, y la tarde empieza a las 13:00', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-04 06:50:00', 'America/Lima'));
    expect(abrirTurno($this->andres)->minutos_tarde)->toBe(-10);

    Carbon::setTestNow(Carbon::parse('2026-11-04 13:20:00', 'America/Lima'));
    $luis = F::usuario('recepcionista', 'Pedro Ramos');
    $t = abrirTurno($luis);
    expect($t->turno_tipo)->toBe('tarde');
    expect($t->minutos_tarde)->toBe(20);
});

test('si el horario de la semana lo tiene en otro turno, manda el horario', function () {
    HorarioSemana::create(['empresa_id' => 1, 'semana_inicio' => '2026-11-02', 'dia' => 2, 'turno' => 'tarde', 'usuario_id' => $this->andres->id]);
    Carbon::setTestNow(Carbon::parse('2026-11-04 11:30:00', 'America/Lima'));

    $t = abrirTurno($this->andres);

    expect($t->turno_tipo)->toBe('tarde');
    expect($t->minutos_tarde)->toBe(-90);
});

test('las tareas son las de su turno: la de la noche no le toca a la mañana', function () {
    $t = abrirTurno($this->andres);

    expect($this->cal->tareasDe($t)->pluck('id')->all())->toEqualCanonicalizing([$this->t1->id, $this->t2->id, $this->t3->id]);
});

test('marcar una tarea la liga al turno y devuelve la nota actualizada', function () {
    $t = abrirTurno($this->andres);

    $res = $this->actingAs($this->andres)->postJson(route('tareas.completar', $this->t1))->assertOk();

    expect($res->json('completada'))->toBeTrue();
    expect($res->json('calificacion_html'))->toContain('1 de 3 hechas');
    expect(TareaCompletacion::first()->turno_id)->toBe($t->id);
    // Volver a tocarla la desmarca.
    $this->postJson(route('tareas.completar', $this->t1))->assertJson(['completada' => false]);
    expect(TareaCompletacion::count())->toBe(0);
});

test('con el turno abierto la nota es provisional y no cuenta caja ni cierre', function () {
    $t = abrirTurno($this->andres);
    $this->actingAs($this->andres)->postJson(route('tareas.completar', $this->t1));
    $this->postJson(route('tareas.completar', $this->t2));
    $this->postJson(route('tareas.completar', $this->t3));

    $c = $this->cal->calcular($t->fresh());

    expect($c['provisional'])->toBeTrue();
    expect($c['partes']['tareas']['puntos'])->toBe(100.0);
    expect($c['partes']['puntualidad']['puntos'])->toBe(60);   // 12 min tarde
    expect($c['partes']['caja']['puntos'])->toBeNull();
    // (100×40 + 60×20) / 60
    expect($c['total'])->toBe(86.7);
    expect($c['faltan'])->toBe(['Cerrar el turno contando la caja']);
});

test('al cerrar el turno se guarda la nota con su desglose y el reporte la muestra', function () {
    $t = abrirTurno($this->andres);
    $this->actingAs($this->andres)->postJson(route('tareas.completar', $this->t1)); // 1 de 3
    $hab = F::habitacion('estandar', 80, 100, ['numero' => '302']);
    Carbon::setTestNow(Carbon::parse('2026-11-04 10:00:00', 'America/Lima'));
    $e = F::estancia($hab, ['recepcionista_id' => $this->andres->id]);
    $e->cliente->update(['nombre' => 'Rosa Quispe Mamani', 'numero_documento' => '44556677', 'nacionalidad' => 'Peruana']);
    Pago::create(['estancia_id' => $e->id, 'recepcionista_id' => $this->andres->id, 'metodo_pago' => 'efectivo', 'monto' => 100]);
    Carbon::setTestNow(Carbon::parse('2026-11-04 13:00:00', 'America/Lima'));

    $this->post(route('turno.cerrar'), ['efectivo_anterior' => 100, 'efectivo_caja_tienda' => 0,
        'check_conteo' => 1, 'check_gastos' => 1, 'check_habitaciones' => 1, 'check_pendientes' => 1])
        ->assertRedirect(route('turno.reporte', $t));

    $t->refresh();
    $p = $t->calificacion_detalle['partes'];
    expect($p['tareas']['puntos'])->toEqual(33.3);
    expect($p['puntualidad']['puntos'])->toBe(60);
    expect($p['caja']['puntos'])->toBe(100);
    expect($p['registros']['puntos'])->toEqual(100);
    expect($p['cierre']['puntos'])->toBe(100);
    // 33.3×.4 + 60×.2 + 100×.2 + 100×.1 + 100×.1 = 65.3
    expect((float) $t->calificacion)->toBe(65.3);
    expect($t->calificacion_detalle['faltan'])->toContain('Tarea: Regar las plantas');

    $this->get(route('turno.reporte', $t))->assertOk()
        ->assertSee('Calificación del turno')->assertSee('Quedó sin hacer')->assertSee('Regar las plantas');
});

test('un turno que cierra el sistema pierde los puntos de caja y de cierre', function () {
    $t = abrirTurno($this->andres);
    Carbon::setTestNow(Carbon::parse('2026-11-05 09:00:05', 'America/Lima'));

    $this->artisan('turnos:cortar-dia')->assertSuccessful();

    $t->refresh();
    expect($t->calificacion_detalle['partes']['caja']['puntos'])->toBe(0);
    expect($t->calificacion_detalle['partes']['cierre']['detalle'])->toContain('no hizo el cierre');
    expect((float) $t->calificacion)->toBeLessThan(40);
});

test('Hoy y Mi turno muestran la nota en curso; administración ve el resumen por persona', function () {
    $t = abrirTurno($this->andres);
    $this->actingAs($this->andres)->get(route('hoy.index'))->assertOk()
        ->assertSee('Tu turno hasta ahora')->assertSee('Regar las plantas')->assertDontSee('Cerrar la puerta principal');
    $this->get(route('turno.mi'))->assertOk()->assertSee('Tu turno hasta ahora')->assertSee('Te faltan 3 tarea(s) del turno');
    $this->get(route('tareas.mis'))->assertOk()->assertSee('Antes de entregar el turno');

    Carbon::setTestNow(Carbon::parse('2026-11-04 13:00:00', 'America/Lima'));
    $this->post(route('turno.cerrar'), ['efectivo_anterior' => 0, 'efectivo_caja_tienda' => 0,
        'check_conteo' => 1, 'check_gastos' => 1, 'check_habitaciones' => 1, 'check_pendientes' => 1]);

    $admin = F::usuario('admin', 'Mario');
    $this->actingAs($admin)->get(route('calificaciones.index'))->assertOk()
        ->assertSee('Andrés')->assertSee('1 tardanza')->assertSee('12 min tarde')->assertSee('Turno por turno');
    $this->actingAs($this->andres)->get(route('calificaciones.index'))->assertRedirect();
});

test('administración puede crear una tarea para un turno y para antes de entregar', function () {
    $admin = F::usuario('admin', 'Mario');

    $this->actingAs($admin)->post(route('tareas.store'), ['titulo' => 'Contar llaves', 'tipo' => 'al_cerrar', 'turno' => 'noche'])
        ->assertRedirect(route('tareas.index'));

    expect(Tarea::where('titulo', 'Contar llaves')->first())->tipo->toBe('al_cerrar')->turno->toBe('noche');
    $this->get(route('tareas.index'))->assertOk()->assertSee('Turno noche')->assertSee('Antes de entregar');
});

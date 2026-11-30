<?php

use App\Models\Historial;
use App\Models\Pago;
use App\Models\Reparacion;
use App\Models\SolicitudHuesped;
use App\Services\HistorialHabitacion;
use Carbon\Carbon;
use Tests\Support\ReservaFixtures as F;

/**
 * Historial por habitación: toda la actividad registrada de una habitación
 * entre dos fechas. Sale del historial general (que ya guarda quién y
 * cuándo) filtrado por habitación, más lo que no deja rastro ahí.
 */
beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-10-12 10:00:00', 'America/Lima'));
    $this->recep = F::usuario('recepcionista', 'Pedro Ramos');
    $this->h306  = F::habitacion('estandar', 80, 100, ['numero' => '306']);
    $this->h404  = F::habitacion('estandar', 80, 100, ['numero' => '404']);
    $this->actingAs($this->recep);
    $this->svc = app(HistorialHabitacion::class);
});

afterEach(fn () => Carbon::setTestNow());

function registrar(string $cuando, string $accion, string $detalle, string $entidad, ?int $id): void
{
    Carbon::setTestNow(Carbon::parse($cuando, 'America/Lima'));
    Historial::log($accion, $detalle, $entidad, $id);
}

function rango(string $desde, string $hasta): array
{
    return [Carbon::parse($desde)->startOfDay(), Carbon::parse($hasta)->endOfDay()];
}

test('muestra la actividad de la habitación y no la de otras', function () {
    $e306 = F::estancia($this->h306, ['checkin_fecha' => '2026-10-08', 'checkout_fecha' => '2026-10-09']);
    $e404 = F::estancia($this->h404, ['checkin_fecha' => '2026-10-08', 'checkout_fecha' => '2026-10-09']);
    registrar('2026-10-08 15:05', 'check_in', 'Luis Molina — hab. 306 · Horas', 'Estancia', $e306->id);
    registrar('2026-10-08 16:50', 'check_out', 'Luis Molina — hab. 306 · Horas', 'Estancia', $e306->id);
    registrar('2026-10-08 17:00', 'check_in', 'Otro — hab. 404', 'Estancia', $e404->id);
    registrar('2026-10-08 18:00', 'limpieza_iniciada', 'Lucía empezó limpieza en Hab. 306', 'Habitacion', $this->h306->id);

    $ev = $this->svc->eventos($this->h306, ...rango('2026-10-08', '2026-10-08'));

    expect($ev->pluck('accion')->all())->toBe(['limpieza_iniciada', 'check_out', 'check_in']); // más nuevo primero
    expect($ev->first()['usuario'])->toBe('Pedro Ramos');
    expect($ev->pluck('detalle')->implode(' '))->not->toContain('404');
});

test('respeta el rango de fechas, con el último día completo', function () {
    $e = F::estancia($this->h306);
    registrar('2026-10-01 10:00', 'check_in', 'antes del rango', 'Estancia', $e->id);
    registrar('2026-10-05 23:59', 'renovacion', 'último minuto del rango', 'Estancia', $e->id);
    registrar('2026-10-06 00:01', 'check_out', 'después del rango', 'Estancia', $e->id);

    $ev = $this->svc->eventos($this->h306, ...rango('2026-10-02', '2026-10-05'));

    expect($ev->pluck('detalle')->all())->toBe(['último minuto del rango']);
});

test('un cambio de habitación aparece en las dos: de dónde salió y a dónde llegó', function () {
    // Así lo hace el ERP: cierra la estancia vieja y abre una nueva en la otra habitación.
    $cliente = F::cliente(['nombre' => 'Nora Luna']);
    $vieja = F::estancia($this->h306, ['cliente' => $cliente, 'estado' => 'finalizada']);
    Carbon::setTestNow(Carbon::parse('2026-10-08 15:42:30', 'America/Lima'));
    $nueva = F::estancia($this->h404, ['cliente' => $cliente, 'tipo_llegada' => 'cambio_hab']);
    registrar('2026-10-08 15:42:30', 'cambio_hab', 'Nora Luna → hab. 404 · Motivo: ruido', 'Estancia', $vieja->id);

    $en306 = $this->svc->eventos($this->h306, ...rango('2026-10-08', '2026-10-08'));
    $en404 = $this->svc->eventos($this->h404, ...rango('2026-10-08', '2026-10-08'));

    expect($en306->pluck('accion')->all())->toBe(['cambio_hab']);
    expect($en404->pluck('accion')->all())->toBe(['llegada_por_cambio']);
    expect($en404->first()['detalle'])->toContain('Nora Luna')->toContain('306');
});

test('incluye reparaciones, pedidos del portal y reservas asignadas a la habitación', function () {
    $rep = Reparacion::create(['empresa_id' => 1, 'habitacion_id' => $this->h306->id, 'descripcion' => 'Ducha gotea',
                               'prioridad' => 'media', 'estado' => 'pendiente', 'reportado_por_id' => $this->recep->id]);
    registrar('2026-10-09 09:00', 'reparacion', 'Hab. 306: Ducha gotea', 'Reparacion', $rep->id);

    $res = F::reserva(['habitacion_id' => $this->h306->id, 'nombre_huesped' => 'Ana Web']);
    registrar('2026-10-09 10:00', 'reserva_creada', 'Ana Web — hab. 306', 'Reserva', $res->id);

    $estancia = F::estancia($this->h306);
    Carbon::setTestNow(Carbon::parse('2026-10-09 11:00', 'America/Lima'));
    SolicitudHuesped::create(['empresa_id' => 1, 'estancia_id' => $estancia->id, 'habitacion_id' => $this->h306->id, 'tipo' => 'toallas',
                              'descripcion' => 'Dos toallas extra', 'estado' => 'pendiente']);

    $ev = $this->svc->eventos($this->h306, ...rango('2026-10-09', '2026-10-09'));

    expect($ev->pluck('categoria')->all())->toBe(['portal', 'reserva', 'reparacion']);
    expect($ev->first()['detalle'])->toContain('Dos toallas extra');
});

test('el resumen cuenta las noches ocupadas dentro del rango, no las de fuera', function () {
    // Del 5 al 10: dentro del rango (8 al 12) caen las noches del 8 y del 9.
    $e1 = F::estancia($this->h306, ['checkin_fecha' => '2026-10-05', 'checkout_fecha' => '2026-10-10', 'estado' => 'finalizada']);
    Pago::create(['estancia_id' => $e1->id, 'recepcionista_id' => $this->recep->id, 'metodo_pago' => 'efectivo', 'monto' => 400]);
    // Del 11 al 13: cae la noche del 11 y la del 12.
    $e2 = F::estancia($this->h306, ['checkin_fecha' => '2026-10-11', 'checkout_fecha' => '2026-10-13']);
    // Otra habitación: no cuenta.
    F::estancia($this->h404, ['checkin_fecha' => '2026-10-08', 'checkout_fecha' => '2026-10-12']);

    $r = $this->svc->resumen($this->h306, ...rango('2026-10-08', '2026-10-12'));

    expect($r['noches_ocupadas'])->toBe(4);
    expect($r['dias'])->toBe(5);
    expect($r['ocupacion'])->toBe(80);
    expect($r['estancias'])->toHaveCount(2);
    expect($r['estancias']->first()['id'])->toBe($e2->id);   // la más reciente primero
    expect((float) $r['estancias']->last()['cobrado'])->toBe(400.0);
});

test('la pantalla carga con el rango por defecto y permite cambiar de habitación', function () {
    $e = F::estancia($this->h306);
    registrar('2026-10-11 20:00', 'check_in', 'Marco Antonio — hab. 306', 'Estancia', $e->id);

    $this->get(route('habitaciones.historial', $this->h306))
        ->assertOk()
        ->assertSee('Hab. 306')
        ->assertSee('Marco Antonio')
        ->assertSee('404');   // en el selector de habitación

    // Sin habitación elegida abre la primera
    $this->get(route('habitaciones.historial'))->assertOk()->assertSee('Historial de la habitación');
});

test('el rango no puede estar al revés ni pasar de un año', function () {
    $this->get(route('habitaciones.historial', [$this->h306, 'desde' => '2026-10-10', 'hasta' => '2026-10-01']))
        ->assertSessionHasErrors('hasta');
    $this->get(route('habitaciones.historial', [$this->h306, 'desde' => '2025-01-01', 'hasta' => '2026-10-01']))
        ->assertSessionHasErrors('hasta');
});

test('el personal de limpieza no accede, porque incluye lo cobrado', function () {
    $this->actingAs(F::usuario('limpieza', 'Lucía'))
        ->get(route('habitaciones.historial', $this->h306))
        ->assertForbidden();
});

test('se llega desde el menú, la lista de habitaciones y la tarjeta de limpieza', function () {
    $this->actingAs(F::usuario('admin', 'Mario'));

    $this->get(route('hoy.index'))->assertOk()->assertSee('Historial por habitación');
    $this->get(route('habitaciones.index'))->assertOk()
        ->assertSee(route('habitaciones.historial', $this->h306), false);

    $this->h306->update(['estado' => 'mantenimiento']);
    \App\Models\ReporteLimpieza::create(['empresa_id' => 1, 'tipo' => 'limpieza', 'habitacion_id' => $this->h306->id,
        'iniciado_por_id' => $this->recep->id, 'estado' => 'pendiente']);
    $this->get(route('habitaciones.mantenimiento'))->assertOk()->assertSee('ver historial');
});

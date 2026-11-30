<?php

use App\Models\CasaLlamaReserva;
use App\Models\Empresa;
use App\Services\BeneficioFacilitador;
use App\Services\CasaLlamaAgenda;
use Carbon\Carbon;

/**
 * Agenda de Sala de Eventos: que no se solapen reservas y que el dinero cuadre.
 *
 * Lo que más vigilan estos tests es el beneficio del facilitador, porque es
 * donde se regala margen: que no aplique fuera de su banda, que respete el
 * tope y, sobre todo, que NUNCA deje el cobro por debajo del mínimo pagado.
 */
function empresaCL(): Empresa
{
    $e = Empresa::find(1);
    if (! $e) {
        $e = new Empresa(['nombre' => 'Mi Hostal Test']);
        $e->id = 1;
        $e->save();
    }

    return $e;
}

function reservaSala(string $fecha, string $ini, string $fin, string $estado = 'confirmada'): CasaLlamaReserva
{
    empresaCL();
    $ag = app(CasaLlamaAgenda::class);

    return CasaLlamaReserva::create([
        'empresa_id' => 1, 'fecha' => $fecha, 'hora_inicio' => $ini, 'hora_fin' => $fin,
        'titulo' => 'Taller de prueba', 'facilitador' => 'Quien sea',
        'modalidad' => 'hora', 'horas' => $ag->horasEntre($ini, $fin),
        'horas_cobradas' => $ag->horasEntre($ini, $fin), 'estado' => $estado,
    ]);
}

/** Un lunes y un sábado fijos, para no depender del día en que corran los tests. */
function lunes(): Carbon  { return Carbon::parse('2026-11-02')->startOfDay(); }
function sabado(): Carbon { return Carbon::parse('2026-11-07')->startOfDay(); }

/* ── La sala es una sola ───────────────────────────────────────────── */

test('dos reservas que se pisan no pueden convivir', function () {
    reservaSala('2026-11-02', '10:00', '13:00');
    $ag = app(CasaLlamaAgenda::class);

    expect($ag->solapada(lunes(), '12:00', '14:00'))->not->toBeNull();
    expect($ag->solapada(lunes(), '09:00', '11:00'))->not->toBeNull();
    expect($ag->solapada(lunes(), '11:00', '12:00'))->not->toBeNull();
});

test('reservas pegadas pero sin pisarse sí conviven', function () {
    reservaSala('2026-11-02', '10:00', '13:00');
    $ag = app(CasaLlamaAgenda::class);

    // Termina justo cuando empieza la otra: no es solape.
    expect($ag->solapada(lunes(), '13:00', '15:00'))->toBeNull();
    expect($ag->solapada(lunes(), '08:00', '10:00'))->toBeNull();
});

test('una reserva cancelada libera la franja', function () {
    reservaSala('2026-11-02', '10:00', '13:00', 'cancelada');

    expect(app(CasaLlamaAgenda::class)->solapada(lunes(), '10:00', '13:00'))->toBeNull();
});

/* ── Precio ────────────────────────────────────────────────────────── */

test('la hora es plana: 80 a cualquier hora y cualquier dia', function () {
    // Antes había banda de día (60) y de noche/finde (80). Desde el tarifario
    // de noviembre de 2026 son 80 siempre; el descuento se gana con el coffee
    // break, no con el horario.
    $ag = app(CasaLlamaAgenda::class);

    expect($ag->cotizar(lunes(),  '09:00', '11:00', 'hora')['total'])->toBe(160.0);
    expect($ag->cotizar(lunes(),  '19:00', '21:00', 'hora')['total'])->toBe(160.0);
    expect($ag->cotizar(sabado(), '09:00', '11:00', 'hora')['total'])->toBe(160.0);
});

test('con Dulce y Salado para 10 o mas, la hora baja a 60', function () {
    $ag = app(CasaLlamaAgenda::class);
    $c = $ag->cotizar(lunes(), '09:00', '12:00', 'hora', 0.0, 'dulce_salado', 15);

    // El ejemplo que publica la web: 15 personas, 3 horas.
    expect($c['precio_hora'])->toBe(60.0);
    expect($c['sala'])->toBe(180.0);     // 3 h x 60
    expect($c['coffee'])->toBe(180.0);   // 15 x 12
    expect($c['total'])->toBe(360.0);    // S/ 24 por participante
    expect($c['descuento_coffee'])->toBeTrue();
});

test('por debajo del minimo de personas no hay descuento', function () {
    $c = app(CasaLlamaAgenda::class)->cotizar(lunes(), '09:00', '12:00', 'hora', 0.0, 'dulce_salado', 9);

    expect($c['precio_hora'])->toBe(80.0);
    expect($c['sala'])->toBe(240.0);
    expect($c['coffee'])->toBe(108.0);   // 9 x 12
    expect($c['descuento_coffee'])->toBeFalse();
});

test('el Cafe Amazonico se cobra pero NO baja la hora', function () {
    $c = app(CasaLlamaAgenda::class)->cotizar(lunes(), '09:00', '12:00', 'hora', 0.0, 'cafe_amazonico', 20);

    expect($c['precio_hora'])->toBe(80.0);
    expect($c['coffee'])->toBe(120.0);   // 20 x 6
    expect($c['total'])->toBe(360.0);    // 240 de sala + 120
    expect($c['descuento_coffee'])->toBeFalse();
});

test('el descuento tambien vale en fin de semana', function () {
    // Es lo que pidió el dueño: el finde sigue a 80 «a no ser que se use la oferta».
    $c = app(CasaLlamaAgenda::class)->cotizar(sabado(), '09:00', '12:00', 'hora', 0.0, 'dulce_salado', 12);

    expect($c['precio_hora'])->toBe(60.0);
    expect($c['sala'])->toBe(180.0);
});

test('el medio dia y el dia completo tienen precio cerrado', function () {
    $ag = app(CasaLlamaAgenda::class);

    // Tarifario de noviembre de 2026: 260 entre semana, 280 fin de semana, 480 el día.
    expect($ag->cotizar(lunes(), '09:00', '13:00', 'medio_dia')['total'])->toBe(260.0);
    expect($ag->cotizar(sabado(), '09:00', '13:00', 'medio_dia')['total'])->toBe(280.0);
    expect($ag->cotizar(lunes(), '09:00', '17:00', 'dia_completo')['total'])->toBe(480.0);
});

test('los descuentos no se acumulan: el coffee break no rebaja los paquetes ni el bono', function () {
    // Medio día y día completo ya vienen rebajados; el coffee se cobra aparte
    // pero la sala sigue a su precio cerrado aunque haya 15 personas con
    // Dulce y Salado (que en modalidad 'hora' sí bajaría la hora a 60).
    $ag = app(CasaLlamaAgenda::class);

    $md = $ag->cotizar(lunes(), '09:00', '13:00', 'medio_dia', 0.0, 'dulce_salado', 15);
    expect($md['sala'])->toBe(260.0);
    expect($md['coffee'])->toBe(180.0);
    expect($md['total'])->toBe(440.0);
    expect($md['descuento_coffee'])->toBeTrue();   // se informa, pero no toca la sala

    $dc = $ag->cotizar(lunes(), '09:00', '17:00', 'dia_completo', 0.0, 'dulce_salado', 20);
    expect($dc['sala'])->toBe(480.0);
    expect($dc['total'])->toBe(480.0 + 240.0);

    $bono = $ag->cotizar(lunes(), '09:00', '12:00', 'bono', 0.0, 'dulce_salado', 15);
    expect($bono['sala'])->toBe(0.0);
    expect($bono['total'])->toBe(180.0);           // solo el coffee
});

test('el formulario carga para un admin y el selector de coffee break trae los precios nuevos', function () {
    empresaCL();
    $admin = \App\Models\Usuario::create(['empresa_id' => 1, 'nombre' => 'Mario', 'email' => 'd@test.pe', 'password' => bcrypt('x'), 'rol' => 'admin']);

    $this->actingAs($admin)->get(route('casallama.index'))->assertOk();

    $this->actingAs($admin)->get(route('casallama.create'))->assertOk()
        ->assertSee('Café Amazónico')->assertSee('Dulce y Salado')
        ->assertSee('S/ 6')->assertSee('S/ 12')
        ->assertSee('S/ 80 la hora')->assertSee('S/ 60')
        ->assertDontSee('proyector')->assertDontSee('pizarra');
});

test('la hora del huesped no se cobra', function () {
    $c = app(CasaLlamaAgenda::class)->cotizar(lunes(), '07:00', '08:00', 'huesped');

    expect($c['total'])->toBe(0.0);
    expect($c['horas_cobradas'])->toBe(0.0);
});

/* ── El beneficio del facilitador ──────────────────────────────────── */

test('apagado no regala nada por muchas habitaciones que haya', function () {
    config(['casallama.beneficio_facilitador.activo' => false]);
    $b = app(BeneficioFacilitador::class)->calcular(lunes(), 10, '09:00');

    expect($b['aplica'])->toBeFalse();
    expect($b['horas'])->toBe(0.0);
    expect($b['motivo'])->toContain('desactivado');
});

test('una hora por cada dos habitaciones, no una por habitacion', function () {
    config(['casallama.beneficio_facilitador.activo' => true]);
    $b = app(BeneficioFacilitador::class);

    expect($b->calcular(lunes(), 1, '09:00')['horas'])->toBe(0.0);
    expect($b->calcular(lunes(), 2, '09:00')['horas'])->toBe(1.0);
    expect($b->calcular(lunes(), 3, '09:00')['horas'])->toBe(1.0);
    expect($b->calcular(lunes(), 6, '09:00')['horas'])->toBe(3.0);
});

test('el tope corta aunque traiga media casa', function () {
    config(['casallama.beneficio_facilitador.activo' => true]);
    $b = app(BeneficioFacilitador::class)->calcular(lunes(), 20, '09:00');

    expect($b['horas'])->toBe(4.0);
    expect($b['tope_alcanzado'])->toBeTrue();
    expect($b['motivo'])->toContain('tope');
});

test('no aplica en viernes, sabado ni por la tarde', function () {
    config(['casallama.beneficio_facilitador.activo' => true]);
    $b = app(BeneficioFacilitador::class);

    expect($b->calcular(sabado(), 8, '09:00')['aplica'])->toBeFalse();
    expect($b->calcular(Carbon::parse('2026-11-06'), 8, '09:00')['aplica'])->toBeFalse(); // viernes
    expect($b->calcular(lunes(), 8, '19:00')['aplica'])->toBeFalse();                      // fuera de banda
});

test('las horas regaladas NUNCA bajan del minimo pagado', function () {
    // Es la salvaguarda del negocio: con 8 habitaciones ganaría 4 h, pero un
    // taller de 3 h no puede salir gratis: se pagan las 2 h mínimas.
    config(['casallama.beneficio_facilitador.activo' => true]);
    $bono = app(BeneficioFacilitador::class)->calcular(lunes(), 8, '09:00');
    $c = app(CasaLlamaAgenda::class)->cotizar(lunes(), '09:00', '12:00', 'hora', $bono['horas']);

    expect($bono['horas'])->toBe(4.0);
    expect($c['horas'])->toBe(3.0);
    expect($c['horas_cobradas'])->toBe(2.0);   // el suelo, no 0
    expect($c['total'])->toBe(160.0);          // 2 h x 80
});

test('con pocas habitaciones el descuento es proporcional', function () {
    config(['casallama.beneficio_facilitador.activo' => true]);
    $bono = app(BeneficioFacilitador::class)->calcular(lunes(), 4, '09:00');   // 2 h
    $c = app(CasaLlamaAgenda::class)->cotizar(lunes(), '09:00', '14:00', 'hora', $bono['horas']);

    expect($bono['horas'])->toBe(2.0);
    expect($c['horas'])->toBe(5.0);
    expect($c['horas_cobradas'])->toBe(3.0);
    expect($c['total'])->toBe(240.0);          // 3 h x 80
});

/* ── Lo que mide si el beneficio conviene ──────────────────────────── */

test('la ociosidad cuenta las horas que se quedan sin vender', function () {
    reservaSala('2026-11-02', '09:00', '13:00');   // 4 h
    reservaSala('2026-11-03', '10:00', '12:00');   // 2 h

    $o = app(CasaLlamaAgenda::class)->ociosidad(lunes(), lunes()->copy()->addDay());

    expect($o['horas_abiertas'])->toBe(32.0);      // 2 días x 16 h
    expect($o['horas_ocupadas'])->toBe(6.0);
    expect($o['reservas'])->toBe(2);
});

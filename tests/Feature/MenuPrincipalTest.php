<?php

use App\Support\MenuPrincipal;
use Tests\Support\ReservaFixtures as F;

/**
 * El menú pasó de la barra lateral a una barra superior agrupada, al estilo
 * del extranet de Booking. Estas listas son exactamente los enlaces que
 * cada rol veía en la barra lateral: reorganizar no puede quitarle a nadie
 * un acceso ni darle uno nuevo.
 */
function rutasDelMenu(array $menu): array
{
    $rutas = [];
    foreach ($menu as $item) {
        if ($item['ruta']) {
            $rutas[] = $item['ruta'];
        }
        foreach ($item['hijos'] as $h) {
            $rutas[] = $h['ruta'];
        }
    }
    sort($rutas);

    return $rutas;
}

const COMUNES_RECEPCION = [
    'hoy.index', 'resenas.index', 'desayunos.index', 'migraciones.panel', 'ventas.index',
    'clientes.index', 'habitaciones.checkout', 'reservas.index', 'calendario.index',
    'noches-guardadas.index', 'estancias.renovaciones', 'estancias.cambioHabitacion',
    'turno.mi', 'gastos.index', 'estancias.reporteCheckins', 'habitaciones.mantenimiento',
    'reparaciones.index', 'kiosco.precios', 'taxistas.index', 'huesped.solicitudes',
    'clientes.registro', 'dashboard', 'mensajes.index', 'inventario.index',
    'habitaciones.index', 'horario.index', 'historial.index',
    // Agregado después de la mudanza al menú superior (no venía de la barra lateral).
    'habitaciones.historial',
    // Agenda de Sala de Eventos (29-10-2026): la sala la agenda recepción, que es
    // quien atiende el WhatsApp, así que la ve con cualquier rol de mostrador.
    'casallama.index',
    // Registro de cómo llegó el huésped del aeropuerto (30-10-2026): lo
    // anota recepción en el check-in, así que va con el resto de huéspedes.
    'llegadas.index',
];

test('recepción ve lo mismo que antes, sin la parte de gestión', function () {
    $rutas = rutasDelMenu(app(MenuPrincipal::class)->para(F::usuario('recepcionista')));

    $esperado = COMUNES_RECEPCION;
    sort($esperado);
    expect($rutas)->toBe($esperado);
});

test('un empleado suma la web, los gastos del hotel, usuarios, ajustes y productos', function () {
    $rutas = rutasDelMenu(app(MenuPrincipal::class)->para(F::usuario('empleado')));

    $esperado = array_merge(COMUNES_RECEPCION, [
        'web.index', 'gastos-hotel.index', 'usuarios.index', 'ajustes.index', 'productos.index',
    ]);
    sort($esperado);
    expect($rutas)->toBe($esperado);
});

test('el administrador además ve el panel gerencial y las tareas', function () {
    $rutas = rutasDelMenu(app(MenuPrincipal::class)->para(F::usuario('admin')));

    $esperado = array_merge(COMUNES_RECEPCION, [
        'web.index', 'gastos-hotel.index', 'usuarios.index', 'ajustes.index', 'productos.index',
        'panel.index', 'tareas.index', 'calificaciones.index', 'codigos-descuento.index',
    ]);
    sort($esperado);
    expect($rutas)->toBe($esperado);
});

test('limpieza solo ve su panel, sin desplegables', function () {
    $menu = app(MenuPrincipal::class)->para(F::usuario('limpieza'));

    expect(rutasDelMenu($menu))->toBe([
        'habitaciones.mantenimiento', 'horario.index', 'limpieza.hoy', 'limpieza.ocupacion', 'reparaciones.index',
    ]);
    expect(collect($menu)->every(fn ($i) => $i['hijos'] === []))->toBeTrue();
});

test('los grupos marcan activo el apartado donde está la página actual', function () {
    $this->actingAs(F::usuario('recepcionista'));
    $this->get(route('calendario.index'));

    $menu    = app(MenuPrincipal::class)->para(auth()->user());
    $reservas = collect($menu)->firstWhere('clave', 'reservas');

    expect($reservas['activo'])->toBeTrue();
    expect(collect($reservas['hijos'])->firstWhere('ruta', 'calendario.index')['activo'])->toBeTrue();
    expect(collect($menu)->firstWhere('clave', 'caja')['activo'])->toBeFalse();
});

test('el aviso rojo de un grupo suma solo lo que pide acción', function () {
    $user = F::usuario('recepcionista');
    F::habitacion();
    // Una noche guardada por vencer: es una alerta y sube al grupo Reservas.
    app(\App\Services\NochesGuardadas::class)->crear([
        'nombre_huesped' => 'Samuel Ríos', 'monto' => 70, 'motivo' => 'Salió antes', 'dias_validez' => 3,
    ], $user);
    // Un huésped con desayuno: es informativo, no enciende el grupo.
    F::estancia(\App\Models\Habitacion::first(), ['desayuno' => true]);

    $menu = collect(app(MenuPrincipal::class)->para($user));

    expect($menu->firstWhere('clave', 'reservas')['alertas'])->toBe(1);
    expect($menu->firstWhere('clave', 'huespedes')['alertas'])->toBe(0);
    expect(collect($menu->firstWhere('clave', 'huespedes')['hijos'])->firstWhere('ruta', 'desayunos.index')['badge'])->toBe(1);
});

test('limpieza ve su barra superior sin la campana de notificaciones', function () {
    $html = $this->actingAs(F::usuario('limpieza', 'Lucía'))
        ->get(route('limpieza.hoy'))->assertOk()->getContent();

    expect($html)->toContain('id="menu-superior"')
        ->toContain('Reparaciones')
        ->toContain('Cerrar sesión')
        ->not->toContain('id="notif-wrap"')
        ->not->toContain('Check-in');
});

test('la barra superior se ve en las páginas y ya no hay barra lateral', function () {
    $html = $this->actingAs(F::usuario('admin'))->get(route('hoy.index'))->assertOk()->getContent();

    expect($html)->toContain('id="menu-superior"')
        ->toContain('Reservas')
        ->toContain('Cerrar sesión')
        ->not->toContain('id="sidebar"');
});

<?php

namespace App\Support;

use App\Models\Estancia;
use App\Models\Historial;
use App\Models\Keke;
use App\Models\MigRegistroHuesped;
use App\Models\NocheGuardada;
use App\Models\SolicitudHuesped;
use App\Models\Usuario;

/**
 * Menú principal del ERP, agrupado al estilo del extranet de Booking: una
 * barra superior con pocos apartados y un desplegable en cada uno.
 *
 * Vive aquí y no en la plantilla para que quién ve qué sea una regla que se
 * pueda probar. Las reglas por rol son las mismas que tenía la barra
 * lateral; solo cambia la organización (ver MenuPrincipalTest).
 *
 * Cada apartado: clave, label, icono (path SVG), ruta (si es un enlace
 * directo) o hijos (si es un desplegable), activo y alertas. Los contadores
 * de cada enlace son de dos tipos: 'alerta' (pide hacer algo: un registro de
 * Migraciones pendiente, una noche guardada por vencer) sube como aviso rojo
 * al apartado; 'info' (huéspedes con desayuno, kekes a la venta, tu propio
 * historial) solo se muestra dentro del desplegable.
 */
class MenuPrincipal
{
    /** Iconos heroicons (outline, 24px), los mismos que tenía la barra lateral. */
    private const ICONOS = [
        'hoy'        => 'M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z',
        'checkin'    => 'M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9',
        'checkout'   => 'M8.25 9V5.25A2.25 2.25 0 0 1 10.5 3h6a2.25 2.25 0 0 1 2.25 2.25v13.5A2.25 2.25 0 0 1 16.5 21h-6a2.25 2.25 0 0 1-2.25-2.25V15M12 9l3 3m0 0-3 3m3-3H2.25',
        'calendario' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 9v7.5',
        'personas'   => 'M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z',
        'caja'       => 'M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z',
        'tienda'     => 'M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z',
        'edificio'   => 'M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Z',
        'mensajes'   => 'M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z',
        'ajustes'    => 'M10.343 3.94c.09-.542.56-.94 1.11-.94h1.093c.55 0 1.02.398 1.11.94l.149.894c.07.424.384.764.78.93.398.164.855.142 1.205-.108l.737-.527a1.125 1.125 0 0 1 1.45.12l.773.774c.39.389.44 1.002.12 1.45l-.527.737c-.25.35-.272.806-.107 1.204.165.397.505.71.93.78l.893.15c.543.09.94.559.94 1.109v1.094c0 .55-.397 1.02-.94 1.11l-.894.149c-.424.07-.764.383-.929.78-.165.398-.143.854.107 1.204l.527.738c.32.447.269 1.06-.12 1.45l-.774.773a1.125 1.125 0 0 1-1.449.12l-.738-.527c-.35-.25-.806-.272-1.203-.107-.398.165-.71.505-.781.929l-.149.894c-.09.542-.56.94-1.11.94h-1.094c-.55 0-1.019-.398-1.11-.94l-.148-.894c-.071-.424-.384-.764-.781-.93-.398-.164-.854-.142-1.204.108l-.738.527c-.447.32-1.06.269-1.45-.12l-.773-.774a1.125 1.125 0 0 1-.12-1.45l.527-.737c.25-.35.272-.806.108-1.204-.165-.397-.506-.71-.93-.78l-.894-.15c-.542-.09-.94-.56-.94-1.109v-1.094c0-.55.398-1.02.94-1.11l.894-.149c.424-.07.765-.383.93-.78.165-.398.143-.854-.108-1.204l-.526-.738a1.125 1.125 0 0 1 .12-1.45l.773-.773a1.125 1.125 0 0 1 1.45-.12l.737.527c.35.25.807.272 1.204.107.397-.165.71-.505.78-.929l.15-.894ZM15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
        'limpieza'   => 'M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z',
        'reparar'    => 'M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437 1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008Z',
        'reloj'      => 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
    ];

    public function para(Usuario $usuario): array
    {
        $rol = $usuario->rol;

        $menu = match ($rol) {
            'limpieza'  => $this->menuLimpieza(),
            'casallama' => $this->menuCasaLlama(),
            default     => $this->menuRecepcion($usuario, $rol),
        };

        // Fuera los desplegables que quedaron sin enlaces para este rol.
        $menu = array_values(array_filter($menu, fn ($i) => $i['ruta'] || $i['hijos'] !== []));

        return array_map(fn ($i) => $this->completar($i), $menu);
    }

    /* ── Menús por rol ───────────────────────────────────────────── */

    private function menuLimpieza(): array
    {
        return [
            $this->enlace('hoy',          'Hoy',          'hoy',      'limpieza.hoy'),
            $this->enlace('limpieza',     'Limpieza',     'limpieza', 'habitaciones.mantenimiento'),
            $this->enlace('ocupacion',    'Ocupación',    'edificio', 'limpieza.ocupacion'),
            $this->enlace('reparaciones', 'Reparaciones', 'reparar',  'reparaciones.index', ['reparaciones.*']),
            $this->enlace('horario',      'Horario',      'calendario', 'horario.index', ['horario.*']),
        ];
    }

    /** Administración de Sala de Eventos: solo el salón, nada del hostal. */
    private function menuCasaLlama(): array
    {
        return [
            $this->enlace('agenda',   'Agenda',        'calendario', 'casallama.index', ['casallama.index', 'casallama.create', 'casallama.edit']),
            $this->enlace('cotizar',  'Cotizar',       'caja',       'casallama.cotizar', ['casallama.cotizar']),
            $this->enlace('cobros',   'Cobros',        'tienda',     'casallama.cobros', ['casallama.cobros']),
            $this->enlace('reportes', 'Reportes',      'edificio',   'casallama.reportes', ['casallama.reportes']),
            $this->enlace('respuestas', 'Respuestas',  'mensajes',   'casallama.respuestas', ['casallama.respuestas']),
        ];
    }

    private function menuRecepcion(Usuario $u, string $rol): array
    {
        $esAdmin   = $rol === 'admin';
        $noRecep   = $rol !== 'recepcionista';   // admin y empleado, como en la barra lateral
        $webVisible = in_array($rol, ['admin', 'empleado'], true);

        return [
            $this->enlace('hoy',      'Hoy',       'hoy',      'hoy.index'),
            $this->enlace('checkin',  'Check-in',  'checkin',  'clientes.index', ['clientes.index', 'clientes.create']),
            $this->enlace('checkout', 'Check-out', 'checkout', 'habitaciones.checkout'),

            $this->grupo('reservas', 'Reservas', 'calendario', array_filter([
                $this->hijo('Reservas',                 'reservas.index',         ['reservas.*']),
                $this->hijo('Calendario',               'calendario.index',       ['calendario.*']),
                $this->hijo('Ocupación por habitación', 'dashboard'),
                $this->hijo('Noches guardadas',         'noches-guardadas.index', ['noches-guardadas.*'],
                    alerta: NocheGuardada::where('empresa_id', $u->empresa_id)->porVencer()->count()),
                $esAdmin ? $this->hijo('Códigos de descuento', 'codigos-descuento.index', ['codigos-descuento.*']) : null,
            ])),

            $this->grupo('huespedes', 'Huéspedes', 'personas', [
                $this->hijo('Renovaciones',          'estancias.renovaciones'),
                $this->hijo('Cambio de habitación',  'estancias.cambioHabitacion'),
                $this->hijo('Desayunos',             'desayunos.index', ['desayunos.*'],
                    info: Estancia::where('empresa_id', $u->empresa_id)->where('desayuno', true)->where('estado', 'ocupada')->count()),
                $this->hijo('Migraciones',           'migraciones.panel', ['migraciones.*'],
                    alerta: $this->migracionesPendientes($u, $rol)),
                $this->hijo('Portal de huéspedes',   'huesped.solicitudes', ['huesped.*'],
                    alerta: SolicitudHuesped::where('empresa_id', $u->empresa_id)->where('estado', 'pendiente')->count()),
                $this->hijo('Reseñas',               'resenas.index'),
                $this->hijo('Registro de clientes',  'clientes.registro'),
                $this->hijo('Cómo llegaron',        'llegadas.index', ['llegadas.*']),
            ]),

            $this->grupo('caja', 'Caja', 'caja', [
                $this->hijo('Fin de turno',      'turno.mi'),
                $this->hijo('Gastos del turno',  'gastos.index', ['gastos.*']),
                $this->hijo('Check-ins por día', 'estancias.reporteCheckins'),
            ]),

            $this->grupo('tienda', 'Tienda', 'tienda', array_filter([
                $this->hijo('Vender',     'ventas.index', ['ventas.*', 'kekes.*'],
                    info: Keke::where('empresa_id', $u->empresa_id)->where('estado', 'activo')->count()),
                $this->hijo('Inventario', 'inventario.index', ['inventario.*']),
                $noRecep ? $this->hijo('Productos', 'productos.index', ['productos.*']) : null,
            ])),

            $this->grupo('hotel', 'Hotel', 'edificio', array_filter([
                $this->hijo('Limpieza',     'habitaciones.mantenimiento'),
                $this->hijo('Reparaciones', 'reparaciones.index', ['reparaciones.*']),
                $this->hijo('Habitaciones', 'habitaciones.index'),
                $this->hijo('Historial por habitación', 'habitaciones.historial'),
                $this->hijo('Kiosco',       'kiosco.precios', ['kiosco.*']),
                $this->hijo('Taxistas',     'taxistas.index', ['taxistas.*']),
                // Recepción solo ve qué días hay evento; la administración del
                // salón (rol casallama o admin) ve dinero, contactos y cobros.
                $this->hijo($esAdmin ? 'Sala de Eventos' : 'Sala de Eventos · eventos', 'casallama.index', ['casallama.*']),
                $webVisible ? $this->hijo('Web', 'web.index', ['web.*']) : null,
            ])),

            $this->grupo('equipo', 'Equipo', 'mensajes', [
                $this->hijo('Mensajes',  'mensajes.index', ['mensajes.*']),
                $this->hijo('Horario',   'horario.index', ['horario.*']),
                $this->hijo('Historial', 'historial.index', ['historial.*'], info: $this->historialNuevo($u)),
            ]),

            $this->grupo('gestion', 'Gestión', 'ajustes', array_filter([
                $esAdmin ? $this->hijo('Panel gerencial', 'panel.index', ['panel.*']) : null,
                $esAdmin ? $this->hijo('Tareas', 'tareas.index', ['tareas.index', 'tareas.create', 'tareas.edit']) : null,
                $esAdmin ? $this->hijo('Calificaciones', 'calificaciones.index', ['calificaciones.*']) : null,
                $noRecep ? $this->hijo('Gastos del hotel', 'gastos-hotel.index', ['gastos-hotel.*']) : null,
                $noRecep ? $this->hijo('Usuarios', 'usuarios.index', ['usuarios.*']) : null,
                $noRecep ? $this->hijo('Ajustes', 'ajustes.index', ['ajustes.*']) : null,
            ])),
        ];
    }

    /* ── Contadores ─────────────────────────────────────────────── */

    /** Pendientes de enviar al portal: los ve toda recepción, no solo quien hizo el check-in. */
    private function migracionesPendientes(Usuario $u, string $rol): int
    {
        return MigRegistroHuesped::whereIn('estado', ['PENDIENTE', 'POR_VENCER', 'VENCIDO'])->count();
    }

    /** Acciones propias desde la última visita al historial (informativo). */
    private function historialNuevo(Usuario $u): int
    {
        $ultimoVisto = session('historial_ultimo_visto');

        return Historial::where('usuario_id', $u->id)
            ->when($ultimoVisto, fn ($q) => $q->where('created_at', '>', $ultimoVisto))
            ->count();
    }

    /* ── Construcción ───────────────────────────────────────────── */

    private function enlace(string $clave, string $label, string $icono, string $ruta, array $patrones = []): array
    {
        return ['clave' => $clave, 'label' => $label, 'icono' => self::ICONOS[$icono],
                'ruta' => $ruta, 'patrones' => $patrones ?: [$ruta], 'hijos' => []];
    }

    private function grupo(string $clave, string $label, string $icono, array $hijos): array
    {
        return ['clave' => $clave, 'label' => $label, 'icono' => self::ICONOS[$icono],
                'ruta' => null, 'patrones' => [], 'hijos' => array_values($hijos)];
    }

    private function hijo(string $label, string $ruta, array $patrones = [], int $alerta = 0, int $info = 0): array
    {
        return ['label' => $label, 'ruta' => $ruta, 'patrones' => $patrones ?: [$ruta],
                'badge' => $alerta ?: $info, 'alerta' => $alerta > 0];
    }

    private function completar(array $item): array
    {
        $item['hijos'] = array_map(function ($h) {
            $h['activo'] = request()->routeIs(...$h['patrones']);
            $h['url']    = route($h['ruta']);
            return $h;
        }, $item['hijos']);

        $item['url']     = $item['ruta'] ? route($item['ruta']) : null;
        $item['activo']  = $item['ruta']
            ? request()->routeIs(...$item['patrones'])
            : collect($item['hijos'])->contains('activo', true);
        $item['alertas'] = (int) collect($item['hijos'])->where('alerta', true)->sum('badge');

        return $item;
    }
}

<?php

namespace App\Services;

use App\Http\Controllers\HuespedPortalController;
use App\Models\Estancia;
use App\Models\Habitacion;
use App\Models\Historial;
use App\Models\Reparacion;
use App\Models\ReporteLimpieza;
use App\Models\Reserva;
use App\Models\SolicitudHuesped;
use App\Models\Venta;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Toda la actividad de una habitación entre dos fechas.
 *
 * La base es el historial general, que ya guarda quién hizo qué y cuándo;
 * aquí se filtra por habitación a través de lo que cuelga de ella:
 * estancias, reparaciones, reservas asignadas y ventas cargadas a la
 * habitación, además de lo que se registra sobre la propia habitación
 * (limpiezas, mantenimiento, ediciones).
 *
 * Cada estancia pertenece a una sola habitación: un cambio de habitación
 * cierra la estancia vieja y abre otra en la nueva. El cambio queda en el
 * historial de la estancia vieja, pero la llegada a la nueva no deja rastro,
 * así que se reconstruye aquí («llegada_por_cambio»). Los pedidos del portal
 * de huéspedes tampoco pasan por el historial y se agregan aparte.
 */
class HistorialHabitacion
{
    private const EMPRESA = 1;

    private const CATEGORIA_POR_ENTIDAD = [
        'Estancia'   => 'estancia',
        'Reparacion' => 'reparacion',
        'Reserva'    => 'reserva',
        'Venta'      => 'venta',
    ];

    private const ACCIONES_LIMPIEZA = ['limpieza_iniciada', 'habitacion_limpia', 'mantenimiento_solicitado'];

    public const CATEGORIAS = [
        'estancia'   => 'Estancias',
        'limpieza'   => 'Limpieza',
        'reparacion' => 'Reparaciones',
        'reserva'    => 'Reservas',
        'portal'     => 'Pedidos del huésped',
        'venta'      => 'Ventas',
        'habitacion' => 'Cambios a la habitación',
    ];

    /** @return Collection<int, array<string, mixed>> del más nuevo al más viejo */
    public function eventos(Habitacion $hab, Carbon $desde, Carbon $hasta): Collection
    {
        $estanciaIds = Estancia::where('habitacion_id', $hab->id)->pluck('id');

        $historial = Historial::with('usuario')
            ->where('empresa_id', self::EMPRESA)
            ->whereBetween('created_at', [$desde, $hasta])
            ->where(function ($q) use ($hab, $estanciaIds) {
                $q->where(fn ($w) => $w->where('entidad', 'Habitacion')->where('entidad_id', $hab->id))
                  ->orWhere(fn ($w) => $w->where('entidad', 'Estancia')->whereIn('entidad_id', $estanciaIds))
                  ->orWhere(fn ($w) => $w->where('entidad', 'Reparacion')
                      ->whereIn('entidad_id', Reparacion::where('habitacion_id', $hab->id)->select('id')))
                  ->orWhere(fn ($w) => $w->where('entidad', 'Reserva')
                      ->whereIn('entidad_id', Reserva::where('habitacion_id', $hab->id)->select('id')))
                  ->orWhere(fn ($w) => $w->where('entidad', 'Venta')
                      ->whereIn('entidad_id', Venta::where('habitacion_id', $hab->id)->select('id')));
            })
            ->get();

        $limpiezas = ReporteLimpieza::with('limpiadoPor')
            ->where('habitacion_id', $hab->id)
            ->whereBetween('completado_at', [$desde->copy()->subMinutes(5), $hasta->copy()->addMinutes(5)])
            ->get();

        $eventos = $historial->map(function (Historial $h) use ($limpiezas) {
            $detalle = (string) $h->detalle;

            // Las notas y fotos de la limpieza viven en su reporte, no en el historial.
            if ($h->accion === 'habitacion_limpia') {
                $rep = $limpiezas->first(fn ($r) => $r->completado_at && abs($r->completado_at->diffInSeconds($h->created_at)) <= 180);
                if ($rep && $rep->observaciones) {
                    $detalle .= ' · Notas: ' . $rep->observaciones;
                }
                if ($rep && count($rep->fotos ?? []) > 0) {
                    $detalle .= ' · ' . count($rep->fotos) . ' foto(s)';
                }
            }

            return $this->evento(
                $h->created_at, $h->accion, $detalle, $h->usuario?->nombre,
                $this->categoria($h), $this->url($h)
            );
        });

        return $eventos
            ->concat($this->llegadasPorCambio($hab, $desde, $hasta))
            ->concat($this->pedidosDelPortal($hab, $desde, $hasta))
            ->sortByDesc(fn ($e) => $e['fecha']->getTimestamp() . str_pad((string) $e['orden'], 3, '0', STR_PAD_LEFT))
            ->values();
    }

    /**
     * Estancias que tocan el rango, noches ocupadas dentro de él y lo que
     * pagó cada huésped por su estadía.
     *
     * @return array{dias:int, noches_ocupadas:int, ocupacion:int, estancias:Collection, cobrado:float, limpiezas:int, reparaciones:int, pedidos:int}
     */
    public function resumen(Habitacion $hab, Carbon $desde, Carbon $hasta): array
    {
        $d0 = $desde->copy()->startOfDay();
        $d1 = $hasta->copy()->startOfDay();
        $dias = (int) $d0->diffInDays($d1) + 1;

        $estancias = Estancia::with(['cliente', 'pagos'])
            ->where('habitacion_id', $hab->id)
            ->whereDate('checkin_fecha', '<=', $d1->toDateString())
            ->whereDate('checkout_fecha', '>=', $d0->toDateString())
            ->get()
            ->map(function (Estancia $e) use ($d0, $d1) {
                $ini = Carbon::parse(substr((string) $e->getRawOriginal('checkin_fecha'), 0, 10));
                $fin = Carbon::parse(substr((string) $e->getRawOriginal('checkout_fecha'), 0, 10));

                // Una noche es la fecha en que se duerme: del check-in (incluido)
                // a la salida (excluida), recortado al rango.
                $desdeN = $ini->max($d0);
                $hastaN = $fin->min($d1->copy()->addDay());
                $noches = max(0, (int) $desdeN->diffInDays($hastaN, false));

                return [
                    'id'         => $e->id,
                    'huesped'    => $e->cliente?->nombre ?? 'Huésped',
                    'tipo'       => $e->tipo_llegada,
                    'estado'     => $e->estado,
                    'checkin'    => $ini->format('d/m') . ' ' . substr((string) $e->getRawOriginal('checkin_hora'), 0, 5),
                    'checkout'   => $fin->format('d/m') . ' ' . substr((string) $e->getRawOriginal('checkout_hora'), 0, 5),
                    'orden'      => $ini->toDateString() . ' ' . $e->getRawOriginal('checkin_hora') . sprintf('%08d', $e->id),
                    'noches'     => $noches,
                    'cobrado'    => round((float) $e->pagos->sum('monto'), 2),
                    'url'        => route('estancias.detalle', $e->id),
                ];
            })
            ->sortByDesc('orden')
            ->values();

        $noches = (int) $estancias->sum('noches');

        return [
            'dias'            => $dias,
            'noches_ocupadas' => min($noches, $dias),
            'ocupacion'       => (int) round(min($noches, $dias) / max(1, $dias) * 100),
            'estancias'       => $estancias,
            'cobrado'         => round((float) $estancias->sum('cobrado'), 2),
            'limpiezas'       => Historial::where('entidad', 'Habitacion')->where('entidad_id', $hab->id)
                ->where('accion', 'habitacion_limpia')->whereBetween('created_at', [$desde, $hasta])->count(),
            'reparaciones'    => Reparacion::where('habitacion_id', $hab->id)->whereBetween('created_at', [$desde, $hasta])->count(),
            'pedidos'         => SolicitudHuesped::where('habitacion_id', $hab->id)->whereBetween('created_at', [$desde, $hasta])->count(),
        ];
    }

    /* ── Eventos que no pasan por el historial ──────────────────── */

    private function llegadasPorCambio(Habitacion $hab, Carbon $desde, Carbon $hasta): Collection
    {
        return Estancia::with(['cliente', 'recepcionista'])
            ->where('habitacion_id', $hab->id)
            ->where('tipo_llegada', 'cambio_hab')
            ->whereBetween('created_at', [$desde, $hasta])
            ->get()
            ->map(function (Estancia $nueva) {
                // El cambio quedó en el historial de la estancia vieja, del mismo
                // huésped y en el mismo minuto.
                $cambio = Historial::where('accion', 'cambio_hab')
                    ->whereBetween('created_at', [$nueva->created_at->copy()->subMinutes(2), $nueva->created_at->copy()->addMinutes(2)])
                    ->whereIn('entidad_id', Estancia::where('cliente_id', $nueva->cliente_id)->where('id', '!=', $nueva->id)->select('id'))
                    ->latest('id')->first();
                $vieja  = $cambio ? Estancia::with('habitacion')->find($cambio->entidad_id) : null;
                $motivo = $cambio && str_contains((string) $cambio->detalle, '· Motivo:')
                    ? ' · Motivo:' . explode('· Motivo:', $cambio->detalle, 2)[1] : '';

                return $this->evento(
                    $nueva->created_at, 'llegada_por_cambio',
                    ($nueva->cliente?->nombre ?? 'Huésped') . ' llegó'
                        . ($vieja?->habitacion ? ' desde la hab. ' . $vieja->habitacion->numero : '')
                        . ' por cambio de habitación' . $motivo,
                    $nueva->recepcionista?->nombre, 'estancia', route('estancias.detalle', $nueva->id)
                );
            });
    }

    private function pedidosDelPortal(Habitacion $hab, Carbon $desde, Carbon $hasta): Collection
    {
        $tipos = HuespedPortalController::TIPOS;

        return SolicitudHuesped::where('habitacion_id', $hab->id)
            ->where(fn ($q) => $q->whereBetween('created_at', [$desde, $hasta])->orWhereBetween('atendida_at', [$desde, $hasta]))
            ->get()
            ->flatMap(function (SolicitudHuesped $s) use ($tipos, $desde, $hasta) {
                $label = ($tipos[$s->tipo]['label'] ?? ucfirst((string) $s->tipo))
                    . ($s->descripcion ? ': ' . $s->descripcion : '');
                $evs = [];
                if ($s->created_at->between($desde, $hasta)) {
                    $evs[] = $this->evento($s->created_at, 'pedido_huesped', $label, 'Huésped (portal)', 'portal', null);
                }
                if ($s->atendida_at && $s->atendida_at->between($desde, $hasta)) {
                    $evs[] = $this->evento($s->atendida_at, 'pedido_atendido', $label, null, 'portal', null);
                }
                return $evs;
            });
    }

    /* ── Armado ─────────────────────────────────────────────────── */

    private function categoria(Historial $h): string
    {
        if ($h->entidad === 'Habitacion') {
            return in_array($h->accion, self::ACCIONES_LIMPIEZA, true) ? 'limpieza' : 'habitacion';
        }

        return self::CATEGORIA_POR_ENTIDAD[$h->entidad] ?? 'habitacion';
    }

    private function url(Historial $h): ?string
    {
        return match ($h->entidad) {
            'Estancia' => route('estancias.detalle', $h->entidad_id),
            'Reserva'  => route('reservas.show', $h->entidad_id),
            default    => null,
        };
    }

    private function evento(Carbon $fecha, string $accion, string $detalle, ?string $usuario, string $categoria, ?string $url): array
    {
        $propias = [
            'llegada_por_cambio' => ['Llegada por cambio de habitación', '🔀', ['bg' => '#fef4cc', 'color' => '#7a5800', 'border' => '#E8D5A0']],
            'pedido_huesped'     => ['Pedido del huésped', '🛎️', ['bg' => '#EEF3FD', 'color' => '#2c5bb5', 'border' => '#c6d6f5']],
            'pedido_atendido'    => ['Pedido atendido', '✅', ['bg' => '#d6f0e2', 'color' => '#1e5c38', 'border' => '#b0ddc4']],
        ];

        [$etiqueta, $icono, $color] = $propias[$accion] ?? [
            Historial::$etiquetas[$accion] ?? ucfirst(str_replace('_', ' ', $accion)),
            Historial::$iconos[$accion] ?? '•',
            Historial::$colores[$accion] ?? ['bg' => '#EDE3D4', 'color' => '#4A3728', 'border' => '#DDD0C0'],
        ];

        // Desempate dentro del mismo segundo: el orden natural del día.
        $pos = array_search($accion, ['check_in', 'llegada_por_cambio', 'pago_agregado', 'renovacion', 'cambio_hab', 'check_out', 'limpieza_iniciada', 'habitacion_limpia'], true);

        return [
            'fecha'     => $fecha->copy(),
            'accion'    => $accion,
            'etiqueta'  => $etiqueta,
            'icono'     => $icono,
            'color'     => $color,
            'detalle'   => $detalle,
            'usuario'   => $usuario,
            'categoria' => $categoria,
            'url'       => $url,
            'orden'     => $pos === false ? 50 : $pos,
        ];
    }
}

<?php

namespace App\Services;

use App\Enums\EstadoReserva;
use App\Models\Ajuste;
use App\Models\Reserva;
use App\Support\Telefono;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Única fuente de las listas de seguimiento de reservas. La usan el bloque
 * de "Hoy", las pestañas de /reservas, el widget del dashboard y (en la
 * fase 4) la API para n8n: así los cinco sitios no pueden discrepar.
 */
class ReservaSeguimientoService
{
    private const EMPRESA = 1;

    private function ahora(): Carbon
    {
        return Carbon::now('America/Lima');
    }

    private function hoy(): Carbon
    {
        return $this->ahora()->copy()->startOfDay();
    }

    private function base(): Builder
    {
        return Reserva::where('empresa_id', self::EMPRESA)
            ->with(['habitacion', 'abonos', 'atendidoPor']);
    }

    /* ── Las cinco listas ───────────────────────────────────────── */

    /** Llegan hoy (activas y las que ya hicieron check-in hoy). */
    public function llegadasHoyQuery(): Builder
    {
        return $this->base()
            ->whereIn('estado', array_merge(EstadoReserva::activos(), [EstadoReserva::Llego->value]))
            ->whereDate('fecha_llegada', $this->hoy()->toDateString());
    }

    /**
     * Activas sin un sol cobrado. El plazo vencido se marca aparte.
     * Las de Booking quedan fuera: el canal liquida por su cuenta y no hay
     * a quién cobrarle un adelanto.
     */
    public function sinAdelantoQuery(): Builder
    {
        return $this->base()
            ->activas()
            ->propias()
            ->where('adelanto', '<=', 0)
            ->whereDoesntHave('abonos');
    }

    /** Sin adelanto y con el plazo ya vencido: hay que cobrar o cancelar. */
    public function sinAdelantoVencidoQuery(): Builder
    {
        return $this->sinAdelantoQuery()
            ->whereNotNull('fecha_limite_adelanto')
            ->where('fecha_limite_adelanto', '<', $this->ahora());
    }

    /**
     * Reservas hechas por la web que nadie ha contactado todavía para pedir
     * el abono de la primera noche (sin abono para separar, el check-in
     * queda sujeto a disponibilidad). Salen de la lista en cuanto recepción
     * registra un contacto en la bitácora o un abono.
     */
    public function webPorAbonarQuery(): Builder
    {
        return $this->sinAdelantoQuery()
            ->where('origen', 'web')
            ->whereDoesntHave('seguimientos', fn ($q) => $q->where('canal', '!=', 'sistema'));
    }

    /** Llegan mañana y todavía no se les avisó (las de Booking no traen contacto). */
    public function mananaSinRecordarQuery(): Builder
    {
        return $this->base()
            ->activas()
            ->propias()
            ->whereNull('recordada_at')
            ->whereDate('fecha_llegada', $this->hoy()->copy()->addDay()->toDateString());
    }

    /**
     * Pasó su hora de llegada y siguen sin check-in. Son las que el job
     * nocturno cerrará como no-show, y las que alimentan "Por cerrar".
     */
    public function porCerrarQuery(): Builder
    {
        return $this->base()
            ->activas()
            ->whereNull('estancia_id')
            ->whereRaw('TIMESTAMP(fecha_llegada, hora_llegada) < ?', [$this->ahora()->toDateTimeString()]);
    }

    /** Seguimientos programados para hoy o ya atrasados. */
    public function seguimientosHoyQuery(): Builder
    {
        return $this->base()
            ->activas()
            ->whereNotNull('proximo_seguimiento_at')
            ->where('proximo_seguimiento_at', '<=', $this->hoy()->copy()->endOfDay());
    }

    /* ── Vistas de apoyo ───────────────────────────────────────── */

    /** Activas de hoy en adelante: lo que de verdad está por venir. */
    public function activasQuery(): Builder
    {
        return $this->base()
            ->activas()
            ->whereDate('fecha_llegada', '>=', $this->hoy()->toDateString());
    }

    public function historialQuery(): Builder
    {
        return $this->base()->whereNotIn('estado', EstadoReserva::activos());
    }

    /** Próximas llegadas para el widget del dashboard. */
    public function proximasLlegadas(int $dias = 60): Collection
    {
        return $this->activasQuery()
            ->whereDate('fecha_llegada', '<=', $this->hoy()->copy()->addDays($dias)->toDateString())
            ->orderBy('fecha_llegada')->orderBy('hora_llegada')
            ->get();
    }

    /**
     * Reservas activas que deben dibujarse en el calendario: solo las que
     * siguen vivas hoy o más adelante. Las que ya terminaron sin check-in son
     * un problema de datos y se atienden en "Por cerrar", no en la rejilla.
     */
    public function paraCalendario(Carbon $desde, Carbon $hasta): Collection
    {
        $corte = $this->hoy()->max($desde);

        return Reserva::where('empresa_id', self::EMPRESA)
            ->activas()
            ->where('fecha_llegada', '<=', $hasta->toDateString())
            ->whereRaw('DATE_ADD(fecha_llegada, INTERVAL GREATEST(noches,1) DAY) > ?', [$corte->toDateString()])
            ->with(['habitacion', 'abonos'])
            ->orderBy('fecha_llegada')->orderBy('hora_llegada')->orderBy('id')
            ->get();
    }

    /* ── Contadores ────────────────────────────────────────────── */

    /** @return array<string,int> */
    public function contadores(): array
    {
        return [
            'llegadas_hoy'        => $this->llegadasHoyQuery()->count(),
            'sin_adelanto'        => $this->sinAdelantoQuery()->count(),
            'sin_adelanto_vencido'=> $this->sinAdelantoVencidoQuery()->count(),
            'manana_sin_recordar' => $this->mananaSinRecordarQuery()->count(),
            'web_por_abonar'      => $this->webPorAbonarQuery()->count(),
            'por_cerrar'          => $this->porCerrarQuery()->count(),
            'seguimientos_hoy'    => $this->seguimientosHoyQuery()->count(),
            'activas'             => $this->activasQuery()->count(),
        ];
    }

    /** Reservas distintas que piden acción ahora mismo (una reserva en dos listas cuenta una vez). */
    public function totalPendiente(): int
    {
        return collect([
            $this->sinAdelantoVencidoQuery(), $this->webPorAbonarQuery(), $this->mananaSinRecordarQuery(),
            $this->porCerrarQuery(), $this->seguimientosHoyQuery(),
        ])->flatMap(fn ($q) => $q->pluck('id'))->unique()->count();
    }

    /**
     * Las cuatro listas accionables ya resueltas, para pintar el bloque de
     * seguimiento sin repetir consultas en la vista.
     *
     * @return array<string, array{titulo:string, color:string, reservas:Collection, total:int, tab:string, ayuda:string}>
     */
    public function bandeja(int $porLista = 5): array
    {
        $def = [
            'por_cerrar' => [
                'titulo' => 'Pasó la hora sin check-in',
                'color'  => '#8c2240',
                'ayuda'  => 'El job de las 00:30 las cerrará como no-show',
                'tab'    => 'por_cerrar',
                'query'  => $this->porCerrarQuery()->orderBy('fecha_llegada')->orderBy('hora_llegada'),
            ],
            'sin_adelanto_vencido' => [
                'titulo' => 'Sin adelanto y vencido el plazo',
                'color'  => '#7a5800',
                'ayuda'  => 'Cobrar el adelanto o cancelar',
                'tab'    => 'sin_adelanto',
                'query'  => $this->sinAdelantoVencidoQuery()->orderBy('fecha_limite_adelanto'),
            ],
            'web_por_abonar' => [
                'titulo' => 'Reserva web nueva: pedir el abono de la 1.ª noche',
                'color'  => '#6B4FA0',
                'ayuda'  => 'Escribirle por WhatsApp; al registrar el contacto o el abono sale de aquí',
                'tab'    => 'sin_adelanto',
                'query'  => $this->webPorAbonarQuery()->orderBy('created_at'),
            ],
            'manana_sin_recordar' => [
                'titulo' => 'Llegan mañana sin recordatorio',
                'color'  => '#1a3d6e',
                'ayuda'  => 'Enviar el recordatorio por WhatsApp',
                'tab'    => 'activas',
                'query'  => $this->mananaSinRecordarQuery()->orderBy('hora_llegada'),
            ],
            'seguimientos_hoy' => [
                'titulo' => 'Seguimientos de hoy',
                'color'  => '#4A3728',
                'ayuda'  => 'Programados en la bitácora',
                'tab'    => 'activas',
                'query'  => $this->seguimientosHoyQuery()->orderBy('proximo_seguimiento_at'),
            ],
        ];

        /* Una reserva puede cumplir varias condiciones (una web sin adelanto
           que además llega mañana). Se muestra UNA vez, en la lista más
           urgente (el orden de $def), y las demás tareas van como etiquetas
           en la misma fila: antes salía repetida en dos listas. */
        $etiquetas = [
            'por_cerrar'           => 'pasó la hora',
            'sin_adelanto_vencido' => 'sin adelanto',
            'web_por_abonar'       => 'pedir abono de la 1.ª noche',
            'manana_sin_recordar'  => 'llega mañana sin recordatorio',
            'seguimientos_hoy'     => 'seguimiento de hoy',
        ];
        $idsPorLista = [];
        foreach ($def as $clave => $d) {
            $idsPorLista[$clave] = (clone $d['query'])->pluck('id')->all();
        }

        $salida = [];
        $vistos = [];
        foreach ($def as $clave => $d) {
            $propios = array_values(array_diff($idsPorLista[$clave], $vistos));
            if ($propios === []) {
                continue;
            }
            $vistos = array_merge($vistos, $propios);

            $reservas = $d['query']->whereIn('id', $propios)->limit($porLista)->get();
            foreach ($reservas as $r) {
                // Cuánto pedir: la primera noche (la web le dijo lo mismo al huésped).
                if ($clave === 'web_por_abonar' || in_array($r->id, $idsPorLista['web_por_abonar'], true)) {
                    $r->pedir = \App\Support\AdelantoWeb::primeraNoche($r);
                }
                $r->tambien = collect($idsPorLista)
                    ->filter(fn ($ids, $otra) => $otra !== $clave && in_array($r->id, $ids, true))
                    ->keys()->map(fn ($otra) => $etiquetas[$otra])->values()->all();
            }

            $salida[$clave] = [
                'titulo'   => $d['titulo'],
                'color'    => $d['color'],
                'ayuda'    => $d['ayuda'],
                'tab'      => $d['tab'],
                'total'    => count($propios),
                'reservas' => $reservas,
            ];
        }

        return $salida;
    }

    /* ── Filtros compartidos por las pestañas ──────────────────── */

    /** Búsqueda por nombre, documento o teléfono (tolerante al formato). */
    public function aplicarBusqueda(Builder $query, ?string $texto): Builder
    {
        $texto = trim((string) $texto);
        if ($texto === '') {
            return $query;
        }

        $digitos = preg_replace('/\D+/', '', $texto);
        $codigo  = \App\Support\CodigoReserva::pareceCodigo($texto)
            ? \App\Support\CodigoReserva::normalizar($texto)
            : null;

        return $query->where(function (Builder $q) use ($texto, $digitos, $codigo) {
            $q->where('nombre_huesped', 'like', '%' . $texto . '%');

            if ($codigo) {
                $q->orWhere('codigo', $codigo);
            }

            if ($digitos !== '') {
                $q->orWhere('documento_huesped', 'like', '%' . $digitos . '%')
                  ->orWhereRaw(
                      "REPLACE(REPLACE(REPLACE(REPLACE(IFNULL(telefono_huesped,''),' ',''),'-',''),'+',''),'(','') LIKE ?",
                      ['%' . $digitos . '%']
                  );
            }
        });
    }

    /** Horas que faltan (negativo: ya pasó) para la llegada de la reserva. */
    public function horasHastaLlegada(Reserva $reserva): float
    {
        return round($this->ahora()->diffInMinutes($reserva->llegada_at, false) / 60, 1);
    }

    public function whatsappUrl(Reserva $reserva, string $mensaje): ?string
    {
        $numero = Telefono::paraWhatsapp(Telefono::normalizar($reserva->telefono_huesped));
        return $numero ? 'https://wa.me/' . $numero . '?text=' . rawurlencode($mensaje) : null;
    }
}

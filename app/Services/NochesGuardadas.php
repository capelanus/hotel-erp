<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\Estancia;
use App\Models\Historial;
use App\Models\NocheGuardada;
use App\Models\Pago;
use App\Models\Reserva;
use App\Models\Usuario;
use App\Support\Nombre;
use App\Support\Telefono;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Único punto donde nacen, se usan, se anulan o se vencen las noches
 * guardadas. Igual que ReservaLifecycle con los estados de reserva: si el
 * saldo de un huésped cambia, pasa por aquí y queda en el historial.
 *
 * Regla de plata: el dinero de una noche guardada ya entró a caja el día que
 * se cobró. Al usarla NO vuelve a entrar: se crea un Pago de tipo
 * noche_guardada, que suma en la cuenta del huésped y en monto_cancelado pero
 * está excluido del scope 'caja', así que no aparece en turno ni en reportes.
 */
class NochesGuardadas
{
    private const EMPRESA = 1;

    /* ── Crear ──────────────────────────────────────────────────── */

    /**
     * @param  array{nombre_huesped:string,telefono_huesped?:?string,documento_huesped?:?string,
     *               noches?:int,monto:float|string,motivo:string,cliente_id?:?int,
     *               estancia_origen_id?:?int,reserva_origen_id?:?int,dias_validez?:?int,
     *               vence_at?:string|Carbon|null}  $datos
     */
    public function crear(array $datos, ?Usuario $usuario = null): NocheGuardada
    {
        $usuario ??= Auth::user();

        $noche = new NocheGuardada([
            'empresa_id'         => self::EMPRESA,
            'cliente_id'         => $datos['cliente_id'] ?? null,
            'nombre_huesped'     => trim($datos['nombre_huesped']),
            'telefono_huesped'   => isset($datos['telefono_huesped']) ? Telefono::normalizar($datos['telefono_huesped']) : null,
            'documento_huesped'  => $datos['documento_huesped'] ?? null,
            'noches'             => max(1, (int) ($datos['noches'] ?? 1)),
            'monto'              => round((float) $datos['monto'], 2),
            'motivo'             => trim($datos['motivo']),
            'metodo_pago_origen' => $this->metodoValido($datos['metodo_pago_origen'] ?? null),
            'estancia_origen_id' => $datos['estancia_origen_id'] ?? null,
            'reserva_origen_id'  => $datos['reserva_origen_id'] ?? null,
            'creada_por_id'      => $usuario?->id,
            'vence_at'           => $this->vencimiento($datos),
            'estado'             => NocheGuardada::DISPONIBLE,
        ]);

        $noche->save();

        Historial::log(
            'noche_guardada_crear',
            $noche->nombre_huesped . ' — ' . $noche->noches . ' noche(s) · S/ '
                . number_format((float) $noche->monto, 2) . ' · vence '
                . $noche->vence_at->format('d/m/Y'),
            'NocheGuardada',
            $noche->id
        );

        return $noche;
    }

    /**
     * El huésped se va antes de lo pagado y se le guarda lo que no usó.
     * Hereda nombre, documento y teléfono del cliente de la estancia para
     * que después se le pueda encontrar en el check-in.
     */
    public function crearDesdeEstancia(
        Estancia $estancia,
        int $noches,
        float $monto,
        string $motivo,
        ?int $diasValidez = null,
        ?Usuario $usuario = null
    ): NocheGuardada {
        $cliente = $estancia->cliente;

        return $this->crear([
            'cliente_id'         => $cliente?->id,
            'nombre_huesped'     => $cliente?->nombre ?: 'Huésped hab. ' . ($estancia->habitacion?->numero ?? $estancia->habitacion_id),
            'telefono_huesped'   => $cliente?->telefono ?: $cliente?->whatsapp,
            'documento_huesped'  => $cliente?->numero_documento,
            'noches'             => $noches,
            'monto'              => $monto,
            'motivo'             => $motivo,
            'metodo_pago_origen' => $estancia->metodo_pago,
            'estancia_origen_id' => $estancia->id,
            'dias_validez'       => $diasValidez,
        ], $usuario);
    }

    /**
     * pagos_estancia.metodo_pago es un enum en la base: cualquier otro valor
     * lo trunca y revienta el insert. Si no sabemos cómo pagó, efectivo.
     */
    private function metodoValido(?string $metodo): string
    {
        return in_array($metodo, ['efectivo', 'yape_plin', 'pos', 'transferencia'], true)
            ? $metodo
            : 'efectivo';
    }

    /** Vencimiento pedido, recortado al tope de 45 días y nunca en el pasado. */
    private function vencimiento(array $datos): Carbon
    {
        $hoy  = Carbon::today('America/Lima');
        $tope = $hoy->copy()->addDays(NocheGuardada::DIAS_MAXIMOS);

        if (! empty($datos['vence_at'])) {
            $fecha = $datos['vence_at'] instanceof Carbon
                ? $datos['vence_at']->copy()->startOfDay()
                : Carbon::parse($datos['vence_at'], 'America/Lima')->startOfDay();
        } else {
            $dias  = (int) ($datos['dias_validez'] ?? NocheGuardada::DIAS_MAXIMOS);
            $fecha = $hoy->copy()->addDays(max(1, $dias));
        }

        if ($fecha->gt($tope)) {
            $fecha = $tope;
        }

        return $fecha->lt($hoy) ? $hoy : $fecha;
    }

    /* ── Usar ───────────────────────────────────────────────────── */

    /**
     * Aplica la noche guardada a una estancia. Crea el pago que la acredita
     * (fuera de caja) y deja el crédito cerrado para que no se use dos veces.
     *
     * @throws RuntimeException si ya se usó, se anuló o se le pasó la fecha.
     */
    public function usar(NocheGuardada $noche, Estancia $estancia, ?Usuario $usuario = null): NocheGuardada
    {
        $usuario ??= Auth::user();

        return DB::transaction(function () use ($noche, $estancia, $usuario) {
            // Bloqueo de fila: dos recepcionistas no pueden canjearla a la vez.
            $fresca = NocheGuardada::whereKey($noche->id)->lockForUpdate()->first();

            if (! $fresca) {
                throw new RuntimeException('La noche guardada ya no existe.');
            }
            if ($fresca->estado !== NocheGuardada::DISPONIBLE) {
                throw new RuntimeException('Esa noche guardada ya está ' . mb_strtolower($fresca->estadoLabel()) . '.');
            }
            if ($fresca->caducada()) {
                throw new RuntimeException('Esa noche guardada venció el ' . $fresca->vence_at->format('d/m/Y') . '.');
            }

            $pago = null;

            if ((float) $fresca->monto > 0) {
                $pago = Pago::create([
                    'estancia_id'      => $estancia->id,
                    'recepcionista_id' => $usuario?->id,
                    'metodo_pago'      => $this->metodoValido($fresca->metodo_pago_origen),
                    'monto'            => $fresca->monto,
                    'tipo'             => Pago::TIPO_NOCHE_GUARDADA,
                ]);
                $estancia->recalcularTotalPagado();
            }

            $fresca->update([
                'estado'               => NocheGuardada::USADA,
                'usada_en_estancia_id' => $estancia->id,
                'pago_id'              => $pago?->id,
                'usada_por_id'         => $usuario?->id,
                'usada_at'             => now(),
            ]);

            Historial::log(
                'noche_guardada_usar',
                $fresca->nombre_huesped . ' — S/ ' . number_format((float) $fresca->monto, 2)
                    . ' aplicados a la estancia #' . $estancia->id
                    . ' (hab. ' . ($estancia->habitacion?->numero ?? $estancia->habitacion_id) . ')',
                'NocheGuardada',
                $fresca->id
            );

            return $fresca;
        });
    }

    /* ── Cerrar sin usar ────────────────────────────────────────── */

    /** El hotel y el huésped acuerdan dejarla sin efecto (devolución, error, etc.). */
    public function anular(NocheGuardada $noche, string $motivo, ?Usuario $usuario = null): NocheGuardada
    {
        $usuario ??= Auth::user();

        if ($noche->estado === NocheGuardada::USADA) {
            throw new RuntimeException('No se puede anular una noche que ya se usó.');
        }

        $noche->update([
            'estado'        => NocheGuardada::ANULADA,
            'cierre_motivo' => trim($motivo),
            'usada_por_id'  => $usuario?->id,
            'usada_at'      => now(),
        ]);

        Historial::log(
            'noche_guardada_anular',
            $noche->nombre_huesped . ' — S/ ' . number_format((float) $noche->monto, 2) . ' · ' . trim($motivo),
            'NocheGuardada',
            $noche->id
        );

        return $noche;
    }

    /**
     * Marca como vencidas las que pasaron su fecha. Corre todos los días.
     * No borra nada: el registro queda con su monto para poder auditarlo.
     *
     * @return int cuántas se vencieron
     */
    public function expirarVencidas(?Carbon $hoy = null): int
    {
        $hoy = ($hoy ?? Carbon::today('America/Lima'))->copy()->startOfDay();

        $vencidas = NocheGuardada::where('empresa_id', self::EMPRESA)
            ->disponibles()
            ->whereDate('vence_at', '<', $hoy->toDateString())
            ->get();

        foreach ($vencidas as $noche) {
            $noche->update([
                'estado'        => NocheGuardada::VENCIDA,
                'cierre_motivo' => 'Vencida automáticamente el ' . $hoy->format('d/m/Y'),
                'usada_at'      => now(),
            ]);

            Historial::log(
                'noche_guardada_vencer',
                $noche->nombre_huesped . ' — S/ ' . number_format((float) $noche->monto, 2)
                    . ' · venció el ' . $noche->vence_at->format('d/m/Y'),
                'NocheGuardada',
                $noche->id
            );
        }

        return $vencidas->count();
    }

    /* ── Consultas ──────────────────────────────────────────────── */

    private function base(): Builder
    {
        return NocheGuardada::where('empresa_id', self::EMPRESA)
            ->with(['cliente', 'estanciaOrigen.habitacion', 'reservaOrigen', 'usadaEnEstancia.habitacion', 'creadaPor', 'usadaPor']);
    }

    /**
     * Créditos vigentes de un huésped. Busca por documento (exacto), por
     * teléfono (exacto, en E.164) y por nombre (tokens, como el matcher de
     * reservas): recepción teclea el documento mal con más frecuencia de la
     * que uno querría.
     */
    public function paraHuesped(?string $documento, ?string $telefono = null, ?string $nombre = null): Collection
    {
        $documento = $documento ? trim($documento) : null;
        $telefono  = $telefono ? Telefono::normalizar($telefono) : null;
        $nombre    = $nombre ? trim($nombre) : null;

        if (! $documento && ! $telefono && ! $nombre) {
            return collect();
        }

        $candidatas = $this->base()
            ->disponibles()
            ->whereDate('vence_at', '>=', Carbon::today('America/Lima')->toDateString())
            ->where(function ($q) use ($documento, $telefono, $nombre) {
                if ($documento) {
                    $q->orWhere('documento_huesped', $documento);
                }
                if ($telefono) {
                    $q->orWhere('telefono_huesped', $telefono);
                }
                if ($nombre) {
                    // Primer token: filtro grueso en SQL, el fino va en PHP.
                    $primero = Nombre::tokens($nombre)[0] ?? null;
                    if ($primero && mb_strlen($primero) >= 3) {
                        $q->orWhere('nombre_huesped', 'like', '%' . $primero . '%');
                    }
                }
            })
            ->orderBy('vence_at')
            ->get();

        return $candidatas->filter(function (NocheGuardada $n) use ($documento, $telefono, $nombre) {
            if ($documento && $n->documento_huesped === $documento) {
                return true;
            }
            if ($telefono && $n->telefono_huesped === $telefono) {
                return true;
            }

            return $nombre && Nombre::coinciden($n->nombre_huesped, $nombre);
        })->values();
    }

    /** @return array<string,int|float> */
    public function contadores(): array
    {
        $hoy = Carbon::today('America/Lima');

        $disponibles = NocheGuardada::where('empresa_id', self::EMPRESA)->disponibles()
            ->whereDate('vence_at', '>=', $hoy->toDateString());

        return [
            'disponibles'      => (clone $disponibles)->count(),
            'monto_disponible' => (float) (clone $disponibles)->sum('monto'),
            'por_vencer'       => (clone $disponibles)->whereDate('vence_at', '<=', $hoy->copy()->addDays(NocheGuardada::DIAS_AVISO)->toDateString())->count(),
            'usadas'           => NocheGuardada::where('empresa_id', self::EMPRESA)->where('estado', NocheGuardada::USADA)->count(),
            'vencidas'         => NocheGuardada::where('empresa_id', self::EMPRESA)->where('estado', NocheGuardada::VENCIDA)->count(),
            'monto_vencido'    => (float) NocheGuardada::where('empresa_id', self::EMPRESA)->where('estado', NocheGuardada::VENCIDA)->sum('monto'),
        ];
    }

    /** Listado para la sección, filtrado por pestaña y búsqueda. */
    public function listado(string $tab = 'disponibles', ?string $busqueda = null): Builder
    {
        $hoy   = Carbon::today('America/Lima')->toDateString();
        $query = $this->base();

        match ($tab) {
            'por_vencer' => $query->disponibles()
                ->whereDate('vence_at', '>=', $hoy)
                ->whereDate('vence_at', '<=', Carbon::today('America/Lima')->addDays(NocheGuardada::DIAS_AVISO)->toDateString())
                ->orderBy('vence_at'),
            'usadas'   => $query->where('estado', NocheGuardada::USADA)->latest('usada_at'),
            'cerradas' => $query->whereIn('estado', [NocheGuardada::VENCIDA, NocheGuardada::ANULADA])->latest('usada_at'),
            'todas'    => $query->latest('id'),
            default    => $query->disponibles()->whereDate('vence_at', '>=', $hoy)->orderBy('vence_at'),
        };

        if ($busqueda = trim((string) $busqueda)) {
            $query->where(function ($q) use ($busqueda) {
                $q->where('nombre_huesped', 'like', '%' . $busqueda . '%')
                  ->orWhere('documento_huesped', 'like', '%' . $busqueda . '%')
                  ->orWhere('motivo', 'like', '%' . $busqueda . '%');

                if ($tel = Telefono::sufijo($busqueda)) {
                    $q->orWhere('telefono_huesped', 'like', '%' . $tel . '%');
                }
            });
        }

        return $query;
    }

    /**
     * Migra una reserva fantasma (la que recepción puso en 2030 para no
     * perder la noche) a un crédito de verdad. La reserva se cancela sin
     * cargo y su abono queda apuntado al crédito, no a una estancia futura
     * que nunca va a existir.
     */
    public function desdeReservaFantasma(Reserva $reserva, int $diasValidez, ?Usuario $usuario = null): NocheGuardada
    {
        $usuario ??= Auth::user();

        return DB::transaction(function () use ($reserva, $diasValidez, $usuario) {
            $cliente = Cliente::where('empresa_id', self::EMPRESA)
                ->where('nombre', $reserva->nombre_huesped)
                ->first();

            $noche = $this->crear([
                'cliente_id'        => $cliente?->id,
                'nombre_huesped'    => $reserva->nombre_huesped,
                'telefono_huesped'  => $reserva->telefono_huesped,
                'documento_huesped' => $cliente?->numero_documento,
                'noches'            => max(1, (int) $reserva->noches),
                'monto'             => (float) ($reserva->total_abonado ?: $reserva->total),
                'motivo'            => $this->motivoDesdeReserva($reserva),
                // Con qué pagó el adelanto: así el canje sale con el mismo método.
                'metodo_pago_origen'=> $reserva->abonos->first()?->metodo_pago,
                'reserva_origen_id' => $reserva->id,
                'dias_validez'      => $diasValidez,
            ], $usuario);

            app(ReservaLifecycle::class)->convertirEnNocheGuardada(
                $reserva,
                $noche->id,
                $usuario,
                'Convertida en noche guardada #' . $noche->id . ' (vence ' . $noche->vence_at->format('d/m/Y') . ')'
            );

            return $noche;
        });
    }

    private function motivoDesdeReserva(Reserva $reserva): string
    {
        $nota = trim((string) $reserva->notas_huesped);
        $base = 'Noche guardada (migrada de la reserva #' . $reserva->id . ')';

        return $nota === '' ? $base : $base . ': ' . mb_substr($nota, 0, 180);
    }
}

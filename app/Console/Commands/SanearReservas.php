<?php

namespace App\Console\Commands;

use App\Enums\EstadoReserva;
use App\Models\Estancia;
use App\Models\Reserva;
use App\Services\ReservaCoincidencias;
use App\Services\ReservaLifecycle;
use App\Support\Nombre;
use App\Support\Telefono;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Saneamiento de reservas históricas. Por defecto solo simula y deja un CSV
 * con cada cambio propuesto en storage/app/saneamiento/. Con --aplicar
 * ejecuta los cambios (exige un backup de menos de 24 h hecho con db:backup).
 *
 *  1. Vencidas con una estancia que calce (DNI / nombre / teléfono, ±2 días)
 *     → «llego» y se vinculan.
 *  2. Vencidas sin estancia que calce → «no_show».
 *  3. Llegadas con año >= 2028 → solo se listan.
 *  4. Duplicados entre reservas activas → solo se listan.
 *  5. Teléfonos que no están en E.164 → se normalizan.
 */
class SanearReservas extends Command
{
    protected $signature = 'reservas:sanear
        {--aplicar : Ejecuta los cambios (por defecto solo simula)}
        {--sin-backup : No exigir backup reciente (solo para pruebas)}
        {--dias-margen=2 : Días de tolerancia entre llegada de la reserva y check-in real}';

    protected $description = 'Cierra reservas vencidas (vincula o no-show), lista fechas absurdas y duplicados, normaliza teléfonos';

    private const ANIO_SOSPECHOSO = 2028;

    /** @var array<int, array<string, mixed>> */
    private array $filas = [];

    public function handle(ReservaLifecycle $lifecycle, ReservaCoincidencias $coincidencias): int
    {
        $aplicar = (bool) $this->option('aplicar');
        $margen  = max(0, (int) $this->option('dias-margen'));
        $hoy     = Carbon::today('America/Lima');

        if ($aplicar && ! $this->option('sin-backup') && ! DbBackup::ultimoReciente(24)) {
            $this->error('No hay un backup de las últimas 24 h. Ejecuta primero: php artisan db:backup');
            return self::FAILURE;
        }

        $this->info($aplicar ? 'MODO APLICAR — se van a escribir cambios.' : 'Simulación (dry-run): no se cambia nada.');

        $activas = Reserva::where('empresa_id', 1)->activas()->with('abonos')->orderBy('fecha_llegada')->get();

        /* 1 y 2 — vencidas.
           Se incluyen las que ya están en no_show: el job nocturno pudo
           haberlas cerrado antes de este saneamiento, y si tenían un
           check-in hecho a mano hay que rescatarlas (no_show → llego). */
        $candidatas = Reserva::where('empresa_id', 1)
            ->whereIn('estado', array_merge(EstadoReserva::activos(), [EstadoReserva::NoShow->value]))
            ->whereDate('fecha_llegada', '<', $hoy->toDateString())
            ->whereYear('fecha_llegada', '<', self::ANIO_SOSPECHOSO)
            ->with('abonos')
            ->orderBy('fecha_llegada')->orderBy('id')
            ->get();

        foreach ($candidatas as $r) {
            $estancia = $this->estanciaQueCalza($r, $margen);

            if ($estancia) {
                $detalle = sprintf('Estancia #%d · %s · hab. %s · check-in %s', $estancia->id,
                    $estancia->cliente?->nombre ?? '—', $estancia->habitacion?->numero ?? '—', $estancia->checkin_fecha->format('d/m/Y'));
                $accion = $r->estadoEnum() === EstadoReserva::NoShow ? 'rescatar_no_show' : 'vincular_llego';
                $this->registrar($r, $accion, $detalle, $estancia->id, $aplicar, function () use ($lifecycle, $r, $estancia) {
                    $lifecycle->vincularHistorico($r, $estancia, 'Saneamiento: check-in hecho a mano en su momento');
                });
                continue;
            }

            if ($r->esActiva()) {
                $this->registrar($r, 'no_show', 'Sin check-in que calce en ±' . $margen . ' días', null, $aplicar, function () use ($lifecycle, $r) {
                    $lifecycle->marcarNoShow($r, null, 'Saneamiento: vencida sin check-in');
                });
            } else {
                // Ya estaba en no_show y sigue sin check-in: se deja constancia.
                $this->registrar($r, 'no_show_ok', 'Ya cerrada como no-show y sin check-in que calce en ±' . $margen . ' días', null, false);
            }
        }

        // 3 — fechas absurdas (solo listar)
        foreach ($activas->filter(fn (Reserva $r) => $r->fecha_llegada->year >= self::ANIO_SOSPECHOSO) as $r) {
            $this->registrar($r, 'revisar_fecha', 'Llegada en ' . $r->fecha_llegada->format('d/m/Y') . ' — corregir a mano', null, false);
        }

        // 4 — duplicados entre activas (solo listar)
        $vistos = [];
        foreach ($activas as $r) {
            $dups = $coincidencias->duplicados($r->documento_huesped, $r->telefono_huesped, $r->nombre_huesped, $r->fecha_llegada, (int) $r->noches, $r->id);
            foreach ($dups as $d) {
                $clave = min($r->id, $d->id) . '-' . max($r->id, $d->id);
                if (isset($vistos[$clave])) {
                    continue;
                }
                $vistos[$clave] = true;
                $this->registrar($r, 'duplicado', sprintf('Coincide con #%d %s (%s, %d noches, %s)', $d->id, $d->nombre_huesped,
                    $d->fecha_llegada->format('d/m/Y'), $d->noches, $d->estadoEnum()->label()), null, false);
            }
        }

        // 5 — teléfonos (activas y candidatas: las que el job ya cerró también valen)
        foreach ($activas->concat($candidatas)->unique('id') as $r) {
            $norm = Telefono::normalizar($r->telefono_huesped);
            if ($r->telefono_huesped && Telefono::esValido($norm) && $norm !== $r->telefono_huesped) {
                $this->registrar($r, 'normalizar_telefono', "{$r->telefono_huesped} → {$norm}", null, $aplicar, function () use ($r, $norm) {
                    $r->update(['telefono_huesped' => $norm]);
                });
            }
        }

        $ruta = $this->escribirCsv();
        $this->tabla();
        $this->info('CSV: ' . $ruta);

        return self::SUCCESS;
    }

    private function estanciaQueCalza(Reserva $r, int $margen): ?Estancia
    {
        $desde = $r->fecha_llegada->copy()->subDays($margen)->toDateString();
        $hasta = $r->fecha_llegada->copy()->addDays($margen)->toDateString();

        $candidatas = Estancia::where('empresa_id', 1)
            ->whereNull('reserva_id')
            ->whereBetween('checkin_fecha', [$desde, $hasta])
            ->with(['cliente', 'habitacion'])
            ->get();

        $doc = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '', (string) $r->documento_huesped));
        $suf = Telefono::sufijo($r->telefono_huesped);

        $mejor = null;
        $mejorPuntaje = 0;
        foreach ($candidatas as $e) {
            $c = $e->cliente;
            if (! $c) {
                continue;
            }
            $p = 0;
            if ($doc !== '' && strtoupper(preg_replace('/[^A-Za-z0-9]+/', '', (string) $c->numero_documento)) === $doc) {
                $p = 4;
            } elseif (Nombre::normalizar($c->nombre) === Nombre::normalizar($r->nombre_huesped)) {
                $p = 3;
            } elseif ($suf && (Telefono::sufijo($c->telefono) === $suf || Telefono::sufijo($c->whatsapp) === $suf)) {
                $p = 2;
            } elseif (Nombre::coinciden($c->nombre, $r->nombre_huesped)) {
                $p = 1;
            }
            if ($p === 0) {
                continue;
            }
            $distancia = abs($e->checkin_fecha->diffInDays($r->fecha_llegada, false));
            $puntaje   = $p * 10 - $distancia;
            if ($puntaje > $mejorPuntaje) {
                $mejorPuntaje = $puntaje;
                $mejor        = $e;
            }
        }

        return $mejor;
    }

    private function registrar(Reserva $r, string $accion, string $detalle, ?int $estanciaId, bool $aplicar, ?\Closure $cambio = null): void
    {
        $aplicado = false;
        if ($aplicar && $cambio) {
            try {
                $cambio();
                $aplicado = true;
            } catch (\Throwable $e) {
                $detalle .= ' · ERROR: ' . $e->getMessage();
            }
        }
        $this->filas[] = [
            'reserva_id'    => $r->id,
            'huesped'       => $r->nombre_huesped,
            'llegada'       => $r->fecha_llegada->format('Y-m-d'),
            'noches'        => $r->noches,
            'estado_actual' => $r->getOriginal('estado') ?: $r->estado,
            'accion'        => $accion,
            'detalle'       => $detalle,
            'estancia_id'   => $estanciaId,
            'aplicado'      => $aplicado ? 'si' : 'no',
        ];
    }

    private function escribirCsv(): string
    {
        Storage::disk('local')->makeDirectory('saneamiento');
        $ruta = Storage::disk('local')->path('saneamiento/reservas_' . now()->format('Ymd_His') . '.csv');
        $fh   = fopen($ruta, 'w');
        fputcsv($fh, ['reserva_id', 'huesped', 'llegada', 'noches', 'estado_actual', 'accion', 'detalle', 'estancia_id', 'aplicado']);
        foreach ($this->filas as $fila) {
            fputcsv($fh, $fila);
        }
        fclose($fh);
        return $ruta;
    }

    private function tabla(): void
    {
        if (! $this->filas) {
            $this->info('Nada que sanear.');
            return;
        }
        $resumen = collect($this->filas)->groupBy('accion')->map->count();
        $this->table(['acción', 'reservas'], $resumen->map(fn ($n, $a) => [$a, $n])->values()->all());
        $this->table(
            ['#', 'huésped', 'llegada', 'estado', 'acción', 'detalle', 'aplicado'],
            collect($this->filas)->map(fn ($f) => [
                $f['reserva_id'], mb_substr($f['huesped'], 0, 28), $f['llegada'], $f['estado_actual'],
                $f['accion'], mb_substr($f['detalle'], 0, 60), $f['aplicado'],
            ])->all()
        );
    }
}

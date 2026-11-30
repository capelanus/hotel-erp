<?php

namespace App\Console\Commands;

use App\Models\NocheGuardada;
use App\Models\Reserva;
use App\Services\NochesGuardadas;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Recepción no tenía dónde anotar una noche que el huésped pagó y no usó, así
 * que la guardaba como una "reserva" con llegada en 2030 para que nadie la
 * borrara. Eso dejaba el dinero sin fecha límite, sin dueño claro y bloqueando
 * cupo en una fecha imposible.
 *
 * Este comando las convierte en noches guardadas de verdad. Por defecto solo
 * simula; con --aplicar ejecuta y exige un backup de menos de 24 h.
 */
class MigrarReservasANochesGuardadas extends Command
{
    protected $signature = 'noches:migrar-reservas
        {--aplicar : Ejecuta la migración (por defecto solo simula)}
        {--sin-backup : No exigir backup reciente (solo para pruebas)}
        {--anio=2028 : Año a partir del cual una llegada se considera una noche guardada disfrazada}
        {--reserva=* : Migrar solo estas reservas por id}
        {--gracia=14 : Días desde hoy si los 45 días desde su creación ya pasaron}';

    protected $description = 'Convierte las reservas con fecha imposible (2030 y similares) en noches guardadas con vencimiento real';

    public function handle(NochesGuardadas $servicio): int
    {
        $aplicar = (bool) $this->option('aplicar');
        $anio    = (int) $this->option('anio');
        $gracia  = max(1, (int) $this->option('gracia'));
        $ids     = array_filter((array) $this->option('reserva'));
        $hoy     = Carbon::today('America/Lima');

        if ($aplicar && ! $this->option('sin-backup') && ! DbBackup::ultimoReciente(24)) {
            $this->error('No hay un backup de las últimas 24 h. Ejecuta primero: php artisan db:backup');
            return self::FAILURE;
        }

        $query = Reserva::where('empresa_id', 1)
            ->with('abonos')
            ->activas()
            ->whereYear('fecha_llegada', '>=', $anio);

        if ($ids) {
            // Con --reserva se migra lo que diga el usuario, sin filtro de año:
            // puede haber casos con fecha plausible pero que son créditos.
            $query = Reserva::where('empresa_id', 1)->with('abonos')->activas()->whereIn('id', $ids);
        }

        $candidatas = $query->orderBy('id')->get();

        if ($candidatas->isEmpty()) {
            $this->info('No hay reservas con fecha imposible pendientes de migrar.');
            return self::SUCCESS;
        }

        $filas = [];
        foreach ($candidatas as $r) {
            $filas[] = [
                $r->id,
                $r->nombre_huesped,
                $r->fecha_llegada->format('d/m/Y'),
                (int) $r->noches,
                'S/ ' . number_format((float) $r->total_abonado, 2),
                $this->vencimiento($r, $gracia, $hoy)->format('d/m/Y'),
                $this->dias($r, $gracia, $hoy) . ' d',
            ];
        }

        $this->table(['#', 'Huésped', 'Llegada falsa', 'Noches', 'Abonado', 'Vencería', 'Vigencia'], $filas);

        $sinPlata = $candidatas->filter(fn (Reserva $r) => (float) $r->total_abonado <= 0);
        if ($sinPlata->isNotEmpty()) {
            $this->warn('Sin dinero cobrado (se migran con monto 0, revísalas a mano): #'
                . $sinPlata->pluck('id')->join(', #'));
        }

        if (! $aplicar) {
            $this->newLine();
            $this->warn('Simulación. Nada se cambió. Ejecuta con --aplicar para migrar.');
            return self::SUCCESS;
        }

        $n = 0;
        foreach ($candidatas as $r) {
            $dias  = $this->dias($r, $gracia, $hoy);
            $noche = $servicio->desdeReservaFantasma($r, $dias);
            $this->line(sprintf(
                '  Reserva #%d → noche guardada #%d · S/ %s · vence %s',
                $r->id,
                $noche->id,
                number_format((float) $noche->monto, 2),
                $noche->vence_at->format('d/m/Y')
            ));
            $n++;
        }

        $this->info("{$n} reserva(s) migradas a noches guardadas.");
        $this->line('Revísalas en /noches-guardadas y avísale a los huéspedes que caducan pronto.');

        return self::SUCCESS;
    }

    /**
     * Los 45 días corren desde que se le guardó la noche, no desde hoy: no
     * sería justo regalarle 45 días nuevos a un crédito de hace dos meses.
     * Si ese plazo ya se agotó, se da una ventana de gracia para poder
     * contactar al huésped en lugar de vencerlo el mismo día de la migración.
     */
    private function vencimiento(Reserva $r, int $gracia, Carbon $hoy): Carbon
    {
        $desdeCreacion = ($r->created_at ? $r->created_at->copy() : $hoy->copy())
            ->startOfDay()->addDays(NocheGuardada::DIAS_MAXIMOS);

        return $desdeCreacion->lt($hoy->copy()->addDays($gracia))
            ? $hoy->copy()->addDays($gracia)
            : $desdeCreacion;
    }

    private function dias(Reserva $r, int $gracia, Carbon $hoy): int
    {
        return max(1, (int) $hoy->diffInDays($this->vencimiento($r, $gracia, $hoy)));
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Reserva;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Borra los datos personales de las reservas pasado el plazo publicado en la
 * politica de privacidad (config reservas.purga_dias) desde el fin de la
 * estancia (o de la cancelación). Ley 29733 art. 8 y D.S. 016-2024-JUS art. 31.2:
 * los datos se conservan solo el tiempo necesario para la finalidad.
 *
 * NO borra la fila: la reserva se conserva sin datos personales para que
 * cuadren los ingresos y la ocupación. Lo que desaparece es todo lo que
 * identifica a una persona.
 */
class PurgarReservas extends Command
{
    protected $signature = 'reservas:purgar {--dias= : Días a conservar; por defecto, reservas.purga_dias} {--seco : Solo informa, no toca nada}';
    protected $description = 'Anonimiza las reservas cuya estancia terminó hace más de N días';

    /** Marca de la fila ya anonimizada (nombre_huesped es NOT NULL). */
    private const ANONIMO = 'Huésped anonimizado';

    /** Campos con datos personales que se vacían. */
    private const PERSONALES = [
        'nombre_huesped', 'telefono_huesped', 'email_huesped',
        'documento_huesped', 'notas_huesped',
    ];

    public function handle(): int
    {
        $dias  = (int) ($this->option('dias') ?: config('reservas.purga_dias'));
        $seco  = (bool) $this->option('seco');
        $corte = Carbon::now('America/Lima')->subDays($dias)->startOfDay();

        /* El plazo corre desde que acaba la relación: para una reserva
           cancelada, desde cancelada_at (la estancia nunca ocurrió y su fecha
           teórica puede estar en el futuro); para el resto, desde el fin de la
           estancia, que es fecha_llegada + noches. Es literalmente lo que
           promete /privacidad/. Se excluyen las ya anonimizadas: si no, el
           barrido nocturno las reescribiría cada noche. */
        $q = Reserva::whereNotNull('nombre_huesped')
            ->where('nombre_huesped', '!=', self::ANONIMO)
            ->whereRaw(
                'COALESCE(DATE(cancelada_at), DATE_ADD(fecha_llegada, INTERVAL noches DAY)) < ?',
                [$corte->toDateString()]
            );

        $total = (clone $q)->count();

        if ($seco) {
            $this->info("Simulación · corte: {$corte->toDateString()} · reservas a anonimizar: {$total}");
            return self::SUCCESS;
        }

        if ($total === 0) {
            $this->info('Nada que purgar.');
            return self::SUCCESS;
        }

        $vacios = array_fill_keys(self::PERSONALES, null);
        $vacios['nombre_huesped'] = self::ANONIMO;   // NOT NULL en el esquema

        $n = DB::transaction(fn () => $q->update($vacios));

        $this->info("Anonimizadas {$n} reservas con estancia terminada antes de {$corte->toDateString()}.");

        return self::SUCCESS;
    }
}

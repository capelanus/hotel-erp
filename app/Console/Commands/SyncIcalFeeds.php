<?php

namespace App\Console\Commands;

use App\Models\IcalBloqueo;
use App\Models\IcalFeed;
use App\Models\Notificacion;
use App\Services\IcalReservas;
use App\Services\IcsParser;
use App\Services\TarifarioService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class SyncIcalFeeds extends Command
{
    protected $signature = 'ical:sync {tipo? : Sincronizar solo el feed de este tipo}';

    protected $description = 'Descarga y aplica los calendarios iCal externos (Booking.com, etc.) por tipo de habitacion';

    /** Sin sincronizar bien durante más de esto, se avisa en la campana. */
    private const HORAS_ALERTA = 1;

    public function __construct(
        private IcalReservas $reservas,
        private TarifarioService $tarifario,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $feeds = IcalFeed::where('activo', true)
            ->when($this->argument('tipo'), fn ($q, $tipo) => $q->where('tipo', $tipo))
            ->get();

        if ($feeds->isEmpty()) {
            $this->info('No hay feeds activos para sincronizar.');

            return self::SUCCESS;
        }

        foreach ($feeds as $feed) {
            $this->sincronizarUno($feed);
            $this->avisarSiDesactualizado($feed->fresh());
        }

        return self::SUCCESS;
    }

    private function sincronizarUno(IcalFeed $feed): void
    {
        try {
            $respuesta = Http::timeout(15)->get($feed->url);

            if (! $respuesta->successful()) {
                throw new \RuntimeException("HTTP {$respuesta->status()}");
            }

            $eventos = IcsParser::parse($respuesta->body());

            // Un feed que devuelve 200 pero cero eventos parseables es
            // sospechoso (URL equivocada, pagina de error disfrazada de
            // 200, formato cambiado) -- no vaciamos los bloqueos ya
            // guardados por una respuesta que huele a error silencioso.
            if ($eventos === [] && ! str_contains($respuesta->body(), 'BEGIN:VCALENDAR')) {
                throw new \RuntimeException('La respuesta no parece un feed iCal valido (sin BEGIN:VCALENDAR)');
            }

            $resumen = DB::transaction(function () use ($feed, $eventos) {
                // ical_bloqueos queda como espejo literal del feed (auditoría);
                // quien bloquea disponibilidad son las reservas que salen de él.
                $feed->bloqueos()->delete();
                foreach ($eventos as $evento) {
                    IcalBloqueo::create([
                        'ical_feed_id' => $feed->id,
                        'uid'          => $evento['uid'],
                        'fecha_inicio' => $evento['inicio'],
                        'fecha_fin'    => $evento['fin'],
                    ]);
                }

                return $this->reservas->sincronizar($feed, $eventos);
            });

            $feed->update([
                'ultimo_intento_at' => now(),
                'ultima_sync_ok_at' => now(),
                'ultimo_error'      => null,
            ]);

            $this->info(sprintf(
                '[%s] OK: %d evento(s) · %d nueva(s), %d actualizada(s), %d cancelada(s)',
                $feed->tipo, count($eventos),
                $resumen['creadas'], $resumen['actualizadas'], $resumen['canceladas']
            ));
        } catch (\Throwable $e) {
            // Fallo de red/parseo: NO tocar lo ya importado. Es preferible
            // operar con el ultimo estado bueno conocido que abrir de golpe
            // disponibilidad que en realidad sigue vendida en Booking.com.
            $feed->update([
                'ultimo_intento_at' => now(),
                'ultimo_error'      => $e->getMessage(),
            ]);

            $this->error("[{$feed->tipo}] FALLO: {$e->getMessage()} (lo ya importado NO se modifico)");
        }
    }

    /** Avisa en la campana si un feed activo lleva más de una hora sin sincronizar bien. */
    private function avisarSiDesactualizado(IcalFeed $feed): void
    {
        if ($feed->ultima_sync_ok_at && $feed->ultima_sync_ok_at->gt(now()->subHours(self::HORAS_ALERTA))) {
            return;
        }

        $label = $this->tarifario->tiposMeta[$feed->tipo]['label'] ?? $feed->tipo;

        // Un aviso por feed cada 6 h: la tarea corre cada 15 minutos y no
        // queremos llenar la campana con el mismo problema.
        $yaAvisado = Notificacion::where('tipo', 'ical_error')
            ->where('mensaje', 'like', '%'.$label.'%')
            ->where('created_at', '>=', now()->subHours(6))
            ->exists();

        if ($yaAvisado) {
            return;
        }

        $desde = $feed->ultima_sync_ok_at
            ? 'última vez bien '.$feed->ultima_sync_ok_at->diffForHumans()
            : 'nunca sincronizó bien';

        Notificacion::crear('ical_error', "Calendario de {$label}: {$desde}"
            .($feed->ultimo_error ? ' · '.mb_substr($feed->ultimo_error, 0, 120) : ''));
    }
}

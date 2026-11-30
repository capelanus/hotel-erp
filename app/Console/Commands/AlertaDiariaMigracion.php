<?php

namespace App\Console\Commands;

use App\Models\MigRegistroHuesped;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Alerta diaria de vencidos (§8): una sola notificación por día, aunque haya
 * varios registros VENCIDO, para que se lea y no se filtre como ruido.
 *
 * El envío real a WhatsApp requiere una integración de mensajería saliente
 * (API de WhatsApp Business o similar) que este proyecto no tiene configurada
 * todavía — no hay credenciales para inventar una. Este comando deja la
 * alerta registrada en `mig_alerta_log` y hace un POST a
 * config('migraciones.alerta_webhook') SI está configurado; si no, solo
 * queda en el log de la aplicación para que el panel gerencial (o quien
 * revise storage/logs) la vea. Configurar MIGRACIONES_ALERTA_WEBHOOK en
 * .env cuando exista un canal real de envío.
 */
class AlertaDiariaMigracion extends Command
{
    protected $signature = 'migraciones:alerta-diaria';
    protected $description = 'Envía (o registra) la alerta diaria de registros migratorios vencidos';

    public function handle(): int
    {
        $hoy = today()->toDateString();

        $yaAlertadoHoy = DB::table('mig_alerta_log')->where('fecha', $hoy)->exists();
        if ($yaAlertadoHoy) {
            $this->info('Ya se envió la alerta de hoy.');
            return self::SUCCESS;
        }

        $vencidos = MigRegistroHuesped::where('estado', MigRegistroHuesped::ESTADO_VENCIDO)->count();
        if ($vencidos === 0) {
            $this->info('Sin registros vencidos hoy, no se envía alerta.');
            return self::SUCCESS;
        }

        $mensaje = "⚠️ Mi Hostal — {$vencidos} registro(s) de Migraciones VENCIDO(S) sin enviar al portal SIGRHE. Revisa el Panel de cumplimiento.";

        $webhook = config('migraciones.alerta_webhook');
        $enviado = false;
        if ($webhook) {
            try {
                $resp = Http::timeout(10)->post($webhook, [
                    'to'      => config('migraciones.alerta_whatsapp'),
                    'mensaje' => $mensaje,
                ]);
                $enviado = $resp->successful();
            } catch (\Throwable $e) {
                Log::warning('migraciones.alerta_webhook falló: ' . $e->getMessage());
            }
        }

        if (!$enviado) {
            Log::warning('[Migraciones] ' . $mensaje . ($webhook ? ' (webhook configurado pero falló)' : ' (sin webhook configurado — ver MIGRACIONES_ALERTA_WEBHOOK)'));
        }

        DB::table('mig_alerta_log')->insert([
            'fecha'          => $hoy,
            'vencidos_count' => $vencidos,
            'enviado_at'     => now(),
        ]);

        $this->info(($enviado ? 'Alerta enviada' : 'Alerta registrada (sin canal de envío configurado)') . ": {$vencidos} vencido(s).");

        return self::SUCCESS;
    }
}

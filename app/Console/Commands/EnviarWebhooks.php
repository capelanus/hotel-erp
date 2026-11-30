<?php

namespace App\Console\Commands;

use App\Models\WebhookEntrega;
use App\Services\Webhooks;
use Illuminate\Console\Command;

class EnviarWebhooks extends Command
{
    protected $signature = 'webhooks:enviar {--limite=25 : Cuántas entregas intentar en esta pasada}';
    protected $description = 'Entrega los webhooks pendientes a n8n, con reintentos y espera creciente';

    public function handle(Webhooks $webhooks): int
    {
        if (! $webhooks->activo()) {
            $this->info('Webhooks sin configurar (falta URL o secreto en Ajustes).');

            return self::SUCCESS;
        }

        $pendientes = WebhookEntrega::porEnviar()->limit((int) $this->option('limite'))->get();

        if ($pendientes->isEmpty()) {
            $this->info('Nada pendiente de enviar.');

            return self::SUCCESS;
        }

        $ok = $fallidos = 0;
        foreach ($pendientes as $entrega) {
            if ($webhooks->enviar($entrega)) {
                $ok++;
                $this->line("✓ {$entrega->evento} #{$entrega->id}");
                continue;
            }

            $fallidos++;
            $entrega->refresh();
            $this->warn(sprintf('✗ %s #%d · intento %d · %s · %s',
                $entrega->evento, $entrega->id, $entrega->intentos,
                $entrega->estado === WebhookEntrega::FALLIDO ? 'agotado' : 'reintenta '.$entrega->proximo_intento_at?->diffForHumans(),
                mb_substr((string) $entrega->ultimo_error, 0, 80)
            ));
        }

        $this->info("Entregados {$ok}, con problema {$fallidos}.");

        return self::SUCCESS;
    }
}

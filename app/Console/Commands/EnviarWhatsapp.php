<?php

namespace App\Console\Commands;

use App\Services\WhatsappCloud;
use Illuminate\Console\Command;

class EnviarWhatsapp extends Command
{
    protected $signature = 'whatsapp:enviar {--limite=25 : Cuántos mensajes intentar en esta pasada}';
    protected $description = 'Envía (o reintenta) los mensajes de WhatsApp pendientes por la Cloud API';

    public function handle(WhatsappCloud $wa): int
    {
        if (! $wa->activo()) {
            return self::SUCCESS;
        }
        $r = $wa->procesarCola((int) $this->option('limite'));
        if ($r['enviados'] || $r['fallidos']) {
            $this->info("WhatsApp: {$r['enviados']} enviados, {$r['fallidos']} con error.");
        }

        return self::SUCCESS;
    }
}

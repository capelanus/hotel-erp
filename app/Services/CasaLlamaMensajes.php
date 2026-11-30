<?php

namespace App\Services;

use App\Models\Ajuste;
use App\Models\CasaLlamaReserva;
use Carbon\Carbon;

/**
 * Textos que la administración de Sala de Eventos manda por WhatsApp: la
 * cotización y la confirmación con el saldo. Viven aquí para que lo que se
 * copia desde el cotizador y desde la reserva sea el mismo texto.
 */
class CasaLlamaMensajes
{
    public const WHATSAPP = '+51 999 999 998';

    /**
     * @param  array{horas: float, precio_hora: float, horas_cobradas: float, sala: float, coffee: float, total: float, detalle: string}  $cuota
     */
    public function cotizacion(Carbon $fecha, string $inicio, string $fin, array $cuota, int $personas = 0, ?string $coffee = null, ?string $nombre = null): string
    {
        $cfgCoffee = $coffee ? config('casallama.coffee')[$coffee] ?? null : null;

        $t = "• " . $this->saludo() . ($nombre ? " {$nombre}" : '') . " 🏨\n\n"
            . "Le enviamos la cotización de *Sala de Eventos*, nuestro salón de eventos (38 m², hasta 50 personas):\n\n"
            . "🗓️ " . $fecha->locale('es')->isoFormat('dddd D [de] MMMM') . "\n"
            . "⏰ " . substr($inicio, 0, 5) . " a " . substr($fin, 0, 5) . " (" . $this->h($cuota['horas']) . " h)\n"
            . ($personas > 0 ? "👥 {$personas} personas\n" : '')
            . "\n"
            . "🏠 Sala · {$cuota['detalle']}"
            . ($cuota['precio_hora'] > 0 ? " · S/ " . number_format($cuota['precio_hora'], 2) . " por hora" : '')
            . ": *S/ " . number_format($cuota['sala'], 2) . "*\n";

        if ($cfgCoffee && $cuota['coffee'] > 0) {
            $t .= "☕ Coffee break {$cfgCoffee['label']} · S/ {$cfgCoffee['precio']} por persona: *S/ "
                . number_format($cuota['coffee'], 2) . "*\n   ({$cfgCoffee['desc']})\n";
        }

        $t .= "\n💰 *TOTAL: S/ " . number_format($cuota['total'], 2) . "*\n\n"
            . "Para reservar la fecha se abona el 50 % (S/ " . number_format(round($cuota['total'] / 2, 2), 2)
            . ") y el saldo el día del evento.\n\n"
            . $this->datosCobro()
            . "Incluye sillas y mesas, agua de mesa y wifi. "
            . "Montaje especial o extras (tabla de chorizo regional, refrescos naturales) se cotizan aparte.\n\n"
            . "La fecha queda reservada recién con el adelanto. ¿Le confirmo la disponibilidad?\n\n"
            . "🏨 Sala de Eventos · Mi Hostal Hostel — " . Ajuste::direccion();

        return $t;
    }

    public function confirmacion(CasaLlamaReserva $r): string
    {
        $saldo = $r->saldo();

        return "• " . $this->saludo() . " {$r->facilitador} 🏨\n\n"
            . "Su reserva de *Sala de Eventos* quedó " . ($r->estado === CasaLlamaReserva::ESTADO_CONFIRMADA ? 'confirmada ✅' : 'registrada') . "\n\n"
            . "📌 {$r->titulo}\n"
            . "🗓️ " . $r->fecha->locale('es')->isoFormat('dddd D [de] MMMM') . "\n"
            . "⏰ " . $r->franja() . " (" . $this->h((float) $r->horas) . " h)\n"
            . ($r->personas ? "👥 {$r->personas} personas\n" : '')
            . ($r->coffeeLabel() ? "☕ Coffee break {$r->coffeeLabel()}\n" : '')
            . "\n"
            . "💰 Total: S/ " . number_format((float) $r->total, 2) . "\n"
            . "✅ Pagado: S/ " . number_format((float) $r->adelanto, 2) . "\n"
            . ($saldo > 0
                ? "⏳ Saldo: *S/ " . number_format($saldo, 2) . "* el día del evento\n\n" . $this->datosCobro()
                : "Está todo pagado, ¡gracias! 🙌\n\n")
            . "Puede ingresar a montar 15 minutos antes de su hora. "
            . "Cambios de fecha con al menos 48 horas de anticipación.\n\n"
            . "🏨 Sala de Eventos · Mi Hostal Hostel — " . Ajuste::direccion();
    }

    private function datosCobro(): string
    {
        $datos = Ajuste::textoDatosDeCobro();

        return $datos !== '' ? "Puede abonar por:\n" . $datos . "\n\n" : '';
    }

    private function h(float $horas): string
    {
        return rtrim(rtrim(number_format($horas, 1), '0'), '.');
    }

    private function saludo(): string
    {
        $hora = (int) now('America/Lima')->format('H');
        return $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');
    }
}

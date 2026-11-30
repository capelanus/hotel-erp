<?php

namespace App\Services;

use App\Models\Ajuste;
use App\Models\Reserva;

/**
 * Plantillas de mensajes para el huésped. Viven aquí (y no en la vista)
 * para que el texto que se copia, el que se envía por WhatsApp y el que se
 * manda por email sean exactamente el mismo.
 */
class ReservaMensajes
{
    /**
     * La dirección sale de Ajustes para que el mensaje de WhatsApp, el
     * voucher en PDF y la web digan exactamente lo mismo cuando recepción la
     * corrija en un solo sitio.
     */
    private function direccion(): string
    {
        return Ajuste::direccion();
    }

    private const REGLAS = "📘REGLAS GENERALES\n"
        . "🐾 No se permite el ingreso de mascotas de ningún tipo.\n"
        . "🚭 Está prohibido fumar en todas las áreas interiores del hostel.\n"
        . "🧹 Se debe respetar el orden y limpieza de las habitaciones y zonas comunes.\n"
        . "🎉Se espera un comportamiento respetuoso con otros huéspedes y el personal.";

    private const HORARIOS = "⏰ Horarios de Check in (Entrada al Hospedaje) y Check out (Salida del Hospedaje)\n"
        . "            ➡️Check in 1:00 PM 🕑                ⬅️Check out 12:00 M 🕑";

    /**
     * @return array<string, array{label:string, icono:string, texto:string, nota:string}>
     */
    public function plantillas(Reserva $reserva): array
    {
        return [
            'confirmacion' => [
                'label' => 'Confirmación',
                'icono' => '✅',
                'nota'  => 'Mensaje completo con precios, política y reglas',
                'texto' => $this->confirmacion($reserva),
            ],
            'adelanto' => [
                'label' => 'Pedir adelanto',
                'icono' => '💰',
                'nota'  => Ajuste::tieneDatosDeCobro()
                    ? 'Incluye los datos de Yape / transferencia'
                    : 'Configura los datos de cobro en Ajustes',
                'texto' => $this->adelanto($reserva),
            ],
            'recordatorio' => [
                'label' => 'Recordatorio',
                'icono' => '📅',
                'nota'  => 'Para el día antes de la llegada',
                'texto' => $this->recordatorio($reserva),
            ],
            'sigue_en_pie' => [
                'label' => '¿Sigue en pie?',
                'icono' => '❓',
                'nota'  => 'Cuando pasó la hora y no llegó',
                'texto' => $this->sigueEnPie($reserva),
            ],
        ];
    }

    public function texto(Reserva $reserva, string $clave): ?string
    {
        return $this->plantillas($reserva)[$clave]['texto'] ?? null;
    }

    public function label(string $clave): string
    {
        return [
            'confirmacion' => 'Confirmación',
            'adelanto'     => 'Pedido de adelanto',
            'recordatorio' => 'Recordatorio de llegada',
            'sigue_en_pie' => '¿Sigue en pie su llegada?',
        ][$clave] ?? $clave;
    }

    /* ── Plantillas ─────────────────────────────────────────────── */

    public function confirmacion(Reserva $reserva): string
    {
        $tipoHab = $reserva->habitacion
            ? str_replace('_', ' ', ucwords($reserva->habitacion->tipo, '_'))
            : ($reserva->tipo_habitacion ? str_replace('_', ' ', ucwords($reserva->tipo_habitacion, '_')) : 'Por asignar');

        $limite    = $reserva->cancelacion_gratuita_hasta;
        $abonado   = $reserva->total_abonado;
        $porPagar  = $reserva->por_pagar;
        $atendio   = $reserva->atendidoPor?->nombre ?? 'Recepción';
        $notas     = $reserva->notas_huesped ?: 'No hay detalles';

        return "• " . $this->saludo() . "\n"
            . "Estimado(a) cliente - {$reserva->nombre_huesped}\n\n"
            . "Hemos realizado su reserva con éxito ✅\n\n"
            . "🔑 SU CÓDIGO DE RESERVA: *{$reserva->codigo}*\n"
            . "Al llegar solo diga este código en recepción.\n\n"
            . "Atendió : {$atendio}\n"
            . "Fecha : " . $reserva->fecha_reserva->format('d/m/Y') . "\n"
            . "Hora : {$reserva->hora_reserva_formateada}\n\n"
            . "    DETALLES DE LA RESERVA\n"
            . "Cant. de Pax      |          {$reserva->num_pax}\n"
            . "Habitación        |  {$tipoHab}\n"
            . "Precio de Hab.  |       S/. " . number_format($reserva->precio_noche, 2) . "\n"
            . "----------------------------------------\n"
            . "               Noches : {$reserva->noches}\n"
            . "----------------------------------------\n"
            . "TOTAL            :   S/. " . number_format($reserva->total, 2) . "\n"
            . "ADELANTO    :   S/. " . number_format($abonado, 2) . "\n"
            . "POR PAGAR   :   S/. " . number_format($porPagar, 2) . "\n"
            . "----------------------------------------\n"
            . "• Estado    : " . ($porPagar > 0 ? 'POR CANCELAR' : 'PAGADO') . "\n\n"
            . "FECHA DE LLEGADA:\n"
            . "🗓️ " . $reserva->fecha_llegada->format('d/m') . " a {$reserva->hora_llegada_formateada}⏰\n\n"
            . "Detalles o pedido del Huésped\n"
            . "• \"{$notas}\"\n\n"
            . "Muchas gracias por preferirnos, esperamos su llegada ‼️\n"
            . "----------------------------------------\n"
            . $this->politicaDevolucion($reserva) . "\n"
            . "----------------------------------------\n"
            . self::HORARIOS . "\n"
            . "----------------------------------------\n"
            . "🏨 Dirección del Hotel\n"
            . "❇️ " . $this->direccion() . "\n"
            . "----------------------------------------\n"
            . self::REGLAS;
    }

    /**
     * La regla de devoluciones, igual en todos los mensajes: el dinero solo
     * se devuelve hasta 24 horas antes del check-in. Va con la fecha y hora
     * exactas para que el huésped no tenga que calcular nada.
     */
    public function politicaDevolucion(Reserva $reserva): string
    {
        $limite = $reserva->cancelacion_gratuita_hasta;

        $texto = "⚠️ POLÍTICA DE CANCELACIÓN Y DEVOLUCIONES ⚠️\n\n"
            . "💵 *La devolución del dinero solo procede hasta 24 horas antes del check-in.*\n\n";

        if ($reserva->puedeCancelarGratis()) {
            $texto .= "✅ Puede cancelar con devolución únicamente hasta:\n"
                . "   📅 *" . $limite->format('d/m/Y') . " a las " . $limite->format('H:i') . " hrs*\n\n"
                . "❌ Pasada esa fecha y hora, o si no se presenta (NO SHOW):\n"
                . " ➡️ *NO SE DEVUELVE el dinero abonado.*\n"
                . " ⚠️ No habrá excepciones pasado el plazo indicado.\n\n"
                . " • Para cancelar con devolución, avísenos por este chat antes de la fecha y hora señaladas arriba.\n";
        } else {
            $texto .= "❌ Su llegada es en menos de 24 horas:\n"
                . " ➡️ *El dinero abonado por esta reserva YA NO TIENE DEVOLUCIÓN*, aunque cancele o no se presente (NO SHOW).\n"
                . " ⚠️ No habrá excepciones.\n";
        }

        return $texto . "\n*Postergación de la reserva costará un adicional de S/20.00.";
    }

    /** Aviso corto de la misma regla, para los mensajes donde se pide o se recuerda dinero. */
    private function avisoDevolucion(Reserva $reserva): string
    {
        $limite = $reserva->cancelacion_gratuita_hasta;

        return $reserva->puedeCancelarGratis()
            ? "⚠️ IMPORTANTE: *el adelanto solo se devuelve si cancela hasta el " . $limite->format('d/m/Y')
                . " a las " . $limite->format('H:i') . " hrs* (24 horas antes del check-in). "
                . "Pasado ese plazo, o si no se presenta, *no hay devolución*.\n\n"
            : "⚠️ IMPORTANTE: su llegada es en menos de 24 horas, por lo que *este adelanto no tiene devolución* "
                . "aunque cancele o no se presente.\n\n";
    }

    public function adelanto(Reserva $reserva): string
    {
        $porPagar = $reserva->por_pagar;
        $limite   = $reserva->fecha_limite_adelanto;
        $datos    = Ajuste::textoDatosDeCobro();

        $texto = "• " . $this->saludo() . "\n"
            . "Estimado(a) {$reserva->nombre_huesped}\n\n"
            . "Para dejar confirmada su reserva del "
            . $reserva->fecha_llegada->format('d/m/Y') . " ({$reserva->noches} noche"
            . ($reserva->noches == 1 ? '' : 's') . ", total S/. " . number_format($reserva->total, 2) . ") "
            . "necesitamos registrar su adelanto 🙏\n\n";

        if ($porPagar > 0) {
            $texto .= "Monto pendiente: S/. " . number_format($porPagar, 2) . "\n\n";
        }

        if ($datos !== '') {
            $texto .= "Puede abonar por:\n" . $datos . "\n\n"
                . "Al hacerlo, envíenos la captura por este mismo chat y le confirmamos al instante ✅\n\n";
        } else {
            $texto .= "Escríbanos por aquí y le pasamos los datos para el abono ✅\n\n";
        }

        if ($limite) {
            $texto .= "⏳ Guardamos la habitación hasta el " . $limite->format('d/m/Y')
                . " a las " . $limite->format('H:i') . " hrs.\n\n";
        }

        $texto .= $this->avisoDevolucion($reserva);

        return $texto . "¡Gracias por preferirnos!\n🏨 Mi Hostal Hostel — " . $this->direccion();
    }

    public function recordatorio(Reserva $reserva): string
    {
        $porPagar = $reserva->por_pagar;

        $texto = "• " . $this->saludo() . "\n"
            . "Estimado(a) {$reserva->nombre_huesped}\n\n"
            . "Le recordamos su reserva en Mi Hostal Hostel 🏨\n\n"
            . "🔑 Código: *{$reserva->codigo}*\n"
            . "🗓️ Llegada: " . $reserva->fecha_llegada->format('d/m/Y') . " a {$reserva->hora_llegada_formateada}\n"
            . "🛏️ {$reserva->noches} noche" . ($reserva->noches == 1 ? '' : 's')
            . " · {$reserva->num_pax} pax\n"
            . "💰 Total: S/. " . number_format($reserva->total, 2)
            . ($porPagar > 0 ? " · Por pagar al llegar: S/. " . number_format($porPagar, 2) : " · Ya cancelado ✅") . "\n\n"
            . self::HORARIOS . "\n\n"
            . "🏨 " . $this->direccion() . "\n\n"
            . ($reserva->total_abonado > 0
                ? "⚠️ Recuerde: las devoluciones de dinero solo proceden hasta 24 horas antes del check-in.\n\n"
                : '')
            . "¿Confirma su llegada a esa hora? Si necesita llegar antes o después, avísenos por aquí 😊";

        return $texto;
    }

    public function sigueEnPie(Reserva $reserva): string
    {
        return "• " . $this->saludo() . "\n"
            . "Estimado(a) {$reserva->nombre_huesped}\n\n"
            . "Tenemos su reserva para hoy "
            . $reserva->fecha_llegada->format('d/m/Y') . " a las {$reserva->hora_llegada_formateada} "
            . "y aún no registramos su llegada 🤔\n\n"
            . "¿Sigue en pie su llegada? Si va a llegar más tarde, avísenos por aquí y le guardamos la habitación 🛏️\n\n"
            . "Si no recibimos respuesta, la reserva podría liberarse según nuestra política de no-show.\n\n"
            . "🏨 Mi Hostal Hostel — " . $this->direccion();
    }

    private function saludo(): string
    {
        $hora = (int) now('America/Lima')->format('H');
        return $hora < 12 ? 'BUENOS DÍAS' : ($hora < 19 ? 'BUENAS TARDES' : 'BUENAS NOCHES');
    }
}

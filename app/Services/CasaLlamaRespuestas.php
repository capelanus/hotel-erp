<?php

namespace App\Services;

use App\Models\Ajuste;

/**
 * Respuestas listas para WhatsApp de Sala de Eventos. Cada una tiene un texto por
 * defecto armado con el tarifario (config/casallama.php) y los datos del
 * hostal (Ajustes), y la administración puede sobrescribirlo. Lo editado se
 * guarda en `ajustes` con la clave casallama_resp_<clave>.
 */
class CasaLlamaRespuestas
{
    public const PREFIJO = 'casallama_resp_';

    /** @return array<string, array{titulo:string, texto:string, editado:bool}> */
    public function todas(): array
    {
        $out = [];
        foreach ($this->porDefecto() as $clave => $r) {
            $propio = Ajuste::get(self::PREFIJO . $clave);
            $out[$clave] = [
                'titulo'  => $r['titulo'],
                'texto'   => $propio ?: $r['texto'],
                'defecto' => $r['texto'],
                'editado' => (bool) $propio,
            ];
        }

        return $out;
    }

    public function guardar(string $clave, ?string $texto, ?string $por = null): void
    {
        abort_unless(array_key_exists($clave, $this->porDefecto()), 404);
        $texto = trim((string) $texto);
        // Si lo dejan igual que el texto por defecto, no hace falta guardar nada.
        if ($texto === trim($this->porDefecto()[$clave]['texto'])) {
            $texto = '';
        }
        Ajuste::set(self::PREFIJO . $clave, $texto, $por);
    }

    /** @return array<string, array{titulo:string, texto:string}> */
    public function porDefecto(): array
    {
        $t   = config('casallama.tarifas');
        $cf  = config('casallama.coffee');
        $ex  = config('casallama.extras');
        $hor = config('casallama.horario');
        $min = (int) config('casallama.minimo_horas');
        $soles = fn ($n) => 'S/ ' . number_format((float) $n, 0);
        $direccion = Ajuste::direccion();
        $maps = Ajuste::mapsUrl();
        $tel = CasaLlamaMensajes::WHATSAPP;

        return [
            'precios' => [
                'titulo' => 'Precios de la sala',
                'texto'  => "¡Hola! 😊 Gracias por escribir a *Sala de Eventos*, nuestro salón para talleres, reuniones y celebraciones.\n\n"
                    . "💰 *Tarifas*\n"
                    . "• Por hora: {$soles($t['hora'])} la hora (mínimo {$min} h)\n"
                    . "• Con coffee break Dulce y Salado para {$t['coffee_minimo_pax']} o más personas, la hora baja a {$soles($t['hora_con_coffee'])}\n"
                    . "• Medio día ({$t['medio_dia_horas']} h): {$soles($t['medio_dia_semana'])} de lunes a viernes · {$soles($t['medio_dia_finde'])} sábados y domingos\n"
                    . "• Día completo ({$t['dia_completo_horas']} h): {$soles($t['dia_completo'])}\n"
                    . "• Bono de {$t['bono_horas']} horas para usar cuando quieras: {$soles($t['bono_precio'])}\n\n"
                    . "Incluye sillas, mesas, agua de mesa y wifi. ¿Para qué fecha y cuántas personas serían? Así te confirmo disponibilidad. 🙌",
            ],
            'ubicacion' => [
                'titulo' => 'Ubicación y cómo llegar',
                'texto'  => "📍 *Sala de Eventos* está dentro de Mi Hostal Hostel:\n{$direccion}\n\n"
                    . "🗺️ Google Maps: {$maps}\n\n"
                    . "Estamos en una zona céntrica; llegan fácil en Metropolitano, taxi o app. Si vienen en auto, hay estacionamiento en la zona. 🚗",
            ],
            'espacio' => [
                'titulo' => 'Cómo es el espacio',
                'texto'  => "🏡 *El salón*\n"
                    . "• 38 m², hasta 50 personas de pie o unas 30 sentadas en formato taller\n"
                    . "• Mesas y sillas que acomodamos como necesites (auditorio, en U, mesas de trabajo)\n"
                    . "• Wifi, tomacorrientes, buena luz natural y agua de mesa sin costo\n"
                    . "• Parlante bajo coordinación\n"
                    . "• Baños y acceso independiente de las habitaciones\n\n"
                    . "Si quieres venir a verlo antes, coordinamos una visita sin compromiso. 😊",
            ],
            'horarios' => [
                'titulo' => 'Horarios',
                'texto'  => "🕗 Atendemos eventos de *{$hor['apertura']} a {$hor['cierre']}*, todos los días.\n\n"
                    . "La reserva mínima es de {$min} horas. Si necesitas tiempo para montar (decoración, equipos), la hora de montaje previa cuesta {$soles($ex['hora_montaje'])}.",
            ],
            'coffee' => [
                'titulo' => 'Coffee break y extras',
                'texto'  => "☕ *Coffee break* (precio por persona)\n"
                    . "• {$cf['cafe_amazonico']['label']} · {$soles($cf['cafe_amazonico']['precio'])}: {$cf['cafe_amazonico']['desc']}\n"
                    . "• {$cf['dulce_salado']['label']} · {$soles($cf['dulce_salado']['precio'])}: {$cf['dulce_salado']['desc']}. Con este paquete para {$t['coffee_minimo_pax']} o más personas, la hora de sala baja a {$soles($t['hora_con_coffee'])}.\n"
                    . "  Para prepararlo necesitamos el número definitivo de participantes *48 horas antes*; si después se suma más gente, queda sujeto a disponibilidad.\n\n"
                    . "🧀 Tabla de chorizo regional con chifles (5 personas): {$soles($ex['tabla_chorizo'])} · desde 3 tablas {$soles($ex['tabla_chorizo_desde3'])} c/u\n"
                    . "🥤 Refresco natural libre (chicha morada, limonada o hierba luisa): {$soles($ex['refresco_persona'])} por persona\n\n"
                    . "El agua de mesa siempre va incluida.",
            ],
            'reserva' => [
                'titulo' => 'Cómo reservar y pagar',
                'texto'  => "📝 *Para reservar* necesito:\n"
                    . "1. Fecha y horario (de qué hora a qué hora)\n"
                    . "2. Tipo de evento y cantidad de personas\n"
                    . "3. Nombre y teléfono de quien reserva\n\n"
                    . "Con eso te paso la cotización. La fecha queda *confirmada con un adelanto del 50 %* y el saldo se paga el día del evento. "
                    . "Aceptamos Yape/Plin, transferencia, efectivo y tarjeta.\n\n"
                    . trim(Ajuste::textoDatosDeCobro() ?: 'Te paso los datos de pago en cuanto confirmes.'),
            ],
            'cancelacion' => [
                'titulo' => 'Cambios y cancelaciones',
                'texto'  => "🔁 *Cambios de fecha*: sin costo avisando con al menos 48 horas, sujeto a disponibilidad.\n\n"
                    . "❌ *Cancelaciones*: con más de 48 horas de anticipación te devolvemos el adelanto completo; con menos tiempo el adelanto queda como crédito para una nueva fecha dentro de los 60 días.",
            ],
            'huespedes' => [
                'titulo' => 'Huéspedes del hostal',
                'texto'  => "🛏️ Si te alojas en Mi Hostal Hostel, tienes *" . config('casallama.huesped.horas_gratis_dia') . " hora al día de sala sin costo* (con reserva previa) "
                    . "de " . substr(config('casallama.huesped.apertura'), 0, 5) . " a " . substr(config('casallama.huesped.cierre'), 0, 5) . ", ideal para trabajar o una reunión corta. "
                    . "Si necesitas más tiempo, aplican las tarifas normales.",
            ],
            'contacto' => [
                'titulo' => 'Cierre / contacto',
                'texto'  => "Cualquier otra duda me escribes por aquí 😊\n\n"
                    . "🏨 *Sala de Eventos · Mi Hostal Hostel*\n"
                    . "📱 WhatsApp: {$tel}\n"
                    . "📍 {$direccion}",
            ],
        ];
    }
}

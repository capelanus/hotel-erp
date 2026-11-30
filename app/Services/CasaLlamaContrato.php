<?php

namespace App\Services;

use App\Models\Ajuste;
use App\Models\CasaLlamaReserva;

/**
 * Contrato de uso de Sala de Eventos en texto plano, listo para WhatsApp. Se arma
 * con los datos de la reserva y el tarifario vigente; las cláusulas fijas
 * viven aquí para que la administración siempre mande la misma versión.
 */
class CasaLlamaContrato
{
    public const TITULAR = 'Nombre del Titular';
    public const RUC     = '10000000001';
    public const VERSION = '2026-11';

    public function texto(CasaLlamaReserva $r): string
    {
        $t = config('casallama.tarifas');
        $ex = config('casallama.extras');
        $fecha = $r->fecha->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY');
        $hoy = now('America/Lima')->locale('es')->isoFormat('D [de] MMMM [de] YYYY');
        $saldo = $r->saldo();
        $horas = rtrim(rtrim(number_format((float) $r->horas, 1), '0'), '.');
        $coffee = $r->coffeeLabel();
        $direccion = Ajuste::direccion();

        $num = 'CL-' . $r->fecha->format('Ymd') . '-' . str_pad((string) $r->id, 4, '0', STR_PAD_LEFT);

        $l = [];
        $l[] = "*CONTRATO DE USO TEMPORAL DE SALÓN — SALA DE EVENTOS*";
        $l[] = "N.º {$num} · Lima, {$hoy}";
        $l[] = "";
        $l[] = "*EL LOCADOR:* " . self::TITULAR . ", RUC " . self::RUC . ", titular de Mi Hostal Hostel, con domicilio en {$direccion} (en adelante, SALA DE EVENTOS).";
        $l[] = "*EL USUARIO:* {$r->facilitador}" . ($r->documento_cliente ? ", documento {$r->documento_cliente}" : ", documento ________")
            . ($r->telefono ? ", teléfono {$r->telefono}" : '') . ($r->email ? ", correo {$r->email}" : '') . ".";
        $l[] = "";
        $l[] = "*PRIMERA — OBJETO.* SALA DE EVENTOS cede al USUARIO el uso del salón Sala de Eventos (38 m², aforo máximo 50 personas) ubicado en {$direccion}, exclusivamente para el evento que se detalla:";
        $l[] = "• Evento: {$r->titulo} (" . $r->tipoEventoLabel() . ")";
        $l[] = "• Fecha: {$fecha}";
        $l[] = "• Horario: " . $r->franja() . " ({$horas} h)";
        $l[] = "• Asistentes previstos: " . ($r->personas ? "{$r->personas} personas" : 'por confirmar') . " (máximo 50)";
        $l[] = "• Modalidad: " . $r->modalidadLabel() . ($coffee ? " · Coffee break {$coffee}" : '');
        $l[] = "";
        $l[] = "*SEGUNDA — PRECIO Y FORMA DE PAGO.* El precio total es de *S/ " . number_format((float) $r->total, 2) . "*"
            . ((float) $r->precio_hora > 0 ? " (S/ " . number_format((float) $r->precio_hora, 2) . " por hora)" : '') . ". "
            . "A la firma el USUARIO ha abonado S/ " . number_format((float) $r->adelanto, 2)
            . ($saldo > 0 ? " y el saldo de *S/ " . number_format($saldo, 2) . "* se paga a más tardar al inicio del evento." : ", quedando el precio totalmente cancelado.")
            . " La reserva se considera firme con el adelanto; sin adelanto la fecha no queda bloqueada.";
        $l[] = "";
        $l[] = "*TERCERA — HORARIO.* El uso comprende únicamente el horario contratado. El USUARIO puede ingresar 15 minutos antes para acomodarse; si necesita más tiempo de montaje, se cobra la hora de montaje (S/ {$ex['hora_montaje']}). Cada hora o fracción que exceda el horario se cobra a S/ {$t['hora']}, sujeta a disponibilidad. El salón funciona de " . substr(config('casallama.horario.apertura'), 0, 5) . " a " . substr(config('casallama.horario.cierre'), 0, 5) . ".";
        $l[] = "";
        $l[] = "*CUARTA — CAMBIOS Y CANCELACIÓN.* El USUARIO puede cambiar la fecha sin costo avisando con al menos 48 horas de anticipación, sujeto a disponibilidad. Si cancela con más de 48 horas, SALA DE EVENTOS devuelve el adelanto; con menos de 48 horas el adelanto queda como crédito para una nueva fecha dentro de los 60 días siguientes. La inasistencia sin aviso no da derecho a devolución ni crédito.";
        $l[] = "";
        $l[] = "*QUINTA — USO DEL ESPACIO.* El USUARIO se compromete a: (a) no superar el aforo de 50 personas; (b) mantener un volumen de sonido razonable, respetando que el salón está dentro de un hostal con huéspedes alojados; (c) no fumar ni usar fuego, velas o pirotecnia; (d) no clavar, pegar con cinta fuerte ni perforar paredes o mobiliario; (e) entregar el salón ordenado y sin residuos al término del horario; (f) no vender bebidas alcohólicas ni cobrar entradas sin autorización escrita de SALA DE EVENTOS.";
        $l[] = "";
        $l[] = "*SEXTA — DAÑOS Y RESPONSABILIDAD.* El USUARIO responde por los daños al salón, mobiliario, equipos e instalaciones ocasionados por él o sus asistentes, y los repone o paga a precio de reposición. SALA DE EVENTOS no se responsabiliza por objetos personales olvidados o extraviados, ni por accidentes derivados de actividades propias del evento. El USUARIO es responsable de la conducta de sus asistentes dentro del establecimiento.";
        $l[] = "";
        $l[] = "*SÉPTIMA — SERVICIOS INCLUIDOS.* Mesas y sillas, agua de mesa, wifi, luz y limpieza posterior. Parlante y coffee break solo si figuran en este contrato o se contratan por escrito. Los alimentos del coffee break son los descritos en el tarifario vigente.";
        $l[] = "";
        $l[] = "*OCTAVA — TERMINACIÓN.* SALA DE EVENTOS puede dar por terminado el uso del salón, sin devolución, si el USUARIO o sus asistentes incumplen la cláusula quinta, ponen en riesgo a las personas o las instalaciones, o alteran el descanso de los huéspedes pese a un aviso previo.";
        $l[] = "";
        $l[] = "*NOVENA — DATOS PERSONALES.* Los datos del USUARIO se usan solo para gestionar esta reserva y emitir el comprobante, conforme a la Ley 29733 y la política de privacidad de mihostal.example.com.";
        $l[] = "";
        $l[] = "*DÉCIMA — ACEPTACIÓN.* El USUARIO declara haber leído y aceptado estas condiciones. La respuesta afirmativa a este mensaje (\"Acepto\") o el pago del adelanto tienen valor de aceptación del presente contrato.";
        if ($r->notas) {
            $l[] = "";
            $l[] = "*ACUERDOS ADICIONALES:* {$r->notas}";
        }
        $l[] = "";
        $l[] = "_Versión " . self::VERSION . " · Sala de Eventos · Mi Hostal Hostel · WhatsApp " . CasaLlamaMensajes::WHATSAPP . "_";

        return implode("\n", $l);
    }
}

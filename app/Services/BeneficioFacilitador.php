<?php

namespace App\Services;

use Carbon\Carbon;

/**
 * Horas de Sala de Eventos que gana quien dicta un taller, según cuántas
 * habitaciones ocupen sus alumnos.
 *
 * POR QUÉ NO ES «UNA HABITACIÓN, UNA HORA»
 * ----------------------------------------
 * La idea original era regalar una hora por habitación. El problema es que una
 * habitación estándar cuesta S/ 80 y una hora de sala S/ 60-80: a ese ritmo se
 * regala entre el 75 % y el 100 % del ingreso de la habitación que acaba de
 * entrar, y como el margen de la habitación no es del 100 % (lencería,
 * limpieza, amenities, y la comisión de la OTA si vino por ahí), el trato
 * queda en tablas o en pérdida. Encima el facilitador que YA pagaba la sala
 * pasaría a no pagar nada: un incentivo solo crea valor si cambia la conducta.
 *
 * Por eso: una hora por cada dos habitaciones, con tope, solo en la banda
 * barata y siempre encima de un mínimo pagado.
 *
 * Todas las cifras salen de config/casallama.php; aquí no hay números sueltos.
 */
class BeneficioFacilitador
{
    public function __construct(private CasaLlamaAgenda $agenda)
    {
    }

    public function activo(): bool
    {
        return (bool) config('casallama.beneficio_facilitador.activo');
    }

    /**
     * Cuántas horas corresponden y por qué. Devuelve siempre un motivo legible
     * para que recepción pueda explicárselo al facilitador sin adivinar.
     *
     * @return array{horas: float, aplica: bool, motivo: string, tope_alcanzado: bool}
     */
    public function calcular(Carbon $fecha, int $habitaciones, string $horaInicio): array
    {
        $c = config('casallama.beneficio_facilitador');

        if (! $this->activo()) {
            return $this->no('El beneficio está desactivado. Se enciende con '
                . 'CASALLAMA_BENEFICIO_ACTIVO=true cuando haya datos de ocupación de la sala.');
        }

        if ($habitaciones < 1) {
            return $this->no('No hay habitaciones acreditadas a nombre de sus alumnos.');
        }

        if (! in_array($fecha->dayOfWeek, $c['dias'], true)) {
            return $this->no('Solo aplica ' . $this->diasTexto($c['dias'])
                . '. Viernes y sábado la sala se vende sola.');
        }

        $limite = strlen($c['hasta_hora']) === 5 ? $c['hasta_hora'] . ':00' : $c['hasta_hora'];
        $inicio = strlen($horaInicio) === 5 ? $horaInicio . ':00' : $horaInicio;
        if ($inicio >= $limite) {
            return $this->no('Solo aplica a talleres que empiezan antes de las '
                . substr($c['hasta_hora'], 0, 5) . ', que es cuando la sala cuesta '
                . 'más trabajo de llenar.');
        }

        $porHora = max(1, (int) $c['habitaciones_por_hora']);
        $brutas  = intdiv($habitaciones, $porHora);

        if ($brutas < 1) {
            return $this->no("Hacen falta {$porHora} habitaciones para la primera hora; "
                . "hay {$habitaciones}.");
        }

        $tope  = (float) $c['tope_horas'];
        $horas = (float) min($brutas, $tope);

        $motivo = "{$habitaciones} habitaciones de sus alumnos → {$brutas} h "
            . "(1 por cada {$porHora})";
        if ($brutas > $tope) {
            $motivo .= ", recortadas al tope de {$tope} h";
        }
        $motivo .= '. Se suman por encima de las ' . $c['minimo_pagado'] . ' h mínimas pagadas.';

        return [
            'horas'          => $horas,
            'aplica'         => true,
            'motivo'         => $motivo,
            'tope_alcanzado' => $brutas >= $tope,
        ];
    }

    /** @return array{horas: float, aplica: bool, motivo: string, tope_alcanzado: bool} */
    private function no(string $motivo): array
    {
        return ['horas' => 0.0, 'aplica' => false, 'motivo' => $motivo, 'tope_alcanzado' => false];
    }

    /** @param list<int> $dias */
    private function diasTexto(array $dias): string
    {
        $n = [0 => 'domingo', 1 => 'lunes', 2 => 'martes', 3 => 'miércoles',
              4 => 'jueves', 5 => 'viernes', 6 => 'sábado'];
        $nombres = array_map(fn ($d) => $n[$d] ?? (string) $d, $dias);

        return count($nombres) > 1
            ? implode(', ', array_slice($nombres, 0, -1)) . ' y ' . end($nombres)
            : (string) reset($nombres);
    }

    /**
     * Lo que cuesta el beneficio en tarifa de lista. Sirve para el panel: si la
     * sala estaba ociosa el coste real es casi cero, pero conviene verlo.
     */
    public function costeEnLista(Carbon $fecha, string $horaInicio, float $horas): float
    {
        if ($horas <= 0) {
            return 0.0;
        }
        // Desde noviembre de 2026 la hora es plana: ya no hay banda de noche.
        return round((float) config('casallama.tarifas.hora') * $horas, 2);
    }
}

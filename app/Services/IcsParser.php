<?php

namespace App\Services;

use Carbon\Carbon;

/**
 * Parser minimo de iCal (RFC 5545) para los feeds que exportan
 * Booking.com y Airbnb: eventos de dia completo (DTSTART/DTEND con
 * VALUE=DATE), sin recurrencia ni zonas horarias. No es un parser de
 * iCal general -- si el feed trae algo que no reconoce, ignora ese
 * evento en vez de fallar, para no tumbar la sincronizacion completa
 * por un campo inesperado en un solo VEVENT.
 */
class IcsParser
{
    /**
     * @return list<array{uid: string, inicio: Carbon, fin: Carbon, resumen: ?string}>
     */
    public static function parse(string $contenido): array
    {
        $lineas = self::desplegarLineas($contenido);
        $eventos = [];
        $actual = null;

        foreach ($lineas as $linea) {
            $linea = rtrim($linea, "\r\n");

            if ($linea === 'BEGIN:VEVENT') {
                $actual = [];
                continue;
            }

            if ($linea === 'END:VEVENT') {
                if ($actual !== null) {
                    $evento = self::construirEvento($actual);
                    if ($evento !== null) {
                        $eventos[] = $evento;
                    }
                }
                $actual = null;
                continue;
            }

            if ($actual === null) {
                continue;
            }

            [$clave, $valor] = self::dividirLinea($linea);
            if ($clave === null) {
                continue;
            }

            // Una clave puede repetirse tecnicamente, pero en estos feeds
            // no ocurre: quedarse con la ultima aparicion es seguro.
            $actual[$clave] = $valor;
        }

        return $eventos;
    }

    /**
     * RFC 5545: una linea que empieza con espacio o tab es continuacion
     * de la linea anterior (folding). Hay que unirlas antes de parsear.
     *
     * @return list<string>
     */
    private static function desplegarLineas(string $contenido): array
    {
        $crudo = preg_split("/\r\n|\n|\r/", $contenido) ?: [];
        $desplegadas = [];

        foreach ($crudo as $linea) {
            if ($linea !== '' && ($linea[0] === ' ' || $linea[0] === "\t") && count($desplegadas) > 0) {
                $desplegadas[count($desplegadas) - 1] .= substr($linea, 1);
            } else {
                $desplegadas[] = $linea;
            }
        }

        return $desplegadas;
    }

    /**
     * "DTSTART;VALUE=DATE:20260315" -> ['DTSTART', '20260315']
     * Los parametros (todo antes del ':') se descartan salvo para
     * distinguir la clave base ("DTSTART" de "DTSTART;VALUE=DATE").
     *
     * @return array{0: ?string, 1: ?string}
     */
    private static function dividirLinea(string $linea): array
    {
        $posDosPuntos = strpos($linea, ':');
        if ($posDosPuntos === false) {
            return [null, null];
        }

        $izquierda = substr($linea, 0, $posDosPuntos);
        $valor     = substr($linea, $posDosPuntos + 1);
        $clave     = strtoupper(explode(';', $izquierda)[0]);

        return [$clave, $valor];
    }

    /**
     * @param  array<string, string>  $campos
     */
    private static function construirEvento(array $campos): ?array
    {
        $uid = $campos['UID'] ?? null;
        $inicio = self::parsearFecha($campos['DTSTART'] ?? null);

        if ($uid === null || $uid === '' || $inicio === null) {
            return null;
        }

        $fin = self::parsearFecha($campos['DTEND'] ?? null) ?? $inicio->copy()->addDay();

        if ($fin->lte($inicio)) {
            return null;
        }

        return [
            'uid'     => $uid,
            'inicio'  => $inicio,
            'fin'     => $fin,
            'resumen' => self::desescapar($campos['SUMMARY'] ?? null),
        ];
    }

    /** RFC 5545: en TEXT van escapados \, \; \\ y \n. */
    private static function desescapar(?string $valor): ?string
    {
        if ($valor === null || trim($valor) === '') {
            return null;
        }

        return trim(str_replace(['\\n', '\\N', '\\,', '\\;', '\\\\'], ["\n", "\n", ',', ';', '\\'], $valor));
    }

    /**
     * Acepta "20260315" (VALUE=DATE) y "20260315T000000Z" (DATE-TIME):
     * en ambos casos solo nos interesa el dia, para bloquear noches
     * completas igual que el resto de TarifarioService.
     */
    private static function parsearFecha(?string $valor): ?Carbon
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        $soloFecha = substr($valor, 0, 8);
        if (! preg_match('/^\d{8}$/', $soloFecha)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Ymd', $soloFecha)->startOfDay();
        } catch (\Exception) {
            return null;
        }
    }
}

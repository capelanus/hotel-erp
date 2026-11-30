<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Services\TarifarioService;
use Carbon\Carbon;
use Illuminate\Http\Response;

/**
 * Calendario iCal que se pega en el extranet de Booking.com para que deje
 * de vender lo que ya se vendió por la web o por recepción.
 *
 * Exporta los tramos en los que el tipo se queda SIN NINGUNA unidad libre:
 * es lo único que Booking entiende para un tipo con varias habitaciones
 * (su importador cierra el tipo entero durante las fechas del evento).
 */
class IcalExportController extends Controller
{
    /** Ventana que se publica hacia adelante. */
    private const MESES = 12;

    public function __construct(private TarifarioService $tarifario)
    {
    }

    public function __invoke(string $tipo, string $token): Response
    {
        abort_unless(array_key_exists($tipo, $this->tarifario->tiposMeta), 404);
        abort_unless(hash_equals(Ajuste::tokenIcal(), $token), 404);

        $desde = Carbon::today('America/Lima');
        $hasta = $desde->copy()->addMonths(self::MESES);

        $tramos = $this->tarifario->tramosSinCupo($tipo, $desde, $hasta);
        $label  = $this->tarifario->tiposMeta[$tipo]['label'];

        return response($this->construirIcs($tipo, $label, $tramos), 200, [
            'Content-Type'        => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="hostal-'.$tipo.'.ics"',
            'Cache-Control'       => 'no-cache, must-revalidate',
            'X-Robots-Tag'        => 'noindex',
        ]);
    }

    /** @param  list<array{inicio: Carbon, fin: Carbon}>  $tramos */
    private function construirIcs(string $tipo, string $label, array $tramos): string
    {
        $sello = Carbon::now('UTC')->format('Ymd\THis\Z');

        $lineas = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Mi Hostal Hostel//ERP//ES',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:'.$this->escapar('Mi Hostal — '.$label),
        ];

        foreach ($tramos as $tramo) {
            $inicio = $tramo['inicio']->format('Ymd');
            $fin    = $tramo['fin']->format('Ymd');

            $lineas[] = 'BEGIN:VEVENT';
            $lineas[] = 'UID:cierre-'.$tipo.'-'.$inicio.'-'.$fin.'@mihostal.example.com';
            $lineas[] = 'DTSTAMP:'.$sello;
            $lineas[] = 'DTSTART;VALUE=DATE:'.$inicio;
            $lineas[] = 'DTEND;VALUE=DATE:'.$fin;
            $lineas[] = 'SUMMARY:'.$this->escapar('CLOSED - Not available');
            $lineas[] = 'DESCRIPTION:'.$this->escapar('Sin disponibilidad en '.$label.' (Mi Hostal Hostel)');
            $lineas[] = 'TRANSP:OPAQUE';
            $lineas[] = 'END:VEVENT';
        }

        $lineas[] = 'END:VCALENDAR';

        // RFC 5545: las líneas van separadas por CRLF.
        return implode("\r\n", $lineas)."\r\n";
    }

    private function escapar(string $texto): string
    {
        return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\\;', '\\,', '\\n'], $texto);
    }
}

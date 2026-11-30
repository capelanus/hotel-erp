<?php

namespace App\Services;

use App\Models\Turno;
use App\Models\Estancia;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log; // asegúrate de tener esto al inicio del archivo


class TurnoPDFService
{
    /**
     * Genera el PDF del turno, lo guarda y devuelve la ruta absoluta al fichero.
     *
     * @param  Turno  $turno
     * @return string ruta absoluta al archivo generado
     */
    public function generarPDF(Turno $turno): string
    {
        $turno->load('usuario.empresa');

        $usuario = $turno->usuario;
        $empresa = $usuario->empresa;

        $inicio = Carbon::parse($turno->inicio_turno);
        $fin = $turno->fin_turno ? Carbon::parse($turno->fin_turno) : Carbon::now();

        // Traemos todas las estancias relacionadas con el recepcionista
        $candidatas = Estancia::with(['cliente', 'habitacion'])
            ->where(function ($q) use ($usuario) {
                $q->where('recepcionista_id', $usuario->id)
                ->orWhere('recepcionista_checkout_id', $usuario->id);
            })->get();


        Log::info('Candidatas encontradas para turno ' . $turno->id, [
            'total' => $candidatas->count(),
            'ids' => $candidatas->pluck('id'),
            'montos' => $candidatas->pluck('monto_cancelado'),
            'datos' => $candidatas->map(fn($e) => [
                'id' => $e->id,
                'habitacion' => $e->habitacion->numero ?? null,
                'cliente' => $e->cliente->nombre ?? null,
                'checkin' => $e->checkin_fecha . ' ' . $e->checkin_hora,
                'checkout' => $e->checkout_fecha . ' ' . $e->checkout_hora,
                'monto_cancelado' => $e->monto_cancelado,
            ]),
        ]);

        $movimientos = collect();

        foreach ($candidatas as $e) {
            // resolver datetimes
            $checkinDt = $this->combineDateTime($e->checkin_fecha ?? null, $e->checkin_hora ?? null);
            $checkoutDt = $this->combineDateTime($e->checkout_fecha ?? null, $e->checkout_hora ?? null);

            // Si checkin dentro del rango, añadimos un "movimiento" manteniendo propiedades originales
            if ($checkinDt && $checkinDt->betweenIncluded($inicio, $fin)) {
                $mov = new \stdClass();
                // propiedades originales que usa tu blade
                $mov->habitacion = $e->habitacion;
                $mov->cliente = $e->cliente;
                $mov->checkin_fecha = $e->checkin_fecha;
                $mov->checkin_hora = $e->checkin_hora;
                $mov->checkout_fecha = $e->checkout_fecha;
                $mov->checkout_hora = $e->checkout_hora;
                $mov->monto_cancelado = $e->monto_cancelado ?? 0;
                // propiedades auxiliares para mostrar claramente el movimiento
                $mov->tipo = 'Check-in';
                $mov->fecha = $checkinDt->format('Y-m-d');
                $mov->hora = $checkinDt->format('H:i');
                $movimientos->push($mov);
            }

            // Si checkout dentro del rango, añadimos otro movimiento
            if ($checkoutDt && $checkoutDt->betweenIncluded($inicio, $fin)) {
                $mov = new \stdClass();
                $mov->habitacion = $e->habitacion;
                $mov->cliente = $e->cliente;
                $mov->checkin_fecha = $e->checkin_fecha;
                $mov->checkin_hora = $e->checkin_hora;
                $mov->checkout_fecha = $e->checkout_fecha;
                $mov->checkout_hora = $e->checkout_hora;
                $mov->monto_cancelado = $e->monto_cancelado ?? 0;
                $mov->tipo = 'Check-out';
                $mov->fecha = $checkoutDt->format('Y-m-d');
                $mov->hora = $checkoutDt->format('H:i');
                $movimientos->push($mov);
            }
        }

        // Ordenar cronológicamente por fecha + hora
        $movimientos = $movimientos->sortBy(function ($m) {
            // usan fecha y hora ya formateadas "Y-m-d" y "H:i"
            return ($m->fecha ?? '') . ' ' . ($m->hora ?? '');
        })->values();

        // Calcular total sumando monto_cancelado (compatibilidad con blade)
        $total = $movimientos->reduce(function ($carry, $m) {
            $carry += floatval($m->monto_cancelado ?? 0);
            return $carry;
        }, 0.0);

        // Nombre del PDF
        $safeName = Str::slug($empresa->nombre ?? 'empresa') . '_turno_' . $turno->id . '_' . $inicio->format('Ymd_His') . '.pdf';
        $storagePath = 'public/turnos/' . $safeName;
        $absPath = storage_path('app/' . $storagePath);

        if (!file_exists(dirname($absPath))) {
            mkdir(dirname($absPath), 0755, true);
        }

        // Renderizar la vista PDF pasando ambas variables por compatibilidad
        $pdf = Pdf::loadView('pdf.turno', [
            'turno' => $turno,
            'usuario' => $usuario,
            'empresa' => $empresa,
            'movimientos' => $movimientos,
            'estancias' => $movimientos, // mantengo esto para no romper nada
            'total' => $total,
            'inicio' => $inicio,
            'fin' => $fin,
        ]);

        $pdf->save($absPath);

        return $absPath;
    }



    /**
     * Combina una columna fecha (date o datetime o Carbon) y una columna hora (time)
     * y devuelve un Carbon instance o null.
     *
     * @param  mixed  $dateField  (Carbon|string|null)
     * @param  mixed  $timeField  (string|null)
     * @return Carbon|null
     */
    private function combineDateTime($dateField, $timeField)
    {
        if (empty($dateField) || empty($timeField)) {
            return null;
        }

        // Sacar la parte de fecha en formato Y-m-d
        try {
            if ($dateField instanceof Carbon) {
                $datePart = $dateField->format('Y-m-d');
            } elseif (is_string($dateField)) {
                // si viene "YYYY-mm-dd HH:MM:SS" o "YYYY-mm-dd" -> tomamos primeros 10 chars
                $datePart = substr($dateField, 0, 10);
            } else {
                // intentar convertir con Carbon
                $datePart = Carbon::parse($dateField)->format('Y-m-d');
            }
        } catch (\Throwable $ex) {
            return null;
        }

        // Normalizar la hora: si viene "HH:MM" añadimos :00
        $timePart = trim((string) $timeField);
        if (preg_match('/^\d{1,2}:\d{2}$/', $timePart)) {
            $timePart .= ':00';
        }

        $dateTimeStr = $datePart . ' ' . $timePart;

        // Intentar parsear con Carbon con distintos formatos
        try {
            // primero intentar con Y-m-d H:i:s exacto
            return Carbon::createFromFormat('Y-m-d H:i:s', $dateTimeStr);
        } catch (\Throwable $ex1) {
            try {
                // fallback: permitir parse libre
                return Carbon::parse($dateTimeStr);
            } catch (\Throwable $ex2) {
                return null;
            }
        }
    }
}

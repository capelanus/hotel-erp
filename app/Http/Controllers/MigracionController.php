<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegistrarMigracionRequest;
use App\Models\MigAccesoLog;
use App\Models\MigRegistroHuesped;
use App\Models\MigTipoDocumento;
use App\Exceptions\DocumentoMigracionException;
use App\Services\MigracionDocumentoService;
use App\Models\Estancia;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Response;
use Carbon\Carbon;

class MigracionController extends Controller
{
    /**
     * Panel de cumplimiento (§8). Toda recepción ve todos los registros: el
     * turno que envía al portal casi nunca es el que hizo el check-in (ej. 09/11:
     * la 303 la recepcionó administración de noche y Pedro Ramos la veía vacía).
     * Lo que sigue siendo solo de gerencia es anular y el reporte MINCETUR.
     */
    public function panel(Request $request)
    {
        $user = Auth::user();
        $esGerencia = in_array($user->rol, ['admin', 'empleado'], true);

        $query = MigRegistroHuesped::with(['estancia.habitacion', 'estancia.recepcionista', 'cliente', 'nacionalidad'])
            ->where('estado', '!=', MigRegistroHuesped::ESTADO_ANULADO);

        $registros = $query->orderByDesc('created_at')->get();

        // Recalcular en memoria por si el job horario aún no pasó (frescura visual)
        $registros->each(fn ($r) => $r->estado_visual = $r->estadoCalculado());

        $contadores = [
            'pendientes_hoy' => $registros->whereIn('estado_visual', [MigRegistroHuesped::ESTADO_PENDIENTE, MigRegistroHuesped::ESTADO_POR_VENCER])
                ->where('created_at', '>=', today())->count(),
            'vencidos' => $registros->where('estado_visual', MigRegistroHuesped::ESTADO_VENCIDO)->count(),
            'enviados_mes' => MigRegistroHuesped::where('estado', MigRegistroHuesped::ESTADO_ENVIADO)
                ->whereMonth('enviado_at', now()->month)->whereYear('enviado_at', now()->year)->count(),
        ];

        $catalogosVerificados = (bool) config('migraciones.catalogos_verificados');

        return view('migraciones.panel', compact('registros', 'contadores', 'esGerencia', 'catalogosVerificados'));
    }

    /** Pantalla "listo para el portal" (§5.2): campos en el orden del formulario, con copiar + descarga. */
    public function enviarForm(MigRegistroHuesped $registro)
    {
        $this->autorizarAcceso($registro);
        MigAccesoLog::registrar($registro->id, 'VER');

        $registro->load(['estancia.habitacion', 'cliente', 'tipoDocumento', 'nacionalidad']);

        return view('migraciones.enviar', compact('registro'));
    }

    public function marcarEnviado(Request $request, MigRegistroHuesped $registro)
    {
        $this->autorizarAcceso($registro);

        $request->validate([
            'constancia' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ]);

        $constanciaPath = $registro->constancia_path;
        if ($request->hasFile('constancia')) {
            $constanciaPath = app(MigracionDocumentoService::class)
                ->guardarConstancia($request->file('constancia'), $registro->estancia_id);
        }

        $registro->update([
            'estado'          => MigRegistroHuesped::ESTADO_ENVIADO,
            'enviado_at'      => now(),
            'enviado_por'     => Auth::id(),
            'constancia_path' => $constanciaPath,
        ]);

        MigAccesoLog::registrar($registro->id, 'ENVIAR');

        $mensaje = $constanciaPath
            ? 'Registro marcado como enviado a Migraciones.'
            : 'Registro marcado como enviado. Recuerda adjuntar la constancia del portal cuando la tengas.';

        return redirect()->route('migraciones.panel')->with('success', $mensaje);
    }

    /** Completa un registro que quedó como stub por excepción de supervisor (§5.1). */
    public function completar(RegistrarMigracionRequest $request, MigRegistroHuesped $registro)
    {
        $this->autorizarAcceso($registro);

        $tipoDoc = MigTipoDocumento::find($request->tipo_documento);
        $numNormalizado = strtoupper(trim($request->numero_documento));
        if ($tipoDoc?->regex && !preg_match('#' . $tipoDoc->regex . '#', $numNormalizado)) {
            return back()->withErrors(['numero_documento' => "El número no tiene el formato de un {$tipoDoc->nombre}."])->withInput();
        }

        try {
            $doc = app(MigracionDocumentoService::class)->procesar($request->file('documento'), $registro->estancia_id);
        } catch (DocumentoMigracionException $e) {
            return back()->withErrors(['documento' => $e->getMessage()])->withInput();
        }

        app(MigracionDocumentoService::class)->eliminar($registro->documento_path);

        $registro->update([
            'tipo_documento'        => $request->tipo_documento,
            'numero_documento'      => $request->numero_documento,
            'fecha_caducidad_doc'   => $request->fecha_caducidad_doc,
            'nacionalidad_iso3'     => $request->nacionalidad_iso3,
            'nombres'               => $request->nombres,
            'apellido_paterno'      => $request->apellido_paterno,
            'apellido_materno'      => $request->apellido_materno,
            'sexo'                  => $request->sexo,
            'fecha_nacimiento'      => $request->fecha_nacimiento,
            'telefono'              => $request->telefono,
            'email'                 => $request->email,
            'habitacion'            => $request->habitacion,
            'tarifa_total'          => $request->tarifa_total,
            'documento_path'        => $doc['path'],
            'documento_sha256'      => $doc['sha256'],
            'documento_bytes'       => $doc['bytes'],
        ]);

        MigAccesoLog::registrar($registro->id, 'EDITAR');

        return redirect()->route('migraciones.panel')->with('success', 'Registro completado.');
    }

    /** Sirve el PDF descifrado del documento, dejando rastro en la bitácora (§9). */
    public function documento(MigRegistroHuesped $registro)
    {
        $this->autorizarAcceso($registro);

        if (!$registro->documento_path) {
            abort(404);
        }

        MigAccesoLog::registrar($registro->id, 'VER_DOCUMENTO');

        $contenido = app(MigracionDocumentoService::class)->leer($registro->documento_path);

        return Response::make($contenido, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="documento.pdf"',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /** Solo admin/empleado (rutas protegidas por middleware). */
    public function anular(Request $request, MigRegistroHuesped $registro)
    {
        $request->validate(['motivo' => 'required|string|max:500']);

        $registro->update([
            'estado'        => MigRegistroHuesped::ESTADO_ANULADO,
            'observaciones' => trim(($registro->observaciones ? $registro->observaciones . ' | ' : '') . 'Anulado: ' . $request->motivo),
        ]);

        MigAccesoLog::registrar($registro->id, 'ANULAR');

        return redirect()->route('migraciones.panel')->with('success', 'Registro anulado.');
    }

    /** Admin, empleado y recepcionista pueden ver, preparar y marcar enviado cualquier registro. */
    private function autorizarAcceso(MigRegistroHuesped $registro): void
    {
        abort_unless(in_array(Auth::user()->rol, ['admin', 'empleado', 'recepcionista'], true), 403);
    }

    /**
     * Registro de Huéspedes MINCETUR, art. 26 del D.S. 001-2015-MINCETUR (§7):
     * nombre completo, sexo, nacionalidad, documento, fecha ingreso, fecha
     * salida, habitación y tarifa — para TODOS los huéspedes, peruanos y
     * extranjeros, en el rango de fechas pedido. Solo admin/empleado
     * (ruta protegida por middleware).
     */
    public function reporteMincetur(Request $request)
    {
        $desde = $request->filled('desde') ? Carbon::parse($request->desde)->startOfDay() : today()->subDays(30);
        $hasta = $request->filled('hasta') ? Carbon::parse($request->hasta)->endOfDay() : today()->endOfDay();

        $filas = $this->filasMincetur($desde, $hasta);

        if ($request->query('export') === 'csv') {
            return $this->exportarCsv($filas, $desde, $hasta);
        }
        if ($request->query('export') === 'pdf') {
            return $this->exportarPdf($filas, $desde, $hasta);
        }

        return view('migraciones.mincetur', compact('filas', 'desde', 'hasta'));
    }

    private function filasMincetur(Carbon $desde, Carbon $hasta): array
    {
        $estancias = Estancia::with(['cliente', 'habitacion', 'migracion.nacionalidad'])
            ->whereBetween('checkin_fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->orderBy('checkin_fecha')
            ->get();

        $filas = [];
        foreach ($estancias as $e) {
            $mig = $e->migracion;

            if ($mig && $mig->estaCompleto()) {
                $filas[] = [
                    'nombre'     => $mig->nombre_completo,
                    'sexo'       => $mig->sexo,
                    'nacionalidad' => $mig->nacionalidad?->nombre_es ?? '—',
                    'documento'  => ($mig->tipoDocumento?->codigo ?? '') . ' ' . $mig->numero_documento,
                    'ingreso'    => $mig->fecha_ingreso?->format('d/m/Y'),
                    'salida'     => ($mig->fecha_salida_real ?? $mig->fecha_salida_prevista)?->format('d/m/Y'),
                    'habitacion' => $mig->habitacion,
                    'tarifa'     => (float) $mig->tarifa_total,
                ];
            } else {
                $filas[] = [
                    'nombre'     => $e->cliente?->nombre ?? '—',
                    'sexo'       => $e->cliente?->sexo,
                    'nacionalidad' => $e->cliente?->nacionalidad ?: 'Peruana',
                    'documento'  => trim(($e->cliente?->tipo_documento ?? '') . ' ' . ($e->cliente?->numero_documento ?? '')),
                    'ingreso'    => $e->checkin_fecha?->format('d/m/Y'),
                    'salida'     => $e->checkout_fecha?->format('d/m/Y'),
                    'habitacion' => $e->habitacion?->numero,
                    'tarifa'     => (float) ($e->monto_cancelado + $e->monto_deuda),
                ];
            }
        }

        return $filas;
    }

    private function exportarCsv(array $filas, Carbon $desde, Carbon $hasta)
    {
        $nombreArchivo = 'registro-huespedes-mincetur_' . $desde->format('Y-m-d') . '_' . $hasta->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($filas) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF"); // BOM para que Excel abra bien los acentos
            fputcsv($out, ['Nombre completo', 'Sexo', 'Nacionalidad', 'Documento', 'Fecha ingreso', 'Fecha salida', 'Habitación', 'Tarifa (S/)'], escape: '\\');
            foreach ($filas as $f) {
                fputcsv($out, [
                    $f['nombre'], $f['sexo'] ?: '—', $f['nacionalidad'], $f['documento'],
                    $f['ingreso'], $f['salida'], $f['habitacion'], number_format($f['tarifa'], 2),
                ], escape: '\\');
            }
            fclose($out);
        }, $nombreArchivo, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function exportarPdf(array $filas, Carbon $desde, Carbon $hasta)
    {
        $html = view('migraciones.mincetur-pdf', compact('filas', 'desde', 'hasta'))->render();

        $dompdf = new Dompdf();
        $dompdf->setPaper('a4', 'landscape');
        $dompdf->loadHtml($html);
        $dompdf->render();

        $nombreArchivo = 'registro-huespedes-mincetur_' . $desde->format('Y-m-d') . '_' . $hasta->format('Y-m-d') . '.pdf';

        return Response::make($dompdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $nombreArchivo . '"',
        ]);
    }
}

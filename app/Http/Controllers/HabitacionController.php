<?php
// app/Http/Controllers/HabitacionController.php

namespace App\Http\Controllers;

use App\Models\Habitacion;
use App\Models\Estancia;
use App\Models\Historial;
use App\Models\ReporteLimpieza;
use App\Models\Notificacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class HabitacionController extends Controller
{
    public function index()
    {
        $habitaciones = Habitacion::orderBy('orden')->get();
        return view('habitaciones.index', compact('habitaciones'));
    }

    public function reordenar(Request $request)
    {
        foreach ($request->orden as $i => $id) {
            Habitacion::where('id', $id)->update(['orden' => $i + 1]);
        }
        return response()->json(['ok' => true]);
    }

    public function create()
    {
        return view('habitaciones.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'numero'       => 'required|unique:habitaciones',
            'tipo'         => 'required',
            'estado'       => 'required|in:disponible,ocupada,limpieza,mantenimiento,no_disponible',
            'precio_noche' => 'required|numeric|min:0',
            'precio_taxi'  => 'nullable|numeric|min:0',
            'precio_hora'  => 'nullable|numeric|min:0',
        ]);

        $hab = Habitacion::create([
            'empresa_id'   => 1,
            'numero'       => $request->numero,
            'tipo'         => $request->tipo,
            'estado'       => $request->estado,
            'precio_noche' => $request->precio_noche,
            'precio_taxi'  => $request->precio_taxi,
            'precio_hora'  => $request->precio_hora,
        ]);

        Historial::log('habitacion_creada', 'Hab. ' . $hab->numero . ' — ' . $hab->tipo, 'Habitacion', $hab->id);

        return redirect()->route('habitaciones.index')->with('success', 'Habitación creada correctamente.');
    }

    public function edit($id)
        {
            $habitacion = Habitacion::findOrFail($id);
            return view('habitaciones.edit', compact('habitacion'));
        }
        public function update(Request $request, $id)
        {
            // Validar los datos
            $request->validate([
                'numero'       => 'required|string|max:255|unique:habitaciones,numero,' . $id,
                'tipo'         => 'required|string|max:255',
                'estado'       => 'required|in:disponible,ocupada,limpieza,mantenimiento,no_disponible',
                'precio_noche'         => 'required|numeric|min:0',
                'precio_taxi'          => 'nullable|numeric|min:0',
                'precio_hora'          => 'nullable|numeric|min:0',
                'precio_late_checkout' => 'nullable|numeric|min:0',
                'tipo_cama'            => 'nullable|string|max:100',
                'ventana_calle'        => 'nullable|boolean',
                'streaming'            => 'nullable|array',
                'streaming.*'          => 'string|in:youtube,netflix,amazon,disney,max,hbo',
            ]);

            $habitacion = Habitacion::findOrFail($id);

            $habitacion->update([
                'numero'               => $request->numero,
                'tipo'                 => $request->tipo,
                'estado'               => $request->estado,
                'precio_noche'         => $request->precio_noche,
                'precio_taxi'          => $request->precio_taxi,
                'precio_hora'          => $request->precio_hora,
                'precio_late_checkout' => $request->precio_late_checkout ?: null,
                'tipo_cama'            => $request->tipo_cama ?: null,
                'ventana_calle'        => $request->boolean('ventana_calle'),
                'streaming'            => $request->streaming ?: null,
            ]);

            Historial::log('habitacion_editada', 'Hab. ' . $habitacion->numero . ' — ' . $habitacion->tipo, 'Habitacion', $habitacion->id);

            return redirect()->route('habitaciones.index')->with('success', 'Habitación actualizada correctamente.');
        }

        public function destroy(Habitacion $habitacion)
        {
            Historial::log('habitacion_eliminada', 'Hab. ' . $habitacion->numero, 'Habitacion', $habitacion->id);
            $habitacion->delete();
            return redirect()->route('habitaciones.index')->with('success', 'Habitación eliminada correctamente.');
        }

        public function duplicar(Habitacion $habitacion)
        {
            $maxOrden = Habitacion::max('orden') ?? 0;
            Habitacion::create([
                'empresa_id'   => $habitacion->empresa_id,
                'orden'        => $maxOrden + 1,
                'numero'       => $habitacion->numero . ' (copia)',
                'tipo'         => $habitacion->tipo,
                'estado'       => 'disponible',
                'precio_noche' => $habitacion->precio_noche,
                'precio_taxi'  => $habitacion->precio_taxi,
                'precio_hora'  => $habitacion->precio_hora,
            ]);
            return redirect()->route('habitaciones.index')->with('success', "Habitación {$habitacion->numero} duplicada correctamente.");
        }

        // app/Http/Controllers/HabitacionController.php

        public function mantenimiento()
        {
            // Habitaciones post-checkout (estado=mantenimiento) con reporte pendiente/en_curso
            $habsPostCheckout = Habitacion::where('estado', 'mantenimiento')
                ->with(['reportePendiente.iniciadoPor'])
                ->orderBy('numero')
                ->get();

            // Última estancia finalizada por habitación (para el botón de revertir checkout)
            $ultimaEstanciaPorHab = Estancia::where('estado', 'finalizada')
                ->whereIn('habitacion_id', $habsPostCheckout->pluck('id'))
                ->with('cliente')
                ->orderByDesc('updated_at')
                ->get()
                ->unique('habitacion_id')
                ->keyBy('habitacion_id');

            // Habitaciones ocupadas con solicitud de mantenimiento activa
            $reportesMantenimiento = ReporteLimpieza::where('tipo', 'mantenimiento')
                ->whereIn('estado', ['pendiente', 'en_curso'])
                ->with(['habitacion', 'iniciadoPor'])
                ->get();

            // Unir: para cada reporte de mantenimiento, adjuntar el reporte a la habitación
            $habsMantenimiento = $reportesMantenimiento->map(function ($reporte) {
                $hab = $reporte->habitacion;
                $hab->setRelation('reportePendiente', $reporte);
                return $hab;
            });

            // Combinar ambas colecciones (sin duplicados)
            $habitaciones = $habsPostCheckout->merge($habsMantenimiento)->unique('id')->sortBy('numero');

            $historial = ReporteLimpieza::with(['habitacion', 'iniciadoPor', 'limpiadoPor'])
                ->where('estado', 'completado')
                ->orderByDesc('completado_at')
                ->limit(300)
                ->get();

            // Resumen diario: agrupar limpiezas completadas por día y persona
            $resumenDiario = $historial
                ->filter(fn($r) => $r->completado_at !== null)
                ->groupBy(fn($r) => $r->completado_at->format('Y-m-d'))
                ->map(function ($registros, $fecha) {
                    $limpiezas     = $registros->where('tipo', 'limpieza');
                    $mantenimientos = $registros->where('tipo', 'mantenimiento');
                    $limpiadores   = $registros
                        ->map(fn($r) => $r->limpiadoPor?->nombre ?? $r->iniciadoPor?->nombre)
                        ->filter()
                        ->unique()
                        ->values();
                    return [
                        'fecha'          => $fecha,
                        'limpiezas'      => $limpiezas->count(),
                        'mantenimientos' => $mantenimientos->count(),
                        'limpiadores'    => $limpiadores,
                        'duracion_media' => $limpiezas->filter(fn($r) => $r->iniciado_at && $r->completado_at)
                            ->avg(fn($r) => $r->iniciado_at->diffInMinutes($r->completado_at)),
                    ];
                })
                ->sortKeysDesc()
                ->take(30);

            $horas = \App\Support\HorasLimpieza::hoy();

            return view('habitaciones.mantenimiento', compact('habitaciones', 'historial', 'ultimaEstanciaPorHab', 'resumenDiario', 'horas'));
        }

        public function iniciarLimpieza(Habitacion $habitacion)
        {
            if (!in_array(Auth::user()->rol, ['limpieza', 'admin'])) abort(403);

            $reporte = $habitacion->reportePendiente;
            if (!$reporte) {
                $reporte = ReporteLimpieza::firstOrCreate(
                    ['habitacion_id' => $habitacion->id, 'estado' => 'pendiente'],
                    ['empresa_id' => 1, 'tipo' => 'limpieza', 'iniciado_por_id' => Auth::id()]
                );
            }

            $reporte->update(['estado' => 'en_curso', 'iniciado_at' => now()]);

            $tipoLabel = $reporte->tipo === 'mantenimiento' ? 'mantenimiento' : 'limpieza';
            $mensaje = Auth::user()->nombre . ' empezó ' . $tipoLabel . ' en Hab. ' . $habitacion->numero;
            Notificacion::crear('limpieza_iniciada', $mensaje, $habitacion->id);
            Historial::log('limpieza_iniciada', $mensaje, 'Habitacion', $habitacion->id);

            return back()->with('success', "Limpieza iniciada en Hab. {$habitacion->numero}.");
        }

        public function solicitarMantenimientoHuesped(Request $request, Habitacion $habitacion)
        {
            if ($habitacion->estado !== 'ocupada') {
                return back()->with('error', 'La habitación no está ocupada.');
            }

            ReporteLimpieza::create([
                'empresa_id'       => 1,
                'tipo'             => 'mantenimiento',
                'habitacion_id'    => $habitacion->id,
                'iniciado_por_id'  => Auth::id(),
                'estado'           => 'pendiente',
            ]);

            $mensaje = 'Solicitud de mantenimiento en Hab. ' . $habitacion->numero . ' (huésped)';
            Notificacion::crear('mantenimiento_solicitado', $mensaje, $habitacion->id);
            Historial::log('mantenimiento_solicitado', $mensaje, 'Habitacion', $habitacion->id);

            return back()->with('success', "Solicitud de mantenimiento enviada para Hab. {$habitacion->numero}.");
        }

        public function guardarObservacion(Request $request, Habitacion $habitacion)
        {
            $request->validate(['observaciones' => 'nullable|string|max:500']);
            $habitacion->update(['observaciones' => $request->observaciones]);
            return back()->with('success', "Observación guardada en Hab. {$habitacion->numero}.");
        }

        public function completarLimpieza(Request $request, Habitacion $habitacion)
        {
            if (!in_array(Auth::user()->rol, ['limpieza', 'admin'])) abort(403);

            $request->validate([
                'observaciones' => 'nullable|string|max:1000',
                'fotos.*'       => 'nullable|image|max:8192',
            ]);

            $reporte = ReporteLimpieza::where('habitacion_id', $habitacion->id)
                ->whereIn('estado', ['pendiente', 'en_curso'])
                ->latest()->first();

            if (!$reporte) {
                $reporte = ReporteLimpieza::create([
                    'empresa_id'      => 1,
                    'tipo'            => 'limpieza',
                    'habitacion_id'   => $habitacion->id,
                    'iniciado_por_id' => Auth::id(),
                    'estado'          => 'en_curso',
                    'iniciado_at'     => now(),
                ]);
            }

            $fotosExistentes = $reporte->fotos ?? [];
            if ($request->hasFile('fotos')) {
                foreach ($request->file('fotos') as $foto) {
                    $fotosExistentes[] = $foto->store("limpieza/{$habitacion->id}", 'public');
                }
            }

            $accion = $request->input('accion', 'guardar');

            if ($accion === 'completar') {
                $reporte->update([
                    'observaciones'   => $request->observaciones,
                    'fotos'           => $fotosExistentes,
                    'estado'          => 'completado',
                    'limpiado_por_id' => Auth::id(),
                    'completado_at'   => now(),
                ]);

                $tipoLabel = $reporte->tipo === 'mantenimiento' ? 'mantenimiento' : 'limpieza';
                // Si es limpieza post-checkout → disponible. Si es mantenimiento de huésped → sigue ocupada
                if ($reporte->tipo !== 'mantenimiento') {
                    // Finalizar estancia activa si quedó sin cerrar
                    Estancia::where('habitacion_id', $habitacion->id)
                        ->where('estado', 'ocupada')
                        ->update([
                            'estado'         => 'finalizada',
                            'checkout_fecha' => Carbon::today()->toDateString(),
                            'checkout_hora'  => Carbon::now()->format('H:i'),
                        ]);
                    $habitacion->update(['estado' => 'disponible', 'observaciones' => $request->observaciones]);
                }

                $mensaje = 'Hab. ' . $habitacion->numero . ' — ' . $tipoLabel . ' completada por ' . Auth::user()->nombre;
                Notificacion::crear('limpieza_completada', $mensaje, $habitacion->id);
                Historial::log('habitacion_limpia', $mensaje, 'Habitacion', $habitacion->id);
                return back()->with('success', "✓ Habitación {$habitacion->numero} lista.");
            }

            $reporte->update([
                'observaciones' => $request->observaciones,
                'fotos'         => $fotosExistentes,
            ]);
            return back()->with('success', "Notas guardadas en Hab. {$habitacion->numero}.");
        }

        public function marcarDisponible(Habitacion $habitacion)
        {
            if (!in_array(Auth::user()->rol, ['admin', 'limpieza'])) {
                abort(403);
            }
            ReporteLimpieza::where('habitacion_id', $habitacion->id)
                ->where('estado', 'pendiente')
                ->update(['estado' => 'completado', 'limpiado_por_id' => Auth::id(), 'completado_at' => now()]);
            // Finalizar estancia activa si quedó sin cerrar (ej: checkout hecho fuera del flujo normal)
            Estancia::where('habitacion_id', $habitacion->id)
                ->where('estado', 'ocupada')
                ->update([
                    'estado'          => 'finalizada',
                    'checkout_fecha'  => Carbon::today()->toDateString(),
                    'checkout_hora'   => Carbon::now()->format('H:i'),
                ]);
            $habitacion->update(['estado' => 'disponible']);
            Historial::log('habitacion_limpia', 'Hab. ' . $habitacion->numero . ' (admin)', 'Habitacion', $habitacion->id);
            return back()->with('success', "Habitación {$habitacion->numero} marcada como disponible.");
        }

        public function revertirCheckout(Habitacion $habitacion)
        {
            if (Auth::user()->rol !== 'admin') abort(403);

            $estancia = Estancia::where('habitacion_id', $habitacion->id)
                ->where('estado', 'finalizada')
                ->orderByDesc('updated_at')
                ->firstOrFail();

            // Revertir estancia a ocupada
            $estancia->update([
                'estado'                    => 'ocupada',
                'checkout_fecha'            => null,
                'checkout_hora'             => null,
                'recepcionista_checkout_id' => null,
            ]);

            // Revertir habitación a ocupada
            $habitacion->update(['estado' => 'ocupada']);

            // Cancelar el reporte de limpieza pendiente generado por ese checkout
            ReporteLimpieza::where('habitacion_id', $habitacion->id)
                ->whereIn('estado', ['pendiente', 'en_curso'])
                ->delete();

            $nombre = $estancia->cliente->nombre ?? 'huésped';
            Historial::log('checkout_revertido', "Checkout revertido en Hab. {$habitacion->numero} ({$nombre})", 'Estancia', $estancia->id);

            return back()->with('success', "Checkout revertido — Hab. {$habitacion->numero} vuelve a estado ocupada ({$nombre}).");
        }

        public function checkout()
        {
            // La salida más próxima (o ya vencida) va primero; sin estancia, al final.
            $habitacionesOcupadas = Habitacion::where('estado', 'ocupada')
                ->with(['estanciaActiva.cliente', 'estanciaActiva.pagos'])
                ->get()
                ->sortBy(function (Habitacion $h) {
                    $e = $h->estanciaActiva;
                    if (! $e) {
                        return '9999-12-31 23:59 ' . $h->numero;
                    }
                    $fecha = substr((string) $e->getRawOriginal('checkout_fecha'), 0, 10);
                    $hora  = substr((string) ($e->getRawOriginal('checkout_hora') ?: '12:00'), 0, 5);

                    return $fecha . ' ' . $hora . ' ' . $h->numero;
                })
                ->values();

            $proximosCheckouts = Estancia::with(['habitacion', 'cliente'])
                ->where('estado', 'ocupada')
                ->whereDate('checkout_fecha', '>', today())
                ->whereDate('checkout_fecha', '<=', today()->addDays(2))
                ->orderBy('checkout_fecha')
                ->orderBy('checkout_hora')
                ->get();

            return view('habitaciones.checkout', compact('habitacionesOcupadas', 'proximosCheckouts'));
        }

        public function limpiezaHoy()
        {
            $inicioHoy = Carbon::today('America/Lima');
            $finHoy    = $inicioHoy->copy()->endOfDay();

            $limpiezasHoy = ReporteLimpieza::where('estado', 'completado')
                ->whereBetween('completado_at', [$inicioHoy, $finHoy])
                ->with(['habitacion', 'limpiadoPor', 'iniciadoPor'])
                ->orderBy('completado_at')
                ->get();

            $pendientes = ReporteLimpieza::whereIn('estado', ['pendiente', 'en_curso'])
                ->with(['habitacion', 'iniciadoPor'])
                ->orderBy('created_at')
                ->get();

            return view('habitaciones.limpieza-hoy', compact('limpiezasHoy', 'pendientes'));
        }

        public function ocupacionLimpieza()
        {
            $habitaciones = Habitacion::orderBy('numero')
                ->with(['estanciaActiva.cliente'])
                ->get();

            $ocupadas      = $habitaciones->where('estado', 'ocupada');
            $disponibles   = $habitaciones->where('estado', 'disponible');
            $mantenimiento = $habitaciones->where('estado', 'mantenimiento');

            // Por horas: cuándo salen frente al fin del turno de limpieza.
            $horas = \App\Support\HorasLimpieza::hoy($ocupadas);

            return view('habitaciones.ocupacion_limpieza', compact(
                'ocupadas', 'disponibles', 'mantenimiento', 'horas'
            ));
        }






}

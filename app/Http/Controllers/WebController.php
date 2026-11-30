<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\IcalFeed;
use App\Models\Reserva;
use App\Models\WebTipoOverride;
use App\Services\IcalReservas;
use App\Services\TarifarioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class WebController extends Controller
{
    public function __construct(private TarifarioService $tarifario)
    {
    }

    /**
     * Torre de control: muestra tipo por tipo lo que ve el publico en
     * mihostal.example.com (leyendo la MISMA cache de 60s que
     * BookingController::apiTarifario, para que precio y disponibilidad
     * mostrados aqui sean provablemente los mismos que devuelve el
     * endpoint publico en esa ventana), y marca anomalias (0 unidades
     * vendibles, o todas ocupadas/no_disponible). El total vendible por
     * tipo se calcula en vivo (no desde la cache) porque la deteccion de
     * "0 unidades, no aparece en la web" necesita el estado actual del
     * ERP para TODOS los tipos, incluidos los que paraWeb() ya excluye
     * por no tener stock. No incluye formularios de edicion: el precio
     * se sigue editando en Habitaciones. Si ocultarlo o mostrarlo en la
     * web es una decision manual (independiente del stock), se hace con
     * el boton de esta pagina.
     */
    public function index()
    {
        $habitaciones   = $this->tarifario->habitacionesVendibles();
        $totalesPorTipo = $habitaciones->countBy('tipo');
        $overrides      = $this->tarifario->overridesPorTipo();

        // Misma clave y closure que BookingController::apiTarifario(): si el
        // publico ya pidio el tarifario en los ultimos 60s, esta pagina lee
        // exactamente ese mismo snapshot en vez de recalcularlo.
        $cache      = Cache::remember('tarifario_web', 60, fn () => [
            'generado_en' => now()->utc()->format('Y-m-d\TH:i:s\Z'),
            'tipos'       => $this->tarifario->paraWeb(),
        ]);
        $porTipoWeb = collect($cache['tipos'])->keyBy('tipo');

        $filas = [];
        foreach ($this->tarifario->tiposMeta as $key => $meta) {
            $totalVendible = $totalesPorTipo[$key] ?? 0;
            $datosWeb      = $porTipoWeb->get($key);
            $disponibles   = $datosWeb['disponibles'] ?? 0;
            $precioDesde   = $datosWeb['precio_desde'] ?? null;
            $override      = $overrides[$key] ?? null;
            $ocultoManual  = (bool) ($override?->oculto ?? false);

            $anomalia = null;
            if ($ocultoManual) {
                $anomalia = 'Oculto manualmente'
                    .($override->actualizado_por ? ' por '.$override->actualizado_por : '')
                    .($override->updated_at ? ' · '.$override->updated_at->diffForHumans() : '');
            } elseif ($totalVendible === 0) {
                $anomalia = 'Sin habitaciones vendibles — no aparece en la web';
            } elseif ($disponibles === 0) {
                $anomalia = 'Todas ocupadas o no disponibles ahora mismo';
            }

            $filas[] = [
                'tipo'          => $key,
                'label'         => $meta['label'],
                'total'         => $totalVendible,
                'disponibles'   => $disponibles,
                'precio_desde'  => $precioDesde,
                'visible_web'   => $totalVendible > 0 && ! $ocultoManual,
                'oculto_manual' => $ocultoManual,
                'anomalia'      => $anomalia,
            ];
        }

        $feedsPorTipo = IcalFeed::withCount('bloqueos')->get()->keyBy('tipo');
        $importadasPorTipo = Reserva::whereNotNull('ical_uid')->activas()
            ->selectRaw('tipo_habitacion, count(*) as total')
            ->groupBy('tipo_habitacion')->pluck('total', 'tipo_habitacion');

        $token = Ajuste::tokenIcal();
        $feeds = [];
        foreach ($this->tarifario->tiposMeta as $key => $meta) {
            $feed = $feedsPorTipo->get($key);
            $desactualizado = $feed && $feed->activo
                && (! $feed->ultima_sync_ok_at || $feed->ultima_sync_ok_at->lt(now()->subHour()));

            $feeds[] = [
                'tipo'               => $key,
                'label'              => $meta['label'],
                'url'                => $feed?->url ?? '',
                'activo'             => (bool) ($feed?->activo ?? false),
                'bloqueos_activos'   => $feed?->bloqueos_count ?? 0,
                'reservas_importadas'=> (int) ($importadasPorTipo[$key] ?? 0),
                'ultimo_intento_at'  => $feed?->ultimo_intento_at,
                'ultima_sync_ok_at'  => $feed?->ultima_sync_ok_at,
                'ultimo_error'       => $feed?->ultimo_error,
                'desactualizado'     => $desactualizado,
                'export_url'         => route('ical.export', ['tipo' => $key, 'token' => $token]),
            ];
        }

        return view('web.index', [
            'filas'      => $filas,
            'generadoEn' => $cache['generado_en'],
            'feeds'      => $feeds,
        ]);
    }

    /**
     * Alterna el override manual de visibilidad de un tipo. Instantaneo:
     * invalida la cache del tarifario publico para que el cambio se vea
     * de inmediato en mihostal.example.com, sin esperar a que expire.
     */
    public function toggleTipo(string $tipo): RedirectResponse
    {
        abort_unless(array_key_exists($tipo, $this->tarifario->tiposMeta), 404);

        $actual = WebTipoOverride::firstOrNew(['tipo' => $tipo]);
        $actual->oculto          = ! $actual->oculto;
        $actual->actualizado_por = Auth::user()->nombre ?? null;
        $actual->save();

        Cache::forget('tarifario_web');

        return redirect()->route('web.index')->with('status', $actual->oculto
            ? "\"{$this->tarifario->tiposMeta[$tipo]['label']}\" ahora esta oculto en la web."
            : "\"{$this->tarifario->tiposMeta[$tipo]['label']}\" ahora es visible en la web.");
    }

    /**
     * Crea o actualiza la URL del feed iCal de un tipo (p.ej. el export
     * de "Sincronizar calendarios" de Booking.com). Guardar no dispara
     * una sincronizacion por si sola: el scheduler la corre cada 15
     * minutos, o se puede forzar con el boton "Sincronizar ahora".
     */
    public function guardarIcal(Request $request, string $tipo): RedirectResponse
    {
        abort_unless(array_key_exists($tipo, $this->tarifario->tiposMeta), 404);

        $data = $request->validate([
            'url'    => 'nullable|url|max:2048',
            'activo' => 'nullable|boolean',
        ]);

        if (blank($data['url'] ?? null)) {
            $feed = IcalFeed::where('tipo', $tipo)->first();
            $canceladas = 0;

            if ($feed) {
                // Las reservas que trajo ese feed dejan de tener quien las
                // mantenga: se cierran para no bloquear cupo para siempre.
                $canceladas = app(IcalReservas::class)->cancelarTodasDelFeed($feed);
                $feed->delete();
            }

            return redirect()->route('web.index')->with('status', 'Feed de calendario eliminado.'
                .($canceladas > 0 ? " Se cancelaron {$canceladas} reserva(s) que venían de ese calendario." : ''));
        }

        IcalFeed::updateOrCreate(
            ['tipo' => $tipo],
            ['url' => $data['url'], 'activo' => (bool) ($data['activo'] ?? false)]
        );

        return redirect()->route('web.index')->with('status', 'Feed de calendario guardado.');
    }

    /**
     * Cambia el token de las URLs iCal. Se usa si la URL se filtró: deja
     * de servir la anterior, y hay que volver a pegarla en Booking.com.
     */
    public function regenerarTokenIcal(): RedirectResponse
    {
        Ajuste::regenerarTokenIcal(Auth::user()->nombre ?? null);

        return redirect()->route('web.index')->with('status',
            'Token regenerado: vuelve a copiar las URLs en el extranet de Booking.com, las anteriores ya no funcionan.');
    }

    /** Fuerza la sincronizacion de un solo feed, sin esperar al scheduler. */
    public function sincronizarIcal(string $tipo): RedirectResponse
    {
        abort_unless(array_key_exists($tipo, $this->tarifario->tiposMeta), 404);

        Artisan::call('ical:sync', ['tipo' => $tipo]);

        return redirect()->route('web.index')->with('status', 'Sincronización ejecutada para "'.$this->tarifario->tiposMeta[$tipo]['label'].'".');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Estancia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class ResenaController extends Controller
{
    /**
     * Enlaces publicos de resena. TripAdvisor y Google aceptan resenas de
     * cualquier huesped; Booking.com solo permite resenar a quien reservo
     * por ese canal (no lo sabemos con certeza para cada estancia), asi
     * que no se incluye para no pedir algo que el huesped no puede hacer.
     */
    private const LINK_TRIPADVISOR = 'https://www.tripadvisor.com/Hotel_Review-g294316-d33981652-Reviews-Llama_Llama_Hostel_Coworking-Lima_Lima_Region.html';
    private const LINK_GOOGLE      = null; // pendiente: link corto de "Pedir resenas" del Perfil de Negocio de Google

    /** Ventana de espera tras el checkout antes de pedir la resena. */
    private const HORAS_ESPERA = 24;

    /** No mostrar checkouts mas viejos que esto: pedir una resena de hace un mes se siente fuera de lugar. */
    private const DIAS_LIMITE = 14;

    public function index()
    {
        $estancias = Estancia::with(['cliente', 'habitacion'])
            ->where('empresa_id', Auth::user()->empresa_id)
            ->where('estado', 'finalizada')
            ->whereNull('resena_solicitada_at')
            ->whereRaw("TIMESTAMP(checkout_fecha, checkout_hora) <= ?", [now()->subHours(self::HORAS_ESPERA)])
            ->whereRaw("TIMESTAMP(checkout_fecha, checkout_hora) >= ?", [now()->subDays(self::DIAS_LIMITE)])
            ->orderBy('checkout_fecha')
            ->orderBy('checkout_hora')
            ->get();

        $filas = $estancias->map(function (Estancia $e) {
            $telefonoCrudo = $e->cliente?->whatsapp ?: $e->cliente?->telefono;
            $telefono      = $telefonoCrudo ? preg_replace('/\D/', '', $telefonoCrudo) : null;
            // Un numero real siempre trae codigo de pais + numero: menos de 9
            // digitos es casi siempre un dato de prueba o incompleto.
            $telefonoValido = $telefono && strlen($telefono) >= 9;

            return [
                'id'              => $e->id,
                'huesped'         => $e->cliente?->nombre ?? 'Huésped',
                'habitacion'      => $e->habitacion?->numero,
                'checkout'        => $e->checkout_fecha,
                'telefono_valido' => $telefonoValido,
                'wa_link'         => $telefonoValido
                    ? 'https://wa.me/'.$telefono.'?text='.urlencode($this->mensaje($e->cliente?->nombre ?? ''))
                    : null,
            ];
        });

        return view('resenas.index', ['filas' => $filas]);
    }

    public function marcarEnviada(Estancia $estancia): RedirectResponse
    {
        abort_unless($estancia->empresa_id === Auth::user()->empresa_id, 404);

        $estancia->update(['resena_solicitada_at' => now()]);

        return redirect()->route('resenas.index')->with('status', 'Marcada como enviada.');
    }

    private function mensaje(string $nombre): string
    {
        $saludo = $nombre !== '' ? "Hola {$nombre}!" : 'Hola!';
        $links  = self::LINK_TRIPADVISOR;
        if (self::LINK_GOOGLE) {
            $links = self::LINK_GOOGLE."\n".self::LINK_TRIPADVISOR;
        }

        return "{$saludo} Gracias por hospedarte en Mi Hostal Hostel 🏨. Si te gustó tu estadía, nos ayudaría muchísimo que nos dejes una reseña rápida:\n\n{$links}\n\n¡Gracias!";
    }
}

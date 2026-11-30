<?php

namespace App\Http\Middleware;

use App\Models\CasaLlamaReserva;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Pantallas de Sala de Eventos con dinero y contactos: solo administración. */
class SoloAdministracionCasaLlama
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! CasaLlamaReserva::administraCasaLlama($request->user())) {
            return redirect()->route('casallama.index')
                ->with('error', 'Esa parte de Sala de Eventos la lleva su administración.');
        }

        return $next($request);
    }
}

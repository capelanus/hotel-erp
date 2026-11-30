<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * La administración de Sala de Eventos es un rol de fuera del hostal: solo ve su
 * módulo. Cualquier otra pantalla del ERP lo devuelve a su agenda.
 *
 * Va en el grupo web completo (y no ruta por ruta) para que una pantalla
 * nueva del hotel nunca quede abierta por olvido.
 */
class LimitarCasaLlama
{
    private const PERMITIDOS = ['casallama.', 'profile.', 'logout', 'login', 'password.', 'verification.', 'cambiar-password'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $user->esCasaLlama()) {
            return $next($request);
        }

        $nombre = (string) optional($request->route())->getName();
        foreach (self::PERMITIDOS as $p) {
            if (str_starts_with($nombre, $p)) {
                return $next($request);
            }
        }

        if ($request->expectsJson()) {
            abort(403, 'Tu usuario solo tiene acceso a Sala de Eventos.');
        }

        return redirect()->route('casallama.index');
    }
}

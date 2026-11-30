<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SoloAdmin
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $rolesPermitidos = count($roles) > 0 ? $roles : ['admin', 'empleado'];

        if (!in_array(auth()->user()?->rol, $rolesPermitidos)) {
            return redirect()->route('dashboard')->with('error', 'No tienes permiso para acceder a esta sección.');
        }

        return $next($request);
    }
}

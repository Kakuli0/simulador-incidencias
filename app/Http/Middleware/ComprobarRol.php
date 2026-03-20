<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ComprobarRol
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        /*
        Comprueba si el usuario está autenticado y si su rol está en la lista de roles permitidos.
        Si no es así, redirige al dashboard con un mensaje de error.
        */
        if (auth()->check() && in_array(auth()->user()->rol, $roles)) {
            return $next($request);
        }

        return redirect()->route('dashboard')->with('error', 'No tienes permisos para acceder a esta sección.');
    }
}

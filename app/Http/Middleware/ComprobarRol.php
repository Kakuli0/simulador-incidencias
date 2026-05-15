<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ComprobarRol {
    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @param Closure $next
     * @param array $roles
     * @return Response
     * Comprueba si el usuario está autenticado y si su rol está en la lista de roles permitidos.
     */
    public function manejar_rol(Request $request, Closure $next, ...$roles): Response {
        $user = $request->user();

        //Si el usuario está autenticado y su rol está en la lista de roles permitidos
        if ($user && in_array($user->rol, $roles)) {
            return $next($request); //Permite el acceso
        }

        //Si no es así, redirige al dashboard con un mensaje de error
        return redirect()->route('dashboard')->with('error', 'No tienes permisos para acceder a esta sección.');
    }
}
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Modo;
use App\Models\Asignacion;
use Illuminate\Support\Facades\Auth;

class CheckAsignacionPendiente
{
    /**
     * @author Rafael Osuna
     * @param Request $request
     * @param Closure $next
     * @return Response
     * Comprueba si el técnico tiene una asignación pendiente para el modo solicitado
     */
    public function handle(Request $request, Closure $next): Response
    {
        $modoId = $request->modo_id;

        if (!$modoId) {
            return redirect()->route('tecnico.inicio')->with('error', 'Debes seleccionar un simulacro para continuar.');
        }

        $modo = Modo::find($modoId);
        if (!$modo) {
            return redirect()->route('tecnico.inicio')->with('error', 'El simulacro solicitado no existe.');
        }

        $asignacion = Asignacion::where('user_id', Auth::id())
            ->where('modo_id', $modoId)
            ->where('estado', 'pendiente')
            ->first();

        if (!$asignacion) {
            return redirect()->route('tecnico.inicio')->with('error', 'No tienes una asignación pendiente para este simulacro.');
        }

        //Compartimos los objetos con el request
        $request->attributes->set('asignacion_pendiente', $asignacion);
        $request->attributes->set('modo_simulacro', $modo);

        return $next($request);
    }
}

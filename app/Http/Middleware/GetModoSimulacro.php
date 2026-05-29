<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Modo;

class GetModoSimulacro
{
    /**
     * @author Rafael Osuna
     * @param Request $request
     * @param Closure $next
     * @return Response
     * Obtiene el modo de simulacro solicitado
     */
    public function handle(Request $request, Closure $next): Response
    {
        $modoId = $request->modo_id;

        if (!$modoId) {
            return redirect()->route('gestion.inicio')->with('error', 'Debes seleccionar un simulacro para continuar.');
        }

        $modo = Modo::find($modoId);
        
        if (!$modo) {
            return redirect()->back()->with('error', 'El simulacro solicitado no existe.');
        }

        $request->attributes->set('modo_simulacro', $modo);

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class CheckConversacionPropia
{
    /**
     * @author Rafael Osuna
     * @param Request $request
     * @param Closure $next
     * @return Response
     * Comprueba si la conversación (simulacro) pertenece al usuario autenticado
     */
    public function handle(Request $request, Closure $next): Response
    {
        $id = $request->route('id');

        if (!$id) {
            return $next($request);
        }

        $conversacion = DB::table('conversaciones')
            ->join('modos', 'conversaciones.modo_id', '=', 'modos.id')
            ->where('conversaciones.usuario_id', Auth::id())
            ->where('conversaciones.id', $id)
            ->select([
                'conversaciones.*',
                'modos.nombre as modo_nombre',
                'modos.dificultad as modo_dificultad',
                'modos.tipo as modo_tipo'
            ])
            ->first();

        if (!$conversacion) {
            return redirect()->back()->with('error', 'Examen no encontrado o no tienes permiso para verlo.');
        }

        $request->attributes->set('conversacion_propia', $conversacion);

        return $next($request);
    }
}

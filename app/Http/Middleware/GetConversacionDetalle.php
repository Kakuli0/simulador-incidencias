<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\DB;

class GetConversacionDetalle
{
    /**
     * @author Rafael Osuna
     * @param Request $request
     * @param Closure $next
     * @return Response
     * Obtiene los detalles de una conversación para la vista de gestión
     */
    public function handle(Request $request, Closure $next): Response
    {
        $id = $request->route('id');

        if (!$id) {
            return $next($request);
        }

        $conversacion = DB::table('conversaciones')
            ->join('modos', 'conversaciones.modo_id', '=', 'modos.id')
            ->join('users', 'conversaciones.usuario_id', '=', 'users.id')
            ->where('conversaciones.id', $id)
            ->select([
                'conversaciones.*',
                'modos.nombre as modo_nombre',
                'modos.dificultad as modo_dificultad',
                'modos.tipo as modo_tipo',
                'users.name as usuario_nombre'
            ])
            ->first();

        if (!$conversacion) {
            return redirect()->back()->with('error', 'Examen no encontrado.');
        }

        $request->attributes->set('conversacion_detalle', $conversacion);

        return $next($request);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Conversacione;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EstadisticaController extends Controller {
    /**
     * @author Rafael Osuna
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     * Obtiene los datos estadísticos globales y por técnico para el dashboard.
     */
    public function getDatos(Request $request) {
        // 1. Calcular la media global de todas las notas en la tabla conversaciones
        $mediaGlobal = Conversacione::avg('nota');

        // 2. Obtener la media individual de cada técnico para el gráfico de barras
        $usuariosNotas = User::where('rol', 'tecnico')
            ->withAvg('conversaciones', 'nota') // Agrega la columna virtual 'conversaciones_avg_nota'
            ->get()
            ->map(function($user) {
                return [
                    'name' => $user->name,
                    'media' => round($user->conversaciones_avg_nota, 2) ?? 0 // Redondeo a 2 decimales
                ];
            });

        // 3. Preparar la respuesta base
        $datosResponse = [
            'mediaGlobal' => round($mediaGlobal, 2),
            'usuariosNotas' => $usuariosNotas,
        ];

        // 4. Si se solicita un técnico específico (filtro), calcular su media particular
        if ($request->filled('tecnico_id')) {
            $mediaTecnico = Conversacione::where('usuario_id', $request->tecnico_id)->avg('nota');
            $datosResponse['mediaTecnico'] = round($mediaTecnico, 2);
            $datosResponse['nombreTecnico'] = User::find($request->tecnico_id)->name;
        }

        // 5. Retornar los datos en formato JSON para la petición AJAX
        return response()->json($datosResponse);
    }
}


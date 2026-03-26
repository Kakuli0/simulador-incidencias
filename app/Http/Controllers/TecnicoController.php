<?php

namespace App\Http\Controllers;

use App\Models\Conversacion;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
 
use Illuminate\Http\Request;
use App\Models\Modo;
use App\Models\Conversacione;

use App\Models\Asignacion;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TecnicoController extends Controller {
    // Se usa en routes/web.php: Route::get('/inicio', [TecnicoController::class, 'inicio'])->name('tecnico.inicio');
    // muestra las asignaciones pendientes de simulacro correspondientes al tecnico en el inicio
    public function inicio() {
        $user = Auth::user();
        $asignaciones = Asignacion::where('user_id', $user->id)
            ->where('estado', 'pendiente')
            ->with('modo')
            ->get();
        return view('tecnico.inicio', compact('asignaciones'));
    }

    // Se usa en routes/web.php: Route::get('/ver_simulacros', [TecnicoController::class, 'ver_simulacros'])->name('tecnico.ver_simulacros');
    // Se usa en el menu de navegacion para ver todas las conversaciones del tecnico, notas y transcripciones realizadas
    public function ver_simulacros() {
    
        $user = Auth::user();        
        $conversacion_user = DB::table('conversaciones')
        ->join('modos', 'conversaciones.modo_id', '=', 'modos.id')
        ->where('conversaciones.usuario_id', $user->id)
        ->select('conversaciones.*', 'modos.nombre as modo_nombre','modos.dificultad as modo_dificultad')
        ->get();

        return view('tecnico.ver_simulacros', compact('conversacion_user'));
    }
    // Se usa en routes/web.php: Route::get('/simulacros/{id}', [TecnicoController::class, 'ver_transcripcion'])->name('transcripcion.mostrar');
    // muestra la transcripcion completa de una conversacion en concreto al hacer click sobre el nombre del tipo de examen
    public function ver_transcripcion($id)
    {
        $user = Auth::user();

        $conversacion = DB::table('conversaciones')
            ->join('modos', 'conversaciones.modo_id', '=', 'modos.id')
            ->where('conversaciones.usuario_id', $user->id)
            ->where('conversaciones.id', $id)
            ->select(
                'conversaciones.*',
                'modos.nombre as modo_nombre',
                'modos.dificultad as modo_dificultad'
            )
            ->first();        

        return view('tecnico.ver_transcripcion', compact('conversacion'));
    }

    // Se usa en routes/web.php: Route::get('/realizar_simulacro', [TecnicoController::class, 'realizar_simulacro'])->name('tecnico.realizar_simulacro');
    // me lleva a realizar el simulacro correspondiente a la asignacion
    public function realizar_simulacro(Request $request) {
        $modo = Modo::findOrFail($request->modo_id);        
        try {
        $response = Http::post(
            "https://generativelanguage.googleapis.com/v1/models/gemini-2.5-flash:generateContent?key=" . env('GEMINI_API_KEY'),
            [
                "contents" => [
                    [
                        "parts" => [
                            ["text" => $modo->prompt]
                        ]
                    ]
                ]
            ]
        );

        if ($response->failed()) {
            Log::error("Error Gemini: " . $response->body());
            $contenidoIA = "Error al generar el simulacro.";
        } else {
            $data = $response->json();

            if (!isset($data['candidates'][0]['content']['parts'][0]['text'])) {
                Log::error("Respuesta inesperada Gemini", $data);
                $contenidoIA = "Error en la respuesta de la IA.";
            } else {
                $contenidoIA = $data['candidates'][0]['content']['parts'][0]['text'];
            }
        }

        } catch (\Exception $e) {
            Log::error("Excepción Gemini: " . $e->getMessage());
            $contenidoIA = "Error al conectar con la IA.";
        }

        return view('tecnico.realizar_simulacro', [
            'modo' => $modo,
            'contenidoIA' => $contenidoIA
        ]);

         
    }
}

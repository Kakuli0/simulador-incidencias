<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
 
use Illuminate\Http\Request;
use App\Models\Modo;
use App\Models\Conversacione;
use App\Models\Asignacion;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Services\PromptService;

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
                'modos.dificultad as modo_dificultad',
                'modos.tipo as modo_tipo'
            )
            ->first();        

        if (!$conversacion) {
            return redirect()->back()->with('error', 'Examen no encontrado.');
        }

        // Si es de tipo texto (examen), decodificamos el JSON
        $datos_examen = null;
        if ($conversacion->modo_tipo === 'texto') {
            $datos_examen = json_decode($conversacion->transcripcion, true);
        }

        return view('tecnico.ver_transcripcion', compact('conversacion', 'datos_examen'));
    }

    // Se usa en routes/web.php: Route::get('/realizar_simulacro', [TecnicoController::class, 'realizar_simulacro'])->name('tecnico.realizar_simulacro');
    // me lleva a realizar el simulacro correspondiente a la asignacion
    public function realizar_simulacro(Request $request) {
        $modo = Modo::findOrFail($request->modo_id);        
        
        $examen = null;
        if ($modo->tipo === 'texto') {
            $json = preg_replace('/^```json|```$/m', '', $modo->prompt);
            $examen = json_decode($json, true);
        }
        
        return view('tecnico.realizar_simulacro', [
            'modo' => $modo,
            'examen' => $examen
        ]);
    }
    public function corregir(Request $request)
    {
        // Limpiar el JSON de posibles backticks de Gemini
        $json = preg_replace('/^```json|```$/m', '', $request->examen);
        $examen = json_decode($json, true);
        
        if (!$examen || !isset($examen['preguntas'])) {
            return redirect()->back()->with('error', 'Error al procesar el examen.');
        }

        $respuestas = $request->respuestas;
        $correctas = 0;
        $total = count($examen['preguntas']);

        foreach ($examen['preguntas'] as $i => $pregunta) {
            // Comprobamos si la respuesta enviada coincide con la correcta
            if (isset($respuestas[$i]) && $respuestas[$i] == $pregunta['respuesta_correcta']) {
                $correctas++;
            }
        }

        $nota = ($total > 0) ? ($correctas / $total) * 10 : 0;

        //observaciones 
        $observaciones = "";
        if ($nota < 5) {
            $observaciones = "Insuficiente";
        } else if ($nota < 7) {
            $observaciones = "Suficiente";
        } else if ($nota < 8) {
            $observaciones = "Notable";
        } else {
            $observaciones = "Sobresaliente";
        }

        $modo = Modo::find($request->modo_id);

        // Guardar el resumen en la tabla conversaciones para que quede constancia del resultado
        Conversacione::create([
            'usuario_id' => Auth::id(),
            'modo_id' => $request->modo_id,
            'transcripcion' => json_encode([
                'preguntas' => $examen['preguntas'],
                'respuestas_usuario' => $respuestas
            ]),
            'nota' => $nota, 
            'observacion' => $observaciones
        ]);

        // Modificar las asignaciones pendientes de este examen a este usuario y cambiar el estado a realizado
        // Se usa update() masivo para asegurar que si hay copias pendientes del mismo modo se marquen todas
        Asignacion::where('user_id', Auth::id())
            ->where('modo_id', $request->modo_id)
            ->where('estado', 'pendiente')
            ->update(['estado' => 'realizado']);

        return view('tecnico.realizar_simulacro', [
            'modo' => $modo,
            'examen' => $examen,
            'nota' => $nota,
            'correctas' => $correctas,
            'total' => $total,
            'observaciones' => $observaciones,
            'respuestas' => $respuestas 
        ]);
    }
    
    /**
     * Finaliza un simulacro de voz, solicita la evaluación a la IA y guarda los resultados.
     */
    public function finalizar_voz(Request $request) {
        $request->validate([
            'modo_id' => 'required|exists:modos,id',
            'history' => 'nullable|string' // Historial JSON proveniente del frontend
        ]);

        $modo = Modo::find($request->modo_id);
        $history = json_decode($request->history, true) ?? [];

        // 1. Solicitar a la IA que evalúe el desempeño del técnico basándose en el historial
        $evaluacion = PromptService::evaluarConversacion($modo, $history);

        // 2. Registrar la conversación completa y su nota en la base de datos
        Conversacione::create([
            'usuario_id' => Auth::id(),
            'modo_id' => $request->modo_id,
            'transcripcion' => json_encode($history),
            'nota' => $evaluacion['nota'] ?? 0,
            'observacion' => $evaluacion['observaciones'] ?? 'Sin observaciones'
        ]);

        // 3. Actualizar el estado de la asignación para que deje de aparecer en el Inicio
        Asignacion::where('user_id', Auth::id())
            ->where('modo_id', $request->modo_id)
            ->where('estado', 'pendiente')
            ->update(['estado' => 'realizado']);

        return redirect()->route('tecnico.inicio')->with('success', 'Simulacro de voz finalizado y evaluado correctamente.');
    }
}

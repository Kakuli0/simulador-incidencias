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
    /**
     * @author Rafael Osuna
     * @return \Illuminate\View\View
     * Muestra la vista de inicio con las asignaciones pendientes
     * Se usa en routes/web.php: Route::get('/inicio', [TecnicoController::class, 'inicio'])->name('tecnico.inicio');
     */
    public function inicio() {
        $user = Auth::user(); //Obtiene el usuario autenticado
        $asignaciones = Asignacion::where('user_id', $user->id) //Obtiene las asignaciones del usuario
            ->where('estado', 'pendiente') //Filtra por las asignaciones pendientes
            ->with('modo') //Obtiene el modo de simulacro
            ->get(); //Obtiene todas las asignaciones

        //Devuelve la vista de inicio
        return view('tecnico.inicio', compact('asignaciones'));
    }

    /**
     * @author Rafael Osuna / Alonso Coronado
     * @param Request $request
     * @return \Illuminate\View\View
     * Muestra la vista de simulacros con las conversaciones realizadas.
     */
    public function ver_simulacros(Request $request) {
        $user = Auth::user(); //Obtiene el usuario autenticado
        
        $query = Conversacione::with('modo') //Carga relación
            ->where('usuario_id', $user->id);

        //Filtro por nombre/ID del simulacro (modo)
        if ($request->filled('nombre_simulacros')) {
            $query->where('modo_id', $request->nombre_simulacros);
        }

        //Ordenar por notas
        if ($request->filled('ordenar_notas')) {
            $direccion = $request->ordenar_notas === 'mayorNotas' ? 'DESC' : 'ASC';
            $query->orderBy('nota', $direccion);
        } else {
            $query->orderBy('created_at', 'DESC'); //Por defecto los más recientes
        }

        $conversacion_user = $query->get();
        $modosDistintos = Modo::all(); //Para el dropdown de filtros

        return view('tecnico.ver_simulacros', compact('conversacion_user', 'modosDistintos'));
    }
    /**
     * @author Rafael Osuna
     * @return \Illuminate\View\View
     * Muestra la transcripcion completa de una conversacion en concreto al hacer click sobre el nombre del tipo de examen
     * Se usa en routes/web.php: Route::get('/simulacros/{id}', [TecnicoController::class, 'ver_transcripcion'])->name('transcripcion.mostrar');
     */
    public function ver_transcripcion($id) {
        $user = Auth::user(); //Obtiene el usuario autenticado

        $conversacion = DB::table('conversaciones') //Obtiene la transcripcion del simulacro
            ->join('modos', 'conversaciones.modo_id', '=', 'modos.id') //Une la tabla de modos
            ->where('conversaciones.usuario_id', $user->id) //Filtra por el ID del usuario
            ->where('conversaciones.id', $id) //Filtra por el ID del simulacro
            ->select(
                'conversaciones.*',
                'modos.nombre as modo_nombre',
                'modos.dificultad as modo_dificultad',
                'modos.tipo as modo_tipo'
            )
            ->first(); //Obtiene la transcripcion del simulacro

        //Si no se encuentra la transcripcion
        if (!$conversacion) {
            return redirect()->back()->with('error', 'Examen no encontrado.');
        }

        //Si es de tipo texto (examen), decodificamos el JSON
        $datos_examen = null;
        if ($conversacion->modo_tipo === 'texto') {
            $datos_examen = json_decode($conversacion->transcripcion, true);
        }

        //Devuelve la vista de transcripcion
        return view('tecnico.ver_transcripcion', compact('conversacion', 'datos_examen'));
    }

    /**
     * @author Rafael Osuna
     * @return \Illuminate\View\View
     * Muestra la vista de simulacro para realizar el simulacro correspondiente a la asignacion
     * Se usa en routes/web.php: Route::get('/realizar_simulacro', [TecnicoController::class, 'realizar_simulacro'])->name('tecnico.realizar_simulacro');
     */
    public function realizar_simulacro(Request $request) {
        $user = Auth::user();

        //Verificamos que el usuario tenga este modo asignado y esté pendiente
        $asignacion = Asignacion::where('user_id', $user->id)
            ->where('modo_id', $request->modo_id)
            ->where('estado', 'pendiente')
            ->first();

        //Si no existe la asignación o ya está realizada, redirigimos con error
        if (!$asignacion) {
            return redirect()->route('tecnico.inicio')->with('error', 'No tienes permiso para realizar este simulacro o ya ha sido completado.');
        }

        $modo = Modo::findOrFail($request->modo_id); //Obtiene el modo de simulacro
        
        $examen = null; //Inicializa el examen
        if ($modo->tipo === 'texto') { //Si es de tipo texto
            $json = preg_replace('/^```json|```$/m', '', $modo->prompt); //Limpia el JSON
            $examen = json_decode($json, true); //Decodifica el JSON
        }
        
        //Devuelve la vista de simulacro
        return view('tecnico.realizar_simulacro', [
            'modo' => $modo,
            'examen' => $examen
        ]);
    }

    /**
     * @author Rafael Osuna
     * @return \Illuminate\View\View
     * Corrige el simulacro y muestra la nota
     * Se usa en routes/web.php: Route::post('/corregir', [TecnicoController::class, 'corregir'])->name('tecnico.corregir');
     */
    public function corregir(Request $request) {
        // Verificación de seguridad: comprobar asignación pendiente
        $asignacion = Asignacion::where('user_id', Auth::id())
            ->where('modo_id', $request->modo_id)
            ->where('estado', 'pendiente')
            ->first();

        if (!$asignacion) {
            return redirect()->route('tecnico.inicio')->with('error', 'No tienes una asignación pendiente para este simulacro.');
        }

        //Limpiar el JSON de posibles backticks de Gemini
        $json = preg_replace('/^```json|```$/m', '', $request->examen);
        $examen = json_decode($json, true);
        
        //Si no se puede decodificar el JSON
        if (!$examen || !isset($examen['preguntas'])) {
            return redirect()->back()->with('error', 'Error al procesar el examen.');
        }

        $respuestas = $request->respuestas; //Obtiene las respuestas
        $correctas = 0; //Inicializa el contador de respuestas correctas
        $total = count($examen['preguntas']); //Obtiene el total de preguntas

        //Recorre todas las preguntas
        foreach ($examen['preguntas'] as $i => $pregunta) {

            //Comprobamos si la respuesta enviada coincide con la correcta
            if (isset($respuestas[$i]) && $respuestas[$i] == $pregunta['respuesta_correcta']) {
                $correctas++;
            }
        }

        $nota = ($total > 0) ? ($correctas / $total) * 10 : 0; //Calcula la nota

        //Observaciones 
        $observaciones = "";
        if ($nota < 5) { //Si la nota es menor a 5
            $observaciones = "Insuficiente";
        } else if ($nota < 7) { //Si la nota es menor a 7
            $observaciones = "Suficiente";
        } else if ($nota < 8) { //Si la nota es menor a 8
            $observaciones = "Notable";
        } else {
            $observaciones = "Sobresaliente";
        }

        $modo = Modo::find($request->modo_id); //Obtiene el modo de simulacro

        //Guardar en la tabla conversaciones
        Conversacione::create([
            'usuario_id' => Auth::id(), //Obtiene el ID del usuario
            'modo_id' => $request->modo_id, //Obtiene el ID del modo
            'transcripcion' => json_encode([
                'preguntas' => $examen['preguntas'], //Obtiene las preguntas
                'respuestas_usuario' => $respuestas //Obtiene las respuestas
            ]),
            'nota' => $nota, //Obtiene la nota
            'observacion' => $observaciones //Obtiene la observacion
        ]);
        
        // Marcar la asignación como realizada
        $asignacion->estado = 'realizado'; //Cambia el estado a realizado
        $asignacion->save(); //Guarda la asignacion

        //Devuelve la vista de simulacro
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
            'history' => 'nullable|string' //Historial JSON proveniente del frontend
        ]);

        $modo = Modo::find($request->modo_id);
        $history = json_decode($request->history, true) ?? [];

        // Verificación de seguridad: comprobar asignación pendiente
        $asignacion = Asignacion::where('user_id', Auth::id())
            ->where('modo_id', $request->modo_id)
            ->where('estado', 'pendiente')
            ->first();

        if (!$asignacion) {
            return redirect()->route('tecnico.inicio')->with('error', 'No tienes una asignación pendiente para este simulacro.');
        }

        //1. Solicitar a la IA que evalúe el desempeño del técnico basándose en el historial
        $evaluacion = PromptService::evaluarConversacion($modo, $history);

        //2. Registrar la conversación completa y su nota en la base de datos
        Conversacione::create([
            'usuario_id' => Auth::id(),
            'modo_id' => $request->modo_id,
            'transcripcion' => json_encode($history),
            'nota' => $evaluacion['nota'] ?? 0,
            'observacion' => $evaluacion['observaciones'] ?? 'Sin observaciones'
        ]);

        //3. Actualizar el estado de la asignación
        $asignacion->update(['estado' => 'realizado']);

        return redirect()->route('tecnico.inicio')->with('success', 'Simulacro de voz finalizado y evaluado correctamente.');
    }
}
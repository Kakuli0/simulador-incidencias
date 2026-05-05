<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Modo;
use App\Models\Conversacione;
use App\Models\Asignacion;
use App\Services\PromptService;
use App\Http\Requests\DynamicRequestValidator;

class TecnicoController extends Controller {
    /**
     * @author Rafael Osuna
     * @return \Illuminate\View\View
     * Muestra la vista de inicio con las asignaciones pendientes
     */
    public function inicio() {
        $user = Auth::user(); 
        $asignaciones = Asignacion::where('user_id', $user->id)
            ->where('estado', 'pendiente')
            ->with('modo')
            ->get();

        return view('tecnico.inicio', compact('asignaciones'));
    }

    /**
     * @author Rafael Osuna / Alonso Coronado
     * @param DynamicRequestValidator $request
     * @return \Illuminate\View\View
     * Muestra la vista de simulacros con las conversaciones realizadas.
     */
    public function ver_simulacros(DynamicRequestValidator $request) {
        $user = Auth::user();
        
        $query = Conversacione::with('modo')
            ->where('usuario_id', $user->id);

        if ($request->filled('nombre_simulacros')) {
            $query->where('modo_id', $request->nombre_simulacros);
        }

        if ($request->filled('ordenar_notas')) {
            $direccion = $request->ordenar_notas === 'mayorNotas' ? 'DESC' : 'ASC';
            $query->orderBy('nota', $direccion);
        } else {
            $query->orderBy('created_at', 'DESC');
        }

        $conversacion_user = $query->get();
        $modosDistintos = Modo::all();

        return view('tecnico.ver_simulacros', compact('conversacion_user', 'modosDistintos'));
    }

    public function ver_transcripcion($id) {
        $user = Auth::user();

        $conversacion = DB::table('conversaciones')
            ->join('modos', 'conversaciones.modo_id', '=', 'modos.id')
            ->where('conversaciones.usuario_id', $user->id)
            ->where('conversaciones.id', $id)
            ->select([
                'conversaciones.*',
                'modos.nombre as modo_nombre',
                'modos.dificultad as modo_dificultad',
                'modos.tipo as modo_tipo'
            ])
            ->first();

        if (!$conversacion) {
            return redirect()->back()->with('error', 'Examen no encontrado.');
        }

        // Decodificamos la transcripción según el tipo
        $datos_transcripcion = json_decode($conversacion->transcripcion, true);

        return view('tecnico.ver_transcripcion', [
            'conversacion' => $conversacion,
            'datos_examen' => ($conversacion->modo_tipo === 'texto') ? $datos_transcripcion : null,
            'historial_voz' => ($conversacion->modo_tipo === 'voz') ? $datos_transcripcion : null
        ]);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param DynamicRequestValidator $request
     * @return \Illuminate\View\View
     * Realiza un simulacro de examen de texto.
     */
    public function realizar_simulacro(DynamicRequestValidator $request) {
        $user = Auth::user();

        $asignacion = Asignacion::where('user_id', $user->id)
            ->where('modo_id', $request->modo_id)
            ->where('estado', 'pendiente')
            ->first();

        if (!$asignacion) {
            return redirect()->route('tecnico.inicio')->with('error', 'No tienes permiso para realizar este simulacro o ya ha sido completado.');
        }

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

    /**
     * Corrige el simulacro y muestra la nota
     */
    public function corregir(DynamicRequestValidator $request) {
        $asignacion = Asignacion::where('user_id', Auth::id())
            ->where('modo_id', $request->modo_id)
            ->where('estado', 'pendiente')
            ->first();

        if (!$asignacion) {
            return redirect()->route('tecnico.inicio')->with('error', 'No tienes una asignación pendiente para este simulacro.');
        }

        $modo = Modo::findOrFail($request->modo_id);
        $json = preg_replace('/^```json|```$/m', '', $request->examen);
        $examen = json_decode($json, true);
        
        if (!$examen || !isset($examen['preguntas'])) {
            return redirect()->back()->with('error', 'Error al procesar el examen.');
        }

        $respuestas = $request->respuestas;
        $correctas = 0;
        $total = count($examen['preguntas']);

        foreach ($examen['preguntas'] as $i => $pregunta) {
            if (isset($respuestas[$i]) && $respuestas[$i] == $pregunta['respuesta_correcta']) {
                $correctas++;
            }
        }

        $nota = ($total > 0) ? ($correctas / $total) * 10 : 0;
        $observaciones = PromptService::evaluarExamen($modo, $examen, $respuestas, $nota);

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
        
        $asignacion->estado = 'realizado';
        $asignacion->save();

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
     * Finaliza un simulacro de voz
     */
    public function finalizar_voz(DynamicRequestValidator $request) {
        $modo = Modo::find($request->modo_id);
        $history = json_decode($request->history, true) ?? [];

        $asignacion = Asignacion::where('user_id', Auth::id())
            ->where('modo_id', $request->modo_id)
            ->where('estado', 'pendiente')
            ->first();

        if (!$asignacion) {
            return redirect()->route('tecnico.inicio')->with('error', 'No tienes una asignación pendiente para este simulacro.');
        }

        $evaluacion = PromptService::evaluarConversacion($modo, $history);

        Conversacione::create([
            'usuario_id' => Auth::id(),
            'modo_id' => $request->modo_id,
            'transcripcion' => json_encode($history),
            'nota' => $evaluacion['nota'] ?? 0,
            'observacion' => $evaluacion['observaciones'] ?? 'Sin observaciones'
        ]);

        $asignacion->update(['estado' => 'realizado']);

        return redirect()->route('tecnico.inicio')->with('success', 'Simulacro de voz finalizado y evaluado correctamente.');
    }
}
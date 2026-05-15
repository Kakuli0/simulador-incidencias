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

    public function ver_transcripcion(\Illuminate\Http\Request $request, $id) {
        $conversacion = $request->attributes->get('conversacion_propia');

        if (!$conversacion) {
            return redirect()->back()->with('error', 'No se encontró la transcripción.');
        }

        // Intentamos decodificar el JSON; si no es válido, lo tratamos como texto plano
        $datos_transcripcion = json_decode($conversacion->transcripcion, true);
        $es_texto_plano = ($datos_transcripcion === null && !empty($conversacion->transcripcion));

        return view('tecnico.ver_transcripcion', [
            'conversacion' => $conversacion,
            'datos_examen' => (!$es_texto_plano && $conversacion->modo_tipo === 'texto') ? $datos_transcripcion : null,
            'historial_voz' => (!$es_texto_plano && $conversacion->modo_tipo === 'voz') ? $datos_transcripcion : null,
            'texto_plano' => $es_texto_plano ? $conversacion->transcripcion : null,
        ]);
    }

    /**
     * @author Rafael Osuna
     * @param DynamicRequestValidator $request
     * @return \Illuminate\View\View
     * Realiza un simulacro de examen de texto.
     */
    public function realizar_simulacro(DynamicRequestValidator $request) {
        $user = Auth::user();

        $asignacion = $request->attributes->get('asignacion_pendiente');
        $modo = $request->attributes->get('modo_simulacro');
        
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
     * @author Rafael Osuna
     * @param DynamicRequestValidator $request
     * @return \Illuminate\View\View
     * Corrige el simulacro de texto y muestra la nota obtenida
     */
    public function corregir(DynamicRequestValidator $request) {
        $asignacion = $request->attributes->get('asignacion_pendiente');
        $modo = $request->attributes->get('modo_simulacro');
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
     * @author Rafael Osuna
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse
     * Finaliza un simulacro de voz, evalúa la conversación y guarda el resultado
     */
    public function finalizar_voz(DynamicRequestValidator $request) {
        $modo = $request->attributes->get('modo_simulacro');
        $history = json_decode($request->history, true) ?? [];

        $asignacion = $request->attributes->get('asignacion_pendiente');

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
<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Modo;
use App\Models\Conversacione;
use App\Models\Asignacion;
use App\Services\PromptService;
use App\Http\Requests\DynamicRequestValidator;

class TecnicoService {

    /**
     * @author Rafael Osuna
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function inicio() {
        $user = Auth::user(); 
        return Asignacion::where('user_id', $user->id)
            ->where('estado', 'pendiente')
            ->with('modo')
            ->get();
    }

    /**
     * @author Rafael Osuna / Alonso Coronado
     * @param DynamicRequestValidator $request
     * @return array
     */
    public static function ver_simulacros(DynamicRequestValidator $request) {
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

        return compact('conversacion_user', 'modosDistintos');
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @param int $id
     * @return array
     */
    public static function ver_transcripcion(\Illuminate\Http\Request $request, $id) {
        $conversacion = $request->conversacion_propia;

        //[Decodificamos la transcripción según el tipo]
        $datos_transcripcion = json_decode($conversacion->transcripcion, true);

        return [
            'conversacion' => $conversacion,
            'datos_examen' => ($conversacion->modo_tipo === 'texto') ? $datos_transcripcion : null,
            'historial_voz' => ($conversacion->modo_tipo === 'voz') ? $datos_transcripcion : null
        ];
    }

    /**
     * @author Rafael Osuna
     * @param DynamicRequestValidator $request
     * @return array
     */
    public static function realizar_simulacro(DynamicRequestValidator $request) {
        $user = Auth::user();

        $asignacion = $request->asignacion_pendiente;

        $modo = $request->modo_simulacro;
        
        $examen = null;
        if ($modo->tipo === 'texto') {
            $json = preg_replace('/^```json|```$/m', '', $modo->prompt);
            $examen = json_decode($json, true);
        }
        
        return [
            'modo' => $modo,
            'examen' => $examen
        ];
    }

    /**
     * @author Rafael Osuna
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse|array
     */
    public static function corregir(DynamicRequestValidator $request) {
        $asignacion = $request->asignacion_pendiente;

        $modo = $request->modo_simulacro;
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

        return [
            'modo' => $modo,
            'examen' => $examen,
            'nota' => $nota,
            'correctas' => $correctas,
            'total' => $total,
            'observaciones' => $observaciones,
            'respuestas' => $respuestas 
        ];
    }

    /**
     * @author Rafael Osuna
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public static function finalizar_voz(DynamicRequestValidator $request) {
        $modo = $request->modo_simulacro;
        $history = json_decode($request->history, true) ?? [];

        $asignacion = $request->asignacion_pendiente;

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

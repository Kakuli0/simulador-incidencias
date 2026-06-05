<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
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
        if ($request->ajax()) {
            $user = Auth::user();
            $query = Conversacione::with('modo')->where('usuario_id', $user->id);

            //Filtro por nombre de simulacro
            if ($request->filled('nombre_simulacro')) {
                $query->whereHas('modo', function ($q) use ($request) {
                    $q->where('nombre', 'LIKE', '%' . $request->nombre_simulacro . '%');
                });
            }

            //Ordenar por notas
            if ($request->filled('ordenar_notas')) {
                $direccion = $request->ordenar_notas === 'mayorNotas' ? 'DESC' : 'ASC';
                $query->orderBy('conversaciones.nota', $direccion);
            } else {
                $query->orderBy('conversaciones.created_at', 'DESC');
            }

            return \Yajra\DataTables\Facades\DataTables::of($query)
                ->orderColumn('simulacro', function ($query, $order) {
                    $query->orderBy(Modo::select('nombre')->whereColumn('modos.id', 'conversaciones.modo_id'), $order);
                })
                ->orderColumn('dificultad', function ($query, $order) {
                    $query->orderBy(Modo::select('dificultad')->whereColumn('modos.id', 'conversaciones.modo_id'), $order);
                })
                ->orderColumn('nota', 'conversaciones.nota $1')
                ->orderColumn('observacion', 'conversaciones.observacion $1')
                ->orderColumn('fecha', 'conversaciones.created_at $1')
                ->setRowId('id')
                ->setRowAttr([
                    'data-url' => function($row) {
                        return route('transcripcion.mostrar', $row->id);
                    }
                ])
                ->addColumn('simulacro', function($row) {
                    $nombre = $row->modo->nombre;
                    $truncated = strlen($nombre) > 50 ? substr($nombre, 0, 50) . '...' : $nombre;
                    return '
                        <span class="text-[15px] font-[700] text-[#1E293B] group-hover:text-[#2F80FF] transition-colors flex items-center gap-2" title="'.e($nombre).'">
                            '.e($truncated).'
                            <svg class="w-4 h-4 opacity-0 group-hover:opacity-100 transition-opacity text-[#2F80FF]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                        </span>
                    ';
                })
                ->addColumn('dificultad', function($row) {
                    $colorClass = '';
                    if ($row->modo->dificultad === 'facil') $colorClass = 'bg-[#16A34A]/10 text-[#16A34A]';
                    if ($row->modo->dificultad === 'medio') $colorClass = 'bg-[#F4B400]/10 text-[#F4B400]';
                    if ($row->modo->dificultad === 'dificil') $colorClass = 'bg-[#EF4444]/10 text-[#EF4444]';
                    
                    return '<span class="px-4 py-1.5 rounded-full text-[11px] font-[800] uppercase tracking-wider '.$colorClass.'">' . $row->modo->dificultad . '</span>';
                })
                ->addColumn('nota', function($row) {
                    $notaFormat = number_format($row->nota, 1);
                    $textClass = $row->nota >= 5 ? 'text-[#1E293B] dark:text-gray-200' : 'text-[#EF4444]';
                    $bgClass = $row->nota >= 5 ? 'bg-[#2F80FF]' : 'bg-[#EF4444]';
                    $width = $row->nota * 10;
                    
                    return '
                        <div class="flex items-center gap-3">
                            <span class="text-[20px] font-[800] '.$textClass.'">'.$notaFormat.'</span>
                            <div class="w-16 h-2 bg-[#E7EAF0] dark:bg-gray-700 rounded-full overflow-hidden">
                                <div class="h-full rounded-full '.$bgClass.'" style="width: '.$width.'%"></div>
                            </div>
                        </div>
                    ';
                })
                ->addColumn('observacion', function($row) {
                    $obs = $row->observacion ?? '';
                    $truncated = strlen($obs) > 100 ? substr($obs, 0, 100) . '...' : $obs;
                    return '<span class="text-[14px] font-[500] text-[#64748B] dark:text-gray-400" title="' . e($obs) . '">"' . e($truncated) . '"</span>';
                })
                ->addColumn('fecha', function($row) {
                    return '
                        <div class="text-[14px] font-[600] text-[#1E293B] dark:text-gray-200">
                            ' . $row->created_at->format('d/m/Y') . '
                            <span class="block text-[12px] font-[500] text-[#64748B] mt-0.5">' . $row->created_at->format('H:i') . '</span>
                        </div>
                    ';
                })
                ->rawColumns(['simulacro', 'dificultad', 'nota', 'observacion', 'fecha'])
                ->make(true);
        }

        $modosDistintos = Modo::all();
        $conversacion_user = collect();

        return compact('conversacion_user', 'modosDistintos');
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public static function ver_transcripcion(Request $request) {
        $conversacion = $request->attributes->get('conversacion_propia');

        //Decodificamos la transcripción según el tipo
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

        $asignacion = $request->attributes->get('asignacion_pendiente');
        $modo = $request->attributes->get('modo_simulacro');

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
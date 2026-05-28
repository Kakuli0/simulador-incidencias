<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Pdf;
use App\Http\Requests\DynamicRequestValidator;
use Illuminate\Http\Request;
use App\Models\Modo;
use App\Models\Asignacion;
use Illuminate\Support\Facades\DB;
use Exception;
use Smalot\PdfParser\Parser;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Services\GestionService;
use App\Services\PromptService;
use App\Models\Conversacione;

class GestionController extends Controller {
    /**
     * @author Rafael Osuna
     * @return \Illuminate\View\View
     * Muestra la pagina de inicio de la gestión de simulacros.
     */
    public function inicio() {
        $data = GestionService::inicio();
        return view('gestion.inicio', $data);
    }

    /**
     * @author Rafael Osuna / Alonso Coronado
     * @param Request $request
     * @return \Illuminate\View\View
     * Muestra todos los simulacros realizados con opción a filtrar.
     */
    public function ver_simulacros(Request $request) {
        $query = \App\Models\Conversacione::with(['user', 'modo']);

        //Filtro por nombre de tecnico
        if ($request->filled('nombre_tecnico')) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('name', 'LIKE', '%' . $request->nombre_tecnico . '%');
            });
        }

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

        $conversaciones = $query->get();
        $modosDistintos = Modo::all(); //Para el dropdown de filtros

        return view('gestion.ver_simulacros', compact('conversaciones', 'modosDistintos'));
    }

    /**
     * @author Rafael Osuna
     * @param Request $request
     * @return \Illuminate\View\View
     * Muestra la transcripción de un simulacro.
     */
    public function ver_transcripcion(Request $request, $id) {
        $conversacion = $request->conversacion_detalle;

        // Decodificamos la transcripción según el tipo
        $datos_transcripcion = json_decode($conversacion->transcripcion, true);

        return view('gestion.ver_transcripcion', [
            'conversacion' => $conversacion,
            'datos_examen' => ($conversacion->modo_tipo === 'texto') ? $datos_transcripcion : null,
            'historial_voz' => ($conversacion->modo_tipo === 'voz') ? $datos_transcripcion : null
        ]);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @return \Illuminate\View\View|\Illuminate\Http\JsonResponse
     * Muestra los modos de simulacro activos y permite filtrar por dificultad
     */
    public function configurar_simulacros(Request $request) {
        $data = GestionService::configurar_simulacros($request);
        
        // Si es AJAX, retorna JSON con HTML de tarjetas y paginación
        if ($request->wantsJson() || $request->ajax()) {
            $dificultad = $request->query('dificultad', '');
            
            return response()->json([
                'html' => view('partials.modos-grid', ['modos' => $data['modos']])->render(),
                'pagination' => (string) $data['modos']->appends(request()->query())->render()
            ]);
        }
        
        return view('gestion.configurar_simulacros', $data);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     * Almacena un nuevo modo de simulacro
     */
    public function store_modo(DynamicRequestValidator $request) {
        try {
            $data = $request->only(['nombre', 'descripcion', 'dificultad', 'tipo', 'prompt']);

            //Si es tipo texto, procesamos el PDF o el texto manual
            if ($request->tipo === 'texto') {
                $sourceText = '';

                //1. Prioridad: PDF de la base de datos
                if ($request->filled('pdf_db_id')) {
                    $pdfDb = Pdf::find($request->pdf_db_id);
                    if ($pdfDb) {
                        $sourceText = $pdfDb->contenido;
                    }
                }
                //2. Prioridad: PDF subido por el usuario
                if (empty($sourceText) && $request->hasFile('pdf_file')) {
                    $parser = new \Smalot\PdfParser\Parser();
                    $pdf = $parser->parseFile($request->file('pdf_file')->getPathname());
                    $sourceText = $pdf->getText();
                }
                //3. Prioridad: Texto manual
                if (empty($sourceText) && $request->filled('extra_text')) {
                    $sourceText = $request->extra_text;
                }

                //Si tenemos texto de origen y NO tenenos ya un prompt (JSON) generado
                if (!empty($sourceText) && empty($data['prompt'])) {
                    //Llamada a la IA para generar el prompt
                    $promptExamen = PromptService::generarPromptTest([
                        'prompt' => $sourceText,
                        'dificultad' => $request->dificultad,
                        'datos-extras' => $request->datos_extras
                    ]);

                    //Si no se ha podido generar el prompt
                    if (!$promptExamen) {
                        $message = 'No se ha podido procesar el contenido con la IA.';
                        if ($request->wantsJson() || $request->ajax()) {
                            return response()->json(['error' => $message], 400);
                        }
                        return redirect()->back()->with('error', $message);
                    }

                    $data['prompt'] = $promptExamen; //Asigna el prompt generado
                }
            }

            Modo::create($data); //Crea el modo de simulacro
            $message = 'Modo de simulacro creado correctamente.';
            
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => $message], 201);
            }
            return redirect()->back()->with('success', $message);
        } catch (Exception $e) {
            $message = 'Error al crear el modo: ' . $e->getMessage();
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['error' => $message], 400);
            }
            return redirect()->back()->with('error', $message);
        }
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Modo $modo
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     * Elimina un modo de simulacro
     */
    public function destroy_modo(Modo $modo) {
        try {
            $modo->delete();
            $message = 'Modo eliminado con éxito.';
            
            if (request()->wantsJson() || request()->ajax()) {
                return response()->json(['success' => true, 'message' => $message], 200);
            }
            return redirect()->back()->with('success', $message);
        } catch (Exception $e) {
            $message = 'No se ha podido eliminar el modo.';
            if (request()->wantsJson() || request()->ajax()) {
                return response()->json(['error' => $message], 400);
            }
            return redirect()->back()->with('error', $message);
        }
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Modo $modo
     * @return \Illuminate\Http\JsonResponse
     * Obtiene un modo de simulacro por su ID
     */
    public function get_modo(Modo $modo) {
        $resultado = GestionService::get_modo($modo);
        return response()->json($resultado);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     * Genera un prompt para un modo de simulacro
     */
    public function generar_prompt(Request $request) {
        return GestionService::generar_prompt($request);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @return \Illuminate\View\View
     * Muestra la vista de crear usuarios
     */
    public function crear_usuarios(Request $request) {
        if ($request->ajax()) {
            $query = \App\Models\User::query();
            
            return \Yajra\DataTables\Facades\DataTables::of($query)
                ->addColumn('name', function($row) {
                    return '<span class="text-[15px] font-[700] text-[#1E293B] dark:text-gray-200">' . $row->name . '</span>';
                })
                ->addColumn('email', function($row) {
                    return '<span class="text-[14px] font-[500] text-[#64748B] dark:text-gray-400">' . $row->email . '</span>';
                })
                ->addColumn('rol', function($row) {
                    $rolMap = [
                        'admin' => 'Administrador',
                        'jefe_tecnico' => 'Jefe Técnico',
                        'tecnico' => 'Técnico'
                    ];
                    $rolDisplay = $rolMap[$row->rol] ?? $row->rol;
                    
                    $colorClass = '';
                    if ($rolDisplay === 'Técnico') $colorClass = 'bg-[#2F80FF]/10 text-[#2F80FF]';
                    if ($rolDisplay === 'Jefe Técnico') $colorClass = 'bg-[#9333EA]/10 text-[#9333EA]';
                    if ($rolDisplay === 'Administrador') $colorClass = 'bg-[#EF4444]/10 text-[#EF4444]';
                    
                    return '<span class="px-4 py-1.5 rounded-full text-[11px] font-[800] uppercase tracking-wider '.$colorClass.'">' . $rolDisplay . '</span>';
                })
                ->addColumn('acciones', function($row) {
                    $jsonUser = htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8');
                    
                    $html = '<div class="flex gap-3">';
                    $html .= '<button onclick="editUser('.$jsonUser.')" class="text-[#2F80FF] hover:text-[#1E40AF] transition-colors" title="Editar"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg></button>';
                    
                    if ($row->id !== \Illuminate\Support\Facades\Auth::id()) {
                        $html .= '<form action="'.route('gestion.destroy_usuarios', $row->id).'" method="POST" class="inline" onsubmit="return confirm(\'¿Estás seguro de que quieres eliminar este usuario?\')">';
                        $html .= csrf_field();
                        $html .= method_field('DELETE');
                        $html .= '<button type="submit" class="text-[#EF4444] hover:text-[#DC2626] transition-colors" title="Eliminar"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg></button>';
                        $html .= '</form>';
                    }
                    $html .= '</div>';
                    
                    return $html;
                })
                ->rawColumns(['name', 'email', 'rol', 'acciones'])
                ->make(true);
        }

        $usuarios = collect(); // Para la vista inicial devolvemos empty collection
        return view('gestion.crear_usuarios', compact('usuarios'));
    }

    /**
     * @author Rafael Angel
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse
     * Almacena un nuevo usuario
     */
    public function store_usuarios(DynamicRequestValidator $request) {
        return GestionService::store_usuarios($request);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param DynamicRequestValidator $request
     * @param User $user
     * @return \Illuminate\Http\RedirectResponse
     * Actualiza un usuario existente
     */
    public function update_usuarios(DynamicRequestValidator $request, User $user) {
        return GestionService::update_usuarios($request, $user);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param User $user
     * @return \Illuminate\Http\RedirectResponse
     * Elimina un usuario
     */
    public function destroy_usuarios(User $user) {
        return GestionService::destroy_usuarios($user);
    }

    /**
     * @author Rafael Angel
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     * Busca usuarios por nombre
     */
    public function buscar_usuarios(Request $request) {
        $resultado = GestionService::buscar_usuarios($request);
        return response()->json($resultado);
    }

    /**
     * @author Rafael Angel
     * @return \Illuminate\View\View
     * Asigna un simulacro a un usuario
     */
    public function asignarSimulacro(Request $request) {
        $data = GestionService::asignarSimulacro($request);
        return view('gestion.asignarSimulacro', $data);
    }

    /**
     * @author Rafael Angel
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse
     * Almacena una asignación de simulacro
     */
    public function store_asignacion(DynamicRequestValidator $request) {
        //Intenta crear la asignación
        try {
            // Verificar si el usuario ya tiene este modo asignado
            $existe = Asignacion::where('user_id', $request->user_id)
                ->where('modo_id', $request->modo_id)
                ->exists();

            if ($existe) {
                return redirect()->back()->with('error', 'El usuario ya tiene asignado este simulacro.');
            }

            Asignacion::create([
                'user_id' => $request->user_id,
                'modo_id' => $request->modo_id,
                'estado' => 'pendiente',
            ]);

            //Devuelve la vista de asignar simulacro con el mensaje de exito
            return redirect()->back()->with('success', 'Simulacro asignado correctamente.');
        } catch (Exception $e) {
            //Devuelve la vista de asignar simulacro con el mensaje de error
            return redirect()->back()->with('error', 'Error al asignar el simulacro: ' . $e->getMessage());
        }
    }


    //PARA QUE PUEDAN REALIZAR LOS SIMULACROS 
    /**
     * @author Rafael Osuna / Adaptado para Gestión
     * @param Request $request
     * @return \Illuminate\View\View
     * Muestra la vista de simulacro para realizar el simulacro seleccionado en el inicio de gestión.
     */
    public function realizar_simulacro(Request $request) {
        //Obtenemos el modo de simulacro mediante el middleware
        $modo = $request->modo_simulacro; 
        
        $examen = null; 
        //Si el modo es de tipo texto, limpiamos y decodificamos el JSON del prompt para generar las preguntas
        if ($modo->tipo === 'texto') {
            $json = preg_replace('/^```json|```$/m', '', $modo->prompt); 
            $examen = json_decode($json, true); 
        }
        
        //Retornamos la vista de gestión pasando el modo y el examen decodificado
        return view('gestion.realizar_simulacro', [
            'modo' => $modo,
            'examen' => $examen
        ]);
    }

    /**
     * @author Rafael Osuna / Adaptado para Gestión
     * @param DynamicRequestValidator $request
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     * Corrige el examen de tipo texto, calcula la nota y guarda el resultado.
     */
    public function corregir_simulacro(DynamicRequestValidator $request) {
        //Limpiamos el JSON del examen que viene en un campo oculto del formulario
        $json = preg_replace('/^```json|```$/m', '', $request->examen);
        $examen = json_decode($json, true);
        
        if (!$examen || !isset($examen['preguntas'])) {
            return redirect()->back()->with('error', 'Error al procesar el examen.');
        }

        $respuestas = $request->respuestas; 
        $correctas = 0; 
        $total = count($examen['preguntas']); 

        //Comparación de respuestas del usuario con la respuesta_correcta del JSON
        foreach ($examen['preguntas'] as $i => $pregunta) {
            if (isset($respuestas[$i]) && $respuestas[$i] == $pregunta['respuesta_correcta']) {
                $correctas++;
            }
        }

        //Cálculo de nota sobre 10
        $nota = ($total > 0) ? ($correctas / $total) * 10 : 0; 

        $modo = $request->modo_simulacro; 
        $observaciones = PromptService::evaluarExamen($modo, $examen, $respuestas, $nota);

        //Registro de la conversación en la BD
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

        return view('gestion.realizar_simulacro', [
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
     * @param Request $request
     * Finaliza un simulacro de voz, solicita evaluación a la IA y guarda resultados.
     */
    public function finalizar_voz(Request $request) {
        $modo = $request->modo_simulacro;
        $history = json_decode($request->history, true) ?? [];

        //Llamada al servicio de IA para evaluar la conversación de voz
        $evaluacion = PromptService::evaluarConversacion($modo, $history);

        //Guardamos la transcripción y el resultado
        Conversacione::create([
            'usuario_id' => Auth::id(),
            'modo_id' => $request->modo_id,
            'transcripcion' => json_encode($history),
            'nota' => $evaluacion['nota'] ?? 0,
            'observacion' => $evaluacion['observaciones'] ?? 'Sin observaciones'
        ]);

        return redirect()->route('gestion.inicio')->with('success', 'Simulacro de voz finalizado y evaluado correctamente.');
    }


    public function subirPDF() {
        return view('gestion.subirpdf'); //Devuelve la vista de subirPDF
    }

    /**
     * @author Rafael Osuna
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse
     * Almacena el contenido de un PDF en la tabla pdfs como texto.
     */
    public function storePDF(DynamicRequestValidator $request) {
        return GestionService::storePDF($request);
    }

    /**
     * @author GitHub Copilot
     * @param DynamicRequestValidator $request
     * @param Pdf $pdf
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updatePDF(DynamicRequestValidator $request, Pdf $pdf) {
        return GestionService::updatePDF($request, $pdf);
    }

    /**
     * @author GitHub Copilot
     * @param Pdf $pdf
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroyPDF(Pdf $pdf) {
        $pdf->delete();
        return redirect()->route('gestion.subirPDF')->with('success', 'PDF eliminado correctamente.');
    }

    /**
     * @author Alonso Coronado Alcalde
     * @return \Illuminate\Http\RedirectResponse
     * Redirige al dashboard.
     */
    public function mostrar_dashboard() {
        $fecha_actual = Carbon::now()->startOfDay(); //Fecha actual

        $total_usuarios = User::count();
        $total_simulacros_hoy = Conversacione::where('created_at', '>=', $fecha_actual)->count();
        $total_simulacros = Conversacione::count();
        $total_modos = Modo::count();
        $total_pdfs = Pdf::count();

        //Datos para el grafico simulacros por modo (Top 10)
        $simulacros_por_modo = Conversacione::join('modos', 'conversaciones.modo_id', '=', 'modos.id')
            ->select('modos.nombre', DB::raw('COUNT(*) as total'), DB::raw('ROUND(AVG(nota), 1) as nota_media'))
            ->groupBy('modos.nombre')
            ->orderByDesc('total')
            
            ->limit(10)
            ->get();

        $chart_labels = $simulacros_por_modo->pluck('nombre')->toArray();
        $chart_totales = $simulacros_por_modo->pluck('total')->toArray();
        $chart_notas = $simulacros_por_modo->pluck('nota_media')->toArray();

        //Datos para el grafico voz vs texto
        $por_tipo = Conversacione::join('modos', 'conversaciones.modo_id', '=', 'modos.id')
            ->select('modos.tipo', DB::raw('COUNT(*) as total'))
            ->groupBy('modos.tipo')
            ->pluck('total', 'modos.tipo'); 

        $chart_tipo = [
            'voz' => $por_tipo['voz'] ?? 0,
            'texto' => $por_tipo['texto'] ?? 0,
        ];

        //Ranking de top tecnicos
        $top_tecnicos = User::where('rol', 'tecnico')
            ->withCount('conversaciones')
            ->withAvg('conversaciones', 'nota')
            ->having('conversaciones_count', '>', 0)
            ->orderByDesc('conversaciones_avg_nota')
            ->limit(5)
            ->get();

        //Distribucion de notas
        $distribucion_notas = [
            'Insuficiente (<5)' => Conversacione::where('nota', '<', 5)->count(),
            'Suficiente (5-7)' => Conversacione::whereBetween('nota', [5, 6.99])->count(),
            'Notable (7-9)' => Conversacione::whereBetween('nota', [7, 8.99])->count(),
            'Sobresaliente (≥9)' => Conversacione::where('nota', '>=', 9)->count(),
        ];

        //Evolucion global de la nota media de los ultimos 12 meses
        $evolucion_global = Conversacione::selectRaw("DATE_FORMAT(created_at, '%Y-%m') as mes, AVG(nota) as nota_media")
            ->groupBy('mes')
            ->orderBy('mes')
            ->limit(12)
            ->get();
        
        $evolucion_labels = $evolucion_global->pluck('mes')->map(function($m) {
            return Carbon::createFromFormat('Y-m', $m)->translatedFormat('M Y');
        })->toArray();
        $evolucion_notas = $evolucion_global->pluck('nota_media')->map(fn($n) => round($n, 2))->toArray();

        return view('gestion.dashboard', compact(
            'total_usuarios',
            'total_simulacros_hoy',
            'total_simulacros',
            'total_modos',
            'total_pdfs',
            'chart_labels',
            'chart_totales',
            'chart_notas',
            'chart_tipo',
            'top_tecnicos',
            'distribucion_notas',
            'evolucion_labels',
            'evolucion_notas'
        ));
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @return \Illuminate\View\View
     * Muestra y filtra usuarios por nombre, con sus estadisticas de simulacros.
     */
    public function ver_usuario_especifico(Request $request) {
        $query = User::withCount('conversaciones') //nº de simulacros realizados
                     ->withAvg('conversaciones', 'nota'); //nota media

        //Filtro por nombre exacto si se ha enviado
        if ($request->filled('nombre')) {
            $query->where('name', $request->nombre);
        }

        $usuarios = $query->orderBy('name')->get();

        return view('gestion.ver_usuario_especifico', [
            'usuarios' => $usuarios,
            'busqueda' => $request->nombre ?? '',
        ]);
    }
}
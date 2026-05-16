<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Conversacione;
use App\Http\Requests\DynamicRequestValidator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Services\PromptService;
use App\Models\Modo;
use App\Models\Asignacion;
use Exception;
use App\Models\Pdf;
use Smalot\PdfParser\Parser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\View\View;
use Carbon\Carbon; 

class GestionController extends Controller {
    /**
     * @author Rafael Osuna
     * @return \Illuminate\View\View
     * Muestra la pagina de inicio de la gestión de simulacros.
     */
    public function inicio() {
        $modos = Modo::all(); //Obtiene todos los modos de simulacro
        return view('gestion.inicio', compact('modos')); //Devuelve la vista de inicio
    }

    /**
     * @author Rafael Osuna / Alonso Coronado
     * @param Request $request
     * @return \Illuminate\View\View
     * Muestra todos los simulacros realizados con opción a filtrar.
     */
    public function ver_simulacros(Request $request) {
        $query = Conversacione::with(['user', 'modo']); //Carga relaciones

        //Filtro por nombre de técnico
        if ($request->filled('nombre_tecnico')) {
            $query->whereHas('user', function($q) use ($request) {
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
            $query->orderBy('created_at', 'DESC'); //Por defecto los mas recientes
        }

        $conversaciones = $query->get();
        $modosDistintos = Modo::all(); //Para el dropdown de filtros

        return view('gestion.ver_simulacros', compact('conversaciones', 'modosDistintos'));
    }

    /**
     * @author Rafael Osuna
     * @return \Illuminate\View\View
     * Muestra la transcripción de un simulacro.
     */
    public function ver_transcripcion(Request $request, $id) {
        $conversacion = $request->attributes->get('conversacion_detalle');

        if (!$conversacion) {
            return redirect()->back()->with('error', 'No se encontró la transcripción.');
        }

        // Intentamos decodificar el JSON; si no es JSON valido, lo tratamos como texto plano
        $datos_transcripcion = json_decode($conversacion->transcripcion, true);
        $es_texto_plano = ($datos_transcripcion === null && !empty($conversacion->transcripcion));

        return view('gestion.ver_transcripcion', [
            'conversacion' => $conversacion,
            'datos_examen' => (!$es_texto_plano && $conversacion->modo_tipo === 'texto') ? $datos_transcripcion : null,
            'historial_voz' => (!$es_texto_plano && $conversacion->modo_tipo === 'voz') ? $datos_transcripcion : null,
            'texto_plano' => $es_texto_plano ? $conversacion->transcripcion : null,
        ]);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @return \Illuminate\View\View
     * Muestra los modos de simulacro activos y permite filtrar por dificultad
     */
    public function configurar_simulacros(Request $request) {
        $query = Modo::query(); //Obtiene todos los modos de simulacro

        //Filtra por dificultad
        if ($request->filled('dificultad')) {
            $query->where('dificultad', $request->dificultad);
        }

        //Obtiene todos los modos de simulacro
        $modos = $query->get();
        $pdfs = Pdf::all(); //Obtiene todos los PDFs de la tabla pdfs

        return view('gestion.configurar_simulacros', compact('modos', 'pdfs'));
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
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
                    $parser = new Parser();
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
                        return redirect()->back()->with('error', 'No se ha podido procesar el contenido con la IA.');
                    }

                    $data['prompt'] = $promptExamen; //Asigna el prompt generado
                }
            }

            Modo::create($data); //Crea el modo de simulacro
            return redirect()->back()->with('success', 'Modo de simulacro creado correctamente.'); //Redirige a la vista de simulacros
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Error al crear el modo: ' . $e->getMessage()); //Redirige a la vista de simulacros con el error
        }
    }


    /**
     * @author Alonso Coronado Alcalde
     * @param Modo $modo
     * @return \Illuminate\Http\RedirectResponse
     * Elimina un modo de simulacro
     */
    public function destroy_modo(Modo $modo) {
        //Intenta eliminar el modo de simulacro
        try {
            $modo->delete(); //Elimina el modo de simulacro
            return redirect()->back()->with('success', 'Modo eliminado con éxito.'); //Redirige a la vista de simulacros
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'No se ha podido eliminar el modo.'); //Redirige a la vista de simulacros con el error
        }
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Modo $modo
     * @return \Illuminate\Http\JsonResponse
     * Obtiene un modo de simulacro por su ID
     */
    public function get_modo(Modo $modo) {
        return response()->json($modo); //Devuelve el modo de simulacro en formato JSON
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     * Genera un prompt para un modo de simulacro
     */
    public function generar_prompt(Request $request) {
        $tipo = $request->input('tipo', 'voz'); //Obtiene el tipo de simulacro
        
        $promptContent = $request->prompt;

        //Si se proporciona un ID de PDF de la base de datos, usamos su contenido
        if ($request->filled('pdf_db_id')) {
            $pdfDb = Pdf::find($request->pdf_db_id);
            if ($pdfDb) {
                $promptContent = $pdfDb->contenido;
            }
        }

        //Recopila los datos del prompt
        $datosPrompt = [
            "nombre" => $request->nombre,
            "descripcion" => $request->descripcion,
            "dificultad" => $request->dificultad,
            "tematica" => $request->tematica,
            "prompt" => $promptContent,
            "datos-extras" => $request->datos_extras,
        ];

        //Decidimos que servicio usar
        if ($tipo === 'texto') {
            $prompt = PromptService::generarPromptTest($datosPrompt);
        } else {
            $prompt = PromptService::generarPromptVoz($datosPrompt);
        }

        //Si la peticion es AJAX, devolvemos el prompt en JSON
        if ($request->ajax() || $request->wantsJson()) {
            if (!$prompt) {
                return response()->json(['error' => 'No se ha podido generar el prompt.'], 500);
            }
            return response()->json(['prompt' => $prompt]);
        }

        //Si no es AJAX, devolvemos la vista con el prompt
        if (!$prompt) {
            return redirect()->back()->with('error', 'No se ha podido generar el prompt.');
        }

        //Obtiene todos los modos de simulacro y lo cargamos en la vista
        $modos = Modo::all();
        return view('gestion.configurar_simulacros', compact('prompt', 'modos'));
    }

    /**
     * @author Alonso Coronado Alcalde
     * @return \Illuminate\View\View
     * Muestra la vista de crear usuarios
     */
    public function crear_usuarios() {
        $usuarios=User::all();
        return view('gestion.crear_usuarios', compact('usuarios'));
    }

    /**
     * @author Rafael Angel
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse
     * Almacena un nuevo usuario
     */
    public function store_usuarios(DynamicRequestValidator $request) {
        try {
            //Crea el usuario
            User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'rol' => $request->rol,
            ]);

            //Redirige a la vista de crear usuarios con el mensaje de exito
            return redirect()->route('gestion.crear_usuarios')->with('success', 'Usuario creado exitosamente');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Error al crear el usuario: ' . $e->getMessage());
        }
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param DynamicRequestValidator $request
     * @param User $user
     * @return \Illuminate\Http\RedirectResponse
     * Actualiza un usuario existente
     */
    public function update_usuarios(DynamicRequestValidator $request, User $user) {
        try {
            $user->name = $request->name;
            $user->email = $request->email;
            $user->rol = $request->rol;

            if ($request->filled('password')) {
                $user->password = Hash::make($request->password);
            }

            $user->save();

            return redirect()->route('gestion.crear_usuarios')->with('success', 'Usuario actualizado exitosamente');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Error al actualizar el usuario: ' . $e->getMessage());
        }
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param User $user
     * @return \Illuminate\Http\RedirectResponse
     * Elimina un usuario
     */
    public function destroy_usuarios(User $user) {
        if ($user->id === Auth::id()) {
            return redirect()->back()->with('error', 'No puedes eliminarte a ti mismo.');
        }

        $user->delete();

        return redirect()->route('gestion.crear_usuarios')->with('success', 'Usuario eliminado exitosamente');
    }

    /**
     * @author Rafael Angel
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     * Busca usuarios por nombre
     */
    public function buscar_usuarios(Request $request) {
        $buscar = $request->query('buscar'); //Obtiene el nombre del usuario a buscar
        $usuarios = User::where('name', 'LIKE', "%{$buscar}%")->get(); //Busca los usuarios por nombre
        return response()->json($usuarios); //Devuelve los usuarios en formato JSON
    }

    /**
     * @author Rafael Angel
     * @return \Illuminate\View\View
     * Asigna un simulacro a un usuario
     */
    public function asignarSimulacro() {
        $modos = Modo::all(); //Obtiene todos los modos de simulacro
        $tecnicos = User::where('rol', 'tecnico')->get(); //Obtiene todos los usuarios con rol de tecnico
        return view('gestion.asignarSimulacro', compact('modos', 'tecnicos')); //Devuelve la vista de asignar simulacro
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
        $modo = $request->attributes->get('modo_simulacro');

        if (!$modo) {
            return redirect()->back()->with('error', 'No se encontró el simulacro.');
        }
        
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
     * @return \Illuminate\View\View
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

        //Calculo de nota sobre 10
        $nota = ($total > 0) ? ($correctas / $total) * 10 : 0; 

        $modo = $request->attributes->get('modo_simulacro');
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
        $modo = $request->attributes->get('modo_simulacro');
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
        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($request->file('pdf_file')->getPathname());
            $text = $pdf->getText();

            //Recorte del contenido si es demasiado extenso para la IA
            $limite = 25000; //Limite de palabras
            $recortado = false; //Controlador de recorte

            //Si la longitud del pdf es mayor al limite
            if (mb_strlen($text) > $limite) {
                $text = mb_substr($text, 0, $limite); //Se recorta el contenido del pdf segun el limite
                $recortado = true;
            }

            Pdf::create([
                'nombre' => $request->nombrePDF,
                'contenido' => $text
            ]);

            $mensaje = $recortado 
                ? 'PDF subido con éxito, pero el contenido ha sido recortado para optimizar el rendimiento de la IA.' 
                : 'PDF subido y procesado correctamente.';

            return redirect()->back()->with('success', $mensaje);
        } catch (Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Error al procesar el PDF: ' . $e->getMessage());
        }
    }

    /**
     * @author Alonso Coronado Alcalde
     * @return \Illuminate\Http\RedirectResponse
     * Redirige al dashboard.
     */
    public function mostrar_dashboard() : View {
        $fecha_actual = Carbon::now()->startOfDay(); //Fecha actual

        $total_usuarios = User::count();
        $total_simulacros_hoy = Conversacione::where('created_at', '>=', $fecha_actual)->count();
        $total_simulacros = Conversacione::count();
        $total_modos = Modo::count();
        $total_pdfs = Pdf::count();

        // Datos para el grafico: Simulacros por modo (Top 10)
        $simulacros_por_modo = Conversacione::join('modos', 'conversaciones.modo_id', '=', 'modos.id')
            ->select('modos.nombre', DB::raw('COUNT(*) as total'), DB::raw('ROUND(AVG(nota), 1) as nota_media'))
            ->groupBy('modos.nombre')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $chart_labels = $simulacros_por_modo->pluck('nombre')->toArray();
        $chart_totales = $simulacros_por_modo->pluck('total')->toArray();
        $chart_notas = $simulacros_por_modo->pluck('nota_media')->toArray();

        // Datos para el grafico de tarta: voz vs texto
        $por_tipo = Conversacione::join('modos', 'conversaciones.modo_id', '=', 'modos.id')
            ->select('modos.tipo', DB::raw('COUNT(*) as total'))
            ->groupBy('modos.tipo')
            ->pluck('total', 'modos.tipo'); 

        $chart_tipo = [
            'voz' => $por_tipo['voz'] ?? 0,
            'texto' => $por_tipo['texto'] ?? 0,
        ];

        // --- NUEVOS DATOS ---

        // 3. Ranking de Top Técnicos (Mejores notas medias)
        $top_tecnicos = User::where('rol', 'tecnico')
            ->withCount('conversaciones')
            ->withAvg('conversaciones', 'nota')
            ->having('conversaciones_count', '>', 0)
            ->orderByDesc('conversaciones_avg_nota')
            ->limit(5)
            ->get();

        // 4. Distribución de Notas (Histograma)
        $distribucion_notas = [
            'Insuficiente (<5)' => Conversacione::where('nota', '<', 5)->count(),
            'Suficiente (5-7)' => Conversacione::whereBetween('nota', [5, 6.99])->count(),
            'Notable (7-9)' => Conversacione::whereBetween('nota', [7, 8.99])->count(),
            'Sobresaliente (≥9)' => Conversacione::where('nota', '>=', 9)->count(),
        ];

        // 6. Evolución Global de la Nota Media (Últimos 12 meses)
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

        //Filtro por nombre si se ha enviado
        if ($request->filled('nombre')) {
            $query->where('name', 'like', '%' . $request->nombre . '%');
        }

        $usuarios = $query->orderBy('name')->get();
        $graficos = null;

        // Si la búsqueda devuelve exactamente un usuario, preparamos los datos de sus graficos
        if ($usuarios->count() === 1) {
            $user = $usuarios->first();

            //Grafico de tarta: Aprobados y Suspensos
            $aprobados = Conversacione::where('usuario_id', $user->id)->where('nota', '>=', 5)->count();
            $suspensos = Conversacione::where('usuario_id', $user->id)->where('nota', '<', 5)->count();

            //Grafico Evolucion Diaria (ultimos 30 dias)
            $diaria = Conversacione::where('usuario_id', $user->id)
                ->where('created_at', '>=', Carbon::now()->subDays(30))
                ->selectRaw('DATE(created_at) as fecha, COUNT(*) as total, ROUND(AVG(nota), 1) as nota_media')
                ->groupBy('fecha')
                ->orderBy('fecha')
                ->get();

            //Grafico Rendimiento Mensual (ultimos 12 meses)
            $mensual = Conversacione::where('usuario_id', $user->id)
                ->where('created_at', '>=', Carbon::now()->subMonths(12))
                ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as mes, COUNT(*) as total, ROUND(AVG(nota), 1) as nota_media')
                ->groupBy('mes')
                ->orderBy('mes')
                ->get();

            $graficos = [
                'donut' => [
                    'aprobados' => $aprobados,
                    'suspensos' => $suspensos
                ],
                'diaria' => [
                    'labels' => $diaria->pluck('fecha')->map(fn($f) => Carbon::parse($f)->format('d/m'))->toArray(),
                    'totales' => $diaria->pluck('total')->toArray(),
                    'notas' => $diaria->pluck('nota_media')->toArray(),
                ],
                'mensual' => [
                    'labels' => $mensual->pluck('mes')->map(fn($m) => Carbon::createFromFormat('Y-m', $m)->translatedFormat('M Y'))->toArray(),
                    'totales' => $mensual->pluck('total')->toArray(),
                    'notas' => $mensual->pluck('nota_media')->toArray(),
                ]
            ];
        }

        return view('gestion.ver_usuario_especifico', [
            'usuarios' => $usuarios,
            'busqueda' => $request->nombre ?? '',
            'graficos' => $graficos,
        ]);
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Conversacione;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Services\PromptService;
use App\Models\Modo;
use App\Models\Asignacion;
use Illuminate\Support\Facades\DB;
use Exception;
use App\Models\Pdf;
use Smalot\PdfParser\Parser;
use Illuminate\Support\Facades\Auth;

class GestionController extends Controller {
    /**
     * @author Rafael Osuna
     * @return \Illuminate\View\View
     * Muestra la página de inicio de la gestión de simulacros.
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
            $query->orderBy('created_at', 'DESC'); //Por defecto los más recientes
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
    public function ver_transcripcion($id) {
        $conversacion = DB::table('conversaciones') //Obtiene la transcripción del simulacro
            ->join('modos', 'conversaciones.modo_id', '=', 'modos.id') //Une la tabla de modos
            ->join('users', 'conversaciones.usuario_id', '=', 'users.id') //Une la tabla de usuarios
            ->where('conversaciones.id', $id) //Filtra por el ID del simulacro
            ->select(
                'conversaciones.*',
                'modos.nombre as modo_nombre',
                'modos.dificultad as modo_dificultad',
                'modos.tipo as modo_tipo',
                'users.name as usuario_nombre'
            )
            ->first();
        
        //Si no se encuentra la transcripción
        if (!$conversacion) {
            return redirect()->back()->with('error', 'Examen no encontrado.');
        }

        //Si es de tipo texto, decodificamos el JSON
        $datos_examen = null;
        if ($conversacion->modo_tipo === 'texto') {
            $datos_examen = json_decode($conversacion->transcripcion, true);
        }

        return view('gestion.ver_transcripcion', compact('conversacion', 'datos_examen'));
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
        $pdfs = Pdf::all(); // Obtiene todos los PDFs de la tabla pdfs

        return view('gestion.configurar_simulacros', compact('modos', 'pdfs'));
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     * Almacena un nuevo modo de simulacro
     */
    public function store_modo(Request $request) {
        $request->validate([
            'nombre' => 'required|string|max:255',
            'descripcion' => 'required|string|max:500',
            'dificultad' => 'required|in:facil,medio,dificil',
            'tipo' => 'required|in:voz,texto',
            'prompt' => 'required_if:tipo,voz|string|nullable',
            'pdf_file' => 'file|mimes:pdf|max:20480|nullable',
            'pdf_db_id' => 'exists:pdfs,id|nullable',
            'extra_text' => 'string|nullable',
            'datos_extras' => 'string|nullable',
        ]);

        try {
            $data = $request->only(['nombre', 'descripcion', 'dificultad', 'tipo', 'prompt']);
            
            //Si es tipo texto, procesamos el PDF o el texto manual
            if ($request->tipo === 'texto') {
                $sourceText = '';

                // 1. Prioridad: PDF de la base de datos
                if ($request->filled('pdf_db_id')) {
                    $pdfDb = Pdf::find($request->pdf_db_id);
                    if ($pdfDb) {
                        $sourceText = $pdfDb->contenido;
                    }
                }
                // 2. Prioridad: PDF subido por el usuario
                if (empty($sourceText) && $request->hasFile('pdf_file')) {
                    $parser = new Parser();
                    $pdf = $parser->parseFile($request->file('pdf_file')->getPathname());
                    $sourceText = $pdf->getText();
                }
                // 3. Prioridad: Texto manual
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
     * @param Modo $modo
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     * Genera un prompt para un modo de simulacro
     */
    public function generar_prompt(Request $request) {
        $tipo = $request->input('tipo', 'voz'); //Obtiene el tipo de simulacro
        
        $promptContent = $request->prompt;

        // Si se proporciona un ID de PDF de la base de datos, usamos su contenido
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
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     * Almacena un nuevo usuario
     */
    public function store_usuarios(Request $request) {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'rol' => 'required|string|in:admin,jefe_tecnico,tecnico',
        ]);

        //Crea el usuario
        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'rol' => $request->rol,
        ]);

        //Redirige a la vista de crear usuarios con el mensaje de exito
        return redirect()->route('gestion.crear_usuarios')->with('success', 'Usuario creado exitosamente');
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @param User $user
     * @return \Illuminate\Http\RedirectResponse
     * Actualiza un usuario existente
     */
    public function update_usuarios(Request $request, User $user) {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8|confirmed',
            'rol' => 'required|string|in:admin,jefe_tecnico,tecnico',
        ]);

        $user->name = $request->name;
        $user->email = $request->email;
        $user->rol = $request->rol;

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        return redirect()->route('gestion.crear_usuarios')->with('success', 'Usuario actualizado exitosamente');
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
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     * Almacena una asignación de simulacro
     */
    public function store_asignacion(Request $request) {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'modo_id' => 'required|exists:modos,id',
        ]);

        //Intenta crear la asignación
        try {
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
        //Obtenemos el modo de simulacro mediante el ID recibido por la URL
        $modo = Modo::findOrFail($request->modo_id); 
        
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
     * @param Request $request
     * @return \Illuminate\View\View
     * Corrige el examen de tipo texto, calcula la nota y guarda el resultado.
     */
    public function corregir_simulacro(Request $request) {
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

        //Generación de etiquetas de observación según la nota
        $observaciones = match(true) {
            $nota < 5 => "Insuficiente",
            $nota < 7 => "Suficiente",
            $nota < 8 => "Notable",
            default   => "Sobresaliente",
        };

        $modo = Modo::find($request->modo_id); 

        //Registro de la "conversación" (resultado del examen) en la BD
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
        
        //Nota: A diferencia del técnico, aquí no actualizamos "Asignaciones" 
        //ya que gestión suele entrar libremente a los modos.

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
     * @author Rafael Osuna / Adaptado para Gestión
     * @param Request $request
     * Finaliza un simulacro de voz, solicita evaluación a la IA y guarda resultados.
     */
    public function finalizar_voz(Request $request) {
        $request->validate([
            'modo_id' => 'required|exists:modos,id',
            'history' => 'nullable|string' 
        ]);

        $modo = Modo::find($request->modo_id);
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
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     * Almacena el contenido de un PDF en la tabla pdfs como texto.
     */
    public function storePDF(Request $request) {
        $request->validate([
            'nombrePDF' => 'required|string|max:20',
            'pdf_file' => 'required|file|mimes:pdf|max:20480',
        ]);

        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($request->file('pdf_file')->getPathname());
            $text = $pdf->getText();

            Pdf::create([
                'nombre' => $request->nombrePDF,
                'contenido' => $text
            ]);

            return redirect()->back()->with('success', 'PDF subido y procesado correctamente.');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Error al procesar el PDF: ' . $e->getMessage());
        }
    }
}




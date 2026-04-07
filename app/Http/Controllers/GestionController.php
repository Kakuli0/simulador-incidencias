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
use Illuminate\Support\Facades\Auth;
use Exception;
use Smalot\PdfParser\Parser;



class GestionController extends Controller {
    public function inicio() {
        $modos = Modo::all();
        return view('gestion.inicio', compact('modos'));
    }

    public function ver_simulacros() {
        $conversaciones = Conversacione::all();
        return view('gestion.ver_simulacros', compact('conversaciones'));
    }

    public function ver_transcripcion($id)
    {
        $conversacion = DB::table('conversaciones')
            ->join('modos', 'conversaciones.modo_id', '=', 'modos.id')
            ->join('users', 'conversaciones.usuario_id', '=', 'users.id')
            ->where('conversaciones.id', $id)
            ->select(
                'conversaciones.*',
                'modos.nombre as modo_nombre',
                'modos.dificultad as modo_dificultad',
                'modos.tipo as modo_tipo',
                'users.name as usuario_nombre'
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

        return view('gestion.ver_transcripcion', compact('conversacion', 'datos_examen'));
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @return \Illuminate\View\View
     * Muestra los modos de simulacro activos y permite filtrar por dificultad
     */
    public function configurar_simulacros(Request $request) {
        $query = Modo::query();

        //Filtra por dificultad
        if ($request->filled('dificultad')) {
            $query->where('dificultad', $request->dificultad);
        }

        //Obtiene todos los modos de simulacro
        $modos = $query->get();
        return view('gestion.configurar_simulacros', compact('modos'));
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
            'extra_text' => 'string|nullable',
            'datos_extras' => 'string|nullable',
        ]);


        try {
            $data = $request->only(['nombre', 'descripcion', 'dificultad', 'tipo', 'prompt']);
            
            //Si es tipo texto, procesamos el PDF o el texto manual
            if ($request->tipo === 'texto') {
                $sourceText = '';

                //Si hay PDF, extraemos el texto
                if ($request->hasFile('pdf_file')) {
                    $parser = new Parser();
                    $pdf = $parser->parseFile($request->file('pdf_file')->getPathname());
                    $sourceText = $pdf->getText();
                } 
                //Si no hay PDF pero hay texto manual, lo usamos
                elseif ($request->filled('extra_text')) {
                    $sourceText = $request->extra_text;
                }

                //Si tenemos texto de origen y NO tenenos ya un prompt (JSON) generado
                if (!empty($sourceText) && empty($data['prompt'])) {
                    $promptExamen = PromptService::generarPromptTest([
                        'prompt' => $sourceText,
                        'dificultad' => $request->dificultad,
                        'datos-extras' => $request->datos_extras
                    ]);

                    if (!$promptExamen) {
                        return redirect()->back()->with('error', 'No se ha podido procesar el contenido con la IA.');
                    }

                    $data['prompt'] = $promptExamen;
                }
            }


            Modo::create($data);
            return redirect()->back()->with('success', 'Modo de simulacro creado correctamente.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error al crear el modo: ' . $e->getMessage());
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
            $modo->delete();
            return redirect()->back()->with('success', 'Modo eliminado con éxito.');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'No se ha podido eliminar el modo.');
        }
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Modo $modo
     * @return \Illuminate\Http\JsonResponse
     * Obtiene un modo de simulacro por su ID
     */
    public function get_modo(Modo $modo) {
        return response()->json($modo);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @param Modo $modo
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     * Genera un prompt para un modo de simulacro
     */
    public function generar_prompt(Request $request) {
        $tipo = $request->input('tipo', 'voz');
        
        $datosPrompt = [
            "nombre" => $request->nombre,
            "descripcion" => $request->descripcion,
            "dificultad" => $request->dificultad,
            "prompt" => $request->prompt,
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


    public function realizar_simulacro() {
        return view('gestion.realizar_simulacro');
    }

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

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'rol' => $request->rol,

        ]);

        return redirect()->route('gestion.crear_usuarios')->with('success', 'Usuario creado exitosamente');
    }

    /**
     * @author Rafael Angel
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     * Busca usuarios por nombre
     */
    public function buscar_usuarios(Request $request) {
        $buscar = $request->query('buscar');
        $usuarios = User::where('name', 'LIKE', "%{$buscar}%")->get();
        return response()->json($usuarios);
    }

    /**
     * @author Rafael Angel
     * @return \Illuminate\View\View
     * Asigna un simulacro a un usuario
     */
    public function asignarSimulacro()
    {
        $modos = Modo::all();
        $tecnicos = User::where('rol', 'tecnico')->get();
        return view('gestion.asignarSimulacro', compact('modos', 'tecnicos'));
    }

    /**
     * @author Rafael Angel
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     * Almacena una asignación de simulacro
     */
    public function store_asignacion(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'modo_id' => 'required|exists:modos,id',
        ]);

        try {
            Asignacion::create([
                'user_id' => $request->user_id,
                'modo_id' => $request->modo_id,
                'estado' => 'pendiente',
            ]);

            return redirect()->back()->with('success', 'Simulacro asignado correctamente.');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Error al asignar el simulacro: ' . $e->getMessage());
        }
    }
}

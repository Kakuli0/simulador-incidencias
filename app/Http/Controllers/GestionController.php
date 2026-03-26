<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Conversacione;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Services\PromptService;
use App\Services\PromptTextService;

use App\Models\Modo;
use App\Models\Asignacion;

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

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @return \Illuminate\View\View
     * Muestra los modos de simulacro activos y permite filtrar por dificultad
     */
    public function configurar_simulacros(Request $request) {
        $query = Modo::query();

        // Filtra por dificultad si se proporciona el parámetro
        if ($request->filled('dificultad')) {
            $query->where('dificultad', $request->dificultad);
        }

        // Obtiene todos los modos de simulacro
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
            'pdf_file' => 'required_if:tipo,texto|file|mimes:pdf|max:20480|nullable',
        ]);


        try {
            $data = $request->only(['nombre', 'descripcion', 'dificultad', 'tipo', 'prompt']);
            
            if ($request->tipo === 'texto' && $request->hasFile('pdf_file')) {
                $parser = new Parser();
                $pdf = $parser->parseFile($request->file('pdf_file')->getPathname());
                $extractedText = $pdf->getText();
                
                //Generamos el examen basado en el contenido del PDF
                $promptExamen = PromptTextService::generarPrompt([
                    'prompt' => $extractedText,
                    'dificultad' => $request->dificultad
                ]);

                if (!$promptExamen) {
                    return redirect()->back()->with('error', 'No se ha podido procesar el PDF con la IA.');
                }

                $data['prompt'] = $promptExamen;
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
        // Intenta eliminar el modo de simulacro
        try {
            $modo->delete();
            return redirect()->back()->with('success', 'Modo eliminado con éxito.');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'No se ha podido eliminar el modo.');
        }
    }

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
            "prompt" => $request->prompt, // En caso que necesite contexto para texto
        ];

        // Decidimos qué servicio usar
        if ($tipo === 'texto') {
             $prompt = PromptTextService::generarPrompt($datosPrompt);
        } else {
             $prompt = PromptService::generarPrompt($datosPrompt);
        }

        if ($request->ajax() || $request->wantsJson()) {
            if (!$prompt) {
                return response()->json(['error' => 'No se ha podido generar el prompt.'], 500);
            }
            return response()->json(['prompt' => $prompt]);
        }

        if (!$prompt) {
            return redirect()->back()->with('error', 'No se ha podido generar el prompt.');
        }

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

    public function buscar_usuarios(Request $request) {
        $buscar = $request->query('buscar');
        $usuarios = User::where('name', 'LIKE', "%{$buscar}%")->get();
        return response()->json($usuarios);
    }

    public function asignarSimulacro()
    {
        $modos = Modo::all();
        $tecnicos = User::where('rol', 'tecnico')->get();
        return view('gestion.asignarSimulacro', compact('modos', 'tecnicos'));
    }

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

<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Pdf;
use App\Http\Requests\DynamicRequestValidator;
use Illuminate\Http\Request;
use App\Models\Modo;
use Exception;

use App\Services\GestionService;
use App\Services\PromptService;

class GestionController extends Controller
{
    /**
     * @author Rafael Osuna
     * @return \Illuminate\View\View
     * Muestra la página de inicio de la gestión de simulacros.
     */
    public function inicio()
    {
        $modos = GestionService::inicio();
        return view('gestion.inicio', compact('modos'));
    }

    /**
     * @author Rafael Osuna / Alonso Coronado
     * @param Request $request
     * @return \Illuminate\View\View
     * Muestra todos los simulacros realizados con opción a filtrar.
     */
    public function ver_simulacros(Request $request)
    {
        $data = GestionService::ver_simulacros($request);
        return view('gestion.ver_simulacros', $data);
    }

    /**
     * @author Rafael Osuna
     * @return \Illuminate\View\View
     * Muestra la transcripción de un simulacro.
     */
    public function ver_transcripcion(Request $request, $id)
    {
        $data = GestionService::ver_transcripcion($request, $id);
        return view('gestion.ver_transcripcion', $data);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @return \Illuminate\View\View|\Illuminate\Http\JsonResponse
     * Muestra los modos de simulacro activos y permite filtrar por dificultad
     */
    public function configurar_simulacros(Request $request)
    {
        $data = GestionService::configurar_simulacros($request);
        
        // Si es AJAX, retorna JSON con HTML de tarjetas y paginación
        if ($request->wantsJson() || $request->ajax()) {
            $dificultad = $request->query('dificultad', '');
            
            return response()->json([
                'html' => view('gestion.partials.modos-grid', ['modos' => $data['modos']])->render(),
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
    public function store_modo(DynamicRequestValidator $request)
    {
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
    public function destroy_modo(Modo $modo)
    {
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
    public function get_modo(Modo $modo)
    {
        $resultado = GestionService::get_modo($modo);
        return response()->json($resultado);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     * Genera un prompt para un modo de simulacro
     */
    public function generar_prompt(Request $request)
    {
        return GestionService::generar_prompt($request);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @return \Illuminate\View\View
     * Muestra la vista de crear usuarios
     */
    public function crear_usuarios()
    {
        $usuarios = GestionService::crear_usuarios();
        return view('gestion.crear_usuarios', compact('usuarios'));
    }

    /**
     * @author Rafael Angel
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse
     * Almacena un nuevo usuario
     */
    public function store_usuarios(DynamicRequestValidator $request)
    {
        return GestionService::store_usuarios($request);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param DynamicRequestValidator $request
     * @param User $user
     * @return \Illuminate\Http\RedirectResponse
     * Actualiza un usuario existente
     */
    public function update_usuarios(DynamicRequestValidator $request, User $user)
    {
        return GestionService::update_usuarios($request, $user);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param User $user
     * @return \Illuminate\Http\RedirectResponse
     * Elimina un usuario
     */
    public function destroy_usuarios(User $user)
    {
        return GestionService::destroy_usuarios($user);
    }

    /**
     * @author Rafael Angel
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     * Busca usuarios por nombre
     */
    public function buscar_usuarios(Request $request)
    {
        $resultado = GestionService::buscar_usuarios($request);
        return response()->json($resultado);
    }

    /**
     * @author Rafael Angel
     * @return \Illuminate\View\View
     * Asigna un simulacro a un usuario
     */
    public function asignarSimulacro(Request $request)
    {
        $data = GestionService::asignarSimulacro($request);
        return view('gestion.asignarSimulacro', $data);
    }

    /**
     * @author Rafael Angel
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse
     * Almacena una asignación de simulacro
     */
    public function store_asignacion(DynamicRequestValidator $request)
    {
        return GestionService::store_asignacion($request);
    }

    /**
     * @author Rafael Osuna / Adaptado para Gestión
     * @param Request $request
     * @return \Illuminate\View\View
     * Muestra la vista de simulacro para realizar el simulacro seleccionado en el inicio de gestión.
     */
    public function realizar_simulacro(Request $request)
    {
        $data = GestionService::realizar_simulacro($request);
        return view('gestion.realizar_simulacro', $data);
    }

    /**
     * @author Rafael Osuna / Adaptado para Gestión
     * @param DynamicRequestValidator $request
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     * Corrige el examen de tipo texto, calcula la nota y guarda el resultado.
     */
    public function corregir_simulacro(DynamicRequestValidator $request)
    {
        $resultado = GestionService::corregir_simulacro($request);

        if ($resultado instanceof \Illuminate\Http\RedirectResponse) {
            return $resultado;
        }

        return view('gestion.realizar_simulacro', $resultado);
    }

    /**
     * @author Rafael Osuna
     * @param Request $request
     * Finaliza un simulacro de voz, solicita evaluación a la IA y guarda resultados.
     */
    public function finalizar_voz(Request $request)
    {
        return GestionService::finalizar_voz($request);
    }

    public function subirPDF()
    {
        $pdfs = Pdf::orderBy('created_at', 'desc')->get();
        return view('gestion.subirpdf', compact('pdfs'));
    }

    /**
     * @author Rafael Osuna
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse
     * Almacena el contenido de un PDF en la tabla pdfs como texto.
     */
    public function storePDF(DynamicRequestValidator $request)
    {
        return GestionService::storePDF($request);
    }

    /**
     * @author GitHub Copilot
     * @param DynamicRequestValidator $request
     * @param Pdf $pdf
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updatePDF(DynamicRequestValidator $request, Pdf $pdf)
    {
        return GestionService::updatePDF($request, $pdf);
    }

    /**
     * @author GitHub Copilot
     * @param Pdf $pdf
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroyPDF(Pdf $pdf)
    {
        $pdf->delete();
        return redirect()->route('gestion.subirPDF')->with('success', 'PDF eliminado correctamente.');
    }
}

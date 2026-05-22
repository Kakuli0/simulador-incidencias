<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Pdf;
use App\Http\Requests\DynamicRequestValidator;
use Illuminate\Http\Request;
use App\Models\Modo;

use App\Services\GestionService;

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
     * @return \Illuminate\View\View
     * Muestra los modos de simulacro activos y permite filtrar por dificultad
     */
    public function configurar_simulacros(Request $request)
    {
        $data = GestionService::configurar_simulacros($request);
        return view('gestion.configurar_simulacros', $data);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     * Almacena un nuevo modo de simulacro
     */
    public function store_modo(DynamicRequestValidator $request)
    {
        return GestionService::store_modo($request);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Modo $modo
     * @return \Illuminate\Http\RedirectResponse
     * Elimina un modo de simulacro
     */
    public function destroy_modo(Modo $modo)
    {
        return GestionService::destroy_modo($modo);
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
        $request->validate([
            'nombrePDF' => 'required|string|max:255|unique:pdfs,nombre,' . $pdf->id,
            'pdf_file' => 'nullable|file|mimes:pdf|max:20480',
        ]);

        $pdf->nombre = $request->nombrePDF;

        if ($request->hasFile('pdf_file')) {
            $parser = new \Smalot\PdfParser\Parser();
            $pdfFile = $parser->parseFile($request->file('pdf_file')->getPathname());
            $text = $pdfFile->getText();
            $limit = 25000;
            if (mb_strlen($text) > $limit) {
                $text = mb_substr($text, 0, $limit);
            }
            $pdf->contenido = $text;
        }

        $pdf->save();

        return redirect()->route('gestion.subirPDF')->with('success', 'PDF actualizado correctamente.');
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

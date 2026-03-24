<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\PromptService;
use App\Models\Modo;
use Exception;

class GestionController extends Controller {
    public function inicio() {
        $modos = Modo::all();
        return view('gestion.inicio', compact('modos'));
    }

    public function ver_simulacros() {
        return view('gestion.ver_simulacros');
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @return View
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
     * @return View
     * Almacena un nuevo modo de simulacro
     */
    public function store_modo(Request $request) {
        // Valida los datos del formulario
        $request->validate([
            'nombre' => 'required|string|max:255',
            'descripcion' => 'required|string|max:500',
            'dificultad' => 'required|in:facil,medio,dificil',
            'prompt' => 'required|string',
        ]);

        // Intenta crear el modo de simulacro
        try {
            Modo::create($request->all());
            return redirect()->back()->with('success', 'Modo de simulacro creado correctamente.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error al crear el modo: ' . $e->getMessage());
        }
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Modo $modo
     * @return View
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

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @param Modo $modo
     * @return View
     * Genera un prompt para un modo de simulacro
     */
    public function generar_prompt(Request $request, Modo $modo) {
        $datosPrompt = [
            "nombre" => $modo->nombre,
            "descripcion" => $modo->descripcion,
            "dificultad" => $modo->dificultad,
        ];

        $prompt = PromptService::generarPrompt($datosPrompt);

        if (!$prompt) {
            return redirect()->back()->with('error', 'No se ha podido generar el prompt con la IA en este momento (posible límite de cuota). Inténtalo de nuevo más tarde.');
        }

        $prompt = json_decode($prompt, true);
        $modos = Modo::all();

        return view('gestion.configurar_simulacros', compact('prompt', 'modos'));
    }

    public function realizar_simulacro() {
        return view('gestion.realizar_simulacro');
    }

    public function crear_usuarios() {
        return view('gestion.crear_usuarios');
    }
}

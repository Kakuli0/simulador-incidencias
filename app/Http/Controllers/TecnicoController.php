<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Modo;
use App\Models\Conversacione;
use App\Models\Asignacion;
use App\Services\PromptService;
use App\Services\TecnicoService;
use App\Http\Requests\DynamicRequestValidator;

class TecnicoController extends Controller {
    /**
     * @author Rafael Osuna
     * @return \Illuminate\View\View
     * Muestra la vista de inicio con las asignaciones pendientes
     */
    public function inicio() {
        $asignaciones = TecnicoService::inicio();

        return view('tecnico.inicio', compact('asignaciones'));
    }

    /**
     * @author Rafael Osuna / Alonso Coronado
     * @param DynamicRequestValidator $request
     * @return \Illuminate\View\View
     * Muestra la vista de simulacros con las conversaciones realizadas.
     */
    public function ver_simulacros(DynamicRequestValidator $request) {
        $data = TecnicoService::ver_simulacros($request);

        return view('tecnico.ver_simulacros', $data);
    }

    public function ver_transcripcion(\Illuminate\Http\Request $request, $id) {
        $data = TecnicoService::ver_transcripcion($request, $id);

        return view('tecnico.ver_transcripcion', $data);
    }

    /**
     * @author Rafael Osuna
     * @param DynamicRequestValidator $request
     * @return \Illuminate\View\View
     * Realiza un simulacro de examen de texto.
     */
    public function realizar_simulacro(DynamicRequestValidator $request) {
        $data = TecnicoService::realizar_simulacro($request);
        
        return view('tecnico.realizar_simulacro', $data);
    }

    /**
     * @author Rafael Osuna
     * @param DynamicRequestValidator $request
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     * Corrige el simulacro de texto y muestra la nota obtenida
     */
    public function corregir(DynamicRequestValidator $request) {
        $resultado = TecnicoService::corregir($request);

        if ($resultado instanceof \Illuminate\Http\RedirectResponse) {
            return $resultado;
        }

        return view('tecnico.realizar_simulacro', $resultado);
    }

    /**
     * @author Rafael Osuna
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse
     * Finaliza un simulacro de voz, evalúa la conversación y guarda el resultado
     */
    public function finalizar_voz(DynamicRequestValidator $request) {
        return TecnicoService::finalizar_voz($request);
    }
}
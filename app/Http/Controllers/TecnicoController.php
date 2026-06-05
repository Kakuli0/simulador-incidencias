<?php

namespace App\Http\Controllers;

use App\Services\TecnicoService;
use App\Http\Requests\DynamicRequestValidator;
use App\Models\Conversacione;
use App\Models\Modo;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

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
        $resultado = TecnicoService::ver_simulacros($request);

        if ($request->ajax()) {
            return $resultado;
        }

        return view('tecnico.ver_simulacros', $resultado);
    }

    public function ver_transcripcion(Request $request) {
        $data = TecnicoService::ver_transcripcion($request);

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

        if ($resultado instanceof RedirectResponse) {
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
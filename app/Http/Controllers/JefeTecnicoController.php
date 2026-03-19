<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use App\Models\Modo;

class JefeTecnicoController extends Controller {
    /**
        * @return View
        * @author Alonso Coronado Alcalde
        * @description Muestra la lista de modos
    */
    public function index(): View {
        $modos = Modo::all();
        return view('jefe_tecnico.inicio', compact('modos'));
    }
}

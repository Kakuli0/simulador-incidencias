<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use App\Models\Modo;

class TecnicoController extends Controller
{
    /**
        * @return View
        * @author Alonso Coronado Alcalde
        * @description Muestra la lista de modos
    */
    public function index(): View {
        $modos = Modo::all();
        return view('tecnico.inicio', compact('modos'));
    }
}

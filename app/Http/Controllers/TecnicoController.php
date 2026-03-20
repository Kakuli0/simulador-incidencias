<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Modo;

class TecnicoController extends Controller {
    public function inicio() {
        $modos = Modo::all();
        return view('tecnico.inicio', compact('modos'));
    }

    public function ver_simulacros() {
        return view('tecnico.ver_simulacros');
    }

    public function realizar_simulacro() {
        return view('tecnico.realizar_simulacro');
    }
}

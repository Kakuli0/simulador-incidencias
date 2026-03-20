<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Modo;

class GestionController extends Controller {
    public function inicio() {
        $modos = Modo::all();
        return view('gestion.inicio', compact('modos'));
    }

    public function ver_simulacros() {
        return view('gestion.ver_simulacros');
    }

    public function configurar_simulacros() {
        return view('gestion.configurar_simulacros');
    }

    public function realizar_simulacro() {
        return view('gestion.realizar_simulacro');
    }

    public function crear_usuarios() {
        return view('gestion.crear_usuarios');
    }
}

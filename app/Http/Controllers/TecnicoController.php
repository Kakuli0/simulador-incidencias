<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Modo;

class TecnicoController extends Controller {
    public function inicio() {
        $modos = Modo::all();
        return view('tecnico.inicio', compact('modos'));
    }
}

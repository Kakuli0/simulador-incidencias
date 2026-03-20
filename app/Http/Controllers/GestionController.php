<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Modo;

class GestionController extends Controller {
    public function inicio() {
        $modos = Modo::all();
        return view('gestion.inicio', compact('modos'));
    }
}

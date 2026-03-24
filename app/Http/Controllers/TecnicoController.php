<?php

namespace App\Http\Controllers;

use App\Models\Conversacion;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
 
use Illuminate\Http\Request;
use App\Models\Modo;
use App\Models\Conversacione;

class TecnicoController extends Controller {
    public function inicio() {
        $modos = Modo::all();
        return view('tecnico.inicio', compact('modos'));
    }

    public function ver_simulacros() {
    
        $user = Auth::user();        
        $conversacion_user = DB::table('conversaciones')
        ->join('modos', 'conversaciones.modo_id', '=', 'modos.id')
        ->where('conversaciones.usuario_id', $user->id)
        ->select('conversaciones.*', 'modos.nombre as modo_nombre','modos.dificultad as modo_dificultad')
        ->get();

        return view('tecnico.ver_simulacros', compact('conversacion_user'));
    }
    public function ver_transcripcion($id)
    {
        $user = Auth::user();

        $conversacion = DB::table('conversaciones')
            ->join('modos', 'conversaciones.modo_id', '=', 'modos.id')
            ->where('conversaciones.usuario_id', $user->id)
            ->where('conversaciones.id', $id)
            ->select(
                'conversaciones.*',
                'modos.nombre as modo_nombre',
                'modos.dificultad as modo_dificultad'
            )
            ->first();        

        return view('tecnico.ver_transcripcion', compact('conversacion'));
    }

    public function realizar_simulacro() {
        return view('tecnico.realizar_simulacro');
    }
}

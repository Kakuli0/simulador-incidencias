<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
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
        $usuarios=User::all();
        return view('gestion.crear_usuarios', compact('usuarios'));
    }

    public function store_usuarios(Request $request) {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'rol' => 'required|string|in:admin,jefe_tecnico,tecnico',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'rol' => $request->rol,

        ]);

        return redirect()->route('gestion.crear_usuarios')->with('success', 'Usuario creado exitosamente');
    }

    public function buscar_usuarios(Request $request) {
        $buscar = $request->query('buscar');
        $usuarios = User::where('name', 'LIKE', "%{$buscar}%")->get();
        return response()->json($usuarios);
    }
}

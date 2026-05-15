<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\GestionController;
use App\Http\Controllers\TecnicoController;
use App\Http\Controllers\SpeechController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    /** @var \App\Models\User $user */
    //Obtiene el usuario logueado
    $user = Auth::user();
    
    //Si no hay usuario logueado, redirige a la pantalla de login
    if (!$user) {
        return redirect()->route('login');
    }

    //Obtiene la ruta home del usuario
    $home = $user->getHomeRoute();
    //Si la ruta home es dashboard, muestra el dashboard
    if ($home === 'dashboard') {
        return view('dashboard');
    }
    //Si no, redirige a la ruta home del usuario
    return redirect()->route($home);
})->middleware(['auth', 'verified', '2fa'])->name('dashboard');

//Grupo para Jefe Técnico y Admin (Gestión)
Route::middleware(['auth', 'verified', '2fa', 'rol:jefe_tecnico,admin'])->prefix('gestion')->group(function () {
    Route::get('/inicio', [GestionController::class, 'inicio'])->name('gestion.inicio'); //Ruta para mostrar el inicio de gestion
    Route::get('/ver_simulacros', [GestionController::class, 'ver_simulacros'])->name('gestion.ver_simulacros'); //Ruta para mostrar los simulacros
    Route::get('/simulacros_transcripcion/{id}', [GestionController::class, 'ver_transcripcion'])->name('gestion.transcripcion_mostrar'); //Ruta para mostrar la transcripcion de un simulacro
    
    //Configurar simulacros
    Route::get('/configurar_simulacros', [GestionController::class, 'configurar_simulacros'])->name('gestion.configurar_simulacros'); //Ruta para configurar los simulacros
    Route::post('/configurar_simulacros', [GestionController::class, 'guardar_modo'])->name('gestion.modos.store'); //Ruta para guardar los modos
    Route::get('/modos/{modo}', [GestionController::class, 'obtener_modo'])->name('gestion.modos.show'); //Ruta para obtener los modos
    Route::delete('/configurar_simulacros/{modo}', [GestionController::class, 'eliminar_modo'])->name('gestion.modos.destroy'); //Ruta para eliminar los modos

    Route::get('/realizar_simulacro', [GestionController::class, 'realizar_simulacro'])->name('gestion.realizar_simulacro');//no se esta usando no?

    Route::get('/generar_prompt', [GestionController::class, 'generar_prompt'])->name('gestion.generar_prompt'); //Ruta para generar el prompt

    Route::get('/asignar_simulacro', [GestionController::class, 'asignar_simulacro'])->name('gestion.asignar_simulacro'); //Ruta para asignar simulacro a un tecnico
    Route::post('/asignar_simulacro', [GestionController::class, 'guardar_asignacion'])->name('gestion.guardar_asignacion'); //Ruta para guardar la asignacion
});

//Rutas para la transcripcion Vosk
Route::post('/speech', [SpeechController::class, 'transcribir'])->name('speech.transcribir');

//Grupo para Admin (Gestión)
Route::middleware(['auth', 'verified', '2fa', 'rol:admin'])->prefix('gestion')->group(function () {
    Route::get('/crear_usuario', [GestionController::class, 'crear_usuario'])->name('gestion.crear_usuario'); //Ruta para crear usuarios
    Route::post('/guardar_usuario', [GestionController::class, 'guardar_usuario'])->name('gestion.guardar_usuario'); //Ruta para guardar los usuarios
    Route::patch('/actualizar_usuario/{user}', [GestionController::class, 'actualizar_usuario'])->name('gestion.actualizar_usuario'); //Ruta para actualizar los usuarios
    Route::delete('/eliminar_usuario/{user}', [GestionController::class, 'eliminar_usuario'])->name('gestion.eliminar_usuario'); //Ruta para eliminar los usuarios
    Route::get('/buscar_usuario', [GestionController::class, 'buscar_usuario'])->name('gestion.buscar_usuario'); //Ruta para buscar usuarios
});

//Grupo para Técnico (Gestión)
Route::middleware(['auth', 'verified', '2fa', 'rol:tecnico'])->prefix('tecnico')->group(function () {
    Route::get('/inicio', [TecnicoController::class, 'inicio'])->name('tecnico.inicio');
    Route::get('/ver_simulacros', [TecnicoController::class, 'ver_simulacros'])->name('tecnico.ver_simulacros');
    Route::get('/realizar_simulacro', [TecnicoController::class, 'realizar_simulacro'])->name('tecnico.realizar_simulacro');
    Route::get('/simulacros/{id}', [TecnicoController::class, 'ver_transcripcion'])->name('transcripcion.mostrar');
    Route::post('/corregir_simulacro', [TecnicoController::class, 'corregir'])->name('tecnico.corregir_simulacro');
    Route::post('/finalizar_simulacro_voz', [TecnicoController::class, 'finalizar_voz'])->name('tecnico.finalizar_voz');
});

//Grupo para todos los usuarios autenticados
Route::middleware(['auth', '2fa'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'editar_perfil'])->name('profile.editar_perfil'); //Ruta para mostrar el perfil
    Route::patch('/profile', [ProfileController::class, 'actualizar_perfil'])->name('profile.actualizar_perfil'); //Ruta para actualizar el perfil
    Route::delete('/profile', [ProfileController::class, 'eliminar_perfil'])->name('profile.eliminar_perfil'); //Ruta para eliminar el perfil

    //Configuración de Autenticación en Dos Pasos
    Route::get('/profile/2fa', [\App\Http\Controllers\TwoFactorController::class, 'mostrar'])->name('2fa.mostrar'); //Ruta para mostrar la autenticacion en dos pasos
    Route::post('/profile/2fa', [\App\Http\Controllers\TwoFactorController::class, 'activar'])->name('2fa.activar'); //Ruta para activar la autenticacion en dos pasos
    Route::delete('/profile/2fa', [\App\Http\Controllers\TwoFactorController::class, 'desactivar'])->name('2fa.desactivar'); //Ruta para desactivar la autenticacion en dos pasos
});

//Reto de Autenticación en Dos Pasos durante el Login
Route::middleware(['auth', 'throttle:3,1'])->group(function () {
    Route::get('/2fa', [\App\Http\Controllers\TwoFactorController::class, 'verificar_vista'])->name('2fa.index'); //Ruta para mostrar la autenticacion en dos pasos
    Route::post('/2fa', [\App\Http\Controllers\TwoFactorController::class, 'verificar_subida'])->name('2fa.verify'); //Ruta para verificar la autenticacion en dos pasos
});

//Rutas para realizar simulacros en gestion
Route::get('/gestion/realizar-simulacro', [GestionController::class, 'realizar_simulacro'])->name('gestion.realizar_simulacro');
Route::post('/gestion/corregir', [GestionController::class, 'corregir_simulacro'])->name('gestion.corregir_simulacro');
Route::post('/gestion/finalizar-voz', [GestionController::class, 'finalizar_voz'])->name('gestion.finalizar_voz');

//Rutas para subir PDFs
Route::get('/gestion/subir-pdf', [GestionController::class, 'subir_pdf'])->name('gestion.subir_pdf');
Route::post('/gestion/subir-pdf', [GestionController::class, 'guardar_pdf'])->name('gestion.guardar_pdf');


require __DIR__.'/auth.php';

// Ruta Fallback para capturar cualquier URL no definida y mostrar la página 404 personalizada
Route::fallback(function () {
    return response()->view('errors.404', [], 404);
});
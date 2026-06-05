<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\GestionController;
use App\Http\Controllers\TecnicoController;
use App\Http\Controllers\SpeechController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

Route::get('/', function () {
    return redirect()->route('dashboard');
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
})->middleware(['auth', 'verified', '2fa', 'enforce_2fa_setup'])->name('dashboard');

//Grupo para Jefe Técnico y Admin (Gestión)
Route::middleware(['auth', 'verified', '2fa', 'enforce_2fa_setup', 'rol:jefe_tecnico,admin'])->prefix('gestion')->group(function () {
    Route::get('/inicio', [GestionController::class, 'inicio'])->name('gestion.inicio'); //Ruta para mostrar el inicio de gestion
    Route::get('/ver_simulacros', [GestionController::class, 'ver_simulacros'])->name('gestion.ver_simulacros'); //Ruta para mostrar los simulacros
    Route::get('/simulacros_transcripcion/{id}', [GestionController::class, 'ver_transcripcion'])->name('gestion.transcripcion_mostrar')->middleware('conversacion.detalle'); //Ruta para mostrar la transcripcion de un simulacro

    //Configurar simulacros
    Route::get('/configurar_simulacros', [GestionController::class, 'configurar_simulacros'])->name('gestion.configurar_simulacros'); //Ruta para configurar los simulacros
    Route::post('/configurar_simulacros', [GestionController::class, 'store_modo'])->name('gestion.modos.store'); //Ruta para guardar los modos
    Route::get('/modos/{modo}', [GestionController::class, 'get_modo'])->name('gestion.modos.show'); //Ruta para obtener los modos
    Route::delete('/configurar_simulacros/{modo}', [GestionController::class, 'destroy_modo'])->name('gestion.modos.destroy'); //Ruta para eliminar los modos

    Route::get('/generar_prompt', [GestionController::class, 'generar_prompt'])->name('gestion.generar_prompt'); //Ruta para generar el prompt

    Route::get('/asignarSimulacro', [GestionController::class, 'asignarSimulacro'])->name('gestion.asignarSimulacro'); //Ruta para asignar simulacro a un tecnico
    Route::post('/asignarSimulacro', [GestionController::class, 'store_asignacion'])->name('gestion.store_asignacion'); //Ruta para guardar la asignacion
});

//Rutas para la transcripcion Vosk
Route::post('/speech', [SpeechController::class, 'transcribe'])->name('speech.transcribe');

//Grupo para Admin (Gestión)
Route::middleware(['auth', 'verified', '2fa', 'enforce_2fa_setup', 'rol:admin'])->prefix('gestion')->group(function () {
    Route::get('/crear_usuarios', [GestionController::class, 'crear_usuarios'])->name('gestion.crear_usuarios'); //Ruta para crear usuarios
    Route::post('/store_usuarios', [GestionController::class, 'store_usuarios'])->name('gestion.store_usuarios'); //Ruta para guardar los usuarios
    Route::patch('/update_usuarios/{user}', [GestionController::class, 'update_usuarios'])->name('gestion.update_usuarios'); //Ruta para actualizar los usuarios
    Route::delete('/destroy_usuarios/{user}', [GestionController::class, 'destroy_usuarios'])->name('gestion.destroy_usuarios'); //Ruta para eliminar los usuarios
    Route::get('/buscar_usuarios', [GestionController::class, 'buscar_usuarios'])->name('gestion.buscar_usuarios'); //Ruta para buscar usuarios

    //Dashboard
    Route::get('/dashboard', [GestionController::class, 'mostrar_dashboard'])->name('gestion.dashboard'); //Ruta para mostrar el dashboard
    Route::get('/dashboard/export/excel', [GestionController::class, 'exportar_dashboard_excel'])->name('gestion.dashboard.export.excel');
    Route::post('/dashboard/export/pdf', [GestionController::class, 'exportar_dashboard_pdf'])->name('gestion.dashboard.export.pdf');

    Route::get('/usuarios', [GestionController::class, 'ver_usuario_especifico'])->name('gestion.ver_usuario_especifico'); //Ruta para ver/buscar usuarios

    //Objetivos del dashboard (solo admin)
    Route::get('/objetivos', [GestionController::class, 'mostrar_objetivos'])->name('gestion.objetivos'); //Ruta para gestionar objetivos
    Route::post('/objetivos', [GestionController::class, 'store_objetivo'])->name('gestion.objetivos.store'); //Ruta para crear un objetivo
    Route::patch('/objetivos/{objetivo}', [GestionController::class, 'update_objetivo'])->name('gestion.objetivos.update'); //Ruta para actualizar un objetivo
    Route::delete('/objetivos/{objetivo}', [GestionController::class, 'destroy_objetivo'])->name('gestion.objetivos.destroy'); //Ruta para eliminar un objetivo
});

//Grupo para Técnico (Gestión)
Route::middleware(['auth', 'verified', '2fa', 'enforce_2fa_setup', 'rol:tecnico'])->prefix('tecnico')->group(function () {
    Route::get('/inicio', [TecnicoController::class, 'inicio'])->name('tecnico.inicio');
    Route::get('/ver_simulacros', [TecnicoController::class, 'ver_simulacros'])->name('tecnico.ver_simulacros');
    Route::get('/realizar_simulacro', [TecnicoController::class, 'realizar_simulacro'])->name('tecnico.realizar_simulacro')->middleware('asignacion.pendiente');
    Route::get('/simulacros/{id}', [TecnicoController::class, 'ver_transcripcion'])->name('transcripcion.mostrar')->middleware('conversacion.propia');
    Route::post('/corregir_simulacro', [TecnicoController::class, 'corregir'])->name('tecnico.corregir_simulacro')->middleware('asignacion.pendiente');
    Route::post('/finalizar_simulacro_voz', [TecnicoController::class, 'finalizar_voz'])->name('tecnico.finalizar_voz')->middleware('asignacion.pendiente');
});

//Grupo para todos los usuarios autenticados
Route::middleware(['auth', '2fa', 'enforce_2fa_setup'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit'); //Ruta para mostrar el perfil
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update'); //Ruta para actualizar el perfil
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy'); //Ruta para eliminar el perfil

    //Configuración de Autenticación en Dos Pasos
    Route::get('/profile/2fa', [\App\Http\Controllers\TwoFactorController::class, 'show'])->name('2fa.show'); //Ruta para mostrar la autenticacion en dos pasos
    Route::post('/profile/2fa', [\App\Http\Controllers\TwoFactorController::class, 'activate'])->name('2fa.activate'); //Ruta para activar la autenticacion en dos pasos
    Route::delete('/profile/2fa', [\App\Http\Controllers\TwoFactorController::class, 'deactivate'])->name('2fa.deactivate'); //Ruta para desactivar la autenticacion en dos pasos
});

//Reto de Autenticación en Dos Pasos durante el Login
Route::middleware(['auth', 'throttle:3,1'])->group(function () {
    Route::get('/2fa', [\App\Http\Controllers\TwoFactorController::class, 'verifyShow'])->name('2fa.index'); //Ruta para mostrar la autenticacion en dos pasos
    Route::post('/2fa', [\App\Http\Controllers\TwoFactorController::class, 'verifyPost'])->name('2fa.verify'); //Ruta para verificar la autenticacion en dos pasos
});

//Rutas para realizar simulacros en gestion (con middleware modo.simulacro)
Route::middleware(['auth', 'verified', '2fa', 'enforce_2fa_setup', 'rol:jefe_tecnico,admin', 'modo.simulacro'])->group(function () {
    Route::get('/gestion/realizar-simulacro', [GestionController::class, 'realizar_simulacro'])->name('gestion.realizar_simulacro');
    Route::post('/gestion/corregir', [GestionController::class, 'corregir_simulacro'])->name('gestion.corregir_simulacro');
    Route::post('/gestion/finalizar-voz', [GestionController::class, 'finalizar_voz'])->name('gestion.finalizar_voz');
});

//Rutas para subir PDFs
Route::get('/gestion/subir-pdf', [GestionController::class, 'subirPDF'])->name('gestion.subirPDF');
Route::post('/gestion/subir-pdf', [GestionController::class, 'storePDF'])->name('gestion.storePDF');
Route::patch('/gestion/subir-pdf/{pdf}', [GestionController::class, 'updatePDF'])->name('gestion.updatePDF');
Route::delete('/gestion/subir-pdf/{pdf}', [GestionController::class, 'destroyPDF'])->name('gestion.destroyPDF');


require __DIR__.'/auth.php';

//Ruta Fallback para capturar cualquier URL no definida y mostrar la página 404 personalizada
Route::fallback(function () {
    return response()->view('errors.404', [], 404);
});
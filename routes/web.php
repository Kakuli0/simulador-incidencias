<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\GestionController;
use App\Http\Controllers\TecnicoController;
use App\Http\Controllers\SpeechController;
use Illuminate\Support\Facades\Route;


Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    $home = auth()->user()->getHomeRoute();
    if ($home === 'dashboard') {
        return view('dashboard'); // Evita bucle infinito si getHomeRoute devuelve 'dashboard'
    }
    return redirect()->route($home);
})->middleware(['auth', 'verified', '2fa'])->name('dashboard');

// Grupo para Jefe Técnico y Admin (Gestión)
Route::middleware(['auth', 'verified', '2fa', 'rol:jefe_tecnico,admin'])->prefix('gestion')->group(function () {
    Route::get('/inicio', [GestionController::class, 'inicio'])->name('gestion.inicio');
    Route::get('/ver_simulacros', [GestionController::class, 'ver_simulacros'])->name('gestion.ver_simulacros');
    
    //Configurar simulacros
    Route::get('/configurar_simulacros', [GestionController::class, 'configurar_simulacros'])->name('gestion.configurar_simulacros');
    Route::post('/configurar_simulacros', [GestionController::class, 'store_modo'])->name('gestion.modos.store');
    Route::delete('/configurar_simulacros/{modo}', [GestionController::class, 'destroy_modo'])->name('gestion.modos.destroy');
    Route::get('/realizar_simulacro', [GestionController::class, 'realizar_simulacro'])->name('gestion.realizar_simulacro');

    Route::get('/generar_prompt', [GestionController::class, 'generar_prompt'])->name('gestion.generar_prompt');
});

Route::post('/speech', [SpeechController::class, 'transcribe']);
Route::get('/test-speech', [SpeechController::class, 'test']);

//Grupo para Admin (Gestión)
Route::middleware(['auth', 'verified', '2fa', 'rol:admin'])->prefix('gestion')->group(function () {
    Route::get('/crear_usuarios', [GestionController::class, 'crear_usuarios'])->name('gestion.crear_usuarios');
    Route::post('/store_usuarios', [GestionController::class, 'store_usuarios'])->name('gestion.store_usuarios');
    Route::get('/buscar_usuarios', [GestionController::class, 'buscar_usuarios'])->name('gestion.buscar_usuarios');
});

//Grupo para Técnico (Gestión)
Route::middleware(['auth', 'verified', '2fa', 'rol:tecnico'])->prefix('tecnico')->group(function () {
    Route::get('/inicio', [TecnicoController::class, 'inicio'])->name('tecnico.inicio');
    Route::get('/ver_simulacros', [TecnicoController::class, 'ver_simulacros'])->name('tecnico.ver_simulacros');
    Route::get('/realizar_simulacro', [TecnicoController::class, 'realizar_simulacro'])->name('tecnico.realizar_simulacro');
});

Route::middleware(['auth', '2fa'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Configuración de Autenticación en Dos Pasos
    Route::get('/profile/2fa', [\App\Http\Controllers\TwoFactorController::class, 'show'])->name('2fa.show');
    Route::post('/profile/2fa', [\App\Http\Controllers\TwoFactorController::class, 'activate'])->name('2fa.activate');
    Route::delete('/profile/2fa', [\App\Http\Controllers\TwoFactorController::class, 'deactivate'])->name('2fa.deactivate');
});

// Reto de Autenticación en Dos Pasos durante el Login
Route::middleware('auth')->group(function () {
    Route::get('/2fa', [\App\Http\Controllers\TwoFactorController::class, 'verifyShow'])->name('2fa.index');
    Route::post('/2fa', [\App\Http\Controllers\TwoFactorController::class, 'verifyPost'])->name('2fa.verify');
});

require __DIR__.'/auth.php';

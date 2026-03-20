<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\GestionController;
use App\Http\Controllers\TecnicoController;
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
});

Route::middleware(['auth', 'verified', '2fa', 'rol:tecnico'])->prefix('tecnico')->group(function () {
    Route::get('/inicio', [TecnicoController::class, 'inicio'])->name('tecnico.inicio');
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

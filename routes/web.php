<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\JefeTecnicoController;
use App\Http\Controllers\TecnicoController;
use App\Http\Controllers\TwoFactorController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [JefeTecnicoController::class, 'index'])
    ->middleware(['auth', 'verified', '2fa'])
    ->name('dashboard');

Route::middleware(['auth', '2fa'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Configuración de Autenticación en Dos Pasos
    Route::get('/profile/2fa', [TwoFactorController::class, 'show'])->name('2fa.show');
    Route::post('/profile/2fa', [TwoFactorController::class, 'activate'])->name('2fa.activate');
    Route::delete('/profile/2fa', [TwoFactorController::class, 'deactivate'])->name('2fa.deactivate');
});

// Reto de Autenticación en Dos Pasos durante el Login
Route::middleware('auth')->group(function () {
    Route::get('/2fa', [TwoFactorController::class, 'verifyShow'])->name('2fa.index');
    Route::post('/2fa', [TwoFactorController::class, 'verifyPost'])->name('2fa.verify');
});

Route::get('/jefe-tecnico', [JefeTecnicoController::class, 'index'])
    ->middleware(['auth', 'rol:1']);

Route::get('/tecnico', [TecnicoController::class, 'index'])
    ->middleware(['auth', 'rol:2']);

require __DIR__.'/auth.php';

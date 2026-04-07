<?php

namespace App\Http\Controllers;

use App\Services\SpeechService;
use Illuminate\Http\Request;

class SpeechController extends Controller
{
    public function transcribe(Request $request, SpeechService $speechService) {
        $request->validate([
            'audio' => 'required|file'
        ]); //Valida que el archivo sea correcto

        $result = $speechService->transcribe($request->file('audio')); //Transcribe el audio

        return response()->json(json_decode($result, true)); //Devuelve el objeto transcrito
    }

    public function test(SpeechService $speechService) {
        $path = storage_path('app/test.wav'); //Obtiene la ruta del archivo de audio

        $result = $speechService->transcribe($path); //Transcribe el audio

        dd($result); //Muestra el resultado
    }
}
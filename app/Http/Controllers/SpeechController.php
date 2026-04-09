<?php

namespace App\Http\Controllers;

use App\Services\SpeechService;
use App\Services\PromptService;
use App\Models\Modo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SpeechController extends Controller {
    /**
     * @author Alonso Coronado Alcalde
     * @return \Illuminate\Http\JsonResponse
     * Transcribe el audio del usuario.
     */
    public function transcribe(Request $request, SpeechService $speechService) {
        $request->validate([
            'audio' => 'required|file',
            'modo_id' => 'nullable|exists:modos,id',
            'history' => 'nullable|string'
        ]);

        // 1. Transcribir el audio usando el servicio local (Vosk)
        $voskResult = $speechService->transcribe($request->file('audio'));
        $data = json_decode($voskResult, true);
        $transcribedText = $data['text'] ?? '';

        // 2. Si hay texto transcrito y tenemos modo_id, pedir respuesta a la IA
        $aiResponse = null;
        if (!empty(trim($transcribedText)) && $request->modo_id) {
            $modo = \App\Models\Modo::find($request->modo_id);
            $history = json_decode($request->history, true) ?? [];
            
            $aiResponse = PromptService::chatStep($modo, $history, $transcribedText);
        }

        return response()->json([
            'text' => $transcribedText,
            'ai_response' => $aiResponse
        ]);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @return \Illuminate\Http\JsonResponse
     * Prueba la transcripción de audio.
     */
    public function test(SpeechService $speechService) {
        $path = storage_path('app/test.wav'); //Obtiene la ruta del archivo de audio
        $result = $speechService->transcribe($path); //Transcribe el audio

        dd($result); //Muestra el resultado
    }
}
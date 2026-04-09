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
            'audio' => 'nullable|file',
            'text' => 'nullable|string',
            'modo_id' => 'required|exists:modos,id',
            'history' => 'nullable|string'
        ]);

        $transcribedText = '';

        // Si recibimos un archivo de audio (modo antiguo/fallback), lo transcribimos
        if ($request->hasFile('audio')) {
            $voskResult = $speechService->transcribe($request->file('audio'));
            $data = json_decode($voskResult, true);
            $transcribedText = $data['text'] ?? '';
        } else {
            // Si ya recibimos el texto (modo streaming/directo), lo usamos tal cual
            $transcribedText = $request->text ?? '';
        }

        // Si hay texto, pedir respuesta a la IA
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
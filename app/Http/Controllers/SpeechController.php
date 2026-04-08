<?php

namespace App\Http\Controllers;

use App\Services\SpeechService;
use App\Services\PromptService;
use App\Models\Modo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SpeechController extends Controller
{
    /**
     * Recibe el audio del técnico, lo transcribe y genera una respuesta de la IA (el cliente).
     */
    public function transcribe(Request $request, SpeechService $speechService) {
        $request->validate([
            'audio' => 'required|file',
            'modo_id' => 'required|exists:modos,id',
            'history' => 'nullable|string'
        ]);

        Log::info("SpeechController: Recibido audio para modo " . $request->modo_id);

        // 1. Transcribir el audio del técnico usando el servicio local de Vosk
        $transcriptionResult = $speechService->transcribe($request->file('audio'));
        
        Log::info("SpeechController: Respuesta de Vosk: " . $transcriptionResult);

        $transcriptionData = json_decode($transcriptionResult, true);
        
        // Manejamos casos donde Vosk devuelva JSON o string plano
        if (json_last_error() !== JSON_ERROR_NONE) {
            $userText = $transcriptionResult;
        } else {
            $userText = $transcriptionData['text'] ?? '';
        }

        Log::info("SpeechController: Texto transcrito: " . $userText);

        // Si no se detectó voz real, devolvemos respuesta vacía para no gastar tokens
        if (empty(trim($userText))) {
            return response()->json(['text' => '', 'ai_response' => '']);
        }

        // 2. Obtener la respuesta de la IA (emulando al cliente de PTV)
        $modo = Modo::find($request->modo_id);
        $history = json_decode($request->history, true) ?? [];
        
        // Llamamos al servicio de chat de Gemini pasando el contexto y el historial
        $aiResponse = PromptService::chatStep($modo, $history, $userText);

        // Fallback en caso de que la IA no responda o haya un error de conexión
        if (!$aiResponse) {
            $aiResponse = "¿Perdone? No le he entendido bien, ¿me lo puede repetir?";
        }

        return response()->json([
            'text' => $userText,
            'ai_response' => $aiResponse
        ]);
    }

    public function test(SpeechService $speechService) {
        $path = storage_path('app/test.wav'); //Obtiene la ruta del archivo de audio

        $result = $speechService->transcribe($path); //Transcribe el audio

        dd($result); //Muestra el resultado
    }
}
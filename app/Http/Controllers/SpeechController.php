<?php

namespace App\Http\Controllers;

use App\Services\PromptService;
use App\Models\Modo;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class SpeechController extends Controller {
    /**
     * @author Alonso Coronado Alcalde
     * @return \Illuminate\Http\JsonResponse
     * Transcribe el audio del usuario.
     */
    public function transcribe(Request $request) {
        Log::info('Solicitud de transcripción recibida', [
            'text' => $request->text,
            'modo_id' => $request->modo_id
        ]);

        $request->validate([
            'text' => 'nullable|string',
            'modo_id' => 'required|exists:modos,id',
            'history' => 'nullable|string'
        ]);

        //Obtiene el texto del usuario
        $transcribedText = $request->text ?? '';
        $aiResponse = null;

        //Si hay texto y modo_id, pide respuesta a la IA
        if (!empty(trim($transcribedText)) && $request->modo_id) {
            $modo = Modo::find($request->modo_id); //Obtiene el modo
            $history = json_decode($request->history, true) ?? []; //Obtiene el historial
            
            $aiResponse = PromptService::chatStep($modo, $history, $transcribedText); //Obtiene la respuesta de la IA
        }

        //Retorna el texto transcrito y la respuesta de la IA
        return response()->json([
            'text' => $transcribedText,
            'ai_response' => $aiResponse
        ]);
    }
}
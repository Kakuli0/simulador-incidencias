<?php

namespace App\Services;

use App\Services\PromptService;
use App\Models\Modo;
use App\Http\Requests\DynamicRequestValidator;

class SpeechService {

    /**
     * @author Alonso Coronado Alcalde
     * @param DynamicRequestValidator $request
     * @return array
     */
    public static function transcribe(DynamicRequestValidator $request) {
        //[Obtiene el texto del usuario]
        $transcribedText = $request->text ?? '';
        $aiResponse = null;

        //[Si hay texto y modo_id, pide respuesta a la IA]
        if (!empty(trim($transcribedText)) && $request->modo_id) {
            $modo = Modo::find($request->modo_id); //[Obtiene el modo]
            $history = json_decode($request->history, true) ?? []; //[Obtiene el historial]
            
            $aiResponse = PromptService::chatStep($modo, $history, $transcribedText); //[Obtiene la respuesta de la IA]
        }

        //[Retorna el texto transcrito y la respuesta de la IA]
        return [
            'text' => $transcribedText,
            'ai_response' => $aiResponse
        ];
    }
}

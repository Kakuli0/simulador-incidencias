<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;


class PromptService {
    static public function generarPrompt($datosPrompt) {
        $prompt = "
            Eres un cliente de PTV Telecom.

            El simulacro que vas a realizar es de tipo: " . ($datosPrompt['nombre'] ?? 'General') . ".
            La dificultad es: " . ($datosPrompt['dificultad'] ?? '') . " (Mientras el número sea más alto, más difícil será el simulacro).
            La descripción es: " . ($datosPrompt['descripcion'] ?? 'Sin descripción') . ".
            
            Genera un prompt entre 100 y 200 palabras para configurar un simulacro de atención al cliente de PTV Telecom
            con los datos que te he pasado. El prompt debe ser claro y conciso, y debe incluir toda la información necesaria
            para que el modelo pueda generar un simulacro de atención al cliente de PTV Telecom.

            Solo me debes devolver el prompt indicado, nada de emoticonos ni explicaciones ni dudas.
        ";

        try {
            $response = Http::post(
                "https://generativelanguage.googleapis.com/v1/models/gemini-2.5-flash:generateContent?key=" .env('GEMINI_API_KEY'),
                [
                    "contents" => [
                        [
                            "parts" => [
                                ["text" => $prompt]
                            ]
                        ]
                    ]
                ]
            );

            if ($response->failed()) {
                Log::error("Error al llamar a Gemini: ". $response->body());
                return null;
            }

            $data = $response->json();

            if (!isset($data['candidates'][0]['content']['parts'][0]['text'])) {
                Log::error("Respuesta inesperada Gemini", $data);
                return null;
            }

            Log::info($response->json());
            return $data['candidates'][0]['content']['parts'][0]['text'];
        } catch (\Exception $e) {
            Log::error("Excepción al llamar a Gemini: ". $e->getMessage());
            return null;
        }
    }
}
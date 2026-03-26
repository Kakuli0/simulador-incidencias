<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;


class PromptService {
    static public function generarPrompt($datosPrompt) {
        $prompt = "
            Eres un generador de prompts especializado en simulaciones de atención al cliente en telecomunicaciones.

            Vas a generar un prompt que configure una conversación a voz entre un cliente (IA) y un técnico (usuario) de PTV Telecom.

            Datos del simulacro:
            - Tipo: " . ($datosPrompt['nombre'] ?? 'General') . "
            - Dificultad: " . ($datosPrompt['dificultad'] ?? '') . " (El nivel de dificultad va de 1 a 3, siendo 1 el más fácil y 3 el más difícil)
            - Descripción: " . ($datosPrompt['descripcion'] ?? 'Sin descripción') . "

            El prompt que generes debe indicar claramente que la IA debe:

            Contexto:
            - Actuar como un cliente real de PTV Telecom con una incidencia relacionada con telecomunicaciones (Internet, TV, telefonía fija o móvil)
            - No tener conocimientos técnicos

            Condiciones:
            - No dar soluciones técnicas
            - No ayudar al agente
            - Responder solo a lo que el técnico pregunte
            - No adelantar información

            Comportamiento:
            - Usar lenguaje natural de llamada telefónica
            - Respuestas cortas y realistas
            - Adaptar actitud según dificultad (tranquilo, confundido o molesto)
            - No hablar como una IA

            Objetivo:
            - Mantener una conversación realista para que el técnico diagnostique la incidencia

            El resultado debe estar bien estructurado, ser claro, conciso y tener entre 100 y 200 palabras.

            Solo devuelve el prompt generado, sin explicaciones, sin emoticonos y sin texto adicional.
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
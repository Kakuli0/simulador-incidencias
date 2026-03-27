<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;


class PromptService {
    static public function generarPromptVoz($datosPrompt) {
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

    static public function generarPromptTest($datosPrompt) {
        // Truncamos el texto si es extremadamente largo (150k caracteres son unas ~40k-60k palabras)
        // Esto evita que la petición sea demasiado pesada para enviarse de golpe.
        $textoProcesar = substr($datosPrompt['prompt'], 0, 150000);

        $prompt = "
            Actúa como un formador experto en soporte técnico de una empresa de telecomunicaciones (telefonía fija, Internet, televisión y móvil).

            Genera un examen tipo test para evaluar a un agente de call center utilizando exclusivamente la información proporcionada en el siguiente contenido:
            " . $textoProcesar . "

            Condiciones:
            - 10 preguntas
            - 3 opciones por pregunta (A, B, C)
            - Solo una correcta
            - Nivel de dificultad: " . ($datosPrompt['dificultad'] ?? 'medio') . "
            - Las preguntas deben basarse en incidencias reales y estar relacionadas directamente con el contenido proporcionado

            Devuelve la respuesta EXCLUSIVAMENTE en formato JSON válido, sin texto adicional, sin explicaciones y sin saltos fuera del JSON.

            Estructura obligatoria:
            {
            \"preguntas\": [
                {
                \"pregunta\": \"Texto de la pregunta\",
                \"opciones\": {
                    \"A\": \"Texto opción A\",
                    \"B\": \"Texto opción B\",
                    \"C\": \"Texto opción C\"
                },
                \"respuesta_correcta\": \"A\"
                }
            ]
            }

            Reglas:
            - \"respuesta_correcta\" solo puede ser: A, B o C
            - No incluyas numeración en las preguntas
            - No añadas campos extra
            - Genera exactamente 10 preguntas dentro del array

            No añadas nada fuera del JSON.
        ";

        try {
            // Aumentamos el timeout a 120 segundos ya que procesar PDFs largos puede tardar
            $response = Http::timeout(120)->post(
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
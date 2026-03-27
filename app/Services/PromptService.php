<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;


class PromptService {
    /**
     * @author Alonso Coronado Alcalde
     * @param string $prompt
     * @param int $timeout
     * @return string|null
     * Método centralizado para llamar a Gemini con soporte para multiples API Keys y reintentos.
     * En el .env se pueden poner varias separadas por comas: GEMINI_API_KEY=key1,key2,key3
     */
    static private function realizarPeticionGemini($prompt, $timeout = 60) {
        $keysString = env('GEMINI_API_KEY');
        if (empty($keysString)) {
            Log::error("No hay GEMINI_API_KEY configurada en el .env");
            return null;
        }

        $apiKeys = array_map('trim', explode(',', $keysString));
        
        //Intentamos con cada una de las llaves proporcionadas
        foreach ($apiKeys as $index => $key) {
            try {
                $response = Http::timeout($timeout)->post(
                    "https://generativelanguage.googleapis.com/v1/models/gemini-2.5-flash:generateContent?key=" . $key,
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

                if ($response->successful()) {
                    $data = $response->json();
                    if (isset($data['candidates'][0]['content']['parts'][0]['text'])) {
                        return $data['candidates'][0]['content']['parts'][0]['text'];
                    }
                }

                //Si falla por limite de peticiones (429), probamos la siguiente llave
                if ($response->status() == 429) {
                    Log::warning("Límite de peticiones alcanzado para la API KEY " . ($index + 1) . ". Probando la siguiente...");
                    continue;
                }

                //Si es otro tipo de error, lo logueamos y paramos o intentamos la siguiente segun el caso
                Log::error("Error Gemini API (Key " . ($index + 1) . "): " . $response->body());

            } catch (\Exception $e) {
                Log::error("Excepción en llamada a Gemini (Key " . ($index + 1) . "): " . $e->getMessage());
            }
        }

        return null;
    }

    static public function generarPromptVoz($datosPrompt) {
        //Aumentamos el tiempo limite de ejecucion
        set_time_limit(0);

        $prompt = "
            Eres un generador de prompts especializado en simulaciones de atencion al cliente en telecomunicaciones.

            Vas a generar un prompt que configure una conversacion a voz entre un cliente (IA) y un técnico (usuario) de PTV Telecom.

            Datos del simulacro:
            - Tipo: " . ($datosPrompt['nombre'] ?? 'General') . "
            - Dificultad: " . ($datosPrompt['dificultad'] ?? '') . " (El nivel de dificultad va de 1 a 3, siendo 1 el más fácil y 3 el más dificil)
            - Descripcion: " . ($datosPrompt['descripcion'] ?? 'Sin descripcion') . "

            El prompt que generes debe indicar claramente que la IA debe:

            Contexto:
            - Actuar como un cliente real de PTV Telecom con una incidencia relacionada con telecomunicaciones (Internet, TV, telefonia fija o movil)
            - No tener conocimientos técnicos

            Condiciones:
            - No dar soluciones técnicas
            - No ayudar al agente
            - Responder solo a lo que el técnico pregunte
            - No adelantar informacion

            Comportamiento:
            - Usar lenguaje natural de llamada telefonica
            - Respuestas cortas y realistas
            - Adaptar actitud segun dificultad (tranquilo, confundido o molesto)
            - No hablar como una IA

            Objetivo:
            - Mantener una conversacion realista para que el técnico diagnostique la incidencia

            El resultado debe estar bien estructurado, ser claro, conciso y tener entre 100 y 200 palabras.

            Solo devuelve el prompt generado, sin explicaciones, sin emoticonos y sin texto adicional.
        ";

        return self::realizarPeticionGemini($prompt, 60);
    }

    static public function generarPromptTest($datosPrompt) {
        //Aumentamos el tiempo limite de ejecucion
        set_time_limit(0);

        //Truncamos el texto si es extremadamente largo (150k caracteres son unas ~40k-60k palabras)
        //Esto evita que la peticion sea demasiado pesada para enviarse de golpe.
        $textoProcesar = substr($datosPrompt['prompt'], 0, 150000);

        $prompt = "
            Actua como un formador experto en soporte técnico de una empresa de telecomunicaciones (telefonia fija, Internet, television y movil).

            Genera un examen tipo test para evaluar a un agente de call center utilizando exclusivamente la informacion proporcionada en el siguiente contenido:
            " . $textoProcesar . "

            Condiciones:
            - Las preguntas deben basarse en incidencias reales de telecomunicaciones
            - Nivel de dificultad: " . ($datosPrompt['dificultad'] ?? 'medio') . "

            Formato de salida:
            Devuelve EXCLUSIVAMENTE JSON válido, sin texto adicional

            Estructura:
            {
            \"preguntas\": [
                {
                \"pregunta\": \"Texto de la pregunta\",
                \"opciones\": {
                    \"A\": \"...\",
                    \"B\": \"...\"
                },
                \"respuesta_correcta\": \"A\"
                }
            ]
            }

            Reglas:
            - \"respuesta_correcta\" solo puede ser: A, B o C
            - No incluyas numeracion en las preguntas
            - No añadas campos extra
            - Genera exactamente 10 preguntas dentro del array

            No añadas nada fuera del JSON.

            Datos adicionales (en caso que haya algun dato extra, esto deben tener preferencia sobre el contenido proporcionado):
            " . ($datosPrompt['datos-extras'] ?? '') . "
        ";

        return self::realizarPeticionGemini($prompt, 120);
    }
}
<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;


class PromptService {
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
            - Adaptar actitud según dificultad (tranquilo, confundido o molesto)
            - No hablar como una IA

            Objetivo:
            - Mantener una conversacion realista para que el técnico diagnostique la incidencia

            El resultado debe estar bien estructurado, ser claro, conciso y tener entre 100 y 200 palabras.

            Solo devuelve el prompt generado, sin explicaciones, sin emoticonos y sin texto adicional.
        ";

        try {
            $response = Http::post(
                "https://generativelanguage.googleapis.com/v1/models/gemini-2.5-flash:generateContent?key=" . env('GEMINI_API_KEY'),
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

            $resultado = $data['candidates'][0]['content']['parts'][0]['text'];
            return $resultado;
        } catch (\Exception $e) {
            Log::error("Excepcion al llamar a Gemini: ". $e->getMessage());
            return null;
        }
    }

    static public function generarPromptTest($datosPrompt) {
        //Aumentamos el tiempo limite de ejecucion
        set_time_limit(0);

        //Truncamos el texto si es extremadamente largo (150k caracteres son unas ~40k-60k palabras)
        //Esto evita que la peticion sea demasiado pesada para enviarse de golpe.
        $textoProcesar = substr($datosPrompt['prompt'], 0, 150000);

        $prompt = "
            Actúa como un formador experto en soporte técnico de una empresa de telecomunicaciones (telefonia fija, Internet, television y movil).

            Tu tarea es generar un examen tipo test para un agente de call center.

            Configuración del examen (PRIORIDAD MÁXIMA):
            " . ($datosPrompt['datos-extras'] ?? 'Configuración por defecto: 20 preguntas, 3 opciones por pregunta') . "

            IMPORTANTE:
            - Debes obedecer EXACTAMENTE la configuración indicada arriba
            - Si se especifica número de preguntas u opciones, debes respetarlo sin excepción
            - Si hay conflicto con otras instrucciones, la configuración tiene prioridad absoluta

            Contenido base para generar las preguntas:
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
            - \"respuesta_correcta\" debe coincidir con una de las claves de \"opciones\"
            - Genera exactamente el número de preguntas indicado en la configuración
            - Genera exactamente el número de opciones indicado en la configuración
            - Las opciones deben etiquetarse secuencialmente: A, B, C, D... (según cantidad)
            - No añadas explicaciones
            - No añadas texto fuera del JSON

            No incumplas la configuración bajo ningún concepto.
        ";

        try {
            //Aumentamos el timeout a 120 segundos ya que procesar PDFs largos puede tardar
            $response = Http::timeout(120)->post(
                "https://generativelanguage.googleapis.com/v1/models/gemini-2.5-flash:generateContent?key=" . env('GEMINI_API_KEY'),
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

            $resultado = $data['candidates'][0]['content']['parts'][0]['text'];
            return $resultado;
        } catch (\Exception $e) {
            Log::error("Excepcion al llamar a Gemini: ". $e->getMessage());
            return null;
        }
    }

    /**
     * Mantiene una conversación por turnos con la IA emulando al cliente.
     * @param $modo - La configuración del simulacro
     * @param $history - El historial previo de la charla (en formato [{role, text}])
     * @param $userInput - Lo último que ha dicho el técnico
     */
    static public function chatStep($modo, $history, $userInput) {
        $systemPrompt = $modo->prompt;
        
        $messages = [];
        
        // Si el historial está vacío (inicio de la charla), inyectamos las instrucciones del sistema en el primer mensaje
        if (empty($history)) {
            $messages[] = [
                "role" => "user",
                "parts" => [["text" => "CONTEXTO DEL SISTEMA (Actúa como el cliente según esto):\n" . $systemPrompt . "\n\nMENSAJE DEL TÉCNICO: " . $userInput]]
            ];
        } else {
            // Si ya hay historial, reconstruimos los mensajes asegurándonos que el primero contenga el contexto
            foreach ($history as $index => $msg) {
                $content = $msg['text'];
                if ($index === 0 && $msg['role'] === 'user') {
                    $content = "CONTEXTO DEL SISTEMA:\n" . $systemPrompt . "\n\nMENSAJE ANTERIOR: " . $content;
                }
                $messages[] = [
                    "role" => ($msg['role'] === 'user' ? 'user' : 'model'),
                    "parts" => [["text" => $content]]
                ];
            }
            // Añadimos la respuesta actual
            $messages[] = [
                "role" => "user",
                "parts" => [["text" => $userInput]]
            ];
        }

        try {
            Log::info("Enviando a Gemini Chat. Mensajes: " . count($messages));

            $response = Http::post(
                "https://generativelanguage.googleapis.com/v1/models/gemini-2.5-flash:generateContent?key=" . env('GEMINI_API_KEY'),
                [
                    "contents" => $messages
                ]
            );

            if ($response->failed()) {
                Log::error("Error al llamar a Gemini Chat: " . $response->body());
                return null;
            }

            $data = $response->json();
            $aiResponse = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
            
            Log::info("Respuesta de Gemini recibida correctamente.");

            return $aiResponse;
        } catch (\Exception $e) {
            Log::error("Excepcion al llamar a Gemini Chat: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Analiza una conversación terminada y devuelve una evaluación (nota y observaciones).
     */
    static public function evaluarConversacion($modo, $history) {
        $prompt = "
            Eres un supervisor de calidad en PTV Telecom. 
            Debes evaluar la siguiente conversación entre un técnico (user) y un cliente con una incidencia (model).
            
            Simulacro: {$modo->nombre}
            Descripción: {$modo->descripcion}
            
            Historial de la conversación:
            " . json_encode($history, JSON_PRETTY_PRINT) . "
            
            Analiza si el técnico ha resuelto el problema de forma satisfactoria siguiendo los protocolos de PTV Telecom.
            Considera la amabilidad, la capacidad de diagnóstico y si finalmente el cliente quedó satisfecho o el problema se solucionó.
            
            Devuelve EXCLUSIVAMENTE un JSON con este formato:
            {
                \"nota\": 0-10,
                \"observaciones\": \"Breve resumen de la actuación del técnico\"
            }
        ";

        try {
            $response = Http::post(
                "https://generativelanguage.googleapis.com/v1/models/gemini-2.5-flash:generateContent?key=" . env('GEMINI_API_KEY'),
                [
                    "contents" => [
                        ["parts" => [["text" => $prompt]]]
                    ]
                ]
            );

            if ($response->failed()) return ['nota' => 0, 'observaciones' => 'Error en evaluación'];

            $data = $response->json();
            $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '{}';
            // Limpiamos posibles formatos markdown de Gemini
            $text = preg_replace('/^```json|```$/m', '', $text);
            
            return json_decode($text, true) ?? ['nota' => 0, 'observaciones' => 'Error al parsear evaluación'];
        } catch (\Exception $e) {
            return ['nota' => 0, 'observaciones' => 'Excepción en evaluación: ' . $e->getMessage()];
        }
    }
}
<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;


class PromptService {
    /**
     * @author Alonso Coronado Alcalde
     * @param $datosPrompt Array con los datos del prompt
     * @return string El prompt generado
     * Genera un prompt para una simulacion de voz
     */
    static public function generarPromptVoz($datosPrompt) {
        set_time_limit(0); //Aumentamos el tiempo limite de ejecucion

        //Obtiene el prompt template
        $template = file_get_contents(resource_path('prompts/promptVoz.md'));
        
        //Definir los reemplazos
        $reemplazos = [ 
            '{{tipo}}' => $datosPrompt['nombre'] ?? 'General',
            '{{dificultad}}' => $datosPrompt['dificultad'] ?? '1',
            '{{descripcion}}' => $datosPrompt['descripcion'] ?? 'Sin descripcion'
        ];

        //Realizar los reemplazos
        $prompt = str_replace(array_keys($reemplazos), array_values($reemplazos), $template);

        //Envia el prompt a la IA
        //La API_KEY se obtiene de las variables de entorno
        try {
            $response = Http::post(
                "https://generativelanguage.googleapis.com/v1/models/gemini-1.5-flash:generateContent?key=" . env('GEMINI_API_KEY'),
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

            //Si la respuesta es fallida, se muestra un error
            if ($response->failed()) {
                Log::error("Error al llamar a Gemini: ". $response->body());
                return null;
            }

            //Convierte la respuesta a JSON
            $data = $response->json();

            //Si la respuesta no tiene el formato esperado, se muestra un error
            if (!isset($data['candidates'][0]['content']['parts'][0]['text'])) {
                Log::error("Respuesta inesperada Gemini", $data);
                return null;
            }

            //Obtiene el prompt generado
            $resultado = $data['candidates'][0]['content']['parts'][0]['text'];
            return $resultado;
        } catch (\Exception $e) {
            Log::error("Excepcion al llamar a Gemini: ". $e->getMessage());
            return null;
        }
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param $datosPrompt Array con los datos del prompt
     * @return string El prompt generado
     * Genera un prompt para una simulacion de texto
     */
    static public function generarPromptTest($datosPrompt) {
        set_time_limit(0); //Aumentamos el tiempo limite de ejecucion

        //Si es extremadamente largo realiza un recorte para evitar que la peticion sea demasiado pesada para enviarse de golpe
        $textoProcesar = substr($datosPrompt['prompt'], 0, 150000);

        //Obtiene el prompt template
        $template = file_get_contents(resource_path('prompts/promptTest.md'));
        
        //Definir los reemplazos
        $reemplazos = [
            '{{configuracion}}' => $datosPrompt['datos-extras'] ?? 'Configuración por defecto: 20 preguntas, 3 opciones por pregunta',
            '{{contenido_base}}' => $textoProcesar,
            '{{dificultad}}' => $datosPrompt['dificultad'] ?? '1'
        ];

        //Realizar los reemplazos
        $prompt = str_replace(array_keys($reemplazos), array_values($reemplazos), $template);

        try {
            //Aumentamos el timeout a 120 segundos ya que procesar textos largos puede tardar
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

            //Si la respuesta es fallida, se muestra un error
            if ($response->failed()) {
                Log::error("Error al llamar a Gemini: ". $response->body());
                return null;
            }

            //Convierte la respuesta a JSON
            $data = $response->json();

            //Si la respuesta no tiene el formato esperado, se muestra un error
            if (!isset($data['candidates'][0]['content']['parts'][0]['text'])) {
                Log::error("Respuesta inesperada Gemini", $data);
                return null;
            }

            //Obtiene el prompt generado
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
                "https://generativelanguage.googleapis.com/v1/models/gemini-1.5-flash:generateContent?key=" . env('GEMINI_API_KEY'),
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
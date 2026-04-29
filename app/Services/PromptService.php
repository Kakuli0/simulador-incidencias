<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Smalot\PdfParser\Parser;


class PromptService {
    /**
     * @author Alonso Coronado Alcalde
     * @param $datosPrompt Array con los datos del prompt
     * @return string El prompt generado
     * Genera un prompt para una simulacion de voz
     */
    static public function generarPromptVoz($datosPrompt) {
        set_time_limit(0); //Aumentamos el tiempo limite de ejecucion

        //Obtiene el prompt dentro del fichero promptVoz.md
        $fichero = file_get_contents(resource_path('prompts/promptVoz.md'));
        
        //Definir los reemplazos
        $reemplazos = [ 
            '{{tipo}}' => $datosPrompt['nombre'] ?? 'General',
            '{{dificultad}}' => $datosPrompt['dificultad'] ?? '1',
            '{{tematica}}' => $datosPrompt['tematica'] ?? 'Incidencias',
            '{{descripcion}}' => $datosPrompt['descripcion'] ?? 'Sin descripcion'
        ];

        //Realizar los reemplazos
        $prompt = str_replace(array_keys($reemplazos), array_values($reemplazos), $fichero);

        //Envia el prompt a la IA
        //La API_KEY se obtiene de las variables de entorno
        try {
            $model = config('services.gemini.model', 'gemini-1.5-flash');
            $key = config('services.gemini.key');

            $response = Http::post(
                "https://generativelanguage.googleapis.com/v1/models/{$model}:generateContent?key={$key}",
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

        //Obtiene el prompt dentro del fichero promptTest.md
        $fichero = file_get_contents(resource_path('prompts/promptTest.md'));
        
        //Definir los reemplazos
        $reemplazos = [
            '{{configuracion}}' => $datosPrompt['datos-extras'] ?? 'Configuración por defecto: 20 preguntas, 3 opciones por pregunta',
            '{{contenido_base}}' => $textoProcesar,
            '{{dificultad}}' => $datosPrompt['dificultad'] ?? '1'
        ];

        //Realizar los reemplazos
        $prompt = str_replace(array_keys($reemplazos), array_values($reemplazos), $fichero);

        try {
            $model = config('services.gemini.model', 'gemini-1.5-flash');
            $key = config('services.gemini.key');

            //Aumentamos el timeout a 120 segundos ya que procesar textos largos puede tardar
            $response = Http::timeout(120)->post(
                "https://generativelanguage.googleapis.com/v1/models/{$model}:generateContent?key={$key}",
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
     * @param $modo - La configuración del simulacro
     * @param $history - El historial previo de la charla (en formato [{role, text}])
     * @param $userInput - Lo último que ha dicho el técnico
     * @return string La respuesta de la IA
     * Mantiene una conversación por turnos con la IA emulando al cliente.
     */
    static public function chatStep($modo, $history, $userInput) {
        $systemPrompt = $modo->prompt;
        $messages = [];
        
        //Si el historial esta vacio (inicio de la charla), inyectamos las instrucciones del sistema en el primer mensaje
        if (empty($history)) {
            $messages[] = [
                "role" => "user",
                "parts" => [["text" => "CONTEXTO DEL SISTEMA (Actúa como el cliente según esto):\n" . $systemPrompt . "\n\nMENSAJE DEL TÉCNICO: " . $userInput]]
            ];
        } else {
            //Si ya hay historial, leemos cada mensaje y lo añadimos al array de mensajes
            foreach ($history as $index => $msg) {
                $content = $msg['text'];

                //Si es el primer mensaje y es del usuario, añadimos el contexto del sistema
                if ($index === 0 && $msg['role'] === 'user') {
                    $content = "CONTEXTO DEL SISTEMA:\n" . $systemPrompt . "\n\nMENSAJE ANTERIOR: " . $content;
                }

                //Añadimos el mensaje al array de mensajes
                $messages[] = [
                    "role" => ($msg['role'] === 'user' ? 'user' : 'model'),
                    "parts" => [["text" => $content]]
                ];
            }

            //Añadimos la respuesta actual
            $messages[] = [
                "role" => "user",
                "parts" => [["text" => $userInput]]
            ];
        }

        //Enviamos el array de mensajes a Gemini
        try {
            $model = config('services.gemini.model', 'gemini-1.5-flash');
            $key = config('services.gemini.key');

            $response = Http::post(
                "https://generativelanguage.googleapis.com/v1/models/{$model}:generateContent?key={$key}",
                [
                    "contents" => $messages
                ]
            );

            //Si la respuesta es fallida, se muestra un error
            if ($response->failed()) {
                Log::error("Error al llamar a Gemini Chat: " . $response->body());
                return null;
            }

            //Convierte la respuesta a JSON
            $data = $response->json();

            //Si la respuesta no tiene el formato esperado, se muestra un error
            if (!isset($data['candidates'][0]['content']['parts'][0]['text'])) {
                Log::error("Respuesta inesperada Gemini", $data);
                return null;
            }

            //Obtiene la respuesta de la IA
            $aiResponse = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
            
            Log::info("Respuesta de Gemini recibida correctamente.");

            return $aiResponse;
        } catch (\Exception $e) {
            Log::error("Excepcion al llamar a Gemini Chat: " . $e->getMessage());
            return null;
        }
    }

    /**
     * @author Rafael Osuna
     * @param $modo - La configuración del simulacro
     * @param $history - El historial previo de la charla (en formato [{role, text}])
     * @return string La evaluación de la conversación
     * Analiza una conversación terminada y devuelve una evaluación (nota y observaciones).
     */
    static public function evaluarConversacion($modo, $history) {
        //Obtiene el prompt dentro del fichero promptEvaluacion.md
        $fichero = file_get_contents(resource_path('prompts/promptEvaluacion.md'));
        
        //Extraer texto del PDF de instrucciones
        $instrucciones = '';
        $pdfPath = resource_path('prompts/instrucciones-evaluacion.pdf');
        
        if (file_exists($pdfPath)) {
            try {
                $parser = new Parser();
                $pdf = $parser->parseFile($pdfPath);
                $instrucciones = $pdf->getText();
                //Recortar si es demasiado largo, 150k caracteres
                $instrucciones = substr($instrucciones, 0, 150000);
            } catch (\Exception $e) {
                Log::error("Error al procesar el PDF de instrucciones: " . $e->getMessage());
            }
        }

        //Definir los reemplazos
        $reemplazos = [
            '{{modo}}' => $modo->nombre,
            '{{descripcion}}' => $modo->descripcion,
            '{{historial}}' => json_encode($history, JSON_PRETTY_PRINT),
            '{{instrucciones}}' => $instrucciones
        ];

        //Realizar los reemplazos
        $prompt = str_replace(array_keys($reemplazos), array_values($reemplazos), $fichero);

        Log::info("Iniciando evaluación de conversación para modo: " . $modo->nombre);
        Log::debug("Prompt de evaluación enviado a Gemini: " . substr($prompt, 0, 1000) . "...");

        //Enviamos el prompt a Gemini
        try {
            $model = config('services.gemini.model', 'gemini-1.5-flash');
            $key = config('services.gemini.key');

            $response = Http::post(
                "https://generativelanguage.googleapis.com/v1/models/{$model}:generateContent?key={$key}",
                [
                    "contents" => [
                        ["parts" => [["text" => $prompt]]]
                    ]
                ]
            );

            //Si la respuesta es fallida, se muestra un error
            if ($response->failed()) return ['nota' => 0, 'observaciones' => 'Error en evaluación'];

            //Convierte la respuesta a JSON
            $data = $response->json();

            //Si la respuesta no tiene el formato esperado, se muestra un error
            $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '{}';
            
            Log::info("Respuesta bruta de evaluación recibida de Gemini.");
            Log::debug("Texto de evaluación: " . $text);

            //Limpiamos posibles formatos markdown de Gemini
            $text = preg_replace('/^```json|```$/m', '', $text);
            
            //Intentamos extraer JSON si hay texto adicional
            if (!str_starts_with(trim($text), '{')) {
                preg_match('/\{.*\}/s', $text, $matches);
                if (isset($matches[0])) {
                    $text = $matches[0];
                }
            }

            //Decodifica la respuesta JSON y la devuelve
            $resultado = json_decode($text, true);

            if (!$resultado) {
                Log::error("Fallo al decodificar JSON de evaluación: " . $text);
                return ['nota' => 0, 'observaciones' => 'Error al parsear evaluación: JSON inválido'];
            }

            return $resultado;
        } catch (\Exception $e) {
            return ['nota' => 0, 'observaciones' => 'Excepción en evaluación: ' . $e->getMessage()];
        }
    }
    /**
     * @author Alonso Coronado Alcalde
     * @param $modo - La configuración del simulacro
     * @param $examen - El contenido del examen (preguntas y opciones)
     * @param $respuestas - Las respuestas enviadas por el usuario
     * @param $nota - La nota obtenida
     * @return string La observación generada por la IA
     * Genera una observación pedagógica basada en los aciertos y fallos del test.
     */
    static public function evaluarExamen($modo, $examen, $respuestas, $nota) {
        $fichero = file_get_contents(resource_path('prompts/promptEvaluacionExamen.md'));
        
        $historialExamen = "";
        foreach ($examen['preguntas'] as $i => $pregunta) {
            $respId = $respuestas[$i] ?? 'No respondida';
            $correctId = $pregunta['respuesta_correcta'];
            $textoRespuesta = $pregunta['opciones'][$respId] ?? 'N/A';
            $textoCorrecta = $pregunta['opciones'][$correctId] ?? 'N/A';
            
            $historialExamen .= "Pregunta " . ($i+1) . ": " . $pregunta['pregunta'] . "\n";
            $historialExamen .= "- Respuesta del alumno: " . $textoRespuesta . "\n";
            $historialExamen .= "- Respuesta correcta: " . $textoCorrecta . "\n";
            $historialExamen .= ($respId == $correctId) ? "[ACIERTO]\n\n" : "[FALLO]\n\n";
        }

        $reemplazos = [
            '{{nombre}}' => $modo->nombre,
            '{{descripcion}}' => $modo->descripcion,
            '{{nota}}' => $nota,
            '{{historial_examen}}' => $historialExamen
        ];

        $prompt = str_replace(array_keys($reemplazos), array_values($reemplazos), $fichero);

        try {
            $model = config('services.gemini.model', 'gemini-1.5-flash');
            $key = config('services.gemini.key');

            $response = Http::post(
                "https://generativelanguage.googleapis.com/v1/models/{$model}:generateContent?key={$key}",
                [
                    "contents" => [["parts" => [["text" => $prompt]]]]
                ]
            );

            if ($response->failed()) return "Buen trabajo, sigue practicando.";

            $data = $response->json();
            return $data['candidates'][0]['content']['parts'][0]['text'] ?? "Buen trabajo, sigue practicando.";
        } catch (\Exception $e) {
            return "Buen trabajo, sigue practicando.";
        }
    }
}
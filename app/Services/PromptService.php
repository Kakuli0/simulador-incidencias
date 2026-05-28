<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Smalot\PdfParser\Parser;
use Exception;

class PromptService {
    /**
     * @author Alonso Coronado Alcalde
     * @param array $contents El payload de mensajes para la API
     * @param int $timeout Tiempo de espera máximo
     * @return array|null Respuesta JSON o null si fallan ambos intentos
     * Centraliza las llamadas a Gemini con sistema de reintento
     */
    private static function llamadaGemini($contents, $timeout = 60) {
        $modeloPrincipal = config('services.gemini.model', 'gemini-3-flash-preview'); //Modelo principal
        $modeloBackup = 'gemini-flash-latest'; //Modelo backup estable
        $key = config('services.gemini.key'); //Api key de gemini

        if (!$key) {
            Log::error("GEMINI_API_KEY no configurada.");
            return null;
        }

        //Intento 1: Modelo Principal
        try {
            $response = Http::timeout($timeout)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/{$modeloPrincipal}:generateContent?key={$key}",
                ["contents" => $contents]
            );

            if ($response->successful()) {
                return $response->json();
            }

            Log::warning("Gemini {$modeloPrincipal} falló con status {$response->status()}.");

            //Solo pasamos al modelo backup si el error es del servidor (5xx)
            //Si es un error 400 (Bad Request) o 429 (Too Many Requests), el backup probablemente fallara igual.
            if (!$response->serverError()) {
                return null;
            }

            Log::info("Intentando modelo de respaldo ({$modeloBackup}) debido a error de servidor...");

        } catch (Exception $e) {
            Log::warning("Excepción en Gemini {$modeloPrincipal}: " . $e->getMessage() . ". Intentando respaldo...");
        }

        //Intento 2: Modelo de Respaldo (solo si el principal no era ya el de respaldo)
        if ($modeloPrincipal !== $modeloBackup) {
            try {
                $responseBackup = Http::timeout($timeout)->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$modeloBackup}:generateContent?key={$key}",
                    ["contents" => $contents]
                );

                if ($responseBackup->successful()) {
                    Log::info("Llamada exitosa usando el modelo de respaldo ({$modeloBackup}).");
                    return $responseBackup->json();
                } else {
                    Log::error("El modelo de respaldo ({$modeloBackup}) también falló. Status: " . $responseBackup->status());
                }
            } catch (Exception $e) {
                Log::error("Fallo total: El modelo de respaldo también lanzó una excepción: " . $e->getMessage());
            }
        }

        return null;
    }

    /**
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
        $contents = [
            [
                "role" => "user",
                "parts" => [["text" => $prompt]]
            ]
        ];

        $data = self::llamadaGemini($contents);

        return $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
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
            '{{configuracion}}' => $datosPrompt['datos-extras'] ?? 'Configuracion por defecto: 20 preguntas, 3 opciones por pregunta',
            '{{contenido_base}}' => $textoProcesar,
            '{{dificultad}}' => $datosPrompt['dificultad'] ?? '1'
        ];

        //Realizar los reemplazos
        $prompt = str_replace(array_keys($reemplazos), array_values($reemplazos), $fichero);
        $contents = [
            [
                "role" => "user",
                "parts" => [["text" => $prompt]]
            ]
        ];

        $data = self::llamadaGemini($contents, 120);

        return $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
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
                "parts" => [["text" => "CONTEXTO DEL SISTEMA (Actua como el cliente segun esto):\n" . $systemPrompt . "\n\nMENSAJE DEL TECNICO: " . $userInput]]
            ];
        } else {
            //Si ya hay historial, leemos cada mensaje y lo anadimos al array de mensajes
            foreach ($history as $index => $msg) {
                $content = $msg['text'];

                //Si es el primer mensaje y es del usuario, anadimos el contexto del sistema
                if ($index === 0 && $msg['role'] === 'user') {
                    $content = "CONTEXTO DEL SISTEMA:\n" . $systemPrompt . "\n\nMENSAJE ANTERIOR: " . $content;
                }

                //Anadimos el mensaje al array de mensajes
                $messages[] = [
                    "role" => ($msg['role'] === 'user' ? 'user' : 'model'),
                    "parts" => [["text" => $content]]
                ];
            }

            //Anadimos la respuesta actual
            $messages[] = [
                "role" => "user",
                "parts" => [["text" => $userInput]]
            ];
        }

        $data = self::llamadaGemini($messages);

        return $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
    }

    /**
     * Analiza una conversación terminada y devuelve una evaluación.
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
                $instrucciones = substr($pdf->getText(), 0, 150000);
            } catch (Exception $e) {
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
        $contents = [
            [
                "role" => "user",
                "parts" => [["text" => $prompt]]
            ]
        ];

        $data = self::llamadaGemini($contents);
        $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '{}';
        
        //Limpiar JSON
        $text = preg_replace('/^```json|```$/m', '', $text);
        if (!str_starts_with(trim($text), '{')) {
            preg_match('/\{.*\}/s', $text, $matches);
            if (isset($matches[0])) $text = $matches[0];
        }

        //Decodifica la respuesta JSON y la devuelve
        $resultado = json_decode($text, true);

        return $resultado ?: ['nota' => 0, 'observaciones' => 'Error al parsear evaluación: JSON inválido'];
    }

    /**
     * @author Rafael Osuna
     * @param $modo - La configuración del simulacro
     * @param $examen - El examen realizado
     * @param $respuestas - Las respuestas del usuario
     * @param $nota - La nota obtenida
     * @return string La observación pedagógica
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
        $contents = [
            [
                "role" => "user",
                "parts" => [["text" => $prompt]]
            ]
        ];

        $data = self::llamadaGemini($contents);

        return $data['candidates'][0]['content']['parts'][0]['text'] ?? "Buen trabajo, sigue practicando.";
    }
}
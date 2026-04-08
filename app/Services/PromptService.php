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

        //Envia el prompt a la IA
        //La API_KEY se obtiene de las variables de entorno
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
            //Aumentamos el timeout a 120 segundos ya que procesar textos largos puede tardar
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
}
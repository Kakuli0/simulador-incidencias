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
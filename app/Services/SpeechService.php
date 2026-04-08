<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class SpeechService {
    /**
     * @author Alonso Coronado Alcalde
     * @param $file El archivo de audio a transcribir
     * @return string El texto transcrito
     * Transcribe el audio a texto
     */
    public function transcribe($file) {
        //Adjunta el archivo de audio al request
        $response = Http::attach(
            'audio', //Nombre del archivo
            file_get_contents($file->getRealPath()), //Contenido del archivo
            'audio.wav' //Nombre del archivo en el servidor
        )->post('http://127.0.0.1:5000/speech'); //Envia el request al servidor Flask

        return $response->body(); //Devuelve el texto transcrito
    }
}
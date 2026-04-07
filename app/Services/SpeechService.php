<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class SpeechService
{
    public function transcribe($file) {
        //Adjunta el archivo de audio al request
        $response = Http::attach(
            'audio',
            file_get_contents($file),
            'audio.wav'
        )->post('http://localhost:5000/speech'); //Envía el request al servidor Flask

        return $response->body(); //Devuelve el texto transcrito
    }
}
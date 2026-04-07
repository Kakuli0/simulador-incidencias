<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class SpeechService
{
    public function transcribe($file) {
        //Adjunta el archivo de audio al request
        $response = Http::attach(
            'audio',
            file_get_contents($file->getRealPath()),
            'audio.wav'
        )->post('http://127.0.0.1:5000/speech'); //Envía el request al servidor Flask

        return $response->body(); //Devuelve el texto transcrito
    }
}
<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class SpeechService
{
    public function transcribe($file)
    {
        $response = Http::attach(
            'audio',
            file_get_contents($file),
            'audio.wav'
        )->post('http://localhost:5000/speech');

        return $response->body(); // CAMBIO AQUÍ
    }
}
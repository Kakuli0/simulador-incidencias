<?php

namespace App\Http\Controllers;

use App\Services\SpeechService;
use App\Http\Requests\DynamicRequestValidator;

class SpeechController extends Controller {
    /**
     * @author Alonso Coronado Alcalde
     * @return \Illuminate\Http\JsonResponse
     * Transcribe el audio del usuario.
     */
    public function transcribe(DynamicRequestValidator $request) {
        $resultado = SpeechService::transcribe($request);

        return response()->json($resultado);
    }
}
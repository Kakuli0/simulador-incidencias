<?php

namespace App\Http\Controllers;

use App\Services\SpeechService;
use Illuminate\Http\Request;

class SpeechController extends Controller
{
    public function transcribe(Request $request, SpeechService $speechService)
    {
        $request->validate([
            'audio' => 'required|file'
        ]);

        $result = $speechService->transcribe($request->file('audio'));

        return response()->json($result);
    }

    public function test(SpeechService $speechService)
    {
        $path = storage_path('app/test.wav');

        $result = $speechService->transcribe($path);

        dd($result);
    }
}
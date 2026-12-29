<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DeepSeekService;
use Illuminate\Http\Request;

class ApiAiAssistantController extends Controller
{
    public function ask(Request $request, DeepSeekService $ai)
    {
        $prompt = trim((string) (
            $request->input('message')
            ?? $request->input('prompt')
            ?? $request->input('question')
            ?? $request->input('text')
            ?? $request->input('query')
            ?? $request->input('pertanyaan')
            ?? $request->input('content')
            ?? ''
        ));

        if ($prompt === '') {
            return response()->json([
                'success' => false,
                'message' => 'Pertanyaan tidak boleh kosong. (Keys diterima: ' . implode(', ', array_keys($request->all())) . ')',
            ], 422);
        }

        try {
            $systemPrompt = 'Kamu adalah MIRA (Maranatha Information & Retail Assistant), asisten AI ramah untuk Apotek Maranatha. Jawab dengan singkat, jelas, dan profesional dalam bahasa Indonesia.';
            $reply = $ai->ask($prompt, $systemPrompt);

            return response()->json([
                'success' => true,
                'reply'   => $reply,
                'answer'  => $reply,
                'message' => $reply,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghubungi MIRA: ' . $e->getMessage(),
            ], 500);
        }
    }
}

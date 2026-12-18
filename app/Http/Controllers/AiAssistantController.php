<?php

namespace App\Http\Controllers;

use App\Services\DeepSeekService;
use Illuminate\Http\Request;

class AiAssistantController extends Controller
{
    public function index()
    {
        return view('ai-assistant.index');
    }

    public function ask(Request $request, DeepSeekService $deepseek)
    {
        $validated = $request->validate([
            'prompt' => 'required|string|max:4000',
        ]);

        $systemPrompt = "Anda adalah MIRA (Maranatha Information & Retail Assistant), asisten apoteker virtual untuk Apotek Maranatha. "
            . "Bantu jawab pertanyaan seputar obat, stok, resep, dosis, dan operasional apotek "
            . "dengan bahasa Indonesia yang jelas, ringkas, dan profesional. "
            . "Jika pertanyaan di luar konteks farmasi/apotek, arahkan dengan sopan.";

        try {
            $answer = $deepseek->ask($validated['prompt'], $systemPrompt);
            return response()->json(['ok' => true, 'answer' => $answer]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'answer' => 'Maaf, asisten AI sedang tidak dapat dihubungi. Silakan coba lagi.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}

<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class DeepSeekService
{
    public function ask(string $prompt, ?string $systemPrompt = null): string
    {
        $messages = [];
        if ($systemPrompt) {
            $messages[] = ['role' => 'system', 'content' => $systemPrompt];
        }
        $messages[] = ['role' => 'user', 'content' => $prompt];

        $response = Http::withToken(config('services.deepseek.key'))
            ->timeout(60)
            ->post(rtrim(config('services.deepseek.base_url'), '/') . '/chat/completions', [
                'model'    => config('services.deepseek.model', 'deepseek-chat'),
                'messages' => $messages,
            ]);

        if ($response->failed()) {
            throw new \RuntimeException('DeepSeek API error: ' . $response->body());
        }

        return (string) data_get($response->json(), 'choices.0.message.content', '');
    }
}

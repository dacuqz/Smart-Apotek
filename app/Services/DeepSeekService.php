<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;

class DeepSeekService
{
    public const PROVIDERS = [
        'gemini' => [
            'label'         => 'Google Gemini',
            'default_model' => 'gemini-2.5-flash',
            'base_url'      => 'https://generativelanguage.googleapis.com/v1beta',
        ],
        'deepseek' => [
            'label'         => 'DeepSeek',
            'default_model' => 'deepseek-chat',
            'base_url'      => 'https://api.deepseek.com/v1',
        ],
        'openai' => [
            'label'         => 'OpenAI (ChatGPT)',
            'default_model' => 'gpt-4o-mini',
            'base_url'      => 'https://api.openai.com/v1',
        ],
        'groq' => [
            'label'         => 'Groq',
            'default_model' => 'llama-3.3-70b-versatile',
            'base_url'      => 'https://api.groq.com/openai/v1',
        ],
        'openrouter' => [
            'label'         => 'OpenRouter',
            'default_model' => 'google/gemini-2.5-flash',
            'base_url'      => 'https://openrouter.ai/api/v1',
        ],
        'custom' => [
            'label'         => 'Custom / Ollama Lokal (OpenAI-Compatible)',
            'default_model' => 'llama3.1',
            'base_url'      => 'http://localhost:11434/v1',
        ],
    ];

    protected function resolveConfig(): array
    {
        $setting  = Setting::query()->first(['ai_provider', 'ai_api_key', 'ai_model', 'ai_base_url', 'gemini_api_key', 'gemini_model']);
        $provider = strtolower(trim((string) ($setting->ai_provider ?? 'gemini')));
        if (!isset(self::PROVIDERS[$provider])) {
            $provider = 'gemini';
        }

        $meta   = self::PROVIDERS[$provider];
        $apiKey = trim((string) ($setting->ai_api_key ?? ''));
        $model  = trim((string) ($setting->ai_model ?? ''));

        if ($provider === 'gemini') {
            if ($apiKey === '') {
                $apiKey = trim((string) ($setting->gemini_api_key ?? '')) ?: trim((string) config('services.gemini.key', ''));
            }
            if ($model === '') {
                $model = trim((string) ($setting->gemini_model ?? '')) ?: trim((string) config('services.gemini.model', $meta['default_model']));
            }
        } else {
            if ($model === '') {
                $model = $meta['default_model'];
            }
        }

        $baseUrl = $provider === 'custom'
            ? rtrim(trim((string) ($setting->ai_base_url ?? '')), '/')
            : $meta['base_url'];

        return [$provider, $apiKey, $model, $baseUrl];
    }

    public function ask(string $prompt, ?string $systemPrompt = null): string
    {
        [$provider, $apiKey, $model, $baseUrl] = $this->resolveConfig();

        if ($provider !== 'custom' && $apiKey === '') {
            $label = self::PROVIDERS[$provider]['label'] ?? strtoupper($provider);
            throw new \RuntimeException("API Key {$label} belum diatur. Silakan isi di menu Setting & Akun → Pengaturan AI Assistant (MIRA).");
        }

        if ($provider === 'custom' && $baseUrl === '') {
            throw new \RuntimeException('Base URL Custom AI belum diatur di menu Setting & Akun.');
        }

        if ($provider === 'gemini') {
            return $this->askGemini($prompt, $systemPrompt, $apiKey, $model);
        }

        return $this->askOpenAiCompatible($prompt, $systemPrompt, $provider, $apiKey, $model, $baseUrl);
    }

    protected function askGemini(string $prompt, ?string $systemPrompt, string $apiKey, string $model): string
    {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $payload = [
            'contents' => [
                [
                    'role'  => 'user',
                    'parts' => [['text' => $prompt]],
                ],
            ],
        ];

        if ($systemPrompt) {
            $payload['systemInstruction'] = [
                'parts' => [['text' => $systemPrompt]],
            ];
        }

        $response = Http::timeout(45)
            ->withHeaders(['x-goog-api-key' => $apiKey])
            ->post($url, $payload);

        if ($response->failed()) {
            throw new \RuntimeException('Gemini HTTP ' . $response->status() . ': ' . $response->body());
        }

        return (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
    }

    protected function askOpenAiCompatible(string $prompt, ?string $systemPrompt, string $provider, string $apiKey, string $model, string $baseUrl): string
    {
        $endpoint = str_ends_with($baseUrl, '/chat/completions')
            ? $baseUrl
            : $baseUrl . '/chat/completions';

        $messages = [];
        if ($systemPrompt) {
            $messages[] = ['role' => 'system', 'content' => $systemPrompt];
        }
        $messages[] = ['role' => 'user', 'content' => $prompt];

        $req = Http::timeout(60)->acceptJson();
        if ($apiKey !== '') {
            $req = $req->withToken($apiKey);
        }
        if ($provider === 'openrouter') {
            $req = $req->withHeaders([
                'HTTP-Referer' => config('app.url', 'http://localhost'),
                'X-Title'      => config('app.name', 'Apotek Pro'),
            ]);
        }

        $response = $req->post($endpoint, [
            'model'    => $model,
            'messages' => $messages,
        ]);

        if ($response->failed()) {
            $label = self::PROVIDERS[$provider]['label'] ?? strtoupper($provider);
            throw new \RuntimeException("{$label} HTTP " . $response->status() . ': ' . $response->body());
        }

        return (string) data_get($response->json(), 'choices.0.message.content', '');
    }
}

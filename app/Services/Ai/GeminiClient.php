<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;

class GeminiClient implements AiClientInterface
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model = 'gemini-1.5-flash',
    ) {}

    public function chat(array $messages): string
    {
        $contents = array_map(fn (array $m) => [
            'role' => $m['role'] === 'assistant' ? 'model' : 'user',
            'parts' => [['text' => $m['content']]],
        ], $messages);

        $response = Http::timeout(15)
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent?key={$this->apiKey}", [
                'contents' => $contents,
            ])
            ->throw()
            ->json();

        return $response['candidates'][0]['content']['parts'][0]['text'] ?? '';
    }
}

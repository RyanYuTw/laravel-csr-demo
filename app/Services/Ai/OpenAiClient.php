<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;

class OpenAiClient implements AiClientInterface
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model = 'gpt-4o-mini',
    ) {}

    public function chat(array $messages): string
    {
        $response = Http::withToken($this->apiKey)
            ->timeout(15)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => $this->model,
                'messages' => $messages,
            ])
            ->throw()
            ->json();

        return $response['choices'][0]['message']['content'] ?? '';
    }
}

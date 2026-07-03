<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AskAssistantRequest;
use App\Models\Product;
use App\Services\AssistantService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class AssistantController extends Controller
{
    public function __construct(
        private readonly AssistantService $service,
    ) {}

    #[OA\Post(
        path: '/api/products/{product}/ask',
        tags: ['Assistant'],
        summary: 'AI 智慧客服：根據商品資訊回答顧客問題（可切換 OpenAI／Gemini）',
        security: [['sanctum' => []]],
        responses: [
            new OA\Response(response: 200, description: 'OK'),
        ]
    )]
    public function ask(AskAssistantRequest $request, Product $product): JsonResponse
    {
        $answer = $this->service->askAboutProduct($product, $request->validated('question'));

        return response()->json(['answer' => $answer]);
    }
}

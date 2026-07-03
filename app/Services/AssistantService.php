<?php

namespace App\Services;

use App\Models\Product;
use App\Services\Ai\AiClientInterface;

class AssistantService
{
    public function __construct(
        private readonly AiClientInterface $aiClient,
    ) {}

    public function askAboutProduct(Product $product, string $question): string
    {
        return $this->aiClient->chat([
            ['role' => 'system', 'content' => '你是電商網站的客服助理，請根據提供的商品資訊，簡潔且正確地回答顧客問題。'],
            ['role' => 'user', 'content' => "商品名稱：{$product->name}\n商品描述：{$product->description}\n\n顧客問題：{$question}"],
        ]);
    }
}

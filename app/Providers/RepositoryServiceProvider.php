<?php

namespace App\Providers;

use App\Repositories\Contracts\A11yReportRepositoryInterface;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Eloquent\A11yReportRepository;
use App\Repositories\Eloquent\CategoryRepository;
use App\Repositories\Eloquent\OrderRepository;
use App\Repositories\Eloquent\ProductRepository;
use App\Services\Ai\AiClientInterface;
use App\Services\Ai\GeminiClient;
use App\Services\Ai\NvidiaClient;
use App\Services\Ai\OpenAiClient;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        CategoryRepositoryInterface::class => CategoryRepository::class,
        ProductRepositoryInterface::class => ProductRepository::class,
        OrderRepositoryInterface::class => OrderRepository::class,
        A11yReportRepositoryInterface::class => A11yReportRepository::class,
    ];

    public function register(): void
    {
        // AI 供應商依 config('services.ai.driver') 切換，Service 層不需感知底層是 OpenAI 還是 Gemini
        $this->app->bind(AiClientInterface::class, function () {
            return match (config('services.ai.driver')) {
                'gemini' => new GeminiClient(
                    apiKey: (string) config('services.gemini.key'),
                    model: (string) config('services.gemini.model'),
                ),
                'nvidia' => new NvidiaClient(
                    apiKey: (string) config('services.nvidia.key'),
                    model: (string) config('services.nvidia.model'),
                ),
                default => new OpenAiClient(
                    apiKey: (string) config('services.openai.key'),
                    model: (string) config('services.openai.model'),
                ),
            };
        });
    }
}

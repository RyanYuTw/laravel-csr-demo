<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $service,
    ) {}

    #[OA\Get(path: '/api/orders', tags: ['Orders'], summary: '取得目前會員的訂單列表', security: [['sanctum' => []]], responses: [
        new OA\Response(response: 200, description: 'OK'),
    ])]
    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = $this->service->listForUser($request->user()->id, (int) $request->integer('per_page', 15));

        return OrderResource::collection($orders);
    }

    #[OA\Get(path: '/api/orders/{id}', tags: ['Orders'], summary: '訂單詳細', security: [['sanctum' => []]], responses: [
        new OA\Response(response: 200, description: 'OK'),
    ])]
    public function show(Request $request, int $id): OrderResource
    {
        return new OrderResource($this->service->find($request->user()->id, $id));
    }

    #[OA\Post(
        path: '/api/orders',
        tags: ['Orders'],
        summary: '結帳下單（交易內對商品取列鎖，避免併發超賣）',
        security: [['sanctum' => []]],
        responses: [
            new OA\Response(response: 201, description: 'Created'),
            new OA\Response(response: 422, description: '庫存不足或驗證失敗'),
        ]
    )]
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->service->checkout($request->user()->id, $request->validated('items'));

        return (new OrderResource($order))->response()->setStatusCode(201);
    }
}

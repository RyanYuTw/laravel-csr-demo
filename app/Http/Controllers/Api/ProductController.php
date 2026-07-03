<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use OpenApi\Attributes as OA;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $service,
    ) {}

    #[OA\Get(path: '/api/products', tags: ['Products'], summary: '商品列表（可依分類/關鍵字篩選）', responses: [
        new OA\Response(response: 200, description: 'OK'),
    ])]
    public function index(Request $request): AnonymousResourceCollection
    {
        $products = $this->service->list(
            filters: $request->only(['category_id', 'keyword']),
            perPage: (int) $request->integer('per_page', 15),
        );

        return ProductResource::collection($products);
    }

    #[OA\Get(path: '/api/products/{id}', tags: ['Products'], summary: '商品詳細', responses: [
        new OA\Response(response: 200, description: 'OK'),
        new OA\Response(response: 404, description: 'Not Found'),
    ])]
    public function show(int $id): ProductResource
    {
        return new ProductResource($this->service->find($id));
    }

    #[OA\Post(path: '/api/products', tags: ['Products'], summary: '新增商品（限管理員）', security: [['sanctum' => []]], responses: [
        new OA\Response(response: 201, description: 'Created'),
    ])]
    public function store(StoreProductRequest $request): ProductResource
    {
        return new ProductResource($this->service->create($request->validated()));
    }

    #[OA\Put(path: '/api/products/{id}', tags: ['Products'], summary: '更新商品（限管理員）', security: [['sanctum' => []]], responses: [
        new OA\Response(response: 200, description: 'OK'),
    ])]
    public function update(UpdateProductRequest $request, int $id): ProductResource
    {
        return new ProductResource($this->service->update($id, $request->validated()));
    }

    #[OA\Delete(path: '/api/products/{id}', tags: ['Products'], summary: '刪除商品（限管理員）', security: [['sanctum' => []]], responses: [
        new OA\Response(response: 204, description: 'No Content'),
    ])]
    public function destroy(int $id): Response
    {
        $this->service->delete($id);

        return response()->noContent();
    }
}

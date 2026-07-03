<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Services\CategoryService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryService $service,
    ) {}

    #[OA\Get(path: '/api/categories', tags: ['Categories'], summary: '取得所有分類', responses: [
        new OA\Response(response: 200, description: 'OK'),
    ])]
    public function index(): AnonymousResourceCollection
    {
        return CategoryResource::collection($this->service->list());
    }

    #[OA\Post(path: '/api/categories', tags: ['Categories'], summary: '新增分類（限管理員）', security: [['sanctum' => []]], responses: [
        new OA\Response(response: 201, description: 'Created'),
    ])]
    public function store(StoreCategoryRequest $request): CategoryResource
    {
        return new CategoryResource($this->service->create($request->validated()));
    }
}

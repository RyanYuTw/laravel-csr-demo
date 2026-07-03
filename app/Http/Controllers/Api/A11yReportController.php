<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreA11yScanRequest;
use App\Http\Resources\A11yReportResource;
use App\Services\A11yScanService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class A11yReportController extends Controller
{
    public function __construct(
        private readonly A11yScanService $service,
    ) {}

    #[OA\Get(path: '/api/a11y-reports', tags: ['Accessibility'], summary: '無障礙掃描報告列表', security: [['sanctum' => []]], responses: [
        new OA\Response(response: 200, description: 'OK'),
    ])]
    public function index(Request $request): AnonymousResourceCollection
    {
        $reports = $this->service->listForUser($request->user()->id, (int) $request->integer('per_page', 15));

        return A11yReportResource::collection($reports);
    }

    #[OA\Get(path: '/api/a11y-reports/{id}', tags: ['Accessibility'], summary: '掃描報告詳細', security: [['sanctum' => []]], responses: [
        new OA\Response(response: 200, description: 'OK'),
    ])]
    public function show(Request $request, int $id): A11yReportResource
    {
        return new A11yReportResource($this->service->find($request->user()->id, $id));
    }

    #[OA\Post(
        path: '/api/a11y-reports',
        tags: ['Accessibility'],
        summary: '對指定網址進行無障礙（WCAG）靜態掃描',
        security: [['sanctum' => []]],
        responses: [
            new OA\Response(response: 201, description: 'Created'),
        ]
    )]
    public function store(StoreA11yScanRequest $request): A11yReportResource
    {
        $report = $this->service->scan($request->user()->id, $request->validated('target_url'));

        return new A11yReportResource($report);
    }
}

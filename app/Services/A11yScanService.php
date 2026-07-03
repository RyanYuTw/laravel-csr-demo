<?php

namespace App\Services;

use App\Models\A11yReport;
use App\Repositories\Contracts\A11yReportRepositoryInterface;
use ChiaLien\A11yScanner\A11yScanner;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class A11yScanService
{
    public function __construct(
        private readonly A11yReportRepositoryInterface $reports,
        private readonly A11yScanner $scanner,
    ) {}

    public function listForUser(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->reports->paginateForUser($userId, $perPage);
    }

    public function find(int $id): A11yReport
    {
        return $this->reports->findOrFail($id);
    }

    public function scan(int $userId, string $targetUrl): A11yReport
    {
        $report = $this->reports->create([
            'user_id' => $userId,
            'target_url' => $targetUrl,
            'status' => 'processing',
        ]);

        try {
            $html = Http::timeout(10)->get($targetUrl)->throw()->body();
            $result = $this->scanner->scan($html);

            return $this->reports->update($report, [
                'status' => 'completed',
                'score' => $result->score,
                'issues' => $result->issues,
            ]);
        } catch (\Throwable $e) {
            Log::warning('A11y scan failed', ['url' => $targetUrl, 'message' => $e->getMessage()]);

            return $this->reports->update($report, ['status' => 'failed']);
        }
    }
}

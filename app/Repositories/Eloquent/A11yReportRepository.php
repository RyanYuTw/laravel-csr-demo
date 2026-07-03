<?php

namespace App\Repositories\Eloquent;

use App\Models\A11yReport;
use App\Repositories\Contracts\A11yReportRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class A11yReportRepository implements A11yReportRepositoryInterface
{
    public function paginateForUser(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return A11yReport::query()
            ->where('user_id', $userId)
            ->latest()
            ->paginate($perPage);
    }

    public function findOrFail(int $id): A11yReport
    {
        return A11yReport::query()->findOrFail($id);
    }

    public function create(array $data): A11yReport
    {
        return A11yReport::create($data);
    }

    public function update(A11yReport $report, array $data): A11yReport
    {
        $report->update($data);

        return $report->fresh();
    }
}

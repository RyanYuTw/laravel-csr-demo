<?php

namespace App\Repositories\Contracts;

use App\Models\A11yReport;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface A11yReportRepositoryInterface
{
    public function paginateForUser(int $userId, int $perPage = 15): LengthAwarePaginator;

    public function findOrFail(int $id): A11yReport;

    public function create(array $data): A11yReport;

    public function update(A11yReport $report, array $data): A11yReport;
}

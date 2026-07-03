<?php

namespace App\Services;

use App\Models\Category;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class CategoryService
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
    ) {}

    /** @return Collection<int, Category> */
    public function list(): Collection
    {
        return Cache::remember('categories.all', now()->addMinutes(10), fn () => $this->categories->all());
    }

    public function create(array $data): Category
    {
        $category = $this->categories->create($data);
        Cache::forget('categories.all');

        return $category;
    }
}

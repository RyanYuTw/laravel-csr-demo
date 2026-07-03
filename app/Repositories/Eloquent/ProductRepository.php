<?php

namespace App\Repositories\Eloquent;

use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProductRepository implements ProductRepositoryInterface
{
    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return Product::query()
            ->with('category')
            ->when($filters['category_id'] ?? null, fn ($q, $categoryId) => $q->where('category_id', $categoryId))
            ->when($filters['keyword'] ?? null, fn ($q, $keyword) => $q->where('name', 'like', "%{$keyword}%"))
            ->where('is_active', true)
            ->latest()
            ->paginate($perPage);
    }

    public function findOrFail(int $id): Product
    {
        return Product::query()->with('category')->findOrFail($id);
    }

    public function lockForUpdate(int $id): Product
    {
        return Product::query()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    public function create(array $data): Product
    {
        $product = Product::create($data);

        // refresh()（非 fresh()）：在同一個 model instance 上重新讀取欄位真實值（如 is_active 的 DB 預設值），
        // 同時保留 wasRecentlyCreated=true，讓 JsonResource 回應能自動判斷為 201 Created。
        return $product->refresh();
    }

    public function update(Product $product, array $data): Product
    {
        $product->update($data);

        return $product->fresh();
    }

    public function delete(Product $product): void
    {
        $product->delete();
    }

    public function decrementStock(int $id, int $qty): void
    {
        Product::query()->whereKey($id)->decrement('stock', $qty);
    }
}

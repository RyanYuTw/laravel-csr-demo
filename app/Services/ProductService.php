<?php

namespace App\Services;

use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
    ) {}

    public function list(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->products->paginate($filters, $perPage);
    }

    public function find(int $id): Product
    {
        return $this->products->findOrFail($id);
    }

    public function create(array $data): Product
    {
        return $this->products->create($data);
    }

    public function update(int $id, array $data): Product
    {
        return $this->products->update($this->products->findOrFail($id), $data);
    }

    public function delete(int $id): void
    {
        $this->products->delete($this->products->findOrFail($id));
    }
}

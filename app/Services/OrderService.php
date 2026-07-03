<?php

namespace App\Services;

use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly ProductRepositoryInterface $products,
    ) {}

    public function listForUser(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->orders->paginateForUser($userId, $perPage);
    }

    public function find(int $userId, int $id): Order
    {
        $order = $this->orders->findOrFail($id);

        abort_if($order->user_id !== $userId, 404);

        return $order;
    }

    /**
     * 結帳：在單一交易內對每個商品取列鎖，避免高併發下超賣。
     *
     * @param  list<array{product_id: int, qty: int}>  $items
     */
    public function checkout(int $userId, array $items): Order
    {
        return DB::transaction(function () use ($userId, $items) {
            $totalAmount = 0;
            $lockedProducts = [];

            foreach ($items as $item) {
                $product = $this->products->lockForUpdate($item['product_id']);

                if ($product->stock < $item['qty']) {
                    throw ValidationException::withMessages([
                        'items' => "商品「{$product->name}」庫存不足",
                    ]);
                }

                $totalAmount += $product->price * $item['qty'];
                $lockedProducts[] = ['product' => $product, 'qty' => $item['qty']];
            }

            $order = $this->orders->create([
                'user_id' => $userId,
                'order_no' => 'ORD'.now()->format('YmdHis').Str::upper(Str::random(4)),
                'status' => 'pending',
                'total_amount' => $totalAmount,
            ]);

            foreach ($lockedProducts as $entry) {
                $product = $entry['product'];
                $this->orders->addItem($order, [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'qty' => $entry['qty'],
                ]);
                $this->products->decrementStock($product->id, $entry['qty']);
            }

            return $this->orders->findOrFail($order->id);
        });
    }
}

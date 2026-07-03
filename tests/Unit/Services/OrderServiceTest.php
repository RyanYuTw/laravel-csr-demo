<?php

namespace Tests\Unit\Services;

use App\Models\Order;
use App\Models\Product;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Services\OrderService;
use Illuminate\Validation\ValidationException;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Tests\TestCase;

// 繼承 Laravel TestCase（而非純 PHPUnit）是因為 OrderService::checkout 內部用了 DB::transaction facade，
// 需要已啟動的 app container 才能解析連線；Repository 仍完全 mock，不觸碰真實資料表。
class OrderServiceTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_checkout_throws_when_stock_insufficient(): void
    {
        $product = Product::make(['name' => '測試商品', 'price' => 100, 'stock' => 2]);
        $product->id = 1;

        $productRepo = Mockery::mock(ProductRepositoryInterface::class);
        $productRepo->shouldReceive('lockForUpdate')->once()->with(1)->andReturn($product);
        $productRepo->shouldNotReceive('decrementStock');

        $orderRepo = Mockery::mock(OrderRepositoryInterface::class);
        $orderRepo->shouldNotReceive('create');

        $service = new OrderService($orderRepo, $productRepo);

        $this->expectException(ValidationException::class);

        $service->checkout(userId: 1, items: [['product_id' => 1, 'qty' => 5]]);
    }

    public function test_checkout_creates_order_and_decrements_stock(): void
    {
        $product = Product::make(['name' => '測試商品', 'price' => 100, 'stock' => 10]);
        $product->id = 1;

        $order = Order::make(['order_no' => 'ORDTEST', 'status' => 'pending', 'total_amount' => 300]);
        $order->id = 1;

        $productRepo = Mockery::mock(ProductRepositoryInterface::class);
        $productRepo->shouldReceive('lockForUpdate')->once()->with(1)->andReturn($product);
        $productRepo->shouldReceive('decrementStock')->once()->with(1, 3);

        $orderRepo = Mockery::mock(OrderRepositoryInterface::class);
        $orderRepo->shouldReceive('create')->once()->andReturn($order);
        $orderRepo->shouldReceive('addItem')->once();
        $orderRepo->shouldReceive('findOrFail')->once()->with(1)->andReturn($order);

        $service = new OrderService($orderRepo, $productRepo);

        $result = $service->checkout(userId: 1, items: [['product_id' => 1, 'qty' => 3]]);

        $this->assertSame($order, $result);
    }
}

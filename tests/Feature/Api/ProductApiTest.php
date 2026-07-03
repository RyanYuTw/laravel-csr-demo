<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_list_products(): void
    {
        Product::factory()->count(3)->create();

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_guest_can_view_single_product(): void
    {
        $product = Product::factory()->create();

        $this->getJson("/api/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $product->id);
    }

    public function test_member_cannot_create_product(): void
    {
        $member = User::factory()->create(['role' => 'member']);
        $category = Category::factory()->create();

        $this->actingAs($member, 'sanctum')
            ->postJson('/api/products', [
                'category_id' => $category->id,
                'name' => '測試商品',
                'slug' => 'test-product',
                'price' => 1000,
                'stock' => 10,
            ])
            ->assertForbidden();
    }

    public function test_admin_can_create_product(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/products', [
                'category_id' => $category->id,
                'name' => '測試商品',
                'slug' => 'test-product',
                'price' => 1000,
                'stock' => 10,
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', '測試商品');

        $this->assertDatabaseHas('products', ['slug' => 'test-product']);
    }
}

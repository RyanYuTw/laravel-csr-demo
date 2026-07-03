<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => str($name)->slug(),
            'description' => fake()->sentence(),
            'price' => fake()->numberBetween(100, 5000),
            'stock' => fake()->numberBetween(0, 100),
            'is_active' => true,
        ];
    }
}

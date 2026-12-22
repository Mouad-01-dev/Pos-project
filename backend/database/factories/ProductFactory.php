<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'category_id' => Category::inRandomOrder()->value('id') ?? Category::factory(),
            'name' => Str::ucfirst(fake()->unique()->words(2, true)),
            'sku' => 'SKU-'.strtoupper(fake()->unique()->bothify('???-####')),
            'barcode' => fake()->boolean(60) ? fake()->unique()->numerify('############') : null,
            'description' => fake()->sentence(),
            'price' => fake()->randomFloat(2, 5, 500),
            'cost' => fake()->randomFloat(2, 2, 300),
            'stock_quantity' => fake()->numberBetween(20, 80),
            'alert_threshold' => fake()->numberBetween(3, 10),
            'image' => null,
            'is_active' => true,
        ];
    }
}

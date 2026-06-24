<?php

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Models\Company;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $cost = fake()->numberBetween(300, 2000);

        return [
            'company_id' => Company::factory(),
            'name' => fake()->words(2, true),
            'sku' => strtoupper(fake()->unique()->bothify('PRD-####')),
            'cost_price' => $cost,
            'selling_price' => $cost + fake()->numberBetween(200, 1500),
            'low_stock_threshold' => 5,
            'status' => ProductStatus::Active,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Models\Company;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $subtotal = fake()->numberBetween(500, 5000);

        return [
            'company_id' => Company::factory(),
            'order_number' => 'DT-'.fake()->unique()->numerify('######'),
            'source' => fake()->randomElement(OrderSource::cases()),
            'status' => OrderStatus::Pending,
            'shipping_name' => fake()->name(),
            'shipping_phone' => fake()->numerify('01#########'),
            'shipping_address' => fake()->streetAddress(),
            'shipping_city' => fake()->city(),
            'subtotal' => $subtotal,
            'discount' => 0,
            'shipping_charge' => 60,
            'total' => $subtotal + 60,
            'advance_paid' => 0,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Enums\ClientType;
use App\Models\B2bClient;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<B2bClient>
 */
class B2bClientFactory extends Factory
{
    protected $model = B2bClient::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'company_name' => fake()->company().' '.fake()->randomElement(['Ltd.', 'Trading', 'Fashion', 'BD']),
            'contact_person' => fake()->name(),
            'phone' => fake()->numerify('01#########'),
            'email' => fake()->optional()->companyEmail(),
            'client_type' => fake()->randomElement(ClientType::cases()),
        ];
    }
}

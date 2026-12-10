<?php

namespace Database\Factories;

use App\Models\Shop;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Shop> */
class ShopFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'code' => Str::upper(fake()->unique()->bothify('??####')),
            'phone' => '+263 77 '.fake()->numerify('### ####'),
            'currency' => 'USD',
            'tax_inclusive' => true,
            'status' => 'active',
        ];
    }

    public function taxExclusive(): static
    {
        return $this->state(['tax_inclusive' => false]);
    }
}

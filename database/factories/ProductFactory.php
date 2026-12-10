<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shop_id' => Shop::factory(),
            'name' => ucfirst(fake()->unique()->words(2, true)),
            'sku' => fake()->unique()->bothify('SKU-####??'),
            'barcode' => fake()->unique()->ean13(),
            'unit' => 'each',
            'cost_price' => '6.0000',
            'avg_cost' => '6.0000',
            'sell_price' => '10.00',
            'tax_rate' => '15.00',
        ];
    }
}

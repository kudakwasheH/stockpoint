<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'shop_id' => Shop::factory(),
            'name' => fake()->name(),
            'username' => fake()->unique()->regexify('[a-z]{8}'),
            'email' => fake()->unique()->safeEmail(),
            'role' => Role::Cashier,
            'is_active' => true,
            'must_change_password' => false,
            'password' => static::$password ??= Hash::make('Password123'),
        ];
    }

    public function role(Role $role): static
    {
        return $this->state(['role' => $role]);
    }
}

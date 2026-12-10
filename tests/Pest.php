<?php

use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\Branch;
use App\Models\Product;
use App\Models\RegisterSession;
use App\Models\Shop;
use App\Models\StockLevel;
use App\Models\User;
use App\Services\RegisterService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature');
pest()->use(RefreshDatabase::class)->in('Feature');

/** @return array{shop: Shop, branch: Branch, owner: User} */
function makeShop(array $attributes = []): array
{
    $shop = Shop::factory()->create($attributes);
    $branch = Branch::factory()->create(['shop_id' => $shop->id, 'name' => 'Main Branch']);
    $owner = member($shop, Role::Owner, $branch);

    return compact('shop', 'branch', 'owner');
}

function member(Shop $shop, Role $role, Branch $branch, array $attributes = []): User
{
    return User::factory()->role($role)->create(['shop_id' => $shop->id, 'branch_id' => $branch->id] + $attributes);
}

/** A product with opening stock posted through the ledger. */
function stockedProduct(User $owner, Branch $branch, string $quantity = '20', array $attributes = []): Product
{
    $product = Product::factory()->create(['shop_id' => $owner->shop_id] + $attributes);

    if ((float) $quantity > 0) {
        app(StockService::class)->move($product, $branch->id, StockMovementType::Opening, $quantity, $owner->id);
    }

    return $product;
}

function onHand(Product $product, Branch $branch): float
{
    return (float) StockLevel::query()->where('product_id', $product->id)->where('branch_id', $branch->id)->value('quantity');
}

function openTill(User $user, Branch $branch, string $float = '50.00'): RegisterSession
{
    return app(RegisterService::class)->open($user, $branch->id, $float);
}

/**
 * A checkout payload for one product line.
 *
 * @param  list<array<string, mixed>>  $payments
 */
function cart(Product $product, string $quantity, array $payments, array $line = [], array $extra = []): array
{
    return [
        'token' => fake()->uuid(),
        'items' => [['product_id' => $product->id, 'quantity' => $quantity] + $line],
        'payments' => $payments,
    ] + $extra;
}

function cash(string $amount): array
{
    return ['method' => 'cash', 'amount' => $amount];
}

<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Branch;
use App\Models\Product;
use App\Models\Shop;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/** The only code allowed to change stock. */
class StockService
{
    /**
     * Take the shop row lock. Every stock, till and document-number transaction takes it
     * first, which gives one lock order per shop and rules out deadlock cycles.
     */
    public function lockShop(int $shopId): Shop
    {
        return Shop::query()->lockForUpdate()->findOrFail($shopId);
    }

    /** Create the balance row if needed and lock it. Must run inside a transaction. */
    public function lockLevel(Product $product, int $branchId): StockLevel
    {
        $this->lockShop($product->shop_id);

        DB::table('stock_levels')->insertOrIgnore([
            'shop_id' => $product->shop_id,
            'product_id' => $product->id,
            'branch_id' => $branchId,
            'quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return StockLevel::query()
            ->where('product_id', $product->id)
            ->where('branch_id', $branchId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Post one signed quantity to the ledger and update the balance in the same transaction.
     *
     * @param  string  $quantity  signed decimal; its sign must match the movement type
     */
    public function move(
        Product $product,
        int $branchId,
        StockMovementType $type,
        string $quantity,
        int $userId,
        ?Model $reference = null,
        ?string $note = null,
        ?string $unitCost = null,
    ): StockMovement {
        $change = Money::milli($quantity);

        if ($change === 0 || ($change > 0 ? 1 : -1) !== $type->sign()) {
            throw new InvalidArgumentException("Quantity {$quantity} is not valid for a {$type->value} movement.");
        }

        return DB::transaction(function () use ($product, $branchId, $type, $change, $userId, $reference, $note, $unitCost): StockMovement {
            if (! Branch::query()->whereKey($branchId)->where('shop_id', $product->shop_id)->exists()) {
                throw new InvalidArgumentException('Branch and product belong to different shops.');
            }

            $level = $this->lockLevel($product, $branchId);
            $balance = Money::milli($level->quantity) + $change;

            if ($balance < 0 && $change < 0 && ! config('pos.allow_negative_stock')) {
                $available = Money::qty($level->quantity);

                throw ValidationException::withMessages([
                    'stock' => "Not enough stock of {$product->name}: {$available} available.",
                ]);
            }

            $level->forceFill(['quantity' => Money::fromMilli($balance)])->save();

            $movement = (new StockMovement)->forceFill([
                'shop_id' => $product->shop_id,
                'branch_id' => $branchId,
                'product_id' => $product->id,
                'user_id' => $userId,
                'type' => $type,
                'quantity' => Money::fromMilli($change),
                'balance_after' => Money::fromMilli($balance),
                'unit_cost' => $unitCost ?? $product->avg_cost,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'note' => $note,
            ]);
            $movement->save();

            return $movement;
        }, 3);
    }
}

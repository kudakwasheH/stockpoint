<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Branch;
use App\Models\Product;
use App\Models\StockLevel;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Business operations on inventory. All stock changes go through StockService. */
class InventoryService
{
    public function __construct(private StockService $stock, private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data  validated product attributes
     * @param  array<int, string|null>  $openingStock  quantity per branch id
     */
    public function createProduct(User $actor, array $data, array $openingStock = []): Product
    {
        return DB::transaction(function () use ($actor, $data, $openingStock): Product {
            $this->stock->lockShop($actor->shop_id);

            $product = (new Product)->fill($data);
            $product->forceFill(['shop_id' => $actor->shop_id, 'avg_cost' => $product->cost_price])->save();

            foreach ($openingStock as $branchId => $quantity) {
                if ($product->track_stock && Money::milli($quantity) > 0) {
                    $this->stock->move($product, (int) $branchId, StockMovementType::Opening, (string) $quantity, $actor->id, note: 'Opening stock');
                }
            }

            return $product;
        }, 3);
    }

    /** Manual adjustment, damage or return. A reason is mandatory. */
    public function adjust(User $actor, Product $product, int $branchId, StockMovementType $type, string $quantity, string $reason): void
    {
        $this->assertTracked($product);

        DB::transaction(function () use ($actor, $product, $branchId, $type, $quantity, $reason): void {
            $signed = Money::fromMilli($type->sign() * abs(Money::milli($quantity)));
            $movement = $this->stock->move($product, $branchId, $type, $signed, $actor->id, note: $reason);

            $this->audit->log('stock.adjusted', $product, new: ['type' => $type->value, 'quantity' => $signed, 'balance' => $movement->balance_after, 'branch_id' => $branchId],
                description: "{$type->label()} of {$signed} for {$product->name}: {$reason}", actor: $actor);
        }, 3);
    }

    /** Post the difference between the counted figure and the system balance. */
    public function stockTake(User $actor, Product $product, int $branchId, string $counted, ?string $note = null): int
    {
        $this->assertTracked($product);

        return DB::transaction(function () use ($actor, $product, $branchId, $counted, $note): int {
            $level = $this->stock->lockLevel($product, $branchId);
            $difference = Money::milli($counted) - Money::milli($level->quantity);

            if ($difference !== 0) {
                $type = $difference > 0 ? StockMovementType::AdjustmentIn : StockMovementType::AdjustmentOut;
                $this->stock->move($product, $branchId, $type, Money::fromMilli($difference), $actor->id, note: trim('Stock take. '.$note));
            }

            $this->audit->log('stock.counted', $product, old: ['quantity' => $level->getRawOriginal('quantity')], new: ['quantity' => $counted, 'branch_id' => $branchId],
                description: "Stock take of {$product->name}: difference ".Money::fromMilli($difference), actor: $actor);

            return $difference;
        }, 3);
    }

    public function transfer(User $actor, Product $product, int $fromBranchId, int $toBranchId, string $quantity, ?string $note = null): void
    {
        $this->assertTracked($product);

        if ($fromBranchId === $toBranchId) {
            throw ValidationException::withMessages(['to_branch_id' => 'Choose two different branches.']);
        }

        DB::transaction(function () use ($actor, $product, $fromBranchId, $toBranchId, $quantity, $note): void {
            $names = Branch::query()->whereKey([$fromBranchId, $toBranchId])->pluck('name', 'id');
            $milli = abs(Money::milli($quantity));

            $this->stock->move($product, $fromBranchId, StockMovementType::TransferOut, Money::fromMilli(-$milli), $actor->id, note: trim("To {$names[$toBranchId]}. {$note}"));
            $this->stock->move($product, $toBranchId, StockMovementType::TransferIn, Money::fromMilli($milli), $actor->id, note: trim("From {$names[$fromBranchId]}. {$note}"));

            $this->audit->log('stock.transferred', $product, new: ['from_branch_id' => $fromBranchId, 'to_branch_id' => $toBranchId, 'quantity' => $quantity],
                description: "Transferred {$quantity} {$product->name} from {$names[$fromBranchId]} to {$names[$toBranchId]}", actor: $actor);
        }, 3);
    }

    /**
     * Recalculate weighted-average cost for goods about to be received.
     * Call inside a transaction, before the stock movement is posted.
     */
    public function applyReceiptCost(Product $product, string $quantity, string $unitCost): void
    {
        $onHand = max(0, Money::milli((string) StockLevel::query()->where('product_id', $product->id)->sum('quantity')));
        $received = Money::milli($quantity);
        $value = bcadd(bcmul((string) $onHand, (string) Money::cost($product->avg_cost)), bcmul((string) $received, (string) Money::cost($unitCost)));
        $total = (string) ($onHand + $received);
        $average = bcdiv(bcadd($value, bcdiv($total, '2')), $total); // rounded half up

        $product->forceFill(['avg_cost' => bcdiv($average, '10000', 4), 'cost_price' => $unitCost])->save();
    }

    private function assertTracked(Product $product): void
    {
        if (! $product->track_stock) {
            throw ValidationException::withMessages(['product_id' => "Stock is not tracked for {$product->name}."]);
        }
    }
}

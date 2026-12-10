<?php

namespace App\Services;

use App\Enums\PurchaseOrderStatus;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(private StockService $stock, private InventoryService $inventory, private AuditLogger $audit) {}

    /** @param array{branch_id: int, supplier_id: int, expected_at?: ?string, notes?: ?string, items: list<array{product_id: int, quantity: string, unit_cost: string}>} $data */
    public function create(User $actor, array $data): PurchaseOrder
    {
        return DB::transaction(function () use ($actor, $data): PurchaseOrder {
            $shop = $this->stock->lockShop($actor->shop_id);
            $number = $shop->next_po_number;
            DB::table('shops')->where('id', $shop->id)->update(['next_po_number' => $number + 1]);

            $total = 0;

            foreach ($data['items'] as $item) {
                $total += Money::mulDiv(Money::milli($item['quantity']), Money::cost($item['unit_cost']), 100000);
            }

            $order = (new PurchaseOrder)->forceFill([
                'shop_id' => $shop->id,
                'branch_id' => $data['branch_id'],
                'supplier_id' => $data['supplier_id'],
                'user_id' => $actor->id,
                'number' => sprintf('PO-%06d', $number),
                'status' => PurchaseOrderStatus::Ordered,
                'total' => Money::fromCents($total),
                'expected_at' => $data['expected_at'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
            $order->save();

            foreach ($data['items'] as $item) {
                (new PurchaseOrderItem)->forceFill([
                    'shop_id' => $shop->id,
                    'purchase_order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'quantity_ordered' => $item['quantity'],
                    'unit_cost' => $item['unit_cost'],
                ])->save();
            }

            return $order;
        }, 3);
    }

    /**
     * Receive all or part of an order into its branch.
     *
     * @param  array<int, string|null>  $quantities  quantity received now, keyed by order item id
     */
    public function receive(User $actor, PurchaseOrder $order, array $quantities): void
    {
        DB::transaction(function () use ($actor, $order, $quantities): void {
            $this->stock->lockShop($order->shop_id);
            $order = PurchaseOrder::query()->lockForUpdate()->findOrFail($order->id);

            if (! $order->status->isOpen()) {
                throw ValidationException::withMessages(['quantities' => 'This order can no longer receive goods.']);
            }

            $items = $order->items()->get();
            $received = [];

            foreach ($items as $item) {
                $quantity = Money::milli($quantities[$item->id] ?? 0);

                if ($quantity <= 0) {
                    continue;
                }

                $product = Product::withTrashed()->lockForUpdate()->findOrFail($item->product_id);

                if ($quantity > Money::milli($item->remaining())) {
                    throw ValidationException::withMessages(['quantities' => "Only {$item->remaining()} of {$product->name} is still outstanding."]);
                }

                $amount = Money::fromMilli($quantity);

                if ($product->track_stock) {
                    $this->inventory->applyReceiptCost($product, $amount, $item->unit_cost);
                    $this->stock->move($product, $order->branch_id, StockMovementType::Purchase, $amount, $actor->id, $order, $order->number, $item->unit_cost);
                }

                $item->forceFill(['quantity_received' => Money::fromMilli(Money::milli($item->quantity_received) + $quantity)])->save();
                $received[$product->sku] = $amount;
            }

            if ($received === []) {
                throw ValidationException::withMessages(['quantities' => 'Enter at least one quantity to receive.']);
            }

            $complete = $items->every(fn (PurchaseOrderItem $item): bool => Money::milli($item->remaining()) === 0);

            $order->forceFill([
                'status' => $complete ? PurchaseOrderStatus::Received : PurchaseOrderStatus::PartiallyReceived,
                'received_at' => $complete ? now() : null,
            ])->save();

            $this->audit->log('purchase.received', $order, new: $received, description: "Goods received on {$order->number}", actor: $actor);
        }, 3);
    }

    public function cancel(User $actor, PurchaseOrder $order): void
    {
        DB::transaction(function () use ($actor, $order): void {
            $this->stock->lockShop($order->shop_id);
            $order = PurchaseOrder::query()->lockForUpdate()->findOrFail($order->id);

            if (! $order->status->isOpen()) {
                throw ValidationException::withMessages(['quantities' => 'This order cannot be cancelled.']);
            }

            $order->forceFill(['status' => PurchaseOrderStatus::Cancelled])->save();
            $this->audit->log('purchase.cancelled', $order, description: "{$order->number} cancelled", actor: $actor);
        }, 3);
    }
}

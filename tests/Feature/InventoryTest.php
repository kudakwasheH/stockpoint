<?php

use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\StockService;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    ['shop' => $this->shop, 'branch' => $this->branch, 'owner' => $this->owner] = makeShop();
    $this->product = stockedProduct($this->owner, $this->branch, '10');
});

test('stock cannot go negative', function () {
    expect(fn () => app(StockService::class)->move($this->product, $this->branch->id, StockMovementType::Damage, '-11', $this->owner->id))
        ->toThrow(ValidationException::class);

    expect(onHand($this->product, $this->branch))->toBe(10.0)->and(StockMovement::count())->toBe(1);
});

test('the ledger cannot be edited or deleted', function () {
    $movement = StockMovement::sole();

    expect(fn () => $movement->delete())->toThrow(LogicException::class)
        ->and(fn () => $movement->forceFill(['quantity' => 1])->save())->toThrow(LogicException::class);
});

test('creating a product posts its opening stock', function () {
    $this->actingAs($this->owner)->post('/products', [
        'name' => 'Soap', 'sku' => 'SOAP', 'unit' => 'each', 'cost_price' => '1.5', 'sell_price' => '2.00', 'tax_rate' => '0',
        'reorder_level' => '0', 'reorder_qty' => '0', 'track_stock' => '1', 'is_active' => '1', 'opening' => [$this->branch->id => '7'],
    ])->assertSessionHasNoErrors();

    $soap = Product::firstWhere('sku', 'SOAP');

    expect(onHand($soap, $this->branch))->toBe(7.0)->and($soap->avg_cost)->toBe('1.5000');
});

test('a stock take posts only the difference', function () {
    $this->actingAs($this->owner)->post('/stock/take', ['branch_id' => $this->branch->id, 'counts' => [$this->product->id => '8']])
        ->assertSessionHasNoErrors();

    $movement = StockMovement::latest('id')->first();

    expect(onHand($this->product, $this->branch))->toBe(8.0)
        ->and($movement->type)->toBe(StockMovementType::AdjustmentOut)
        ->and($movement->quantity)->toBe('-2.000')
        ->and(AuditLog::where('event', 'stock.counted')->exists())->toBeTrue();
});

test('a transfer moves stock between branches or not at all', function () {
    $second = Branch::factory()->create(['shop_id' => $this->shop->id]);
    $this->actingAs($this->owner);
    $transfer = fn (string $quantity) => $this->post('/stock/transfer', ['product_id' => $this->product->id, 'from_branch_id' => $this->branch->id, 'to_branch_id' => $second->id, 'quantity' => $quantity]);

    $transfer('4')->assertSessionHasNoErrors();
    $transfer('40')->assertSessionHasErrors('stock');

    expect(onHand($this->product, $this->branch))->toBe(6.0)->and(onHand($this->product, $second))->toBe(4.0);
});

test('adjustments need a reason', function () {
    $this->actingAs($this->owner)
        ->post('/stock/adjust', ['product_id' => $this->product->id, 'branch_id' => $this->branch->id, 'type' => 'damage', 'quantity' => '1'])
        ->assertSessionHasErrors('reason');
});

test('purchase orders are numbered, received in parts and update the average cost', function () {
    $supplier = Supplier::factory()->create(['shop_id' => $this->shop->id]);
    $clerk = member($this->shop, Role::StockClerk, $this->branch);
    $this->actingAs($this->owner)->post('/purchases', [
        'branch_id' => $this->branch->id, 'supplier_id' => $supplier->id,
        'items' => [['product_id' => $this->product->id, 'quantity' => '30', 'unit_cost' => '8']],
    ])->assertSessionHasNoErrors();

    $order = PurchaseOrder::with('items')->sole();
    $item = $order->items->sole();
    expect($order->number)->toBe('PO-000001')->and($order->total)->toBe('240.00');

    $this->actingAs($clerk)->post("/purchases/{$order->id}/receive", ['quantities' => [$item->id => '10']])->assertSessionHasNoErrors();

    /* 10 on hand at 6.00 plus 10 received at 8.00. */
    expect($this->product->fresh()->avg_cost)->toBe('7.0000')
        ->and($order->fresh()->status->value)->toBe('partially_received')
        ->and(onHand($this->product, $this->branch))->toBe(20.0);

    $this->post("/purchases/{$order->id}/receive", ['quantities' => [$item->id => '25']])->assertSessionHasErrors('quantities');
    $this->post("/purchases/{$order->id}/receive", ['quantities' => [$item->id => '20']])->assertSessionHasNoErrors();

    expect($order->fresh()->status->value)->toBe('received')->and(onHand($this->product, $this->branch))->toBe(40.0);
});

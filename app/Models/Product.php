<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToShop;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['category_id', 'supplier_id', 'name', 'sku', 'barcode', 'unit', 'cost_price', 'sell_price', 'tax_rate', 'reorder_level', 'reorder_qty', 'track_stock', 'is_active'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use Auditable, BelongsToShop, HasFactory, SoftDeletes;

    protected $attributes = ['track_stock' => true, 'is_active' => true, 'unit' => 'each', 'cost_price' => 0, 'avg_cost' => 0, 'tax_rate' => 0, 'reorder_level' => 0, 'reorder_qty' => 0];

    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:4',
            'avg_cost' => 'decimal:4',
            'sell_price' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'reorder_level' => 'decimal:3',
            'reorder_qty' => 'decimal:3',
            'track_stock' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function stockLevels(): HasMany
    {
        return $this->hasMany(StockLevel::class);
    }
}

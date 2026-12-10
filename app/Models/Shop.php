<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Money;
use Database\Factories\ShopFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'phone', 'currency', 'tax_inclusive'])]
class Shop extends Model
{
    /** @use HasFactory<ShopFactory> */
    use Auditable, HasFactory;

    protected $attributes = ['status' => 'active', 'tax_inclusive' => true];

    protected function casts(): array
    {
        return ['tax_inclusive' => 'boolean'];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function isSuspended(): bool
    {
        return $this->status !== 'active';
    }

    public function money(string|int|float|null $amount): string
    {
        return Money::format($amount, $this->currency);
    }
}

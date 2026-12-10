<?php

namespace App\Models\Concerns;

use App\Models\Shop;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Row-level tenancy. While a tenant is bound (every authenticated web request),
 * reads are limited to that shop and new rows are forced into it.
 */
trait BelongsToShop
{
    public static function bootBelongsToShop(): void
    {
        static::addGlobalScope('shop', function (Builder $builder): void {
            $shopId = app(Tenant::class)->id();

            if ($shopId !== null) {
                $builder->where($builder->getModel()->qualifyColumn('shop_id'), $shopId);
            }
        });

        static::creating(function (Model $model): void {
            $shopId = app(Tenant::class)->id();

            if ($shopId !== null) {
                $model->setAttribute('shop_id', $shopId);
            }
        });
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}

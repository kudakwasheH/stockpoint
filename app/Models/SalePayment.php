<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Model;

class SalePayment extends Model
{
    use BelongsToShop;

    protected function casts(): array
    {
        return ['method' => PaymentMethod::class, 'amount' => 'decimal:2'];
    }
}

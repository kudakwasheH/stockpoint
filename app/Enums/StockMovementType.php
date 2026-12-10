<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Opening = 'opening';
    case Purchase = 'purchase';
    case Sale = 'sale';
    case SaleVoid = 'sale_void';
    case AdjustmentIn = 'adjustment_in';
    case AdjustmentOut = 'adjustment_out';
    case Damage = 'damage';
    case TransferIn = 'transfer_in';
    case TransferOut = 'transfer_out';
    case ReturnIn = 'return_in';
    case ReturnOut = 'return_out';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }

    /** +1 when this type adds stock, -1 when it removes stock. */
    public function sign(): int
    {
        return match ($this) {
            self::Opening, self::Purchase, self::SaleVoid, self::AdjustmentIn, self::TransferIn, self::ReturnIn => 1,
            default => -1,
        };
    }

    /**
     * Types a person may post by hand from the adjustment screen.
     *
     * @return list<self>
     */
    public static function manual(): array
    {
        return [self::AdjustmentIn, self::AdjustmentOut, self::Damage, self::ReturnIn, self::ReturnOut];
    }
}

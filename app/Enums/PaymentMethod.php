<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Card = 'card';
    case MobileMoney = 'mobile_money';
    case Bank = 'bank';
    case Credit = 'credit';

    public function label(): string
    {
        return match ($this) {
            self::MobileMoney => 'Mobile money',
            self::Credit => 'On account',
            default => ucfirst($this->value),
        };
    }
}

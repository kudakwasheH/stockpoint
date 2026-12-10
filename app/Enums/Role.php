<?php

namespace App\Enums;

enum Role: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case Cashier = 'cashier';
    case StockClerk = 'stock_clerk';

    public function label(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }

    /**
     * Roles that a person holding this role may create and manage.
     *
     * @return list<Role>
     */
    public function manageableRoles(): array
    {
        return match ($this) {
            self::Owner => [self::Manager, self::Cashier, self::StockClerk],
            self::Manager => [self::Cashier, self::StockClerk],
            default => [],
        };
    }

    public function homeRoute(): string
    {
        return match ($this) {
            self::Owner, self::Manager => 'dashboard',
            self::Cashier => 'pos.index',
            self::StockClerk => 'stock.index',
        };
    }
}

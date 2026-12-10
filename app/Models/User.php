<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToShop;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'phone', 'branch_id', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, BelongsToShop, HasFactory, Notifiable;

    protected $attributes = ['is_active' => true, 'must_change_password' => false];

    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function hasPermission(string $permission): bool
    {
        $granted = config("pos.roles.{$this->role->value}", []);

        return in_array('*', $granted, true) || in_array($permission, $granted, true);
    }

    /** Nobody manages themselves or the owner; managers only manage junior roles. */
    public function canManage(User $target): bool
    {
        return $target->shop_id === $this->shop_id
            && ! $target->is($this)
            && in_array($target->role, $this->role->manageableRoles(), true);
    }

    public function homeUrl(): string
    {
        return route($this->role->homeRoute());
    }
}

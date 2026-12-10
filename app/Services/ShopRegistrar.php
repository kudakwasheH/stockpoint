<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Branch;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ShopRegistrar
{
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(private AuditLogger $audit) {}

    /**
     * Create the shop, its Main Branch and the owner account atomically.
     *
     * @param  array{shop_name: string, phone: string, currency: string, owner_name: string, email: string, username: string, password: string}  $data
     */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            /* Model events are muted so the whole sign-up is recorded once, attributed to the new owner. */
            [$shop, $owner] = Model::withoutEvents(function () use ($data): array {
                $shop = (new Shop)->forceFill([
                    'name' => $data['shop_name'],
                    'phone' => $data['phone'],
                    'currency' => $data['currency'],
                    'code' => $this->uniqueCode(),
                ]);
                $shop->save();

                $branch = (new Branch)->forceFill(['shop_id' => $shop->id, 'name' => 'Main Branch']);
                $branch->save();

                $owner = (new User)->forceFill([
                    'shop_id' => $shop->id,
                    'branch_id' => $branch->id,
                    'name' => $data['owner_name'],
                    'username' => $data['username'],
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    'role' => Role::Owner,
                    'password' => $data['password'],
                ]);
                $owner->save();

                return [$shop, $owner];
            });

            $this->audit->log('shop.registered', $shop, new: ['name' => $shop->name, 'code' => $shop->code, 'owner' => $owner->username], description: "Shop {$shop->name} registered", actor: $owner);

            return $owner;
        });
    }

    private function uniqueCode(): string
    {
        do {
            $code = '';

            for ($i = 0; $i < 6; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while (Shop::where('code', $code)->exists());

        return $code;
    }
}

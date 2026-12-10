<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Random\Randomizer;

class StaffService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array{name: string, username: string, email?: ?string, phone?: ?string, role: string, branch_id: int|string}  $data
     * @return array{0: User, 1: string} the new user and the temporary password, which is never stored in plain text
     */
    public function create(User $actor, array $data): array
    {
        $password = $this->temporaryPassword();

        $user = (new User)->forceFill([
            'shop_id' => $actor->shop_id,
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'role' => Role::from($data['role']),
            'branch_id' => $data['branch_id'],
            'password' => $password,
            'must_change_password' => true,
        ]);
        $user->save();

        return [$user, $password];
    }

    public function resetPassword(User $actor, User $target): string
    {
        $password = $this->temporaryPassword();

        DB::transaction(function () use ($actor, $target, $password): void {
            $target->forceFill(['password' => $password, 'must_change_password' => true])->save();
            $this->audit->log('password.reset', $target, description: "Password reset for {$target->username}", actor: $actor);
        });

        return $password;
    }

    public function setActive(User $actor, User $target, bool $isActive): void
    {
        DB::transaction(function () use ($actor, $target, $isActive): void {
            $target->forceFill(['is_active' => $isActive])->save();
            $verb = $isActive ? 'reactivated' : 'deactivated';
            $this->audit->log("staff.{$verb}", $target, description: "{$target->username} {$verb}", actor: $actor);
        });
    }

    public function changePassword(User $user, string $password): void
    {
        DB::transaction(function () use ($user, $password): void {
            $user->forceFill(['password' => $password, 'must_change_password' => false])->save();
            $this->audit->log('password.changed', $user, description: "{$user->username} changed their password", actor: $user);
        });
    }

    /** Ten characters with at least one upper-case, lower-case and digit, avoiding look-alikes. */
    private function temporaryPassword(): string
    {
        $randomizer = new Randomizer;
        $sets = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnpqrstuvwxyz', '23456789'];
        $password = '';

        foreach ($sets as $set) {
            $password .= $randomizer->getBytesFromString($set, 1);
        }

        $password .= $randomizer->getBytesFromString(implode('', $sets), 7);

        return $randomizer->shuffleBytes($password);
    }
}

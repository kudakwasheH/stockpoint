<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Shop;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AuditLogger
{
    public function __construct(private Tenant $tenant) {}

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    public function log(string $event, ?Model $subject = null, array $old = [], array $new = [], ?string $description = null, ?User $actor = null): void
    {
        $actor ??= auth()->user();
        $shopId = $subject instanceof Shop ? $subject->getKey() : ($subject?->getAttribute('shop_id') ?? $this->tenant->id() ?? $actor?->shop_id);

        if ($shopId === null) {
            return;
        }

        $request = request()->route() !== null ? request() : null;

        AuditLog::create([
            'shop_id' => $shopId,
            'user_id' => $actor?->getKey(),
            'event' => $event,
            'auditable_type' => $subject?->getMorphClass(),
            'auditable_id' => $subject?->getKey(),
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'description' => $description === null ? null : Str::limit($description, 250),
            'ip_address' => $request?->ip(),
            'user_agent' => $request === null ? null : Str::limit((string) $request->userAgent(), 250),
        ]);
    }
}

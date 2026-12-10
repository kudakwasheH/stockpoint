<?php

namespace App\Support;

use Closure;

/** Holds the shop that the current request or job is working for. */
class Tenant
{
    private ?int $shopId = null;

    public function id(): ?int
    {
        return $this->shopId;
    }

    public function set(?int $shopId): void
    {
        $this->shopId = $shopId;
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function run(int $shopId, Closure $callback): mixed
    {
        $previous = $this->shopId;
        $this->shopId = $shopId;

        try {
            return $callback();
        } finally {
            $this->shopId = $previous;
        }
    }
}

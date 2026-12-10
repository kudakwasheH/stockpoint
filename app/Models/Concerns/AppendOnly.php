<?php

namespace App\Models\Concerns;

use LogicException;

/** Rows of an append-only record can never be changed or removed through the model. */
trait AppendOnly
{
    public static function bootAppendOnly(): void
    {
        static::updating(fn () => throw new LogicException(static::class.' is append-only.'));
        static::deleting(fn () => throw new LogicException(static::class.' is append-only.'));
    }
}

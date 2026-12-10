<?php

namespace App\Models\Concerns;

use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Records created / updated / deleted events with before and after values. */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $model): void {
            $model->recordAudit('created', [], $model->auditableValues($model->getAttributes()));
        });

        static::updated(function (Model $model): void {
            $new = $model->auditableValues($model->getChanges());

            if ($new === []) {
                return;
            }

            $old = [];

            foreach (array_keys($new) as $key) {
                $old[$key] = $model->getRawOriginal($key);
            }

            $model->recordAudit('updated', $old, $new);
        });

        static::deleted(function (Model $model): void {
            $model->recordAudit('deleted', $model->auditableValues($model->getAttributes()), []);
        });
    }

    /**
     * Passwords and tokens are never written to the audit trail.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function auditableValues(array $values): array
    {
        return array_diff_key($values, array_flip(['password', 'remember_token', 'created_at', 'updated_at', 'last_login_at', 'open_marker']));
    }

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    public function recordAudit(string $action, array $old, array $new): void
    {
        $type = Str::snake(class_basename($this));
        $label = $this->getAttribute('name') ?? $this->getAttribute('number') ?? '#'.$this->getKey();

        app(AuditLogger::class)->log(
            event: "{$type}.{$action}",
            subject: $this,
            old: $old,
            new: $new,
            description: Str::limit(ucfirst(str_replace('_', ' ', $type))." {$label} {$action}", 250),
        );
    }
}

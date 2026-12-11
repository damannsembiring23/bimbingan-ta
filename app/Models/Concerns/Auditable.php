<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Pasang trait ini di model mana pun agar setiap create/update/delete tercatat di audit_logs:
 * siapa, kapan, nilai lama, nilai baru, IP, dan URL.
 *
 * Kolom sensitif bisa dikecualikan lewat properti $auditExclude di model.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $model) {
            AuditLog::record('created', $model, null, $model->auditValues($model->getAttributes()));
        });

        static::updated(function (Model $model) {
            $changes = $model->auditValues($model->getChanges());
            unset($changes['updated_at']);

            if ($changes === []) {
                return;
            }

            $old = [];
            foreach (array_keys($changes) as $key) {
                $old[$key] = $model->getRawOriginal($key);
            }

            AuditLog::record('updated', $model, $old, $changes);
        });

        static::deleted(function (Model $model) {
            AuditLog::record('deleted', $model, $model->auditValues($model->getAttributes()), null);
        });
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function auditValues(array $values): array
    {
        $exclude = array_merge(
            ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'],
            property_exists($this, 'auditExclude') ? $this->auditExclude : [],
        );

        return array_diff_key($values, array_flip($exclude));
    }
}

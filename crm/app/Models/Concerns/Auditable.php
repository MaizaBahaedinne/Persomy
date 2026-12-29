<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;

/**
 * Journalise automatiquement création, modification et suppression du modèle.
 * Un modèle peut exclure des champs sensibles avec la propriété $auditExclude.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn ($model) => AuditLog::record('created', $model, [], $model->auditableValues($model->getAttributes())));
        static::updated(function ($model): void {
            $changes = $model->auditableValues($model->getChanges());
            unset($changes['updated_at']);
            if ($changes === []) {
                return;
            }
            $before = array_intersect_key($model->auditableValues($model->getOriginal()), $changes);
            AuditLog::record('updated', $model, $before, $changes);
        });
        static::deleted(fn ($model) => AuditLog::record('deleted', $model, $model->auditableValues($model->getAttributes()), []));
    }

    /** @param array<string,mixed> $values */
    protected function auditableValues(array $values): array
    {
        $exclude = property_exists($this, 'auditExclude') ? $this->auditExclude : [];
        return array_diff_key($values, array_flip($exclude));
    }
}

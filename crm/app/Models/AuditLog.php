<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Journal d'audit : en écriture seule depuis l'application (aucune modification ni suppression). */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['old_values' => 'array', 'new_values' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param array<string,mixed> $old
     * @param array<string,mixed> $new
     */
    public static function record(string $action, ?Model $subject, array $old = [], array $new = []): void
    {
        $request = app()->runningInConsole() ? null : request();
        static::create([
            'user_id' => auth('web')->id(), // comptes internes seulement (jamais un compte client)
            'action' => $action,
            'auditable_type' => $subject ? $subject->getMorphClass() : null,
            'auditable_id' => $subject ? (string) $subject->getKey() : null,
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
        ]);
    }
}

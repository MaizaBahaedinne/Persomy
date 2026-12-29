<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Appel, e-mail, réunion ou note, rattaché à une société, un contact ou un prospect. */
class Activity extends Model
{
    public const TYPES = ['call', 'email', 'meeting', 'note'];

    protected $fillable = ['type', 'subject', 'body', 'happened_at', 'related_type', 'related_id', 'user_id'];

    protected function casts(): array
    {
        return ['happened_at' => 'datetime'];
    }

    public function related(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

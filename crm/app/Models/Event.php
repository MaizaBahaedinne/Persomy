<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Événement du calendrier d'un utilisateur, éventuellement lié à une société, un contact ou un prospect. */
class Event extends Model
{
    protected $fillable = ['title', 'description', 'location', 'starts_at', 'ends_at', 'all_day', 'related_type', 'related_id', 'user_id'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'all_day' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function related(): MorphTo
    {
        return $this->morphTo();
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    use Auditable;

    public const STATUSES = ['todo', 'in_progress', 'review', 'done'];
    public const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    protected $fillable = [
        'project_id', 'milestone_id', 'title', 'description', 'status', 'priority', 'assignee_id', 'due_date', 'estimate_hours',
        'position', 'completed_at', 'created_by',
    ];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'completed_at' => 'datetime', 'estimate_hours' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        // Date de fin renseignée au passage à « terminée », effacée si la tâche est rouverte.
        static::saving(function (Task $task): void {
            if ($task->isDirty('status')) {
                $task->completed_at = $task->status === 'done' ? ($task->completed_at ?? now()) : null;
            }
        });
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function timeEntries(): HasMany
    {
        return $this->hasMany(TimeEntry::class);
    }

    public function isLate(): bool
    {
        return $this->status !== 'done' && $this->due_date !== null && $this->due_date->lt(today());
    }
}

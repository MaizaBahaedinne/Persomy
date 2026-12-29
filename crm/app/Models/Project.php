<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Projet client : jalons, tâches, temps passé ; avancement calculé sur les tâches terminées. */
class Project extends Model
{
    use Auditable;

    public const STATUSES = ['planned', 'active', 'on_hold', 'completed', 'cancelled'];
    public const OPEN = ['planned', 'active', 'on_hold'];

    protected $fillable = [
        'code', 'name', 'company_id', 'quote_id', 'site_project_id', 'manager_id', 'status', 'start_date', 'due_date', 'budget_amount', 'currency',
        'budget_hours', 'description', 'client_visible', 'completed_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date', 'due_date' => 'date', 'completed_at' => 'datetime', 'client_visible' => 'boolean',
            'budget_amount' => 'decimal:3', 'budget_hours' => 'decimal:2',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class)->orderByRaw('due_date is null')->orderBy('due_date')->orderBy('position');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class)->orderBy('position')->orderBy('id');
    }

    public function timeEntries(): HasMany
    {
        return $this->hasMany(TimeEntry::class)->orderByDesc('worked_on')->orderByDesc('id');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }

    /** Avancement en % : tâches terminées / tâches (pondéré par l'estimation quand toutes en ont une). */
    public function progress(): int
    {
        $tasks = $this->relationLoaded('tasks') ? $this->tasks : $this->tasks()->get(['status', 'estimate_hours']);
        if ($tasks->isEmpty()) {
            return $this->status === 'completed' ? 100 : 0;
        }
        $weighted = $tasks->every(fn (Task $t) => (float) $t->estimate_hours > 0);
        $weight = fn (Task $t) => $weighted ? (float) $t->estimate_hours : 1.0;
        $total = $tasks->sum($weight);
        $done = $tasks->where('status', 'done')->sum($weight);
        return (int) floor($done / $total * 100);
    }

    public function isLate(): bool
    {
        return $this->isOpen() && $this->due_date !== null && $this->due_date->lt(today());
    }
}

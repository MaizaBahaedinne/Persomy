<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Prospect / opportunité : une demande du site ou une piste saisie à la main, suivie dans le pipeline. */
class Lead extends Model
{
    use Auditable;

    protected $fillable = [
        'title', 'source', 'submission_id', 'stage_id', 'company_id', 'contact_id', 'company_name', 'contact_name',
        'email', 'phone', 'locale', 'need', 'budget', 'currency', 'probability', 'next_action_on', 'lost_reason',
        'closed_at', 'owner_id',
    ];

    protected function casts(): array
    {
        return ['budget' => 'decimal:3', 'probability' => 'integer', 'next_action_on' => 'date', 'closed_at' => 'datetime'];
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(PipelineStage::class, 'stage_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'related')->latest('happened_at');
    }

    public function displayCompany(): ?string
    {
        return $this->company?->name ?? $this->company_name;
    }

    public function displayContact(): ?string
    {
        return $this->contact?->fullName() ?? $this->contact_name;
    }
}

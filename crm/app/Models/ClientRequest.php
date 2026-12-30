<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Demande envoyée par un client depuis son espace (fil de messages client ↔ équipe). */
class ClientRequest extends Model
{
    public const CATEGORIES = ['question', 'support', 'change', 'billing', 'other'];
    public const STATUSES = ['open', 'in_progress', 'answered', 'closed'];
    /** En attente d'une action de l'équipe. */
    public const AWAITING_STAFF = ['open', 'in_progress'];

    protected $fillable = ['company_id', 'contact_id', 'project_id', 'category', 'subject', 'status', 'last_message_at', 'client_read_at', 'closed_at'];

    protected function casts(): array
    {
        return ['last_message_at' => 'datetime', 'client_read_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ClientRequestMessage::class)->orderBy('created_at')->orderBy('id');
    }

    /** Une réponse de l'équipe que le client n'a pas encore lue. */
    public function hasUnreadReply(): bool
    {
        return $this->messages()->where('author_type', 'staff')
            ->when($this->client_read_at, fn ($q) => $q->where('created_at', '>', $this->client_read_at))->exists();
    }

    public function tone(): string
    {
        return match ($this->status) {
            'open' => 'warn',
            'in_progress' => 'info',
            'answered' => 'ok',
            default => '',
        };
    }

    /** Ajoute un message et met à jour le statut du fil. */
    public function addMessage(string $authorType, string $body, ?ClientAccount $account = null, ?User $user = null, ?string $status = null): ClientRequestMessage
    {
        $message = $this->messages()->create([
            'author_type' => $authorType, 'body' => $body,
            'client_account_id' => $account?->id, 'user_id' => $user?->id,
        ]);
        $status ??= $authorType === 'client' ? 'open' : 'answered';
        $this->forceFill([
            'last_message_at' => $message->created_at,
            'status' => $status,
            'closed_at' => $status === 'closed' ? now() : null,
            'client_read_at' => $authorType === 'client' ? now() : $this->client_read_at,
        ])->save();
        return $message;
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Modèle de facture périodique : à chaque échéance, le planificateur crée une facture brouillon
 * (jamais émise ni envoyée automatiquement).
 */
class RecurringInvoice extends Model
{
    use Auditable;

    public const UNITS = ['day', 'month'];
    /** Périodicités proposées dans le formulaire : [nombre, unité]. */
    public const PRESETS = ['monthly' => [1, 'month'], 'quarterly' => [3, 'month'], 'semiannual' => [6, 'month'], 'annual' => [12, 'month']];

    protected $fillable = [
        'company_id', 'contact_id', 'title', 'locale', 'currency', 'discount_percent', 'lines', 'notes', 'terms', 'internal_notes',
        'interval_count', 'interval_unit', 'start_date', 'next_date', 'end_date', 'max_occurrences', 'occurrences', 'is_active', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'lines' => 'array', 'start_date' => 'date', 'next_date' => 'date', 'end_date' => 'date',
            'discount_percent' => 'decimal:2', 'is_active' => 'boolean', 'interval_count' => 'integer',
            'max_occurrences' => 'integer', 'occurrences' => 'integer',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->orderByDesc('id');
    }

    /** Date de l'échéance n (0 = première), calculée depuis la date de départ pour éviter toute dérive (31 → 28 → 31…). */
    public function occurrenceDate(int $n): Carbon
    {
        $start = $this->start_date->copy();
        return $this->interval_unit === 'day'
            ? $start->addDays($n * $this->interval_count)
            : $start->addMonthsNoOverflow($n * $this->interval_count);
    }

    /** Période couverte par l'échéance n : [début, fin]. @return array{0:Carbon,1:Carbon} */
    public function period(int $n): array
    {
        return [$this->occurrenceDate($n), $this->occurrenceDate($n + 1)->subDay()];
    }

    /** Fin atteinte (date de fin dépassée ou nombre d'échéances atteint). */
    public function isFinished(): bool
    {
        return ($this->max_occurrences !== null && $this->occurrences >= $this->max_occurrences)
            || ($this->end_date !== null && $this->next_date->gt($this->end_date));
    }

    /** Libellé de la périodicité (« Mensuelle », « Tous les 2 mois »…). */
    public function frequencyLabel(): string
    {
        foreach (self::PRESETS as $key => [$count, $unit]) {
            if ($this->interval_count === $count && $this->interval_unit === $unit) {
                return __('crm.recurring.frequencies.' . $key);
            }
        }
        return trans_choice('crm.recurring.every_' . $this->interval_unit, $this->interval_count, ['n' => $this->interval_count]);
    }
}

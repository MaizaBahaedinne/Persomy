<?php

namespace App\Models\Concerns;

use Illuminate\Support\Carbon;

/**
 * Calendrier d'un élément périodique (facture périodique, coût récurrent) : colonnes start_date, next_date,
 * end_date, interval_count, interval_unit (day | month), occurrences, max_occurrences.
 */
trait Recurs
{
    /** Périodicités proposées dans les formulaires : [nombre, unité]. */
    public const PRESETS = ['monthly' => [1, 'month'], 'quarterly' => [3, 'month'], 'semiannual' => [6, 'month'], 'annual' => [12, 'month']];
    public const UNITS = ['day', 'month'];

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
            if ((int) $this->interval_count === $count && $this->interval_unit === $unit) {
                return __('crm.recurring.frequencies.' . $key);
            }
        }
        return trans_choice('crm.recurring.every_' . $this->interval_unit, $this->interval_count, ['n' => $this->interval_count]);
    }

    /** Nombre et unité depuis le choix « frequency » d'un formulaire (préréglage ou personnalisé). @param array<string,mixed> $input @return array<string,mixed> */
    public static function frequencyInput(array $input): array
    {
        if (isset(self::PRESETS[$input['frequency'] ?? null])) {
            [$input['interval_count'], $input['interval_unit']] = self::PRESETS[$input['frequency']];
        }
        return $input;
    }
}

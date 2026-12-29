<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Numérotation continue des documents (devis, factures, avoirs), une séquence par type et par année.
 * Le numéro est attribué sous verrou, dans une transaction : pas de doublon ni de trou.
 */
class NumberSequence extends Model
{
    use Auditable;

    public const TYPES = ['quote' => 'DEV', 'invoice' => 'FAC', 'credit_note' => 'AV', 'project' => 'PRJ', 'purchase_order' => 'BC'];

    protected $fillable = ['type', 'year', 'prefix', 'padding', 'next_number'];

    protected function casts(): array
    {
        return ['year' => 'integer', 'padding' => 'integer', 'next_number' => 'integer'];
    }

    public static function next(string $type, ?int $year = null): string
    {
        $year ??= (int) now()->format('Y');
        return DB::transaction(function () use ($type, $year): string {
            $seq = static::query()->where('type', $type)->where('year', $year)->lockForUpdate()->first();
            if ($seq === null) {
                // Nouvelle année : séquence créée à 1 avec le préfixe de l'année précédente (ou le préfixe par défaut).
                $previous = static::query()->where('type', $type)->orderByDesc('year')->first();
                $seq = static::query()->create([
                    'type' => $type,
                    'year' => $year,
                    'prefix' => $previous->prefix ?? (self::TYPES[$type] ?? strtoupper($type)),
                    'padding' => $previous->padding ?? 4,
                    'next_number' => 1,
                ]);
                $seq = static::query()->whereKey($seq->getKey())->lockForUpdate()->first();
            }
            $number = $seq->format($seq->next_number);
            $seq->next_number++;
            $seq->save();
            return $number;
        });
    }

    public function format(int $n): string
    {
        return $this->prefix . '-' . $this->year . '-' . str_pad((string) $n, $this->padding, '0', STR_PAD_LEFT);
    }
}

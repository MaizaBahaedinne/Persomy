<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\NumberSequence;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Setting;
use App\Models\TaxRate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Enregistrement des lignes, calcul des totaux et cycle de vie des devis. */
class QuoteService
{
    /**
     * Remplace les lignes du devis et recalcule les totaux.
     * @param list<array<string,mixed>> $lines lignes validées (kind, product_id, description, quantity, unit, unit_price, discount_percent, tax_rate_id)
     */
    public function saveLines(Quote $quote, array $lines): void
    {
        $rates = TaxRate::query()->get()->keyBy('id');
        $products = Product::query()->whereIn('id', array_filter(array_column($lines, 'product_id')))->get()->keyBy('id');
        $prepared = [];
        foreach (array_values($lines) as $i => $l) {
            $kind = ($l['kind'] ?? 'item') === 'section' ? 'section' : 'item';
            $rate = $kind === 'item' && !empty($l['tax_rate_id']) ? $rates->get((int) $l['tax_rate_id']) : null;
            $product = !empty($l['product_id']) ? $products->get((int) $l['product_id']) : null;
            $prepared[] = [
                'position' => $i,
                'kind' => $kind,
                'product_id' => $product?->id,
                'description' => trim((string) $l['description']),
                'quantity' => $kind === 'item' ? (string) ($l['quantity'] ?? 1) : '0',
                'unit' => $kind === 'item' ? ($l['unit'] ?? null) : null,
                'unit_price' => $kind === 'item' ? (string) ($l['unit_price'] ?? 0) : '0',
                'discount_percent' => $kind === 'item' ? (string) ($l['discount_percent'] ?? 0) : '0',
                'tax_rate_id' => $rate?->id,
                'tax_rate' => $rate ? (string) $rate->rate : '0',
                'mention' => $rate?->legal_mention,
                'unit_cost' => $product?->purchase_price,
            ];
        }
        $totals = DocumentCalculator::compute($prepared, (string) $quote->discount_percent, $quote->currency);

        DB::transaction(function () use ($quote, $prepared, $totals): void {
            $quote->lines()->delete();
            foreach ($prepared as $i => $p) {
                unset($p['mention']);
                $quote->lines()->create($p + ['line_total' => $totals['lines'][$i] ?? '0']);
            }
            $quote->update([
                'subtotal' => $totals['subtotal'], 'discount_total' => $totals['discount_total'], 'net_total' => $totals['net_total'],
                'tax_total' => $totals['tax_total'], 'total' => $totals['total'], 'tax_breakdown' => $totals['tax_breakdown'],
            ]);
        });
    }

    /** Le montant HT dépasse-t-il le seuil de validation (paramètre, en devise de base) ? */
    public function needsApproval(Quote $quote): bool
    {
        $threshold = Setting::get('approval.quote_threshold');
        return $threshold !== null && $quote->currency === Setting::get('company.currency', 'TND') && (float) $quote->net_total > (float) $threshold;
    }

    /** Finalisation d'un brouillon : validation requise, ou envoi direct. */
    public function finalize(Quote $quote, User $by): string
    {
        $this->assertStatus($quote, ['draft']);
        if ($quote->lines()->where('kind', 'item')->doesntExist()) {
            throw ValidationException::withMessages(['lines' => __('crm.quotes.no_lines')]);
        }
        if ($this->needsApproval($quote) && !$by->can('quotes.approve')) {
            $quote->update(['status' => 'pending']);
            AuditLog::record('quotes.submitted', $quote);
            return 'pending';
        }
        if ($this->needsApproval($quote)) {
            $quote->update(['approved_by' => $by->id, 'approved_at' => now()]); // l'auteur a lui-même le droit de valider
        }
        $this->markSent($quote);
        return 'sent';
    }

    public function approve(Quote $quote, User $by, ?string $comment): void
    {
        $this->assertStatus($quote, ['pending']);
        $quote->update(['approved_by' => $by->id, 'approved_at' => now(), 'approval_comment' => $comment]);
        AuditLog::record('quotes.approved', $quote, [], ['comment' => $comment]);
        $this->markSent($quote);
    }

    public function reject(Quote $quote, User $by, string $comment): void
    {
        $this->assertStatus($quote, ['pending']);
        $quote->update(['status' => 'draft', 'approval_comment' => $comment]);
        AuditLog::record('quotes.rejected', $quote, [], ['comment' => $comment]);
    }

    /** Envoi : numéro attribué (une seule fois, conservé par les versions suivantes). */
    private function markSent(Quote $quote): void
    {
        DB::transaction(function () use ($quote): void {
            $number = $quote->number ?? NumberSequence::next('quote', (int) $quote->issue_date->format('Y'));
            $quote->update(['number' => $number, 'status' => 'sent', 'sent_at' => now()]);
        });
        AuditLog::record('quotes.sent', $quote);
    }

    /** Acceptation ou refus, par un utilisateur interne ou par le client dans son espace. */
    public function decide(Quote $quote, bool $accepted, string $by, ?string $ip, ?string $comment = null): void
    {
        $this->assertStatus($quote, ['sent']);
        if ($quote->valid_until->isPast() && !$quote->valid_until->isToday()) {
            throw ValidationException::withMessages(['status' => __('crm.quotes.expired_cannot_decide')]);
        }
        $quote->update([
            'status' => $accepted ? 'accepted' : 'refused',
            'decided_at' => now(), 'decided_by' => $by, 'decided_ip' => $ip, 'decision_comment' => $comment,
        ]);
        AuditLog::record($accepted ? 'quotes.accepted' : 'quotes.refused', $quote, [], ['by' => $by]);
    }

    /** Nouvelle version modifiable (brouillon), l'ancienne passe à « remplacée ». */
    public function newVersion(Quote $quote, User $by): Quote
    {
        $this->assertStatus($quote, ['sent', 'refused', 'expired']);
        return DB::transaction(function () use ($quote, $by): Quote {
            $copy = $quote->replicate(['status', 'sent_at', 'approved_by', 'approved_at', 'approval_comment', 'decided_at', 'decided_by', 'decided_ip', 'decision_comment']);
            $copy->fill([
                'status' => 'draft', 'version' => $quote->version + 1, 'previous_id' => $quote->id, 'created_by' => $by->id,
                'issue_date' => now()->toDateString(),
                'valid_until' => now()->addDays((int) Setting::get('documents.quote_validity_days', '30'))->toDateString(),
            ])->save();
            foreach ($quote->lines as $line) {
                $copy->lines()->create($line->only($line->getFillable()));
            }
            $quote->update(['status' => 'superseded']);
            AuditLog::record('quotes.new_version', $copy, [], ['from' => $quote->id]);
            return $copy;
        });
    }

    /** Duplication en nouveau devis indépendant (brouillon, sans numéro). */
    public function duplicate(Quote $quote, User $by): Quote
    {
        return DB::transaction(function () use ($quote, $by): Quote {
            $copy = $quote->replicate(['number', 'status', 'sent_at', 'approved_by', 'approved_at', 'approval_comment', 'decided_at', 'decided_by', 'decided_ip', 'decision_comment', 'previous_id']);
            $copy->fill([
                'status' => 'draft', 'version' => 1, 'created_by' => $by->id, 'issue_date' => now()->toDateString(),
                'valid_until' => now()->addDays((int) Setting::get('documents.quote_validity_days', '30'))->toDateString(),
            ])->save();
            foreach ($quote->lines as $line) {
                $copy->lines()->create($line->only($line->getFillable()));
            }
            return $copy;
        });
    }

    /** Devis envoyés dont la date de validité est dépassée (tâche quotidienne). */
    public function expireOutdated(): int
    {
        return Quote::query()->where('status', 'sent')->where('valid_until', '<', now()->toDateString())->update(['status' => 'expired']);
    }

    /** @param list<string> $allowed */
    private function assertStatus(Quote $quote, array $allowed): void
    {
        if (!in_array($quote->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => __('crm.quotes.wrong_status')]);
        }
    }
}

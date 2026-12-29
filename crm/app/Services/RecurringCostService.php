<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\RecurringCost;
use App\Models\SupplierInvoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Coûts récurrents : à chaque échéance, une facture fournisseur « à vérifier » (montant prévu, à rapprocher de la facture reçue). */
class RecurringCostService
{
    private const CATCH_UP_LIMIT = 24;

    /** @return list<SupplierInvoice> */
    public function generateDue(): array
    {
        $created = [];
        RecurringCost::query()->where('is_active', true)->whereDate('next_date', '<=', today())->orderBy('id')
            ->each(function (RecurringCost $cost) use (&$created): void {
                for ($i = 0; $i < self::CATCH_UP_LIMIT && $cost->is_active && $cost->next_date->lte(today()); $i++) {
                    $created[] = $this->generate($cost);
                }
            });
        return $created;
    }

    public function generate(RecurringCost $cost): SupplierInvoice
    {
        if (!$cost->is_active) {
            throw ValidationException::withMessages(['status' => __('crm.recurring.inactive')]);
        }
        return DB::transaction(function () use ($cost): SupplierInvoice {
            $cost->refresh();
            $n = $cost->occurrences;
            [$from, $to] = $cost->period($n);
            $issue = $cost->occurrenceDate($n);
            $totals = SupplierInvoiceService::totals([['rate' => $cost->tax_rate, 'base' => $cost->net_amount]], 0, $cost->currency);
            $terms = $cost->supplier->payment_terms_days;
            $invoice = SupplierInvoice::query()->create([
                'status' => 'draft', 'supplier_id' => $cost->supplier_id, 'project_id' => $cost->project_id, 'recurring_cost_id' => $cost->id,
                'label' => $cost->label . ' (' . $from->format('d/m/Y') . ' – ' . $to->format('d/m/Y') . ')',
                'category' => $cost->category, 'issue_date' => $issue, 'due_date' => $terms !== null ? $issue->copy()->addDays($terms) : $issue,
                'currency' => $cost->currency, 'stamp_amount' => 0, 'created_by' => $cost->created_by,
            ] + $totals);
            $cost->occurrences = $n + 1;
            $cost->next_date = $cost->occurrenceDate($n + 1);
            if ($cost->isFinished()) {
                $cost->is_active = false;
            }
            $cost->save();
            AuditLog::record('recurring_costs.generated', $invoice, [], ['recurring_cost' => $cost->id, 'occurrence' => $n + 1]);
            return $invoice;
        });
    }
}

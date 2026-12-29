<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\NumberSequence;
use App\Models\PurchaseOrder;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Bons de commande : brouillon → validé (numéro BC attribué) → envoyé → reçu ; au-delà du seuil
 * « approval.purchase_threshold » (HT, devise de base), validation par un utilisateur « purchases.approve ».
 */
class PurchaseOrderService
{
    /** @param list<array<string,mixed>> $lines */
    public function saveLines(PurchaseOrder $order, array $lines): void
    {
        $prepared = array_map(fn (array $l) => ['unit_cost' => null] + $l, LineBuilder::prepare($lines));
        $totals = DocumentCalculator::compute($prepared, (string) $order->discount_percent, $order->currency);
        DB::transaction(function () use ($order, $prepared, $totals): void {
            LineBuilder::store($order, $prepared, $totals);
            $order->update([
                'subtotal' => $totals['subtotal'], 'discount_total' => $totals['discount_total'], 'net_total' => $totals['net_total'],
                'tax_total' => $totals['tax_total'], 'total' => $totals['total'], 'tax_breakdown' => $totals['tax_breakdown'],
            ]);
        });
    }

    public function needsApproval(PurchaseOrder $order): bool
    {
        $threshold = Setting::get('approval.purchase_threshold');
        return $threshold !== null && $threshold !== '' && $order->currency === Setting::get('company.currency', 'TND')
            && (float) $order->net_total > (float) $threshold;
    }

    /** Brouillon terminé : soumis à validation, ou validé directement. @return string nouveau statut */
    public function finalize(PurchaseOrder $order, User $by): string
    {
        $this->assertStatus($order, ['draft']);
        if ($order->lines()->where('kind', 'item')->doesntExist()) {
            throw ValidationException::withMessages(['lines' => __('crm.purchases.no_lines')]);
        }
        if ($this->needsApproval($order) && !$by->can('purchases.approve')) {
            $order->update(['status' => 'pending', 'approval_comment' => null]);
            AuditLog::record('purchases.submitted', $order);
            return 'pending';
        }
        $this->markApproved($order, $by, null);
        return 'approved';
    }

    public function approve(PurchaseOrder $order, User $by, ?string $comment): void
    {
        $this->assertStatus($order, ['pending']);
        $this->markApproved($order, $by, $comment);
    }

    public function reject(PurchaseOrder $order, User $by, string $comment): void
    {
        $this->assertStatus($order, ['pending']);
        $order->update(['status' => 'draft', 'approval_comment' => $comment]);
        AuditLog::record('purchases.rejected', $order, [], ['comment' => $comment, 'by' => $by->id]);
    }

    public function markSent(PurchaseOrder $order): void
    {
        $this->assertStatus($order, ['approved']);
        $order->update(['status' => 'sent', 'sent_at' => now()]);
        AuditLog::record('purchases.sent', $order);
    }

    public function markReceived(PurchaseOrder $order): void
    {
        $this->assertStatus($order, ['approved', 'sent']);
        $order->update(['status' => 'received', 'received_at' => now()]);
        AuditLog::record('purchases.received', $order);
    }

    public function cancel(PurchaseOrder $order): void
    {
        $this->assertStatus($order, ['pending', 'approved', 'sent']);
        if ($order->invoices()->exists()) {
            throw ValidationException::withMessages(['status' => __('crm.purchases.has_invoices')]);
        }
        $order->update(['status' => 'cancelled']);
        AuditLog::record('purchases.cancelled', $order);
    }

    private function markApproved(PurchaseOrder $order, User $by, ?string $comment): void
    {
        DB::transaction(function () use ($order, $by, $comment): void {
            $number = $order->number ?? NumberSequence::next('purchase_order', (int) $order->issue_date->format('Y'));
            $order->update(['number' => $number, 'status' => 'approved', 'approved_by' => $by->id, 'approved_at' => now(), 'approval_comment' => $comment]);
        });
        AuditLog::record('purchases.approved', $order, [], ['comment' => $comment]);
    }

    /** @param list<string> $allowed */
    private function assertStatus(PurchaseOrder $order, array $allowed): void
    {
        if (!in_array($order->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => __('crm.purchases.wrong_status')]);
        }
    }
}

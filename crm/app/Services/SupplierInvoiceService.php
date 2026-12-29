<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Currency;
use App\Models\SupplierInvoice;
use App\Models\SupplierPayment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Factures fournisseurs : montants saisis par taux de TVA (base HT → TVA calculée), timbre, pièce jointe privée,
 * règlements avec retenue à la source. « À vérifier » (brouillon, créé par un coût récurrent) n'est pas dû.
 */
class SupplierInvoiceService
{
    public const DISK = 'local';
    public const DIR = 'supplier-invoices';
    private const EPSILON = 0.0005;

    /**
     * Totaux depuis les lignes [taux, base HT] (les lignes vides sont ignorées).
     * @param list<array{rate:mixed,base:mixed}> $rows
     * @return array{tax_breakdown:list<array{rate:string,base:string,tax:string}>,net_total:string,tax_total:string,total:string}
     */
    public static function totals(array $rows, string|float $stamp, string $currency): array
    {
        $cur = Currency::query()->where('code', $currency)->first();
        $round = fn ($v) => $cur ? $cur->round($v) : number_format(round((float) $v, 3), 3, '.', '');
        $byRate = [];
        foreach ($rows as $r) {
            if ($r['base'] === null || $r['base'] === '') {
                continue;
            }
            $key = number_format((float) $r['rate'], 3, '.', '');
            $byRate[$key] = ($byRate[$key] ?? 0) + (float) $r['base'];
        }
        ksort($byRate, SORT_NUMERIC);
        $breakdown = [];
        $net = 0.0;
        $tax = 0.0;
        foreach ($byRate as $rate => $base) {
            $t = (float) $round($base * (float) $rate / 100);
            $breakdown[] = ['rate' => (string) $rate, 'base' => $round($base), 'tax' => $round($t)];
            $net += (float) $round($base);
            $tax += $t;
        }
        return [
            'tax_breakdown' => $breakdown, 'net_total' => $round($net), 'tax_total' => $round($tax),
            'total' => $round($net + $tax + (float) $stamp),
        ];
    }

    /** @param array<string,mixed> $data champs validés + « rows » (taux/base) */
    public function save(?SupplierInvoice $invoice, array $data, ?UploadedFile $file, User $by): SupplierInvoice
    {
        if ($invoice !== null && $invoice->payments()->exists()) {
            throw ValidationException::withMessages(['status' => __('crm.supplier_invoices.has_payments')]);
        }
        $totals = self::totals($data['rows'], $data['stamp_amount'] ?? 0, $data['currency']);
        if ((float) $totals['total'] <= 0) {
            throw ValidationException::withMessages(['rows' => __('crm.supplier_invoices.zero_total')]);
        }
        unset($data['rows']);
        $stored = $file ? $file->store(self::DIR, self::DISK) : null;
        try {
            $invoice = DB::transaction(function () use ($invoice, $data, $totals, $stored, $file, $by): SupplierInvoice {
                $values = $data + $totals;
                if ($stored !== null) {
                    $values += ['file_path' => $stored, 'file_name' => mb_substr($file->getClientOriginalName(), 0, 190)];
                }
                if ($invoice === null) {
                    $invoice = SupplierInvoice::query()->create($values + ['created_by' => $by->id, 'status' => $data['status'] ?? 'to_pay']);
                    AuditLog::record('supplier_invoices.created', $invoice);
                } else {
                    $old = $invoice->file_path;
                    $invoice->update($values);
                    if ($stored !== null && $old) {
                        Storage::disk(self::DISK)->delete($old);
                    }
                }
                return $invoice;
            });
        } catch (\Throwable $e) {
            if ($stored) {
                Storage::disk(self::DISK)->delete($stored);
            }
            throw $e;
        }
        return $invoice;
    }

    /** Facture « à vérifier » contrôlée : devient à payer. */
    public function confirm(SupplierInvoice $invoice): void
    {
        if ($invoice->status !== 'draft') {
            throw ValidationException::withMessages(['status' => __('crm.supplier_invoices.wrong_status')]);
        }
        $invoice->update(['status' => 'to_pay']);
        AuditLog::record('supplier_invoices.confirmed', $invoice);
    }

    /** @param array<string,mixed> $data */
    public function addPayment(SupplierInvoice $invoice, array $data, User $by): SupplierPayment
    {
        if (!in_array($invoice->status, ['to_pay', 'partial'], true)) {
            throw ValidationException::withMessages(['amount' => __('crm.supplier_invoices.wrong_status')]);
        }
        return DB::transaction(function () use ($invoice, $data, $by): SupplierPayment {
            $invoice = SupplierInvoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $sum = round((float) $data['amount'] + (float) ($data['withholding_amount'] ?? 0), 3);
            if ($sum <= 0) {
                throw ValidationException::withMessages(['amount' => __('crm.invoices.payment_zero')]);
            }
            if ($sum > $invoice->balance() + self::EPSILON) {
                throw ValidationException::withMessages(['amount' => __('crm.invoices.payment_too_high', ['max' => Money::format($invoice->balance(), $invoice->currency)])]);
            }
            $payment = $invoice->payments()->create($data + ['created_by' => $by->id]);
            $this->refresh($invoice);
            AuditLog::record('supplier_invoices.paid', $invoice, [], ['amount' => $data['amount'], 'withholding' => $data['withholding_amount'] ?? 0]);
            return $payment;
        });
    }

    public function deletePayment(SupplierPayment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $invoice = $payment->invoice;
            $payment->delete();
            $this->refresh($invoice);
            AuditLog::record('supplier_invoices.payment_deleted', $invoice, ['amount' => $payment->amount]);
        });
    }

    public function delete(SupplierInvoice $invoice): void
    {
        if ($invoice->payments()->exists()) {
            throw ValidationException::withMessages(['status' => __('crm.supplier_invoices.has_payments')]);
        }
        $path = $invoice->file_path;
        $invoice->delete();
        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }
        AuditLog::record('supplier_invoices.deleted', null, ['id' => $invoice->id, 'reference' => $invoice->reference]);
    }

    public function refresh(SupplierInvoice $invoice): void
    {
        $invoice->refresh();
        $paid = round((float) $invoice->payments()->sum('amount'), 3);
        $withheld = round((float) $invoice->payments()->sum('withholding_amount'), 3);
        $settled = $paid + $withheld;
        $status = match (true) {
            $settled + self::EPSILON >= (float) $invoice->total => 'paid',
            $settled > 0 => 'partial',
            default => 'to_pay',
        };
        $invoice->forceFill([
            'paid_total' => $paid, 'withholding_total' => $withheld, 'status' => $status,
            'paid_at' => $status === 'paid' ? ($invoice->paid_at ?? now()) : null,
        ])->save();
    }
}

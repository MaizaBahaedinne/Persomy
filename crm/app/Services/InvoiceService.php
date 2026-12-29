<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\NumberSequence;
use App\Models\Payment;
use App\Models\Quote;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Factures, acomptes et avoirs : calcul, émission (numéro continu, PDF archivé), paiements et soldes.
 * Règles : spécification § 5 (numérotation, cycle de vie, montants, paiements).
 */
class InvoiceService
{
    private const EPSILON = 0.0005;

    public function __construct(private readonly PdfRenderer $pdf)
    {
    }

    /** Remplace les lignes d'un brouillon et recalcule montants, acomptes déduits et timbre. @param list<array<string,mixed>> $lines */
    public function saveLines(Invoice $invoice, array $lines): void
    {
        $this->assertDraft($invoice);
        $prepared = LineBuilder::prepare($lines);
        DB::transaction(function () use ($invoice, $prepared): void {
            $totals = $this->totals($invoice, $prepared);
            LineBuilder::store($invoice, $prepared, $totals);
            $this->applyTotals($invoice, $totals);
        });
    }

    /** Brouillon de facture depuis un devis accepté : facture finale (acomptes émis déduits) ou acompte en %. */
    public function fromQuote(Quote $quote, User $by, ?float $depositPercent = null): Invoice
    {
        if ($quote->status !== 'accepted') {
            throw ValidationException::withMessages(['status' => __('crm.invoices.quote_not_accepted')]);
        }
        return DB::transaction(function () use ($quote, $by, $depositPercent): Invoice {
            $invoice = Invoice::query()->create([
                'type' => $depositPercent !== null ? 'deposit' : 'invoice',
                'company_id' => $quote->company_id, 'contact_id' => $quote->contact_id, 'quote_id' => $quote->id,
                'title' => $quote->title, 'locale' => $quote->locale, 'currency' => $quote->currency,
                'issue_date' => today(), 'discount_percent' => $depositPercent !== null ? 0 : $quote->discount_percent,
                'notes' => null, 'terms' => $quote->terms, 'created_by' => $by->id, 'status' => 'draft',
            ]);
            if ($depositPercent !== null) {
                $lines = $this->depositLines($quote, $depositPercent);
            } else {
                $invoice->deductions = $this->deductionsFor($quote);
                $invoice->save();
                $lines = $quote->lines->map(fn ($l) => $l->only($l->getFillable()))->all();
            }
            $this->saveLines($invoice, $lines);
            AuditLog::record('invoices.created_from_quote', $invoice, [], ['quote' => $quote->id, 'deposit' => $depositPercent]);
            return $invoice;
        });
    }

    /** Brouillon d'avoir reprenant la facture (à ajuster avant émission pour un avoir partiel). */
    public function creditNote(Invoice $invoice, User $by): Invoice
    {
        if ($invoice->isCreditNote() || $invoice->isDraft()) {
            throw ValidationException::withMessages(['status' => __('crm.invoices.wrong_status')]);
        }
        return DB::transaction(function () use ($invoice, $by): Invoice {
            $credit = Invoice::query()->create([
                'type' => 'credit_note', 'status' => 'draft', 'invoice_id' => $invoice->id, 'quote_id' => $invoice->quote_id,
                'company_id' => $invoice->company_id, 'contact_id' => $invoice->contact_id, 'title' => $invoice->title,
                'locale' => $invoice->locale, 'currency' => $invoice->currency, 'issue_date' => today(),
                'discount_percent' => $invoice->discount_percent, 'deductions' => $invoice->deductions, 'created_by' => $by->id,
            ]);
            $this->saveLines($credit, $invoice->lines->map(fn ($l) => $l->only($l->getFillable()))->all());
            return $credit;
        });
    }

    /** Émission : contrôles, numéro continu, montants et PDF figés. */
    public function issue(Invoice $invoice, User $by): void
    {
        $this->assertDraft($invoice);
        if (Setting::get('fiscal.validated') !== '1') {
            throw ValidationException::withMessages(['status' => __('crm.invoices.fiscal_not_validated')]);
        }
        if (!Setting::get('company.name') || !Setting::get('company.tax_id')) {
            throw ValidationException::withMessages(['status' => __('crm.invoices.company_incomplete')]);
        }
        if ($invoice->lines()->where('kind', 'item')->doesntExist() || (float) $invoice->total <= 0) {
            throw ValidationException::withMessages(['lines' => __('crm.invoices.empty_total')]);
        }
        if ($invoice->issue_date->gt(today())) {
            throw ValidationException::withMessages(['issue_date' => __('crm.invoices.future_date')]);
        }
        $sequence = $invoice->isCreditNote() ? 'credit_note' : 'invoice';
        $types = $invoice->isCreditNote() ? ['credit_note'] : ['invoice', 'deposit'];

        DB::transaction(function () use ($invoice, $by, $sequence, $types): void {
            // Chronologie : pas de date antérieure à la dernière pièce émise de la même série.
            $last = Invoice::query()->whereIn('type', $types)->whereNotNull('number')->lockForUpdate()->max('issue_date');
            if ($last !== null && $invoice->issue_date->lt(\Illuminate\Support\Carbon::parse($last))) {
                throw ValidationException::withMessages(['issue_date' => __('crm.invoices.date_before_last', ['date' => \Illuminate\Support\Carbon::parse($last)->format('d/m/Y')])]);
            }
            if ($invoice->isCreditNote()) {
                $original = Invoice::query()->lockForUpdate()->findOrFail($invoice->invoice_id);
                $available = round((float) $original->total - (float) $original->credited_total, 3);
                if ((float) $invoice->total > $available + self::EPSILON) {
                    throw ValidationException::withMessages(['lines' => __('crm.invoices.credit_too_high', ['max' => \App\Support\Money::format($available, $invoice->currency)])]);
                }
            }
            $this->applyTotals($invoice, $this->totals($invoice, LineBuilder::prepare($invoice->lines->map(fn ($l) => $l->only($l->getFillable()))->all())));
            $invoice->forceFill([
                'number' => NumberSequence::next($sequence, (int) $invoice->issue_date->format('Y')),
                'status' => 'issued', 'issued_at' => now(), 'issued_by' => $by->id,
                'due_date' => $invoice->isCreditNote() ? null : ($invoice->due_date ?? $invoice->issue_date->copy()->addDays($this->termsDays($invoice))),
            ])->save();

            $binary = $this->pdf->invoice($invoice->fresh());
            $path = 'invoices/' . $invoice->issue_date->format('Y') . '/' . $invoice->number . '.pdf';
            Storage::disk('local')->put($path, $binary);
            $invoice->forceFill(['pdf_path' => $path, 'pdf_sha256' => hash('sha256', $binary)])->save();

            if ($invoice->isCreditNote()) {
                $this->refresh($original);
            }
            AuditLog::record('invoices.issued', $invoice, [], ['number' => $invoice->number, 'grand_total' => (string) $invoice->grand_total]);
        });
    }

    /** @param array<string,mixed> $data date, mode, montant, retenue… */
    public function addPayment(Invoice $invoice, array $data, User $by): Payment
    {
        if ($invoice->isCreditNote() || !in_array($invoice->status, ['issued', 'partial'], true)) {
            throw ValidationException::withMessages(['amount' => __('crm.invoices.wrong_status')]);
        }
        return DB::transaction(function () use ($invoice, $data, $by): Payment {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $sum = round((float) $data['amount'] + (float) ($data['withholding_amount'] ?? 0), 3);
            if ($sum <= 0) {
                throw ValidationException::withMessages(['amount' => __('crm.invoices.payment_zero')]);
            }
            if ($sum > $invoice->balance() + self::EPSILON) {
                throw ValidationException::withMessages(['amount' => __('crm.invoices.payment_too_high', ['max' => \App\Support\Money::format($invoice->balance(), $invoice->currency)])]);
            }
            $payment = $invoice->payments()->create($data + ['created_by' => $by->id]);
            $this->refresh($invoice);
            return $payment;
        });
    }

    public function deletePayment(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $invoice = $payment->invoice;
            $payment->delete();
            $this->refresh($invoice);
        });
    }

    /** Retenue proposée : taux du paramètre × TTC, si le client y est soumis (montant modifiable à la saisie). */
    public function suggestedWithholding(Invoice $invoice): ?string
    {
        $rate = Setting::get('fiscal.withholding_rate');
        if ($rate === null || !$invoice->company?->withholding_tax || $invoice->currency !== Setting::get('company.currency', 'TND')) {
            return null;
        }
        return number_format(min($invoice->balance(), round((float) $invoice->total * (float) $rate / 100, 3)), 3, '.', '');
    }

    /** Recalcule encaissements, retenues, avoirs et statut d'une facture émise. */
    public function refresh(Invoice $invoice): void
    {
        $invoice->refresh();
        $paid = round((float) $invoice->payments()->sum('amount'), 3);
        $withheld = round((float) $invoice->payments()->sum('withholding_amount'), 3);
        $credited = round((float) $invoice->creditNotes()->whereNotNull('number')->sum('total'), 3);
        $settled = $paid + $withheld + $credited;
        $status = match (true) {
            $settled + self::EPSILON >= (float) $invoice->grand_total => $paid + $withheld > 0 ? 'paid' : 'credited',
            $settled > 0 => 'partial',
            default => 'issued',
        };
        $invoice->forceFill([
            'paid_total' => $paid, 'withholding_total' => $withheld, 'credited_total' => $credited, 'status' => $status,
            'paid_at' => $status === 'paid' ? ($invoice->paid_at ?? now()) : null,
        ])->save();
    }

    /** Bases HT des acomptes émis sur le devis, par taux. @return list<array{invoice_id:int,number:string,rate:string,base:string}> */
    public function deductionsFor(Quote $quote): array
    {
        $out = [];
        $deposits = Invoice::query()->where('quote_id', $quote->id)->where('type', 'deposit')->whereNotNull('number')->orderBy('issue_date')->get();
        foreach ($deposits as $d) {
            foreach ($d->tax_breakdown ?? [] as $row) {
                $out[] = ['invoice_id' => $d->id, 'number' => $d->number, 'rate' => $row['rate'], 'base' => $row['base']];
            }
        }
        return $out;
    }

    /** Une ligne d'acompte par taux de TVA du devis. @return list<array<string,mixed>> */
    private function depositLines(Quote $quote, float $percent): array
    {
        if ($percent <= 0 || $percent >= 100) {
            throw ValidationException::withMessages(['percent' => __('crm.invoices.deposit_percent')]);
        }
        $rates = \App\Models\TaxRate::query()->get();
        $lines = [];
        foreach ($quote->tax_breakdown ?? [] as $row) {
            $rate = $rates->first(fn ($r) => abs((float) $r->rate - (float) $row['rate']) < 0.0005);
            $label = trans('documents.deposit_line', ['pct' => rtrim(rtrim(number_format($percent, 2, ',', ''), '0'), ','), 'ref' => $quote->reference()], $quote->locale);
            if (count($quote->tax_breakdown) > 1) {
                $label .= ' — ' . trans('documents.vat', [], $quote->locale) . ' ' . rtrim(rtrim($row['rate'], '0'), '.') . ' %';
            }
            $lines[] = [
                'kind' => 'item', 'description' => $label, 'quantity' => '1', 'unit' => null,
                'unit_price' => number_format(round((float) $row['base'] * $percent / 100, 3), 3, '.', ''),
                'discount_percent' => '0', 'tax_rate_id' => $rate?->id, 'tax_rate' => $row['rate'], 'unit_cost' => null,
            ];
        }
        return $lines;
    }

    /** @param list<array<string,mixed>> $prepared @return array<string,mixed> */
    private function totals(Invoice $invoice, array $prepared): array
    {
        $totals = DocumentCalculator::compute($prepared, (string) $invoice->discount_percent, $invoice->currency, $invoice->deductions ?? []);
        $totals['stamp'] = $this->stamp($invoice);
        return $totals;
    }

    /** @param array<string,mixed> $totals */
    private function applyTotals(Invoice $invoice, array $totals): void
    {
        $invoice->forceFill([
            'subtotal' => $totals['subtotal'], 'discount_total' => $totals['discount_total'], 'deposit_total' => $totals['deposit_total'],
            'net_total' => $totals['net_total'], 'tax_total' => $totals['tax_total'], 'total' => $totals['total'],
            'stamp_amount' => $totals['stamp'], 'grand_total' => number_format((float) $totals['total'] + (float) $totals['stamp'], 3, '.', ''),
            'tax_breakdown' => $totals['tax_breakdown'],
        ])->save();
    }

    /** Droit de timbre : factures et acomptes en devise de base, si activé dans les paramètres ; jamais sur un avoir. */
    private function stamp(Invoice $invoice): string
    {
        if ($invoice->isCreditNote() || Setting::get('fiscal.stamp_enabled') !== '1' || $invoice->currency !== Setting::get('company.currency', 'TND')) {
            return '0';
        }
        return (string) (Setting::get('fiscal.stamp_amount') ?? '0');
    }

    private function termsDays(Invoice $invoice): int
    {
        return $invoice->company?->payment_terms_days ?? (int) Setting::get('documents.payment_terms_days', '30');
    }

    private function assertDraft(Invoice $invoice): void
    {
        if (!$invoice->isDraft()) {
            throw ValidationException::withMessages(['status' => __('crm.invoices.not_editable')]);
        }
    }
}

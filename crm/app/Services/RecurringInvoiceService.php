<?php

namespace App\Services;

use App\Mail\RecurringDraftsMail;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\RecurringInvoice;
use App\Models\User;
use App\Support\Mailer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Factures périodiques (spécification § 5) : à chaque échéance, une facture **brouillon** est créée depuis le
 * modèle et la Finance est prévenue ; rien n'est émis ni envoyé au client sans validation.
 */
class RecurringInvoiceService
{
    /** Garde-fou : nombre maximal d'échéances rattrapées en une fois pour un même modèle. */
    private const CATCH_UP_LIMIT = 24;

    public function __construct(private readonly InvoiceService $invoices)
    {
    }

    /** Crée les brouillons de toutes les échéances arrivées (y compris celles manquées). @return list<Invoice> */
    public function generateDue(): array
    {
        $created = [];
        RecurringInvoice::query()->where('is_active', true)->whereDate('next_date', '<=', today())->orderBy('id')
            ->each(function (RecurringInvoice $model) use (&$created): void {
                for ($i = 0; $i < self::CATCH_UP_LIMIT && $model->is_active && $model->next_date->lte(today()); $i++) {
                    $created[] = $this->generate($model);
                }
            });
        if ($created !== []) {
            $this->notifyFinance($created);
        }
        return $created;
    }

    /** Brouillon de la prochaine échéance du modèle (planificateur, ou bouton « créer maintenant »). */
    public function generate(RecurringInvoice $model, ?User $by = null): Invoice
    {
        if (!$model->is_active) {
            throw ValidationException::withMessages(['status' => __('crm.recurring.inactive')]);
        }
        return DB::transaction(function () use ($model, $by): Invoice {
            $model->refresh();
            $n = $model->occurrences;
            $fill = $this->placeholders($model, $n);
            $invoice = Invoice::query()->create([
                'type' => 'invoice', 'status' => 'draft', 'recurring_invoice_id' => $model->id,
                'company_id' => $model->company_id, 'contact_id' => $model->contact_id,
                'title' => $model->title !== null ? strtr($model->title, $fill) : null,
                'locale' => $model->locale, 'currency' => $model->currency, 'issue_date' => today(),
                'discount_percent' => $model->discount_percent, 'notes' => $model->notes !== null ? strtr($model->notes, $fill) : null,
                'terms' => $model->terms, 'internal_notes' => $model->internal_notes,
                'created_by' => $by?->id ?? $model->created_by,
            ]);
            $lines = array_map(fn (array $l) => ['description' => strtr((string) ($l['description'] ?? ''), $fill)] + $l, $model->lines ?? []);
            $this->invoices->saveLines($invoice, $lines);

            $model->occurrences = $n + 1;
            $model->next_date = $model->occurrenceDate($n + 1);
            if ($model->isFinished()) {
                $model->is_active = false;
            }
            $model->save();
            AuditLog::record('recurring.generated', $invoice, [], ['recurring' => $model->id, 'occurrence' => $n + 1]);
            return $invoice;
        });
    }

    /** Textes remplacés dans l'objet, les notes et les désignations : {period} (du … au …) et {month} (mois en toutes lettres). @return array<string,string> */
    public function placeholders(RecurringInvoice $model, int $n): array
    {
        [$from, $to] = $model->period($n);
        return [
            '{period}' => $from->format('d/m/Y') . ' – ' . $to->format('d/m/Y'),
            '{month}' => $from->copy()->locale($model->locale)->translatedFormat('F Y'),
        ];
    }

    /** E-mail à la Finance (si le SMTP est configuré) ; un échec d'envoi n'empêche pas la création des brouillons. @param list<Invoice> $created */
    private function notifyFinance(array $created): void
    {
        if (!Mailer::ready()) {
            return;
        }
        $users = User::query()->with('admin')->get()->filter(fn (User $u) => $u->canSignIn() && $u->email && $u->can('invoices.approve'));
        foreach ($users as $user) {
            try {
                Mail::to($user->email)->locale($user->locale ?? 'fr')->send(new RecurringDraftsMail(collect($created)->map->load('company')->all()));
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
}

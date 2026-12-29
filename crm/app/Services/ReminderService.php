<?php

namespace App\Services;

use App\Mail\ReminderMail;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Reminder;
use App\Models\Setting;
use App\Models\User;
use App\Support\Mailer;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Relances des factures en retard (spécification § 5) : scénario en jours après l'échéance (paramètre, par
 * défaut 7, 15, 30). Chaque relance est préparée puis envoyée après validation, ou automatiquement si l'option
 * est activée et le SMTP configuré.
 */
class ReminderService
{
    public function __construct(private readonly PdfRenderer $pdf)
    {
    }

    /** Jours de retard déclenchant chaque niveau, croissants. @return list<int> */
    public static function days(): array
    {
        $raw = (string) (Setting::get('reminders.days') ?? '7,15,30');
        $days = array_values(array_unique(array_filter(array_map('intval', preg_split('/[\s,;]+/', $raw) ?: []), fn ($d) => $d > 0)));
        sort($days);
        return $days;
    }

    /** Prépare les relances arrivées à échéance ; retire celles des factures réglées entre-temps. Renvoie le nombre de relances créées. */
    public function plan(): int
    {
        Reminder::query()->where('status', 'pending')->with('invoice')->get()
            ->each(fn (Reminder $r) => $r->invoice->isOverdue() ? null : $r->update(['status' => 'skipped']));

        $days = self::days();
        $created = 0;
        if ($days !== []) {
            Invoice::query()->whereIn('status', ['issued', 'partial'])->where('type', '!=', 'credit_note')
                ->whereNotNull('due_date')->whereDate('due_date', '<', today())->with('reminders')
                ->each(function (Invoice $invoice) use ($days, &$created): void {
                    if (!$invoice->isOverdue()) {
                        return;
                    }
                    $late = (int) $invoice->due_date->diffInDays(today());
                    $level = 0;
                    foreach ($days as $i => $d) {
                        if ($late >= $d) {
                            $level = $i + 1;
                        }
                    }
                    if ($level === 0 || (int) $invoice->reminders->max('level') >= $level) {
                        return;
                    }
                    // Une relance plus avancée remplace celle qui n'a pas été envoyée.
                    $invoice->reminders()->where('status', 'pending')->update(['status' => 'skipped']);
                    $invoice->reminders()->create(['level' => $level, 'due_on' => $invoice->due_date->copy()->addDays($days[$level - 1]), 'status' => 'pending']);
                    $created++;
                });
        }

        if (Setting::get('reminders.auto_send') === '1' && Mailer::ready()) {
            Reminder::query()->where('status', 'pending')->with('invoice.contact', 'invoice.company')->get()
                ->filter(fn (Reminder $r) => $r->recipientEmail() !== null)
                ->each(function (Reminder $r): void {
                    try {
                        $this->send($r, null);
                    } catch (\Throwable $e) {
                        report($e);
                    }
                });
        }
        return $created;
    }

    /** Envoi par e-mail : lettre de relance et facture en pièces jointes. */
    public function send(Reminder $reminder, ?User $by): void
    {
        $this->assertPending($reminder);
        if (!Mailer::ready()) {
            throw ValidationException::withMessages(['status' => __('crm.reminders.mail_not_ready')]);
        }
        $email = $reminder->recipientEmail();
        if ($email === null) {
            throw ValidationException::withMessages(['status' => __('crm.reminders.no_email')]);
        }
        $invoice = $reminder->invoice;
        Mail::to($email)->locale($invoice->locale)->send(new ReminderMail($reminder, $this->pdf->reminder($reminder), $this->invoicePdf($invoice)));
        $reminder->update(['status' => 'sent', 'channel' => 'email', 'recipient' => $email, 'sent_at' => now(), 'sent_by' => $by?->id]);
        AuditLog::record('reminders.sent', $invoice, [], ['level' => $reminder->level, 'to' => $email, 'auto' => $by === null]);
    }

    /** Relance faite hors du CRM (téléphone, courrier, e-mail personnel). */
    public function markDone(Reminder $reminder, User $by): void
    {
        $this->assertPending($reminder);
        $reminder->update(['status' => 'sent', 'channel' => 'manual', 'sent_at' => now(), 'sent_by' => $by->id]);
        AuditLog::record('reminders.done', $reminder->invoice, [], ['level' => $reminder->level]);
    }

    public function skip(Reminder $reminder, User $by): void
    {
        $this->assertPending($reminder);
        $reminder->update(['status' => 'skipped', 'sent_by' => $by->id]);
        AuditLog::record('reminders.skipped', $reminder->invoice, [], ['level' => $reminder->level]);
    }

    /** PDF archivé de la facture émise (jamais régénéré). */
    private function invoicePdf(Invoice $invoice): string
    {
        return $invoice->pdf_path && Storage::disk('local')->exists($invoice->pdf_path)
            ? Storage::disk('local')->get($invoice->pdf_path)
            : $this->pdf->invoice($invoice);
    }

    private function assertPending(Reminder $reminder): void
    {
        if ($reminder->status !== 'pending') {
            throw ValidationException::withMessages(['status' => __('crm.reminders.not_pending')]);
        }
    }
}

<?php

namespace Tests\Feature;

use App\Mail\RecurringDraftsMail;
use App\Mail\ReminderMail;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\RecurringInvoice;
use App\Models\Reminder;
use App\Models\Setting;
use App\Models\TaxRate;
use App\Services\RecurringInvoiceService;
use App\Services\ReminderService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class CrmBillingAutomationTest extends CrmTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();
    }

    private function rate(int $r): int
    {
        return TaxRate::query()->where('rate', $r)->value('id');
    }

    /** Facture émise de 119 TND TTC (+ timbre), échéance dans 30 jours. */
    private function issuedInvoice(Company $company, ?int $contactId = null): Invoice
    {
        Setting::put(['fiscal.validated' => '1', 'company.name' => 'Société test', 'company.tax_id' => '1234567A']);
        $this->post(route('invoices.store'), [
            'company_id' => $company->id, 'contact_id' => $contactId, 'locale' => 'fr', 'currency' => 'TND',
            'issue_date' => today()->toDateString(), 'due_date' => today()->addDays(30)->toDateString(), 'discount_percent' => '0',
            'lines' => [['kind' => 'item', 'description' => 'Maintenance', 'quantity' => '1', 'unit_price' => '100', 'tax_rate_id' => $this->rate(19)]],
        ])->assertRedirect();
        $invoice = Invoice::query()->latest('id')->firstOrFail();
        $this->post(route('invoices.issue', $invoice))->assertSessionHasNoErrors();
        return $invoice->fresh();
    }

    public function test_recurring_invoice_creates_drafts_on_schedule_without_drift(): void
    {
        $this->travelTo(Carbon::parse('2027-01-31 09:00'));
        $this->actingAsRole('finance');
        $company = Company::query()->create(['name' => 'Hébergé']);
        $this->post(route('recurring.store'), [
            'company_id' => $company->id, 'title' => 'Hébergement {month}', 'locale' => 'fr', 'currency' => 'TND',
            'frequency' => 'monthly', 'interval_count' => 1, 'interval_unit' => 'month', 'start_date' => '2027-01-31', 'max_occurrences' => 3,
            'discount_percent' => '0',
            'lines' => [['kind' => 'item', 'description' => 'Hébergement du {period}', 'quantity' => '1', 'unit_price' => '50', 'tax_rate_id' => $this->rate(19)]],
        ])->assertRedirect();
        $model = RecurringInvoice::query()->firstOrFail();

        $created = app(RecurringInvoiceService::class)->generateDue();
        $this->assertCount(1, $created);
        $draft = $created[0]->fresh('lines');
        $this->assertSame('draft', $draft->status);
        $this->assertNull($draft->number);
        $this->assertSame($model->id, $draft->recurring_invoice_id);
        $this->assertSame('Hébergement janvier 2027', $draft->title);
        $this->assertSame('Hébergement du 31/01/2027 – 27/02/2027', $draft->lines[0]->description);
        $this->assertSame('59.500', (string) $draft->total);
        $this->assertSame('2027-02-28', $model->fresh()->next_date->toDateString());
        $this->assertCount(0, app(RecurringInvoiceService::class)->generateDue(), 'rien de plus le même jour');
        Mail::assertSent(RecurringDraftsMail::class);

        // La Finance voit le brouillon à émettre dans la cloche.
        $this->get(route('dashboard'))->assertSee(trans_choice('crm.notifications.recurring_drafts', 1, ['n' => 1]));

        // Deux mois plus tard : les échéances manquées sont rattrapées, puis le modèle s'arrête au maximum (3).
        $this->travelTo(Carbon::parse('2027-04-02 09:00'));
        $this->assertCount(2, app(RecurringInvoiceService::class)->generateDue());
        $model->refresh();
        $this->assertSame(3, $model->occurrences);
        $this->assertFalse($model->is_active);
        // Ancrée sur le 31 : février tombe le 28, mars revient au 31.
        $this->assertSame('Hébergement du 31/03/2027 – 29/04/2027', Invoice::query()->latest('id')->first()->lines[0]->description);
        $this->post(route('recurring.toggle', $model))->assertSessionHasErrors('status');
    }

    public function test_recurring_pages_follow_permissions(): void
    {
        $this->actingAsRole('marketing');
        $this->get(route('recurring.index'))->assertForbidden();
        $this->get(route('reminders.index'))->assertForbidden();
        $this->get(route('exports.index'))->assertForbidden();

        $this->actingAsRole('finance');
        $this->get(route('recurring.index'))->assertOk();
        $this->get(route('recurring.create'))->assertOk()->assertSee('data-frequency', false);
    }

    public function test_reminders_follow_the_schedule_and_are_sent_with_the_invoice(): void
    {
        $this->actingAsRole('finance');
        $company = Company::query()->create(['name' => 'Retardataire', 'email' => 'compta@retard.tn']);
        $invoice = $this->issuedInvoice($company);
        $due = $invoice->due_date->copy();

        $this->travelTo($due->copy()->addDays(3));
        $this->assertSame(0, app(ReminderService::class)->plan(), 'pas avant 7 jours');

        $this->travelTo($due->copy()->addDays(8));
        $this->assertSame(1, app(ReminderService::class)->plan());
        $this->assertSame(0, app(ReminderService::class)->plan(), 'pas de doublon');
        $first = Reminder::query()->firstOrFail();
        $this->assertSame(1, $first->level);
        $this->get(route('reminders.index'))->assertOk()->assertSee($invoice->number)->assertSee('compta@retard.tn');
        $this->get(route('reminders.pdf', $first))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        // Non envoyée à temps : la relance du niveau atteint la remplace.
        $this->travelTo($due->copy()->addDays(31));
        $this->assertSame(1, app(ReminderService::class)->plan());
        $this->assertSame('skipped', $first->fresh()->status);
        $last = Reminder::query()->where('status', 'pending')->firstOrFail();
        $this->assertSame(3, $last->level);

        $this->post(route('reminders.send', $last))->assertSessionHasNoErrors();
        Mail::assertSent(ReminderMail::class, fn (ReminderMail $mail) => $mail->hasTo('compta@retard.tn') && count($mail->attachments()) === 2);
        $this->assertSame('sent', $last->fresh()->status);
        $this->assertSame('email', $last->fresh()->channel);
        $this->post(route('reminders.send', $last))->assertSessionHasErrors('status');
    }

    public function test_paid_invoice_reminders_are_dropped_and_manual_mode_without_smtp(): void
    {
        $this->actingAsRole('finance');
        $company = Company::query()->create(['name' => 'Sans e-mail']);
        $invoice = $this->issuedInvoice($company);
        $this->travelTo($invoice->due_date->copy()->addDays(10));
        app(ReminderService::class)->plan();
        $reminder = Reminder::query()->firstOrFail();

        // Sans adresse e-mail ni SMTP : on télécharge la lettre et on marque la relance comme faite.
        config(['mail.default' => 'log']);
        $this->get(route('reminders.index'))->assertSee(__('crm.reminders.mail_not_ready'));
        $this->post(route('reminders.send', $reminder))->assertSessionHasErrors('status');
        config(['mail.default' => 'array']);
        $this->post(route('reminders.send', $reminder))->assertSessionHasErrors('status'); // pas d'adresse

        // Payée entre-temps : la relance en attente disparaît.
        $this->post(route('invoices.payments.store', $invoice), ['paid_on' => today()->toDateString(), 'method' => 'transfer', 'amount' => (string) $invoice->grand_total]);
        $this->assertSame('paid', $invoice->fresh()->status);
        app(ReminderService::class)->plan();
        $this->assertSame('skipped', $reminder->fresh()->status);
        Mail::assertNothingSent();
    }

    public function test_accounting_exports_list_issued_documents_and_payments(): void
    {
        $this->actingAsRole('finance');
        $company = Company::query()->create(['name' => 'Compta; "SARL"', 'tax_id' => '7654321B']);
        $invoice = $this->issuedInvoice($company);
        $this->post(route('invoices.payments.store', $invoice), ['paid_on' => today()->toDateString(), 'method' => 'transfer', 'amount' => '100', 'withholding_amount' => '1,5', 'withholding_ref' => 'CERT-9']);
        $this->post(route('invoices.credit-note', $invoice));
        $credit = Invoice::query()->where('type', 'credit_note')->firstOrFail();
        $this->post(route('invoices.issue', $credit))->assertSessionHasNoErrors();
        // Un brouillon n'est jamais exporté.
        $this->post(route('invoices.store'), ['company_id' => $company->id, 'locale' => 'fr', 'currency' => 'TND', 'issue_date' => today()->toDateString(), 'discount_percent' => '0',
            'lines' => [['kind' => 'item', 'description' => 'Brouillon', 'quantity' => '1', 'unit_price' => '999', 'tax_rate_id' => $this->rate(19)]]]);

        $range = ['from' => today()->startOfMonth()->toDateString(), 'to' => today()->endOfMonth()->toDateString()];
        $csv = $this->get(route('exports.download', ['journal' => 'sales'] + $range))->assertOk()->streamedContent();
        $this->assertStringStartsWith("\u{FEFF}Date;Pièce;Type;", $csv);
        $this->assertStringContainsString($invoice->fresh()->number . ';Facture;"Compta; ""SARL""";7654321B;TND;19;100,000;19,000;1,000;120,000;', $csv);
        $this->assertStringContainsString($credit->fresh()->number . ';Avoir;"Compta; ""SARL""";7654321B;TND;19;-100,000;-19,000;0,000;-119,000;' . $invoice->fresh()->number, $csv);
        $this->assertStringNotContainsString('999', $csv);

        $pay = $this->get(route('exports.download', ['journal' => 'payments'] + $range))->assertOk()->streamedContent();
        $this->assertStringContainsString(';Virement;100,000;1,500;CERT-9;', $pay);
        $this->get(route('exports.download', ['journal' => 'other'] + $range))->assertNotFound();
    }
}

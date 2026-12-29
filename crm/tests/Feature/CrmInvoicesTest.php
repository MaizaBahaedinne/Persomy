<?php

namespace Tests\Feature;

use App\Models\ClientAccount;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Quote;
use App\Models\Setting;
use App\Models\TaxRate;
use Illuminate\Support\Facades\Storage;

class CrmInvoicesTest extends CrmTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function fiscalReady(): void
    {
        Setting::put(['fiscal.validated' => '1', 'company.name' => 'Société test', 'company.tax_id' => '1234567A']);
    }

    private function rate(int $r): int
    {
        return TaxRate::query()->where('rate', $r)->value('id');
    }

    /** @param list<array<string,mixed>> $lines */
    private function draft(Company $company, array $lines, array $extra = []): Invoice
    {
        $this->post(route('invoices.store'), $extra + [
            'company_id' => $company->id, 'locale' => 'fr', 'currency' => 'TND', 'issue_date' => today()->toDateString(),
            'discount_percent' => '0', 'lines' => $lines,
        ])->assertRedirect();
        return Invoice::query()->latest('id')->firstOrFail();
    }

    private function acceptedQuote(Company $company, array $lines, string $discount = '0'): Quote
    {
        $this->post(route('quotes.store'), [
            'company_id' => $company->id, 'locale' => 'fr', 'currency' => 'TND', 'issue_date' => today()->toDateString(),
            'valid_until' => today()->addMonth()->toDateString(), 'discount_percent' => $discount, 'lines' => $lines,
        ]);
        $quote = Quote::query()->latest('id')->firstOrFail();
        $this->post(route('quotes.finalize', $quote));
        $this->post(route('quotes.decide', $quote), ['decision' => 'accept']);
        $this->assertSame('accepted', $quote->fresh()->status);
        return $quote->fresh();
    }

    public function test_issue_is_blocked_until_fiscal_settings_are_validated(): void
    {
        $this->actingAsRole('finance');
        $invoice = $this->draft(Company::query()->create(['name' => 'Alpha']), [['kind' => 'item', 'description' => 'Site', 'quantity' => '1', 'unit_price' => '100', 'tax_rate_id' => $this->rate(19)]]);
        $this->post(route('invoices.issue', $invoice))->assertSessionHasErrors('status');
        $this->assertNull($invoice->fresh()->number);

        Setting::put(['fiscal.validated' => '1']);
        $this->post(route('invoices.issue', $invoice))->assertSessionHasErrors('status'); // matricule fiscal manquant
        $this->fiscalReady();
        $this->post(route('invoices.issue', $invoice))->assertSessionHasNoErrors();
        $this->assertNotNull($invoice->fresh()->number);
    }

    public function test_issue_numbers_freezes_and_archives_pdf_with_stamp(): void
    {
        $this->fiscalReady();
        $this->actingAsRole('finance');
        $company = Company::query()->create(['name' => 'Beta', 'payment_terms_days' => 15]);
        $invoice = $this->draft($company, [['kind' => 'item', 'description' => 'Site', 'quantity' => '2', 'unit_price' => '1 000,500', 'tax_rate_id' => $this->rate(19)]]);
        $this->assertSame('2001.000', (string) $invoice->net_total);
        $this->assertSame('380.190', (string) $invoice->tax_total);
        $this->assertSame('1.000', (string) $invoice->stamp_amount);
        $this->assertSame('2382.190', (string) $invoice->grand_total);
        $this->get(route('invoices.pdf', $invoice))->assertOk(); // aperçu du brouillon

        $this->post(route('invoices.issue', $invoice))->assertSessionHasNoErrors();
        $invoice->refresh();
        $year = today()->format('Y');
        $this->assertSame("FAC-{$year}-0001", $invoice->number);
        $this->assertSame('issued', $invoice->status);
        $this->assertSame(today()->addDays(15)->toDateString(), $invoice->due_date->toDateString());
        Storage::disk('local')->assertExists($invoice->pdf_path);
        $stored = Storage::disk('local')->get($invoice->pdf_path);
        $this->assertSame(hash('sha256', $stored), $invoice->pdf_sha256);
        $this->assertSame($stored, $this->get(route('invoices.pdf', $invoice))->assertOk()->getContent(), 'PDF archivé servi tel quel');

        $this->put(route('invoices.update', $invoice), ['locale' => 'fr', 'issue_date' => today()->toDateString(), 'lines' => []])->assertStatus(409);
        $this->delete(route('invoices.destroy', $invoice))->assertStatus(409);

        // Numérotation continue et chronologique
        $second = $this->draft($company, [['kind' => 'item', 'description' => 'Maintenance', 'quantity' => '1', 'unit_price' => '50']], ['issue_date' => today()->subDay()->toDateString()]);
        $this->post(route('invoices.issue', $second))->assertSessionHasErrors('issue_date');
        $second->update(['issue_date' => today()]);
        $this->post(route('invoices.issue', $second))->assertSessionHasNoErrors();
        $this->assertSame("FAC-{$year}-0002", $second->fresh()->number);
    }

    public function test_deposit_then_final_invoice_deducts_deposit_per_vat_rate(): void
    {
        $this->fiscalReady();
        $this->actingAsRole('admin');
        $company = Company::query()->create(['name' => 'Gamma']);
        $quote = $this->acceptedQuote($company, [
            ['kind' => 'item', 'description' => 'Développement', 'quantity' => '1', 'unit_price' => '10000', 'tax_rate_id' => $this->rate(19)],
            ['kind' => 'item', 'description' => 'Formation', 'quantity' => '1', 'unit_price' => '1000', 'tax_rate_id' => $this->rate(7)],
        ], '10');
        // HT après remise : 9 000 (19 %) + 900 (7 %)

        $this->post(route('quotes.invoice', $quote), ['kind' => 'deposit', 'percent' => '30'])->assertRedirect();
        $deposit = Invoice::query()->where('type', 'deposit')->firstOrFail();
        $this->assertCount(2, $deposit->lines);
        $this->assertSame('2970.000', (string) $deposit->net_total);        // 2 700 + 270
        $this->assertSame('531.900', (string) $deposit->tax_total);         // 513 + 18,9
        $this->post(route('invoices.issue', $deposit))->assertSessionHasNoErrors();

        $this->post(route('quotes.invoice', $quote), ['kind' => 'invoice'])->assertRedirect();
        $final = Invoice::query()->where('type', 'invoice')->firstOrFail();
        $this->assertSame('2970.000', (string) $final->deposit_total);
        $this->assertSame('6930.000', (string) $final->net_total);          // 9 900 − 2 970
        $this->assertSame('1241.100', (string) $final->tax_total);          // 6 300 × 19 % + 630 × 7 %
        $this->post(route('invoices.issue', $final))->assertSessionHasNoErrors();
        $this->assertSame(Invoice::query()->where('type', 'deposit')->value('number'), $final->fresh()->deductions[0]['number']);
        $this->get(route('quotes.show', $quote))->assertOk()->assertSee($final->fresh()->number);
    }

    public function test_payments_with_withholding_settle_the_invoice(): void
    {
        $this->fiscalReady();
        Setting::put(['fiscal.withholding_rate' => '1.5']);
        $this->actingAsRole('finance');
        $company = Company::query()->create(['name' => 'Delta', 'withholding_tax' => true]);
        $invoice = $this->draft($company, [['kind' => 'item', 'description' => 'Audit', 'quantity' => '1', 'unit_price' => '1000', 'tax_rate_id' => $this->rate(19)]]);
        $this->post(route('invoices.payments.store', $invoice), ['paid_on' => today()->toDateString(), 'method' => 'transfer', 'amount' => '10'])->assertSessionHasErrors('amount'); // brouillon
        $this->post(route('invoices.issue', $invoice));
        $invoice->refresh(); // 1 190,000 TTC + 1,000 timbre = 1 191,000

        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee('17.850'); // 1,5 % × 1 190,000
        $this->post(route('invoices.payments.store', $invoice), ['paid_on' => today()->toDateString(), 'method' => 'transfer', 'amount' => '1200'])->assertSessionHasErrors('amount');
        $this->post(route('invoices.payments.store', $invoice), ['paid_on' => today()->toDateString(), 'method' => 'transfer', 'amount' => '500'])->assertSessionHasNoErrors();
        $this->assertSame('partial', $invoice->fresh()->status);
        $this->post(route('invoices.payments.store', $invoice), ['paid_on' => today()->toDateString(), 'method' => 'cheque', 'amount' => '673,150', 'withholding_amount' => '17,850', 'withholding_ref' => 'RS-42'])->assertSessionHasNoErrors();
        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame(0.0, $invoice->balance());
        $this->assertSame('17.850', (string) $invoice->withholding_total);

        $this->delete(route('payments.destroy', $invoice->payments()->first()))->assertRedirect();
        $this->assertSame('partial', $invoice->fresh()->status);
    }

    public function test_credit_note_cancels_invoice_and_cannot_exceed_it(): void
    {
        $this->fiscalReady();
        $this->actingAsRole('admin');
        $company = Company::query()->create(['name' => 'Epsilon']);
        $invoice = $this->draft($company, [['kind' => 'item', 'description' => 'Licence', 'quantity' => '1', 'unit_price' => '500', 'tax_rate_id' => $this->rate(19)]]);
        $this->post(route('invoices.issue', $invoice));

        $this->post(route('invoices.credit-note', $invoice))->assertRedirect();
        $credit = Invoice::query()->where('type', 'credit_note')->firstOrFail();
        $this->assertSame('0.000', (string) $credit->stamp_amount);
        $this->assertSame('595.000', (string) $credit->grand_total);

        // Avoir supérieur à la facture : refusé
        $this->put(route('invoices.update', $credit), ['locale' => 'fr', 'issue_date' => today()->toDateString(), 'discount_percent' => '0', 'lines' => [
            ['kind' => 'item', 'description' => 'Licence', 'quantity' => '2', 'unit_price' => '500', 'tax_rate_id' => $this->rate(19)],
        ]])->assertRedirect();
        $this->post(route('invoices.issue', $credit))->assertSessionHasErrors('lines');

        $this->put(route('invoices.update', $credit), ['locale' => 'fr', 'issue_date' => today()->toDateString(), 'discount_percent' => '0', 'lines' => [
            ['kind' => 'item', 'description' => 'Licence', 'quantity' => '1', 'unit_price' => '500', 'tax_rate_id' => $this->rate(19)],
        ]])->assertRedirect();
        $this->post(route('invoices.issue', $credit))->assertSessionHasNoErrors();
        $this->assertSame('AV-' . today()->format('Y') . '-0001', $credit->fresh()->number);
        $invoice->refresh();
        $this->assertSame('595.000', (string) $invoice->credited_total);
        $this->assertSame(1.0, $invoice->balance(), 'reste le droit de timbre, non remboursable');
    }

    public function test_portal_shows_only_issued_invoices_of_the_client(): void
    {
        $this->fiscalReady();
        $this->actingAsRole('admin');
        $company = Company::query()->create(['name' => 'Zeta']);
        $other = Company::query()->create(['name' => 'Autre']);
        $contact = $company->contacts()->create(['last_name' => 'Client', 'email' => 'c@zeta.tn', 'locale' => 'fr']);
        $mine = $this->draft($company, [['kind' => 'item', 'description' => 'A', 'quantity' => '1', 'unit_price' => '100']]);
        $this->post(route('invoices.issue', $mine));
        $draft = $this->draft($company, [['kind' => 'item', 'description' => 'B', 'quantity' => '1', 'unit_price' => '100']]);
        $theirs = $this->draft($other, [['kind' => 'item', 'description' => 'C', 'quantity' => '1', 'unit_price' => '100']]);
        $this->post(route('invoices.issue', $theirs));
        $this->post(route('logout'));

        $account = ClientAccount::query()->create(['contact_id' => $contact->id, 'email' => 'c@zeta.tn', 'is_active' => true]);
        $this->actingAs($account, 'client');
        $this->get(route('portal.invoices'))->assertOk()->assertSee($mine->fresh()->number)->assertDontSee($theirs->fresh()->number);
        $this->get(route('portal.invoices.pdf', $mine))->assertOk();
        $this->get(route('portal.invoices.pdf', $draft))->assertNotFound();
        $this->get(route('portal.invoices.pdf', $theirs))->assertNotFound();
    }

    public function test_roles_on_invoices(): void
    {
        $this->actingAsRole('marketing');
        $this->get(route('invoices.index'))->assertForbidden();
        $this->actingAsRole('finance');
        $this->get(route('invoices.index'))->assertOk();
        $this->get(route('invoices.create'))->assertOk();
    }
}

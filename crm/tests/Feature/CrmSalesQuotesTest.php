<?php

namespace Tests\Feature;

use App\Models\ClientAccount;
use App\Models\Company;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Setting;
use App\Models\TaxRate;
use App\Models\Site\Service;
use App\Services\DocumentCalculator;
use App\Services\QuoteService;
use Illuminate\Support\Facades\DB;

class CrmSalesQuotesTest extends CrmTestCase
{
    private function vat19(): int
    {
        return TaxRate::query()->where('rate', 19)->value('id');
    }

    /** @return array<string,mixed> */
    private function payload(Company $company, array $lines, array $extra = []): array
    {
        return $extra + [
            'company_id' => $company->id, 'title' => 'Site vitrine', 'locale' => 'fr', 'currency' => 'TND',
            'issue_date' => '2027-01-10', 'valid_until' => now()->addMonth()->toDateString(), 'discount_percent' => '0',
            'lines' => $lines,
        ];
    }

    public function test_calculator_rounds_to_three_decimals_and_splits_vat_after_global_discount(): void
    {
        $t = DocumentCalculator::compute([
            ['kind' => 'section', 'quantity' => 0, 'unit_price' => 0, 'discount_percent' => 0, 'tax_rate' => 0],
            ['kind' => 'item', 'quantity' => '3', 'unit_price' => '333.3335', 'discount_percent' => '0', 'tax_rate' => '19'],
            ['kind' => 'item', 'quantity' => '1', 'unit_price' => '100', 'discount_percent' => '10', 'tax_rate' => '7', 'mention' => null],
        ], '10', 'TND');

        $this->assertNull($t['lines'][0]);
        $this->assertSame('1000.001', $t['lines'][1]);
        $this->assertSame('90.000', $t['lines'][2]);
        $this->assertSame('1090.001', $t['subtotal']);
        $this->assertSame('981.001', $t['net_total']);
        $this->assertSame('109.000', $t['discount_total']);
        // TVA : 900,001 × 19 % = 171,000 ; 81,000 × 7 % = 5,670
        $this->assertSame('176.670', $t['tax_total']);
        $this->assertSame('1157.671', $t['total']);
        $this->assertCount(2, $t['tax_breakdown']);
    }

    public function test_quote_lifecycle_numbering_at_send_and_versions(): void
    {
        $this->actingAsRole('admin');
        $company = Company::query()->create(['name' => 'Gamma']);

        $this->post(route('quotes.store'), $this->payload($company, [
            ['kind' => 'section', 'description' => 'Conception'],
            ['kind' => 'item', 'description' => 'Maquettes', 'quantity' => '2', 'unit_price' => '1 200,500', 'discount_percent' => '0', 'tax_rate_id' => $this->vat19()],
            ['kind' => 'item', 'description' => '', 'quantity' => '1', 'unit_price' => ''], // ligne vide ignorée
        ]))->assertRedirect();

        $quote = Quote::query()->firstOrFail();
        $this->assertSame('draft', $quote->status);
        $this->assertNull($quote->number);
        $this->assertCount(2, $quote->lines);
        $this->assertSame('2401.000', (string) $quote->net_total);
        $this->assertSame('2857.190', (string) $quote->total);

        $this->post(route('quotes.finalize', $quote))->assertRedirect();
        $quote->refresh();
        $this->assertSame('sent', $quote->status);
        $this->assertMatchesRegularExpression('/^DEV-2027-0001$/', $quote->number);
        $this->put(route('quotes.update', $quote), $this->payload($company, []))->assertStatus(409);

        $this->post(route('quotes.version', $quote))->assertRedirect();
        $v2 = Quote::query()->where('version', 2)->firstOrFail();
        $this->assertSame($quote->number, $v2->number);
        $this->assertSame('superseded', $quote->fresh()->status);
        $this->assertCount(2, $v2->lines);

        $this->post(route('quotes.finalize', $v2));
        $this->assertSame('sent', $v2->fresh()->status);
        $this->assertSame($quote->number . ' v2', $v2->fresh()->reference());
        $this->get(route('quotes.show', $v2))->assertOk()->assertSee('v2');
        $this->get(route('quotes.index'))->assertOk()->assertSee('Gamma');
    }

    public function test_quotes_above_threshold_need_approval(): void
    {
        Setting::put(['approval.quote_threshold' => '1000']);
        $company = Company::query()->create(['name' => 'Delta']);

        $author = $this->actingAsRole('marketing');
        $author->givePermissionTo('quotes.edit');
        $this->post(route('quotes.store'), $this->payload($company, [
            ['kind' => 'item', 'description' => 'Application', 'quantity' => '1', 'unit_price' => '5000', 'tax_rate_id' => $this->vat19()],
        ]))->assertRedirect();
        $quote = Quote::query()->firstOrFail();
        $this->post(route('quotes.finalize', $quote));
        $this->assertSame('pending', $quote->fresh()->status);
        $this->assertNull($quote->fresh()->number);
        $this->post(route('quotes.approve', $quote))->assertForbidden();

        $this->actingAsRole('admin');
        $this->post(route('quotes.reject', $quote), ['comment' => 'Revoir la remise'])->assertRedirect();
        $this->assertSame('draft', $quote->fresh()->status);

        $quote->update(['status' => 'pending']);
        $this->post(route('quotes.approve', $quote))->assertRedirect();
        $quote->refresh();
        $this->assertSame('sent', $quote->status);
        $this->assertNotNull($quote->number);
        $this->assertNotNull($quote->approved_by);
    }

    public function test_pdf_is_generated_in_each_language(): void
    {
        $this->actingAsRole('admin');
        $company = Company::query()->create(['name' => 'شركة الأمل']);
        foreach (['fr', 'en', 'ar'] as $locale) {
            $this->post(route('quotes.store'), $this->payload($company, [
                ['kind' => 'item', 'description' => 'تصميم موقع / Website', 'quantity' => '1', 'unit_price' => '1500', 'tax_rate_id' => $this->vat19()],
            ], ['locale' => $locale]));
            $quote = Quote::query()->latest('id')->firstOrFail();
            $res = $this->get(route('quotes.pdf', $quote))->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $res->getContent());
        }
    }

    public function test_client_accepts_quote_in_portal_and_cannot_see_others(): void
    {
        $this->actingAsRole('admin');
        $company = Company::query()->create(['name' => 'Omega']);
        $other = Company::query()->create(['name' => 'Autre']);
        $contact = $company->contacts()->create(['first_name' => 'Lina', 'last_name' => 'Trabelsi', 'email' => 'lina@omega.tn', 'locale' => 'fr']);
        foreach ([$company, $other] as $c) {
            $this->post(route('quotes.store'), $this->payload($c, [['kind' => 'item', 'description' => 'Audit', 'quantity' => '1', 'unit_price' => '800']]));
        }
        [$mine, $theirs] = Quote::query()->orderBy('id')->get()->all();
        $draft = $mine->replicate(['number']);
        $draft->save();
        $this->post(route('quotes.finalize', $mine));
        $this->post(route('quotes.finalize', $theirs));
        $this->post(route('logout'));

        $account = ClientAccount::query()->create(['contact_id' => $contact->id, 'email' => 'lina@omega.tn', 'is_active' => true]);
        $this->actingAs($account, 'client');
        $this->get(route('portal.home'))->assertOk()->assertSee(trans_choice('crm.portal.notif.quotes', 1, ['n' => 1]));
        $this->get(route('portal.quotes'))->assertOk()->assertSee($mine->fresh()->number)->assertDontSee($theirs->fresh()->number);
        $this->get(route('portal.quotes.show', $theirs))->assertNotFound();
        $this->get(route('portal.quotes.show', $draft))->assertNotFound();
        $this->get(route('portal.quotes.pdf', $mine))->assertOk();

        $this->post(route('portal.quotes.decide', $mine), ['decision' => 'accept', 'signer' => 'Lina Trabelsi, gérante'])->assertSessionHasErrors('agree');
        $this->post(route('portal.quotes.decide', $mine), ['decision' => 'accept', 'signer' => 'Lina Trabelsi, gérante', 'agree' => '1'])->assertRedirect();
        $mine->refresh();
        $this->assertSame('accepted', $mine->status);
        $this->assertStringContainsString('Lina Trabelsi', $mine->decided_by);
        $this->assertNotNull($mine->decided_ip);
        $this->post(route('portal.quotes.decide', $mine), ['decision' => 'refuse'])->assertSessionHasErrors('status');
    }

    public function test_expired_quotes_cannot_be_accepted(): void
    {
        $this->actingAsRole('admin');
        $company = Company::query()->create(['name' => 'Sigma']);
        $this->post(route('quotes.store'), $this->payload($company, [['kind' => 'item', 'description' => 'Audit', 'quantity' => '1', 'unit_price' => '800']], ['issue_date' => '2026-01-01', 'valid_until' => '2026-01-31']));
        $quote = Quote::query()->firstOrFail();
        $this->post(route('quotes.finalize', $quote));
        $this->post(route('quotes.decide', $quote), ['decision' => 'accept'])->assertSessionHasErrors('status');
        $this->assertSame(1, app(QuoteService::class)->expireOutdated());
        $this->assertSame('expired', $quote->fresh()->status);
    }

    public function test_catalogue_imports_site_services_and_fills_lines(): void
    {
        $sid = DB::connection('site')->table('services')->insertGetId(['slug' => 'web', 'sort_order' => 1, 'is_active' => 1]);
        DB::connection('site')->table('service_translations')->insert([
            ['service_id' => $sid, 'locale' => 'fr', 'title' => 'Création de sites', 'summary' => 'Sites rapides'],
            ['service_id' => $sid, 'locale' => 'ar', 'title' => 'إنشاء المواقع', 'summary' => 'مواقع سريعة'],
        ]);
        DB::connection('site')->table('services')->insert(['slug' => 'off', 'sort_order' => 2, 'is_active' => 0]);
        Service::flush();

        $this->actingAsRole('project-manager');
        $this->post(route('products.import-site'))->assertForbidden();
        $this->get(route('products.index'))->assertOk();

        $this->actingAsRole('finance');
        $this->post(route('products.import-site'))->assertSessionHas('status');
        $this->post(route('products.import-site'));
        $this->assertSame(1, Product::query()->count());
        $product = Product::query()->firstOrFail();
        $this->assertSame('إنشاء المواقع', $product->name('ar'));
        $this->assertSame('Création de sites', $product->name('en'), 'repli sur le français');

        $this->put(route('products.update', $product), ['type' => 'service', 'site_service_id' => $sid, 'unit' => 'flat', 'price' => '2 500,000', 'purchase_price' => '1000', 'is_active' => '1'])->assertRedirect();
        $this->assertSame('2500.000', (string) $product->fresh()->price);

        // Article choisi sans désignation ni prix (formulaire sans JavaScript) : repris du catalogue, dans la langue du devis.
        $company = Company::query()->create(['name' => 'Kappa']);
        $this->post(route('quotes.store'), $this->payload($company, [['kind' => 'item', 'product_id' => $product->id, 'description' => '', 'quantity' => '2', 'unit_price' => '']], ['locale' => 'ar']))->assertRedirect();
        $line = Quote::query()->firstOrFail()->lines->first();
        $this->assertStringStartsWith('إنشاء المواقع', $line->description);
        $this->assertSame('5000.000', (string) $line->line_total);
        $this->assertSame('1000.000', (string) $line->unit_cost);
        $this->get(route('quotes.show', Quote::query()->firstOrFail()))->assertOk()->assertSee(__('crm.quotes.margin'));
    }

    public function test_roles_on_quotes(): void
    {
        $this->actingAsRole('purchasing');
        $this->get(route('quotes.index'))->assertForbidden();
        $this->actingAsRole('project-manager');
        $this->get(route('quotes.index'))->assertOk();
        $this->get(route('quotes.create'))->assertForbidden();
    }
}

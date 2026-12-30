<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\HostedSite;
use App\Models\Product;
use App\Models\RecurringInvoice;
use App\Services\HostingSync;
use Illuminate\Support\Carbon;

class CrmHostingTest extends CrmTestCase
{
    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->file = tempnam(sys_get_temp_dir(), 'sites');
        config(['app.hosting_file' => $this->file]);
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
        parent::tearDown();
    }

    private function export(array $domains): void
    {
        file_put_contents($this->file, json_encode(array_map(fn ($d) => ['domain' => $d, 'adminEmail' => 'secret@example.test', 'ipAddress' => '192.0.2.1', 'admin' => 'admin', 'package' => 'Default', 'state' => 'Active'], $domains)));
    }

    private function subscription(Company $c, ?int $productId, bool $active = true): RecurringInvoice
    {
        return RecurringInvoice::query()->create([
            'company_id' => $c->id, 'title' => 'Hébergement', 'currency' => 'TND', 'lines' => [['kind' => 'item', 'product_id' => $productId, 'description' => 'Hébergement', 'quantity' => 1, 'unit' => 'year', 'unit_price' => 140]],
            'interval_count' => 12, 'interval_unit' => 'month', 'start_date' => today(), 'next_date' => today()->addYear(), 'is_active' => $active,
        ]);
    }

    public function test_sites_are_read_from_the_export_without_emails_and_certificates_checked(): void
    {
        $this->export(['client-a.tn', 'client-b.com', 'BAD DOMAIN', 'persomy.com']);
        $sync = app(HostingSync::class);
        $this->assertSame(['added' => 3, 'updated' => 0, 'missing' => 0], $sync->import());
        $this->assertSame(3, HostedSite::query()->count());
        $this->assertStringNotContainsString('secret@', json_encode(HostedSite::query()->get()->toArray()));

        $this->export(['client-a.tn', 'persomy.com']);
        $this->assertSame(1, $sync->import()['missing']);
        $this->assertNotNull(HostedSite::query()->where('domain', 'client-b.com')->value('missing_since'));

        $n = $sync->checkCertificates(fn ($d) => $d === 'client-a.tn'
            ? ['expires_at' => Carbon::now()->addDays(10), 'issuer' => "Let's Encrypt"]
            : ['expires_at' => Carbon::now()->addDays(80), 'issuer' => "Let's Encrypt"]);
        $this->assertSame(2, $n, 'les sites disparus ne sont pas vérifiés');
        $this->assertSame('warn', HostedSite::query()->where('domain', 'client-a.tn')->first()->sslState());
        $this->assertSame('ok', HostedSite::query()->where('domain', 'persomy.com')->first()->sslState());
    }

    public function test_billing_check_and_page(): void
    {
        $this->export(['client-a.tn', 'persomy.com']);
        app(HostingSync::class)->import();
        $c = Company::query()->create(['name' => 'Client A']);
        $heb = Product::query()->create(['type' => 'service', 'sku' => 'WEB-HEB', 'name_fr' => 'Hébergement', 'unit' => 'year', 'price' => 140, 'is_active' => true]);
        $sub = $this->subscription($c, $heb->id);
        $orphan = $this->subscription(Company::query()->create(['name' => 'Client B']), $heb->id);
        $this->subscription($c, null); // sans article d'hébergement : ignorée

        $this->actingAsRole('finance');
        $this->get(route('dashboard'))->assertSee(trans_choice('crm.notifications.hosting_billing', 2, ['n' => 2]));
        $page = $this->get(route('hosting.index'))->assertOk()->assertSee('client-a.tn')->assertSee(__('crm.hosting.orphans'));
        $this->assertStringContainsString(route('recurring.show', $orphan), $page->getContent());

        $a = HostedSite::query()->where('domain', 'client-a.tn')->first();
        $this->get(route('hosting.edit', $a))->assertOk();
        $this->put(route('hosting.update', $a), ['company_id' => $c->id, 'billing' => 'billed'])->assertSessionHasErrors('recurring_invoice_id');
        $this->put(route('hosting.update', $a), ['company_id' => $c->id, 'billing' => 'billed', 'recurring_invoice_id' => $sub->id])->assertRedirect(route('hosting.index'));
        $this->assertNull($a->fresh()->billingIssue());
        $p = HostedSite::query()->where('domain', 'persomy.com')->first();
        $this->put(route('hosting.update', $p), ['billing' => 'internal', 'recurring_invoice_id' => $sub->id]);
        $this->assertNull($p->fresh()->recurring_invoice_id, 'un site interne n’a pas de facture');

        $sub->update(['is_active' => false]);
        $this->assertSame('not_billed', $a->fresh()->billingIssue());
        $this->assertSame([$orphan->id], app(HostingSync::class)->orphanHostingSubscriptions()->pluck('id')->all());
    }

    public function test_access_and_missing_file(): void
    {
        $this->actingAsRole('marketing');
        $this->get(route('hosting.index'))->assertForbidden();
        $this->actingAsRole('admin');
        config(['app.hosting_file' => '/nope/sites.json']);
        $this->get(route('hosting.index'))->assertOk()->assertSee(__('crm.hosting.file_missing'));
        $this->post(route('hosting.sync'))->assertSessionHasErrors('hosting');
        $this->artisan('crm:hosting-sync')->assertFailed();
    }

    public function test_subdomains_are_grouped_under_their_domain(): void
    {
        $sites = new \Illuminate\Database\Eloquent\Collection(array_map(
            fn ($d) => (new HostedSite())->forceFill(['domain' => $d]),
            ['client.tn', 'crm.persomy.com', 'other.com', 'persomy.com', 'a.b.persomy.com', 'shop.other.org']
        ));
        $tree = array_map(fn ($g) => [$g['site']->domain, array_map(fn ($c) => $c->domain, $g['children'])], HostedSite::tree($sites));
        $this->assertSame([
            ['client.tn', []],
            ['other.com', []],
            ['persomy.com', ['crm.persomy.com', 'a.b.persomy.com']],
            ['shop.other.org', []],
        ], $tree);
    }

    public function test_child_domains_from_cyberpanel_are_attached_to_their_site(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'sites');
        file_put_contents($file, json_encode([
            ['domain' => 'persomy.com', 'admin' => 'admin', 'package' => 'Default', 'state' => 'Active'],
            ['domain' => 'crm.persomy.com', 'parent' => 'persomy.com'],
            ['domain' => 'autre-client.tn', 'parent' => 'persomy.com'],
        ]));
        $counts = app(HostingSync::class)->import($file);
        unlink($file);
        $this->assertSame(3, $counts['added']);
        $child = HostedSite::query()->where('domain', 'autre-client.tn')->first();
        $this->assertSame(['persomy.com', 'admin', 'Default', 'Active'], [$child->parent_domain, $child->panel_user, $child->package, $child->state]);

        $tree = HostedSite::tree(HostedSite::query()->orderBy('domain')->get());
        $this->assertCount(1, $tree);
        $this->assertSame(['autre-client.tn', 'crm.persomy.com'], array_map(fn ($c) => $c->domain, $tree[0]['children']));
    }

    public function test_statistics_and_filters(): void
    {
        $this->export(['client-a.tn', 'www.client-a.tn', 'persomy.com', 'gone.tn']);
        app(HostingSync::class)->import();
        $this->export(['client-a.tn', 'www.client-a.tn', 'persomy.com']);
        app(HostingSync::class)->import();
        HostedSite::query()->where('domain', 'persomy.com')->update(['billing' => 'internal', 'ssl_expires_at' => now()->addMonths(3)]);
        HostedSite::query()->where('domain', 'client-a.tn')->update(['ssl_expires_at' => now()->addDays(5)]);

        $this->actingAsRole('finance');
        $page = $this->get(route('hosting.index'))->assertOk();
        $stats = $page->viewData('stats');
        $this->assertSame([3, 1, 1, 0], [$stats['total'], $stats['subdomains'], $stats['missing'], $stats['clients']]);
        $this->assertSame(['ok' => 1, 'warn' => 1, 'expired' => 0, 'unknown' => 1], $stats['ssl']);
        $this->assertSame(['billed' => 0, 'internal' => 1, 'free' => 0, 'unclassified' => 2, 'not_billed' => 0], $stats['billing']);
        $page->assertSee(__('crm.hosting.stats.sites'));

        $this->get(route('hosting.index', ['f' => 'ssl_warn']))->assertOk()->assertSee('client-a.tn')->assertDontSee('href="https://persomy.com"', false)
            ->assertSee(__('crm.hosting.stats.filters.ssl_warn'));
        $this->get(route('hosting.index', ['f' => 'missing']))->assertSee('gone.tn')->assertDontSee('www.client-a.tn');
        $this->get(route('hosting.index', ['f' => 'nimporte']))->assertOk()->assertSee('gone.tn');
    }
}

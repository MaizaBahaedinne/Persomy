<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\RecurringCost;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\TaxRate;
use App\Services\RecurringCostService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CrmPurchasingTest extends CrmTestCase
{
    private function supplier(array $attrs = []): Supplier
    {
        return Supplier::query()->create($attrs + ['name' => 'Hébergeur SARL', 'currency' => 'TND', 'country' => 'TN', 'payment_terms_days' => 30, 'category' => 'hosting']);
    }

    private function orderPayload(Supplier $supplier, string $price, array $extra = []): array
    {
        return $extra + [
            'supplier_id' => $supplier->id, 'title' => 'Serveurs', 'locale' => 'fr', 'currency' => 'TND', 'issue_date' => today()->toDateString(),
            'discount_percent' => '0', 'lines' => [
                ['kind' => 'item', 'description' => 'Serveur dédié', 'quantity' => '2', 'unit' => 'unit', 'unit_price' => $price, 'tax_rate_id' => TaxRate::query()->where('rate', 19)->value('id')],
            ],
        ];
    }

    public function test_supplier_crud_and_access(): void
    {
        $this->actingAsRole('purchasing');
        $this->get(route('suppliers.create'))->assertOk();
        $this->post(route('suppliers.store'), ['name' => 'Licences SA', 'country' => 'tn', 'currency' => 'TND', 'category' => 'software', 'website' => 'http://insecure.example'])
            ->assertSessionHasErrors('website');
        $this->post(route('suppliers.store'), ['name' => 'Licences SA', 'country' => 'tn', 'currency' => 'TND', 'category' => 'software', 'withholding_tax' => '1', 'is_active' => '1'])->assertRedirect();
        $s = Supplier::query()->sole();
        $this->assertSame('TN', $s->country);
        $this->assertTrue($s->withholding_tax);
        $this->get(route('suppliers.index'))->assertOk()->assertSee('Licences SA');
        $this->get(route('suppliers.show', $s))->assertOk();

        // Marketing : aucun accès aux achats.
        $this->actingAsRole('marketing');
        $this->get(route('suppliers.index'))->assertForbidden();
        // Chef de projet : consultation seulement.
        $this->actingAsRole('project-manager');
        $this->get(route('suppliers.index'))->assertOk();
        $this->get(route('suppliers.create'))->assertForbidden();
        $this->get(route('supplier-invoices.index'))->assertForbidden();
    }

    public function test_purchase_order_approval_threshold_numbering_and_pdf(): void
    {
        Setting::put(['approval.purchase_threshold' => '1000']);
        $buyer = $this->actingAsRole('purchasing');
        $supplier = $this->supplier();

        // Sous le seuil : validée directement, numéro BC attribué.
        $this->post(route('purchase-orders.store'), $this->orderPayload($supplier, '100'))->assertRedirect();
        $small = PurchaseOrder::query()->latest('id')->first();
        $this->assertSame('200.000', $small->net_total);
        $this->assertSame('238.000', $small->total);
        $this->post(route('purchase-orders.finalize', $small))->assertRedirect();
        $small->refresh();
        $this->assertSame('approved', $small->status);
        $this->assertStringStartsWith('BC-' . today()->year . '-', $small->number);

        // Au-dessus du seuil : à valider, l'acheteur ne peut pas valider lui-même.
        $this->post(route('purchase-orders.store'), $this->orderPayload($supplier, '900'))->assertRedirect();
        $big = PurchaseOrder::query()->latest('id')->first();
        $this->post(route('purchase-orders.finalize', $big));
        $this->assertSame('pending', $big->fresh()->status);
        $this->assertNull($big->fresh()->number);
        $this->post(route('purchase-orders.approve', $big))->assertForbidden();

        // La finance refuse avec un motif, l'acheteur corrige, la finance valide.
        $this->actingAsRole('finance');
        $this->get(route('dashboard'))->assertSee(trans_choice('crm.notifications.purchases_pending', 1, ['n' => 1]));
        $this->post(route('purchase-orders.reject', $big), ['comment' => 'Trop cher'])->assertRedirect();
        $this->assertSame('draft', $big->fresh()->status);
        $this->actingAs($buyer)->withSession(['2fa.passed' => true]);
        $this->post(route('purchase-orders.finalize', $big));
        $this->actingAsRole('finance');
        $this->post(route('purchase-orders.approve', $big), ['comment' => 'OK'])->assertRedirect();
        $big->refresh();
        $this->assertSame('approved', $big->status);
        $this->assertNotSame($small->number, $big->number);

        $this->actingAs($buyer)->withSession(['2fa.passed' => true]);
        $this->get(route('purchase-orders.edit', $big))->assertRedirect(route('purchase-orders.show', $big));
        $this->post(route('purchase-orders.transition', $big), ['action' => 'sent']);
        $this->post(route('purchase-orders.transition', $big), ['action' => 'received']);
        $this->assertSame('received', $big->fresh()->status);
        $pdf = $this->get(route('purchase-orders.pdf', $big));
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_supplier_invoice_amounts_file_payments_and_withholding(): void
    {
        Storage::fake('local');
        $this->actingAsRole('finance');
        $supplier = $this->supplier(['withholding_tax' => true]);

        $this->post(route('supplier-invoices.store'), [
            'supplier_id' => $supplier->id, 'reference' => 'F-2026-118', 'label' => 'Hébergement', 'currency' => 'TND',
            'issue_date' => today()->subDays(40)->toDateString(), 'stamp_amount' => '1,000',
            'rows' => [['rate' => '19', 'base' => '1 000'], ['rate' => '7', 'base' => '200,5'], ['rate' => '', 'base' => '']],
            'file' => UploadedFile::fake()->create('facture.pdf', 120, 'application/pdf'),
        ])->assertRedirect();
        $inv = SupplierInvoice::query()->sole();
        $this->assertSame(['1200.500', '204.035', '1405.535'], [$inv->net_total, $inv->tax_total, $inv->total]);
        $this->assertSame(today()->subDays(10)->toDateString(), $inv->due_date->toDateString()); // + 30 jours du fournisseur
        $this->assertTrue($inv->isOverdue());
        Storage::disk('local')->assertExists($inv->file_path);
        $this->get(route('supplier-invoices.file', $inv))->assertOk();

        // Même n° chez le même fournisseur : refusé.
        $this->post(route('supplier-invoices.store'), ['supplier_id' => $supplier->id, 'reference' => 'F-2026-118', 'currency' => 'TND', 'issue_date' => today()->toDateString(), 'rows' => [['rate' => '19', 'base' => '10']]])
            ->assertSessionHasErrors('reference');

        // Règlement avec retenue, puis solde.
        $this->post(route('supplier-invoices.payments.store', $inv), ['paid_on' => today()->toDateString(), 'method' => 'transfer', 'amount' => '1000', 'withholding_amount' => '15,000', 'withholding_ref' => 'CERT-1']);
        $inv->refresh();
        $this->assertSame('partial', $inv->status);
        $this->assertEqualsWithDelta(390.535, $inv->balance(), 0.0001);
        $this->post(route('supplier-invoices.payments.store', $inv), ['paid_on' => today()->toDateString(), 'method' => 'transfer', 'amount' => '500'])->assertSessionHasErrors('amount');
        $this->post(route('supplier-invoices.payments.store', $inv), ['paid_on' => today()->toDateString(), 'method' => 'cheque', 'amount' => '390,535']);
        $this->assertSame('paid', $inv->fresh()->status);
        $this->get(route('supplier-invoices.edit', $inv))->assertRedirect(route('supplier-invoices.show', $inv));

        // Journaux comptables.
        $range = ['from' => today()->subMonths(2)->toDateString(), 'to' => today()->toDateString()];
        $csv = $this->get(route('exports.download', ['journal' => 'purchases'] + $range))->streamedContent();
        $this->assertStringContainsString('F-2026-118', $csv);
        $this->assertStringContainsString('1000,000', $csv);
        $csv = $this->get(route('exports.download', ['journal' => 'disbursements'] + $range))->streamedContent();
        $this->assertStringContainsString('CERT-1', $csv);
        $this->assertStringContainsString('15,000', $csv);

        // Les journaux d'achats exigent le droit sur les factures fournisseurs.
        $this->actingAsRole('marketing');
        $this->get(route('exports.download', ['journal' => 'purchases'] + $range))->assertForbidden();
    }

    public function test_recurring_cost_generates_invoices_to_check(): void
    {
        $this->travelTo(today()->setDate(2026, 1, 31));
        $user = $this->actingAsRole('purchasing');
        $supplier = $this->supplier(['payment_terms_days' => 10]);
        $this->post(route('recurring-costs.store'), [
            'supplier_id' => $supplier->id, 'label' => 'VPS', 'category' => 'hosting', 'currency' => 'TND', 'net_amount' => '100',
            'tax_rate' => '19', 'frequency' => 'monthly', 'start_date' => '2026-01-31', 'max_occurrences' => '2',
        ])->assertRedirect(route('recurring-costs.index'));
        $cost = RecurringCost::query()->sole();

        $this->travelTo(now()->setDate(2026, 3, 5));
        $created = app(RecurringCostService::class)->generateDue();
        $this->assertCount(2, $created); // 31/01 et 28/02, puis fin (2 échéances)
        $cost->refresh();
        $this->assertFalse($cost->is_active);
        $first = $created[0]->fresh();
        $this->assertSame(['draft', '119.000', '2026-02-10'], [$first->status, $first->total, $first->due_date->toDateString()]);
        $this->assertStringContainsString('31/01/2026', $first->label);
        $this->assertSame('2026-02-28', $created[1]->issue_date->toDateString());

        // « À vérifier » : ni due, ni payable, ni comptée, jusqu'à confirmation.
        $this->assertSame(0.0, $first->balance());
        $this->post(route('supplier-invoices.payments.store', $first), ['paid_on' => today()->toDateString(), 'method' => 'transfer', 'amount' => '10'])->assertSessionHasErrors('amount');
        $this->post(route('supplier-invoices.confirm', $first))->assertRedirect();
        $this->assertSame('to_pay', $first->fresh()->status);
    }

    public function test_costs_are_charged_to_projects(): void
    {
        $this->actingAsRole('admin');
        $company = Company::query()->create(['name' => 'Client']);
        $project = Project::query()->create(['code' => 'PRJ-T-9', 'name' => 'Site', 'company_id' => $company->id, 'status' => 'active', 'currency' => 'TND']);
        $supplier = $this->supplier();
        $this->post(route('purchase-orders.store'), $this->orderPayload($supplier, '150', ['project_id' => $project->id]));
        $order = PurchaseOrder::query()->sole();
        $this->post(route('purchase-orders.finalize', $order));
        $this->post(route('supplier-invoices.store'), ['supplier_id' => $supplier->id, 'project_id' => $project->id, 'reference' => 'X1', 'currency' => 'TND', 'issue_date' => today()->toDateString(), 'rows' => [['rate' => '19', 'base' => '80']]]);

        $figures = app(\App\Services\ProjectService::class)->figures($project);
        $this->assertSame(80.0, $figures['costs']);
        $this->assertSame(300.0, $figures['committed']);
        $this->assertSame(-80.0, $figures['margin']);
        $this->get(route('projects.show', ['project' => $project, 'tab' => 'overview']))->assertOk()->assertSee(__('crm.projects.costs'));
        $this->get(route('purchase-orders.index', ['q' => 'PRJ-T-9']))->assertOk()->assertSee($order->number);
    }
}

<?php

namespace App\Http\Controllers\Purchasing;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\Product;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\TaxRate;
use App\Services\PdfRenderer;
use App\Services\PurchaseOrderService;
use App\Support\LineInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function __construct(private readonly PurchaseOrderService $service)
    {
    }

    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), PurchaseOrder::STATUSES, true) ? $request->query('status') : null;
        $q = trim((string) $request->query('q', ''));
        $orders = PurchaseOrder::query()->with(['supplier:id,name', 'project:id,code,name'])
            ->when($status, fn ($w) => $w->where('status', $status))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('number', 'like', "%{$q}%")->orWhere('title', 'like', "%{$q}%")
                ->orWhereIn('supplier_id', Supplier::query()->where('name', 'like', "%{$q}%")->select('id'))
                ->orWhereIn('project_id', Project::query()->where('code', 'like', "%{$q}%")->select('id'))))
            ->latest('updated_at')->paginate(30)->withQueryString();
        return view('purchasing.orders.index', [
            'orders' => $orders, 'status' => $status, 'q' => $q,
            'pendingCount' => PurchaseOrder::query()->where('status', 'pending')->count(),
        ]);
    }

    public function create(Request $request): View
    {
        $supplier = Supplier::query()->find($request->integer('supplier'));
        $project = Project::query()->find($request->integer('project'));
        return view('purchasing.orders.form', $this->formData(new PurchaseOrder([
            'supplier_id' => $supplier?->id, 'project_id' => $project?->id, 'locale' => 'fr', 'status' => 'draft',
            'currency' => $supplier?->currency ?? \App\Models\Setting::get('company.currency', 'TND'),
            'issue_date' => today(), 'discount_percent' => 0,
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        [$data, $lines] = $this->validated($request);
        $order = DB::transaction(function () use ($data, $lines, $request): PurchaseOrder {
            $order = PurchaseOrder::query()->create($data + ['status' => 'draft', 'created_by' => $request->user()->id]);
            $this->service->saveLines($order, $lines);
            return $order;
        });
        return redirect()->route('purchase-orders.show', $order)->with('status', __('crm.saved'));
    }

    public function show(Request $request, PurchaseOrder $order): View
    {
        $order->load(['lines', 'supplier', 'project', 'creator.admin', 'approver.admin']);
        return view('purchasing.orders.show', [
            'order' => $order,
            'needsApproval' => $order->status === 'draft' && $this->service->needsApproval($order),
            'invoices' => $request->user()->can('supplier-invoices.edit') ? $order->invoices()->orderBy('issue_date')->get() : collect(),
        ]);
    }

    public function edit(PurchaseOrder $order): View|RedirectResponse
    {
        if (!$order->isDraft()) {
            return redirect()->route('purchase-orders.show', $order)->withErrors(['status' => __('crm.purchases.not_editable')]);
        }
        return view('purchasing.orders.form', $this->formData($order->load('lines')));
    }

    public function update(Request $request, PurchaseOrder $order): RedirectResponse
    {
        abort_unless($order->isDraft(), 409);
        [$data, $lines] = $this->validated($request);
        DB::transaction(function () use ($order, $data, $lines): void {
            $order->update($data);
            $this->service->saveLines($order, $lines);
        });
        return redirect()->route('purchase-orders.show', $order)->with('status', __('crm.saved'));
    }

    public function destroy(PurchaseOrder $order): RedirectResponse
    {
        abort_unless($order->isDraft() && $order->number === null, 409);
        $order->delete();
        return redirect()->route('purchase-orders.index')->with('status', __('crm.deleted'));
    }

    public function finalize(Request $request, PurchaseOrder $order): RedirectResponse
    {
        $result = $this->service->finalize($order, $request->user());
        return back()->with('status', __($result === 'pending' ? 'crm.purchases.submitted' : 'crm.purchases.approved'));
    }

    public function approve(Request $request, PurchaseOrder $order): RedirectResponse
    {
        $data = $request->validate(['comment' => ['nullable', 'string', 'max:500']]);
        $this->service->approve($order, $request->user(), $data['comment'] ?? null);
        return back()->with('status', __('crm.purchases.approved'));
    }

    public function reject(Request $request, PurchaseOrder $order): RedirectResponse
    {
        $data = $request->validate(['comment' => ['required', 'string', 'max:500']]);
        $this->service->reject($order, $request->user(), $data['comment']);
        return back()->with('status', __('crm.purchases.rejected'));
    }

    public function transition(Request $request, PurchaseOrder $order): RedirectResponse
    {
        $action = $request->validate(['action' => ['required', Rule::in(['sent', 'received', 'cancel'])]])['action'];
        match ($action) {
            'sent' => $this->service->markSent($order),
            'received' => $this->service->markReceived($order),
            'cancel' => $this->service->cancel($order),
        };
        return back()->with('status', __('crm.saved'));
    }

    public function pdf(PurchaseOrder $order, PdfRenderer $pdf): Response
    {
        $name = preg_replace('/[^A-Za-z0-9._-]/', '_', $order->number ?? 'bon-de-commande-' . $order->id) . '.pdf';
        return response($pdf->purchaseOrder($order), 200, [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="' . $name . '"', 'Cache-Control' => 'private, no-store',
        ]);
    }

    /** @return array<string,mixed> */
    private function formData(PurchaseOrder $order): array
    {
        $products = Product::query()->where('is_active', true)->with('taxRate')->get();
        return [
            'order' => $order,
            'suppliers' => Supplier::query()->where('is_active', true)->orWhere('id', $order->supplier_id)->orderBy('name')->get(['id', 'name', 'currency']),
            'projects' => Project::query()->whereIn('status', Project::OPEN)->orWhere('id', $order->project_id)->orderBy('code')->get(['id', 'code', 'name']),
            'currencies' => Currency::query()->where('is_active', true)->orderBy('code')->pluck('code'),
            'taxRates' => TaxRate::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'defaultTax' => TaxRate::query()->where('is_default', true)->value('id'),
            'products' => $products,
            // Prix d'achat du catalogue (le prix de vente n'a pas de sens sur une commande).
            'catalog' => $products->map(fn (Product $p) => [
                'id' => $p->id, 'name' => $p->name($order->locale), 'description' => $p->name($order->locale),
                'unit' => $p->unit, 'price' => (string) ($p->purchase_price ?? ''), 'tax' => $p->tax_rate_id,
            ])->values(),
            'units' => Product::UNITS,
        ];
    }

    /** @return array{0:array<string,mixed>,1:list<array<string,mixed>>} */
    private function validated(Request $request): array
    {
        LineInput::normalize($request);
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')],
            'project_id' => ['nullable', 'integer', Rule::exists('projects', 'id')],
            'title' => ['nullable', 'string', 'max:200'],
            'locale' => ['required', Rule::in(['fr', 'en', 'ar'])],
            'currency' => ['required', 'string', 'size:3', Rule::exists('currencies', 'code')->where('is_active', true)],
            'issue_date' => ['required', 'date'],
            'expected_on' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'terms' => ['nullable', 'string', 'max:5000'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
        ] + LineInput::rules(), [], LineInput::attributes());
        $lines = LineInput::extract($data);
        return [$data, $lines];
    }
}

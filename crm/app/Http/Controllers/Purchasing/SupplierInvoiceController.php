<?php

namespace App\Http\Controllers\Purchasing;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierPayment;
use App\Models\TaxRate;
use App\Services\SupplierInvoiceService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierInvoiceController extends Controller
{
    public const FILE_MIMES = 'pdf,jpg,jpeg,png,webp';

    public function __construct(private readonly SupplierInvoiceService $service)
    {
    }

    public function index(Request $request): View
    {
        $status = $request->query('status', 'open');
        $q = trim((string) $request->query('q', ''));
        $invoices = SupplierInvoice::query()->with(['supplier:id,name', 'project:id,code'])
            ->when($status === 'open', fn ($w) => $w->whereIn('status', ['draft', 'to_pay', 'partial']))
            ->when($status === 'overdue', fn ($w) => $w->whereIn('status', ['to_pay', 'partial'])->whereDate('due_date', '<', today()))
            ->when(in_array($status, SupplierInvoice::STATUSES, true), fn ($w) => $w->where('status', $status))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('reference', 'like', "%{$q}%")->orWhere('label', 'like', "%{$q}%")
                ->orWhereIn('supplier_id', Supplier::query()->where('name', 'like', "%{$q}%")->select('id'))))
            ->orderByRaw('due_date is null')->orderBy('due_date')->orderByDesc('id')
            ->paginate(30)->withQueryString();
        $open = SupplierInvoice::query()->whereIn('status', ['to_pay', 'partial'])->get();
        $base = Setting::get('company.currency', 'TND');
        return view('purchasing.invoices.index', [
            'invoices' => $invoices, 'status' => $status, 'q' => $q, 'base' => $base,
            'dueTotal' => $open->where('currency', $base)->sum(fn ($i) => $i->balance()),
            'overdueTotal' => $open->where('currency', $base)->filter->isOverdue()->sum(fn ($i) => $i->balance()),
            'draftCount' => SupplierInvoice::query()->where('status', 'draft')->count(),
        ]);
    }

    public function create(Request $request): View
    {
        $order = PurchaseOrder::query()->find($request->integer('order'));
        $supplier = Supplier::query()->find($request->integer('supplier') ?: $order?->supplier_id);
        $invoice = new SupplierInvoice([
            'supplier_id' => $supplier?->id, 'purchase_order_id' => $order?->id, 'project_id' => $order?->project_id,
            'category' => $supplier?->category, 'currency' => $order?->currency ?? $supplier?->currency ?? Setting::get('company.currency', 'TND'),
            'issue_date' => today(), 'label' => $order?->title, 'stamp_amount' => 0,
            'tax_breakdown' => $order ? collect($order->tax_breakdown ?? [])->map(fn ($r) => ['rate' => $r['rate'], 'base' => $r['base']])->all() : [],
        ]);
        return view('purchasing.invoices.form', $this->formData($invoice));
    }

    public function store(Request $request): RedirectResponse
    {
        $invoice = $this->service->save(null, $this->validated($request), $request->file('file'), $request->user());
        return redirect()->route('supplier-invoices.show', $invoice)->with('status', __('crm.saved'));
    }

    public function show(SupplierInvoice $invoice): View
    {
        $invoice->load(['supplier', 'order', 'project', 'recurringCost', 'payments.creator.admin']);
        return view('purchasing.invoices.show', ['invoice' => $invoice, 'methods' => SupplierPayment::METHODS]);
    }

    public function edit(SupplierInvoice $invoice): View|RedirectResponse
    {
        if ($invoice->payments()->exists()) {
            return redirect()->route('supplier-invoices.show', $invoice)->withErrors(['status' => __('crm.supplier_invoices.has_payments')]);
        }
        return view('purchasing.invoices.form', $this->formData($invoice));
    }

    public function update(Request $request, SupplierInvoice $invoice): RedirectResponse
    {
        $this->service->save($invoice, $this->validated($request, $invoice), $request->file('file'), $request->user());
        return redirect()->route('supplier-invoices.show', $invoice)->with('status', __('crm.saved'));
    }

    public function destroy(SupplierInvoice $invoice): RedirectResponse
    {
        $this->service->delete($invoice);
        return redirect()->route('supplier-invoices.index')->with('status', __('crm.deleted'));
    }

    public function confirm(SupplierInvoice $invoice): RedirectResponse
    {
        $this->service->confirm($invoice);
        return back()->with('status', __('crm.supplier_invoices.confirmed'));
    }

    public function file(SupplierInvoice $invoice): StreamedResponse
    {
        abort_unless($invoice->file_path && Storage::disk(SupplierInvoiceService::DISK)->exists($invoice->file_path), 404);
        $name = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($invoice->file_name ?: basename($invoice->file_path)));
        return Storage::disk(SupplierInvoiceService::DISK)->response($invoice->file_path, $name, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function storePayment(Request $request, SupplierInvoice $invoice): RedirectResponse
    {
        $request->merge(['amount' => Money::parse($request->input('amount')), 'withholding_amount' => Money::parse($request->input('withholding_amount'))]);
        $data = $request->validate([
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'method' => ['required', Rule::in(SupplierPayment::METHODS)],
            'amount' => ['required', 'decimal:0,3', 'min:0', 'max:999999999'],
            'withholding_amount' => ['nullable', 'decimal:0,3', 'min:0', 'max:999999999'],
            'withholding_ref' => ['nullable', 'string', 'max:80'],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $data['withholding_amount'] = $data['withholding_amount'] ?? 0;
        $this->service->addPayment($invoice, $data, $request->user());
        return back()->with('status', __('crm.invoices.payment_saved'));
    }

    public function destroyPayment(SupplierPayment $payment): RedirectResponse
    {
        $this->service->deletePayment($payment);
        return back()->with('status', __('crm.deleted'));
    }

    /** @return array<string,mixed> */
    private function formData(SupplierInvoice $invoice): array
    {
        $rows = old('rows', $invoice->tax_breakdown ?? []);
        $default = TaxRate::query()->where('is_default', true)->value('rate');
        while (count($rows) < 3) {
            $rows[] = ['rate' => $rows === [] ? $default : '', 'base' => ''];
        }
        return [
            'invoice' => $invoice, 'rows' => $rows,
            'suppliers' => Supplier::query()->where('is_active', true)->orWhere('id', $invoice->supplier_id)->orderBy('name')->get(['id', 'name']),
            'orders' => PurchaseOrder::query()->whereIn('status', ['approved', 'sent', 'received'])->orWhere('id', $invoice->purchase_order_id)->with('supplier:id,name')->latest('id')->limit(200)->get(),
            'projects' => Project::query()->orderByDesc('id')->limit(300)->get(['id', 'code', 'name']),
            'currencies' => Currency::query()->where('is_active', true)->orderBy('code')->pluck('code'),
            'rates' => TaxRate::query()->where('is_active', true)->orderBy('sort_order')->pluck('rate')->map(fn ($r) => rtrim(rtrim((string) $r, '0'), '.'))->unique()->values(),
        ];
    }

    /** @return array<string,mixed> */
    private function validated(Request $request, ?SupplierInvoice $invoice = null): array
    {
        $rows = [];
        foreach ((array) $request->input('rows', []) as $r) {
            if (is_array($r) && trim((string) ($r['base'] ?? '')) !== '') {
                $rows[] = ['rate' => Money::parse($r['rate'] ?? '0'), 'base' => Money::parse($r['base'])];
            }
        }
        $request->merge(['rows' => $rows, 'stamp_amount' => Money::parse($request->input('stamp_amount')) ?? 0]);
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')],
            'purchase_order_id' => ['nullable', 'integer', Rule::exists('purchase_orders', 'id')->where('supplier_id', $request->integer('supplier_id'))],
            'project_id' => ['nullable', 'integer', Rule::exists('projects', 'id')],
            'reference' => ['nullable', 'string', 'max:80', Rule::unique('supplier_invoices', 'reference')->where('supplier_id', $request->integer('supplier_id'))->ignore($invoice?->id)],
            'label' => ['nullable', 'string', 'max:200'],
            'category' => ['nullable', Rule::in(Supplier::CATEGORIES)],
            'issue_date' => ['required', 'date', 'before_or_equal:today'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'currency' => ['required', 'string', 'size:3', Rule::exists('currencies', 'code')],
            'rows' => ['required', 'array', 'min:1', 'max:10'],
            'rows.*.rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'rows.*.base' => ['required', 'decimal:0,3', 'min:0', 'max:999999999'],
            'stamp_amount' => ['nullable', 'decimal:0,3', 'min:0', 'max:9999'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'file' => ['nullable', 'file', 'mimes:' . self::FILE_MIMES, 'max:10240'],
        ], [], ['rows' => __('crm.supplier_invoices.amounts')]);
        unset($data['file']);
        if ($data['due_date'] ?? null) {
            // gardé tel quel
        } elseif ($terms = Supplier::query()->whereKey($data['supplier_id'])->value('payment_terms_days')) {
            $data['due_date'] = \Illuminate\Support\Carbon::parse($data['issue_date'])->addDays((int) $terms)->toDateString();
        }
        return $data;
    }
}

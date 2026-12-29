<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Currency;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Setting;
use App\Models\TaxRate;
use App\Services\InvoiceService;
use App\Services\PdfRenderer;
use App\Support\LineInput;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    public function __construct(private readonly InvoiceService $service)
    {
    }

    public function index(Request $request): View
    {
        $type = $request->query('type');
        $status = $request->query('status');
        $q = trim((string) $request->query('q', ''));
        $invoices = Invoice::query()->with('company')
            ->when(in_array($type, Invoice::TYPES, true), fn ($query) => $query->where('type', $type))
            ->when($status === 'overdue', fn ($query) => $query->whereIn('status', ['issued', 'partial'])->where('due_date', '<', today()->toDateString()))
            ->when($status === 'unpaid', fn ($query) => $query->whereIn('status', ['issued', 'partial'])->where('type', '!=', 'credit_note'))
            ->when(in_array($status, Invoice::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('number', 'like', "%{$q}%")->orWhere('title', 'like', "%{$q}%")
                ->orWhereIn('company_id', Company::query()->where('name', 'like', "%{$q}%")->select('id'))))
            ->orderByRaw('number is null desc')->orderByDesc('issue_date')->orderByDesc('id')
            ->paginate(30)->withQueryString();
        $unpaid = Invoice::query()->whereIn('status', ['issued', 'partial'])->where('type', '!=', 'credit_note')->get();
        return view('invoices.index', [
            'invoices' => $invoices, 'type' => $type, 'status' => $status, 'q' => $q,
            'outstanding' => $unpaid->groupBy('currency')->map(fn ($g) => $g->sum(fn (Invoice $i) => $i->balance())),
            'overdueCount' => $unpaid->filter(fn (Invoice $i) => $i->isOverdue())->count(),
        ]);
    }

    public function create(Request $request): View
    {
        $company = Company::query()->find($request->integer('company'));
        $invoice = new Invoice([
            'type' => 'invoice', 'company_id' => $company?->id, 'locale' => $company?->locale ?? 'fr',
            'currency' => $company?->currency ?? Setting::get('company.currency', 'TND'), 'issue_date' => today(), 'discount_percent' => 0, 'status' => 'draft',
        ]);
        return view('invoices.form', $this->formData($invoice));
    }

    public function store(Request $request): RedirectResponse
    {
        [$data, $lines] = $this->validated($request);
        $invoice = DB::transaction(function () use ($data, $lines, $request): Invoice {
            $invoice = Invoice::query()->create($data + ['type' => 'invoice', 'status' => 'draft', 'created_by' => $request->user()->id]);
            $this->service->saveLines($invoice, $lines);
            return $invoice;
        });
        return redirect()->route('invoices.show', $invoice)->with('status', __('crm.saved'));
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['lines', 'company', 'contact', 'quote', 'original', 'creditNotes', 'payments.creator.admin', 'creator.admin', 'issuer.admin', 'recurring', 'reminders']);
        return view('invoices.show', [
            'invoice' => $invoice,
            'methods' => Payment::METHODS,
            'suggestedWithholding' => $this->service->suggestedWithholding($invoice),
            'fiscalValidated' => Setting::get('fiscal.validated') === '1',
        ]);
    }

    public function edit(Invoice $invoice): View|RedirectResponse
    {
        if (!$invoice->isDraft()) {
            return redirect()->route('invoices.show', $invoice)->withErrors(['status' => __('crm.invoices.not_editable')]);
        }
        return view('invoices.form', $this->formData($invoice->load('lines')));
    }

    public function update(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_unless($invoice->isDraft(), 409);
        [$data, $lines] = $this->validated($request, $invoice);
        DB::transaction(function () use ($invoice, $data, $lines): void {
            $invoice->update($data);
            $this->service->saveLines($invoice, $lines);
        });
        return redirect()->route('invoices.show', $invoice)->with('status', __('crm.saved'));
    }

    public function destroy(Invoice $invoice): RedirectResponse
    {
        abort_unless($invoice->isDraft() && $invoice->number === null, 409);
        $invoice->delete();
        return redirect()->route('invoices.index')->with('status', __('crm.deleted'));
    }

    public function issue(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->service->issue($invoice, $request->user());
        return back()->with('status', __('crm.invoices.issued', ['number' => $invoice->fresh()->number]));
    }

    public function fromQuote(Request $request, Quote $quote): RedirectResponse
    {
        $request->merge(['percent' => Money::parse($request->input('percent'))]);
        $data = $request->validate(['kind' => ['required', Rule::in(['invoice', 'deposit'])], 'percent' => ['nullable', 'required_if:kind,deposit', 'numeric', 'gt:0', 'lt:100']]);
        $invoice = $this->service->fromQuote($quote, $request->user(), $data['kind'] === 'deposit' ? (float) $data['percent'] : null);
        return redirect()->route('invoices.show', $invoice)->with('status', __('crm.invoices.created_from_quote'));
    }

    public function creditNote(Request $request, Invoice $invoice): RedirectResponse
    {
        $credit = $this->service->creditNote($invoice, $request->user());
        return redirect()->route('invoices.edit', $credit)->with('status', __('crm.invoices.credit_created'));
    }

    public function storePayment(Request $request, Invoice $invoice): RedirectResponse
    {
        $request->merge(['amount' => Money::parse($request->input('amount')), 'withholding_amount' => Money::parse($request->input('withholding_amount'))]);
        $data = $request->validate([
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'method' => ['required', Rule::in(Payment::METHODS)],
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

    public function destroyPayment(Payment $payment): RedirectResponse
    {
        $this->service->deletePayment($payment);
        return back()->with('status', __('crm.invoices.payment_deleted'));
    }

    public function pdf(Invoice $invoice, PdfRenderer $pdf): Response
    {
        return self::pdfResponse($invoice, $pdf);
    }

    /** PDF archivé pour une pièce émise (jamais régénéré), aperçu avec filigrane pour un brouillon. */
    public static function pdfResponse(Invoice $invoice, PdfRenderer $pdf): Response
    {
        $binary = $invoice->pdf_path && Storage::disk('local')->exists($invoice->pdf_path)
            ? Storage::disk('local')->get($invoice->pdf_path)
            : $pdf->invoice($invoice);
        $name = preg_replace('/[^A-Za-z0-9._-]/', '_', $invoice->number ?? 'brouillon-' . $invoice->id) . '.pdf';
        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $name . '"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** @return array<string,mixed> */
    private function formData(Invoice $invoice): array
    {
        $products = Product::query()->where('is_active', true)->with('taxRate')->get();
        return [
            'invoice' => $invoice,
            'companies' => Company::query()->where('status', '!=', 'inactive')->orWhere('id', $invoice->company_id)->orderBy('name')->get(['id', 'name']),
            'contacts' => Contact::query()->with('company:id,name')->whereNotNull('company_id')->orderBy('last_name')->get()->groupBy(fn ($c) => $c->company?->name ?? ''),
            'currencies' => Currency::query()->where('is_active', true)->orderBy('code')->pluck('code'),
            'taxRates' => TaxRate::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'defaultTax' => TaxRate::query()->where('is_default', true)->value('id'),
            'products' => $products,
            'catalog' => $products->map(fn (Product $p) => [
                'id' => $p->id, 'name' => $p->name($invoice->locale), 'description' => trim($p->name($invoice->locale) . "\n" . $p->description($invoice->locale)),
                'unit' => $p->unit, 'price' => (string) $p->price, 'tax' => $p->tax_rate_id,
            ])->values(),
            'units' => Product::UNITS,
        ];
    }

    /** @return array{0:array<string,mixed>,1:list<array<string,mixed>>} */
    private function validated(Request $request, ?Invoice $invoice = null): array
    {
        LineInput::normalize($request);
        // Un avoir reste rattaché au client de sa facture.
        $locked = $invoice?->isCreditNote() ?? false;
        $data = $request->validate([
            'company_id' => $locked ? ['nullable'] : ['required', 'integer', Rule::exists('companies', 'id')],
            'contact_id' => ['nullable', 'integer', Rule::exists('contacts', 'id')->where('company_id', $locked ? $invoice->company_id : $request->integer('company_id'))],
            'title' => ['nullable', 'string', 'max:200'],
            'locale' => ['required', Rule::in(['fr', 'en', 'ar'])],
            'currency' => $locked ? ['nullable'] : ['required', 'string', 'size:3', Rule::exists('currencies', 'code')->where('is_active', true)],
            'issue_date' => ['required', 'date', 'before_or_equal:today'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'terms' => ['nullable', 'string', 'max:5000'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
        ] + LineInput::rules(), [], LineInput::attributes());
        $lines = LineInput::extract($data);
        if ($locked) {
            unset($data['company_id'], $data['currency']);
        }
        return [$data, $lines];
    }
}

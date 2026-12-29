<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Currency;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Setting;
use App\Models\TaxRate;
use App\Services\PdfRenderer;
use App\Services\QuoteService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class QuoteController extends Controller
{
    public function __construct(private readonly QuoteService $service)
    {
    }

    public function index(Request $request): View
    {
        $status = $request->query('status');
        $q = trim((string) $request->query('q', ''));
        $quotes = Quote::query()->with('company')
            ->when(in_array($status, Quote::STATUSES, true), fn ($query) => $query->where('status', $status), fn ($query) => $query->where('status', '!=', 'superseded'))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('number', 'like', "%{$q}%")->orWhere('title', 'like', "%{$q}%")
                ->orWhereIn('company_id', Company::query()->where('name', 'like', "%{$q}%")->select('id'))))
            ->latest('updated_at')->paginate(30)->withQueryString();
        return view('quotes.index', [
            'quotes' => $quotes, 'status' => $status, 'q' => $q,
            'pendingCount' => Quote::query()->where('status', 'pending')->count(),
        ]);
    }

    public function create(Request $request): View
    {
        $lead = $request->filled('lead') ? Lead::query()->find($request->integer('lead')) : null;
        $company = Company::query()->find($request->integer('company') ?: $lead?->company_id);
        $quote = new Quote([
            'company_id' => $company?->id, 'contact_id' => $lead?->contact_id, 'lead_id' => $lead?->id, 'title' => $lead?->title,
            'locale' => $company?->locale ?? 'fr', 'currency' => $company?->currency ?? Setting::get('company.currency', 'TND'),
            'issue_date' => now(), 'valid_until' => now()->addDays((int) Setting::get('documents.quote_validity_days', '30')),
            'discount_percent' => 0, 'status' => 'draft',
        ]);
        return view('quotes.form', $this->formData($quote));
    }

    public function store(Request $request): RedirectResponse
    {
        [$data, $lines] = $this->validated($request);
        $quote = DB::transaction(function () use ($data, $lines, $request): Quote {
            $quote = Quote::query()->create($data + ['status' => 'draft', 'created_by' => $request->user()->id]);
            $this->service->saveLines($quote, $lines);
            return $quote;
        });
        return redirect()->route('quotes.show', $quote)->with('status', __('crm.saved'));
    }

    public function show(Request $request, Quote $quote): View
    {
        $quote->load(['lines.product', 'company', 'contact', 'lead', 'creator.admin', 'approver.admin', 'previous']);
        return view('quotes.show', [
            'quote' => $quote,
            'needsApproval' => $quote->status === 'draft' && $this->service->needsApproval($quote),
            'versions' => $quote->number ? Quote::query()->where('number', $quote->number)->orderBy('version')->get(['id', 'version', 'status']) : collect(),
            'showMargin' => $request->user()->can('quotes.margins'),
        ]);
    }

    public function edit(Quote $quote): View|RedirectResponse
    {
        if (!$quote->isEditable()) {
            return redirect()->route('quotes.show', $quote)->withErrors(['status' => __('crm.quotes.not_editable')]);
        }
        return view('quotes.form', $this->formData($quote->load('lines')));
    }

    public function update(Request $request, Quote $quote): RedirectResponse
    {
        abort_unless($quote->isEditable(), 409);
        [$data, $lines] = $this->validated($request);
        DB::transaction(function () use ($quote, $data, $lines): void {
            $quote->update($data);
            $this->service->saveLines($quote, $lines);
        });
        return redirect()->route('quotes.show', $quote)->with('status', __('crm.saved'));
    }

    public function destroy(Quote $quote): RedirectResponse
    {
        abort_unless($quote->status === 'draft' && $quote->number === null, 409);
        $quote->delete();
        return redirect()->route('quotes.index')->with('status', __('crm.deleted'));
    }

    public function finalize(Request $request, Quote $quote): RedirectResponse
    {
        $result = $this->service->finalize($quote, $request->user());
        return back()->with('status', __($result === 'pending' ? 'crm.quotes.submitted' : 'crm.quotes.sent'));
    }

    public function approve(Request $request, Quote $quote): RedirectResponse
    {
        $data = $request->validate(['comment' => ['nullable', 'string', 'max:500']]);
        $this->service->approve($quote, $request->user(), $data['comment'] ?? null);
        return back()->with('status', __('crm.quotes.approved'));
    }

    public function reject(Request $request, Quote $quote): RedirectResponse
    {
        $data = $request->validate(['comment' => ['required', 'string', 'max:500']]);
        $this->service->reject($quote, $request->user(), $data['comment']);
        return back()->with('status', __('crm.quotes.rejected'));
    }

    /** Acceptation ou refus enregistré par l'équipe (accord reçu par e-mail, signé…). */
    public function decide(Request $request, Quote $quote): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', Rule::in(['accept', 'refuse'])], 'comment' => ['nullable', 'string', 'max:500']]);
        $this->service->decide($quote, $data['decision'] === 'accept', (string) $request->user()->name, $request->ip(), $data['comment'] ?? null);
        return back()->with('status', __('crm.saved'));
    }

    public function newVersion(Request $request, Quote $quote): RedirectResponse
    {
        $copy = $this->service->newVersion($quote, $request->user());
        return redirect()->route('quotes.edit', $copy)->with('status', __('crm.quotes.version_created', ['v' => $copy->version]));
    }

    public function duplicate(Request $request, Quote $quote): RedirectResponse
    {
        $copy = $this->service->duplicate($quote, $request->user());
        return redirect()->route('quotes.edit', $copy)->with('status', __('crm.quotes.duplicated'));
    }

    public function pdf(Quote $quote, PdfRenderer $pdf): Response
    {
        return $this->pdfResponse($pdf->quote($quote), $quote);
    }

    public static function pdfResponse(string $binary, Quote $quote): Response
    {
        $name = preg_replace('/[^A-Za-z0-9._-]/', '_', $quote->number ? $quote->reference() : 'devis-' . $quote->id) . '.pdf';
        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $name . '"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** @return array<string,mixed> */
    private function formData(Quote $quote): array
    {
        $products = Product::query()->where('is_active', true)->with('taxRate')->get();
        return [
            'quote' => $quote,
            'companies' => Company::query()->where('status', '!=', 'inactive')->orderBy('name')->get(['id', 'name', 'locale', 'currency']),
            'contacts' => \App\Models\Contact::query()->with('company:id,name')->whereNotNull('company_id')->orderBy('last_name')->get()->groupBy(fn ($c) => $c->company?->name ?? ''),
            'currencies' => Currency::query()->where('is_active', true)->orderBy('code')->pluck('code'),
            'taxRates' => TaxRate::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'defaultTax' => TaxRate::query()->where('is_default', true)->value('id'),
            'products' => $products,
            'catalog' => $products->map(fn (Product $p) => [
                'id' => $p->id, 'name' => $p->name($quote->locale), 'description' => trim($p->name($quote->locale) . "\n" . $p->description($quote->locale)),
                'unit' => $p->unit, 'price' => (string) $p->price, 'tax' => $p->tax_rate_id,
            ])->values(),
            'units' => Product::UNITS,
        ];
    }

    /** @return array{0:array<string,mixed>,1:list<array<string,mixed>>} */
    private function validated(Request $request): array
    {
        // Article choisi sans texte (saisie sans JavaScript) : désignation et prix repris du catalogue.
        $products = Product::query()->whereIn('id', array_filter(array_map(fn ($l) => is_array($l) ? (int) ($l['product_id'] ?? 0) : 0, (array) $request->input('lines', []))))->get()->keyBy('id');
        $locale = in_array($request->input('locale'), ['fr', 'en', 'ar'], true) ? $request->input('locale') : 'fr';
        $lines = [];
        foreach ((array) $request->input('lines', []) as $l) {
            if (!is_array($l)) {
                continue;
            }
            $p = $products->get((int) ($l['product_id'] ?? 0));
            if ($p && ($l['kind'] ?? 'item') === 'item') {
                if (trim((string) ($l['description'] ?? '')) === '') {
                    $l['description'] = trim($p->name($locale) . "\n" . $p->description($locale));
                }
                if (trim((string) ($l['unit_price'] ?? '')) === '') {
                    $l['unit_price'] = (string) $p->price;
                }
            }
            // Lignes sans désignation ignorées (lignes ajoutées puis non remplies).
            if (trim((string) ($l['description'] ?? '')) === '') {
                continue;
            }
            foreach (['quantity', 'unit_price', 'discount_percent'] as $f) {
                $l[$f] = Money::parse($l[$f] ?? null);
            }
            $lines[] = $l;
        }
        $request->merge(['lines' => $lines, 'discount_percent' => Money::parse($request->input('discount_percent'))]);
        $data = $request->validate([
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')],
            'contact_id' => ['nullable', 'integer', Rule::exists('contacts', 'id')->where('company_id', $request->integer('company_id'))],
            'lead_id' => ['nullable', 'integer', Rule::exists('leads', 'id')],
            'title' => ['nullable', 'string', 'max:200'],
            'locale' => ['required', Rule::in(['fr', 'en', 'ar'])],
            'currency' => ['required', 'string', 'size:3', Rule::exists('currencies', 'code')->where('is_active', true)],
            'issue_date' => ['required', 'date'],
            'valid_until' => ['required', 'date', 'after_or_equal:issue_date'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'terms' => ['nullable', 'string', 'max:5000'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
            'lines' => ['array', 'max:200'],
            'lines.*.kind' => ['required', Rule::in(['item', 'section'])],
            'lines.*.product_id' => ['nullable', 'integer', Rule::exists('products', 'id')],
            'lines.*.description' => ['required', 'string', 'max:5000'],
            'lines.*.quantity' => ['nullable', 'required_if:lines.*.kind,item', 'decimal:0,3', 'min:0', 'max:9999999'],
            'lines.*.unit' => ['nullable', Rule::in(Product::UNITS)],
            'lines.*.unit_price' => ['nullable', 'required_if:lines.*.kind,item', 'decimal:0,3', 'min:0', 'max:999999999'],
            'lines.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'lines.*.tax_rate_id' => ['nullable', 'integer', Rule::exists('tax_rates', 'id')],
        ], [], ['lines.*.description' => __('documents.description'), 'lines.*.quantity' => __('documents.quantity'), 'lines.*.unit_price' => __('documents.unit_price')]);
        if ($lines === []) {
            throw ValidationException::withMessages(['lines' => __('crm.quotes.no_lines')]);
        }
        $lines = $data['lines'];
        unset($data['lines']);
        $data['discount_percent'] = $data['discount_percent'] ?? 0;
        return [$data, $lines];
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Currency;
use App\Models\Product;
use App\Models\RecurringInvoice;
use App\Models\Setting;
use App\Models\TaxRate;
use App\Services\DocumentCalculator;
use App\Services\LineBuilder;
use App\Services\RecurringInvoiceService;
use App\Support\LineInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RecurringInvoiceController extends Controller
{
    public function __construct(private readonly RecurringInvoiceService $service)
    {
    }

    public function index(Request $request): View
    {
        $state = $request->query('state');
        $models = RecurringInvoice::query()->with('company:id,name')
            ->when($state === 'active', fn ($q) => $q->where('is_active', true))
            ->when($state === 'stopped', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('is_active')->orderBy('next_date')->paginate(30)->withQueryString();
        return view('recurring.index', ['models' => $models, 'state' => $state, 'estimates' => $models->getCollection()->mapWithKeys(fn ($r) => [$r->id => self::estimate($r)])]);
    }

    public function create(Request $request): View
    {
        $company = Company::query()->find($request->integer('company'));
        return view('recurring.form', $this->formData(new RecurringInvoice([
            'company_id' => $company?->id, 'locale' => $company?->locale ?? 'fr', 'currency' => $company?->currency ?? Setting::get('company.currency', 'TND'),
            'interval_count' => 1, 'interval_unit' => 'month', 'start_date' => today()->addDay(), 'discount_percent' => 0, 'lines' => [], 'is_active' => true,
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $model = RecurringInvoice::query()->create($data + ['next_date' => $data['start_date'], 'occurrences' => 0, 'is_active' => true, 'created_by' => $request->user()->id]);
        return redirect()->route('recurring.show', $model)->with('status', __('crm.saved'));
    }

    public function show(RecurringInvoice $recurring): View
    {
        $recurring->load(['company', 'contact', 'invoices']);
        return view('recurring.show', [
            'model' => $recurring,
            'estimate' => self::estimate($recurring),
            'preview' => $this->service->placeholders($recurring, $recurring->occurrences),
        ]);
    }

    public function edit(RecurringInvoice $recurring): View
    {
        return view('recurring.form', $this->formData($recurring));
    }

    public function update(Request $request, RecurringInvoice $recurring): RedirectResponse
    {
        $data = $this->validated($request, $recurring);
        if ($recurring->occurrences > 0) {
            unset($data['start_date']); // le calendrier déjà commencé reste ancré sur sa date de départ
        }
        $recurring->fill($data);
        $recurring->next_date = $recurring->occurrenceDate($recurring->occurrences);
        $recurring->save();
        return redirect()->route('recurring.show', $recurring)->with('status', __('crm.saved'));
    }

    public function destroy(RecurringInvoice $recurring): RedirectResponse
    {
        $recurring->delete(); // les factures déjà créées restent (lien remis à vide)
        return redirect()->route('recurring.index')->with('status', __('crm.deleted'));
    }

    public function toggle(Request $request, RecurringInvoice $recurring): RedirectResponse
    {
        if (!$recurring->is_active && $recurring->isFinished()) {
            return back()->withErrors(['status' => __('crm.recurring.finished')]);
        }
        $recurring->update(['is_active' => !$recurring->is_active]);
        AuditLog::record($recurring->is_active ? 'recurring.resumed' : 'recurring.paused', $recurring);
        return back()->with('status', __($recurring->is_active ? 'crm.recurring.resumed' : 'crm.recurring.paused'));
    }

    public function generate(Request $request, RecurringInvoice $recurring): RedirectResponse
    {
        $invoice = $this->service->generate($recurring, $request->user());
        return redirect()->route('invoices.show', $invoice)->with('status', __('crm.recurring.generated'));
    }

    /** Montant TTC d'une échéance, aux taux de TVA actuels. */
    public static function estimate(RecurringInvoice $model): ?string
    {
        if (empty($model->lines)) {
            return null;
        }
        $totals = DocumentCalculator::compute(LineBuilder::prepare($model->lines), (string) $model->discount_percent, $model->currency, []);
        return (string) $totals['total'];
    }

    /** @return array<string,mixed> */
    private function formData(RecurringInvoice $model): array
    {
        $products = Product::query()->where('is_active', true)->with('taxRate')->get();
        return [
            'model' => $model,
            'companies' => Company::query()->where('status', '!=', 'inactive')->orWhere('id', $model->company_id)->orderBy('name')->get(['id', 'name']),
            'contacts' => Contact::query()->with('company:id,name')->whereNotNull('company_id')->orderBy('last_name')->get()->groupBy(fn ($c) => $c->company?->name ?? ''),
            'currencies' => Currency::query()->where('is_active', true)->orderBy('code')->pluck('code'),
            'taxRates' => TaxRate::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'defaultTax' => TaxRate::query()->where('is_default', true)->value('id'),
            'catalog' => $products->map(fn (Product $p) => [
                'id' => $p->id, 'name' => $p->name($model->locale), 'description' => trim($p->name($model->locale) . "\n" . $p->description($model->locale)),
                'unit' => $p->unit, 'price' => (string) $p->price, 'tax' => $p->tax_rate_id,
            ])->values(),
            'products' => $products,
            'units' => Product::UNITS,
        ];
    }

    /** @return array<string,mixed> */
    private function validated(Request $request, ?RecurringInvoice $model = null): array
    {
        LineInput::normalize($request);
        $preset = $request->input('frequency');
        if (isset(RecurringInvoice::PRESETS[$preset])) {
            [$count, $unit] = RecurringInvoice::PRESETS[$preset];
            $request->merge(['interval_count' => $count, 'interval_unit' => $unit]);
        }
        $data = $request->validate([
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')],
            'contact_id' => ['nullable', 'integer', Rule::exists('contacts', 'id')->where('company_id', $request->integer('company_id'))],
            'title' => ['nullable', 'string', 'max:200'],
            'locale' => ['required', Rule::in(['fr', 'en', 'ar'])],
            'currency' => ['required', 'string', 'size:3', Rule::exists('currencies', 'code')->where('is_active', true)],
            'frequency' => ['required', Rule::in([...array_keys(RecurringInvoice::PRESETS), 'custom'])],
            'interval_count' => ['required', 'integer', 'min:1', 'max:365'],
            'interval_unit' => ['required', Rule::in(RecurringInvoice::UNITS)],
            'start_date' => [$model && $model->occurrences > 0 ? 'nullable' : 'required', 'date', $model ? 'nullable' : 'after_or_equal:today'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'max_occurrences' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'terms' => ['nullable', 'string', 'max:5000'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
        ] + LineInput::rules(), [], LineInput::attributes());
        $data['lines'] = array_map(fn (array $l) => array_intersect_key($l, array_flip(['kind', 'product_id', 'description', 'quantity', 'unit', 'unit_price', 'discount_percent', 'tax_rate_id'])), LineInput::extract($data));
        unset($data['frequency']);
        return array_filter($data, fn ($v, $k) => $k !== 'start_date' || $v !== null, ARRAY_FILTER_USE_BOTH);
    }
}

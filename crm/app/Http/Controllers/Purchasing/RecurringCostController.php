<?php

namespace App\Http\Controllers\Purchasing;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Currency;
use App\Models\Project;
use App\Models\RecurringCost;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\TaxRate;
use App\Services\RecurringCostService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RecurringCostController extends Controller
{
    public function index(): View
    {
        $costs = RecurringCost::query()->with(['supplier:id,name', 'project:id,code'])->orderByDesc('is_active')->orderBy('next_date')->get();
        $base = Setting::get('company.currency', 'TND');
        return view('purchasing.costs.index', [
            'costs' => $costs, 'base' => $base,
            'monthly' => $costs->where('is_active', true)->where('currency', $base)->sum(fn ($c) => $c->monthlyAmount()),
        ]);
    }

    public function create(Request $request): View
    {
        $supplier = Supplier::query()->find($request->integer('supplier'));
        return view('purchasing.costs.form', $this->formData(new RecurringCost([
            'supplier_id' => $supplier?->id, 'category' => $supplier?->category, 'currency' => $supplier?->currency ?? Setting::get('company.currency', 'TND'),
            'interval_count' => 1, 'interval_unit' => 'month', 'start_date' => today(), 'is_active' => true,
            'tax_rate' => TaxRate::query()->where('is_default', true)->value('rate') ?? 0,
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $cost = RecurringCost::query()->create($data + ['next_date' => $data['start_date'], 'created_by' => $request->user()->id, 'is_active' => true]);
        return redirect()->route('recurring-costs.index')->with('status', __('crm.recurring_costs.created', ['date' => $cost->next_date->format('d/m/Y')]));
    }

    public function edit(RecurringCost $cost): View
    {
        return view('purchasing.costs.form', $this->formData($cost));
    }

    public function update(Request $request, RecurringCost $cost): RedirectResponse
    {
        $data = $this->validated($request, $cost);
        if ($cost->occurrences === 0 && isset($data['start_date'])) {
            $data['next_date'] = $data['start_date'];
        } else {
            unset($data['start_date']);
        }
        $cost->fill($data);
        if ($cost->occurrences > 0) {
            $cost->next_date = $cost->occurrenceDate($cost->occurrences);
        }
        $cost->save();
        return redirect()->route('recurring-costs.index')->with('status', __('crm.saved'));
    }

    public function toggle(RecurringCost $cost): RedirectResponse
    {
        $cost->update(['is_active' => !$cost->is_active]);
        return back()->with('status', __('crm.saved'));
    }

    public function generate(RecurringCost $cost, RecurringCostService $service): RedirectResponse
    {
        $invoice = $service->generate($cost);
        return redirect()->route('supplier-invoices.show', $invoice)->with('status', __('crm.recurring_costs.generated'));
    }

    public function destroy(RecurringCost $cost): RedirectResponse
    {
        if ($cost->invoices()->exists()) {
            return back()->withErrors(['cost' => __('crm.recurring_costs.in_use')]);
        }
        AuditLog::record('recurring_costs.deleted', null, ['id' => $cost->id, 'label' => $cost->label]);
        $cost->delete();
        return redirect()->route('recurring-costs.index')->with('status', __('crm.deleted'));
    }

    /** @return array<string,mixed> */
    private function formData(RecurringCost $cost): array
    {
        return [
            'cost' => $cost,
            'suppliers' => Supplier::query()->where('is_active', true)->orWhere('id', $cost->supplier_id)->orderBy('name')->get(['id', 'name']),
            'projects' => Project::query()->whereIn('status', Project::OPEN)->orWhere('id', $cost->project_id)->orderBy('code')->get(['id', 'code', 'name']),
            'currencies' => Currency::query()->where('is_active', true)->orderBy('code')->pluck('code'),
            'rates' => TaxRate::query()->where('is_active', true)->orderBy('sort_order')->pluck('rate')->map(fn ($r) => rtrim(rtrim((string) $r, '0'), '.'))->unique()->values(),
        ];
    }

    /** @return array<string,mixed> */
    private function validated(Request $request, ?RecurringCost $cost = null): array
    {
        $request->merge(RecurringCost::frequencyInput($request->all()) + ['net_amount' => Money::parse($request->input('net_amount')), 'tax_rate' => Money::parse($request->input('tax_rate'))]);
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')],
            'project_id' => ['nullable', 'integer', Rule::exists('projects', 'id')],
            'label' => ['required', 'string', 'max:200'],
            'category' => ['nullable', Rule::in(Supplier::CATEGORIES)],
            'currency' => ['required', 'string', 'size:3', Rule::exists('currencies', 'code')],
            'net_amount' => ['required', 'decimal:0,3', 'gt:0', 'max:999999999'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'frequency' => ['required', Rule::in([...array_keys(RecurringCost::PRESETS), 'custom'])],
            'interval_count' => ['required', 'integer', 'min:1', 'max:365'],
            'interval_unit' => ['required', Rule::in(RecurringCost::UNITS)],
            'start_date' => [$cost && $cost->occurrences > 0 ? 'nullable' : 'required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'max_occurrences' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);
        unset($data['frequency']);
        return $data;
    }
}

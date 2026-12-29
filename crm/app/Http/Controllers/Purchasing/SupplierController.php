<?php

namespace App\Http\Controllers\Purchasing;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Currency;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $category = in_array($request->query('category'), Supplier::CATEGORIES, true) ? $request->query('category') : null;
        $suppliers = Supplier::query()
            ->withSum(['invoices as due_total' => fn ($w) => $w->whereIn('status', ['to_pay', 'partial'])], 'total')
            ->withSum(['invoices as paid_part' => fn ($w) => $w->whereIn('status', ['to_pay', 'partial'])], 'paid_total')
            ->withSum(['invoices as withheld_part' => fn ($w) => $w->whereIn('status', ['to_pay', 'partial'])], 'withholding_total')
            ->when($request->query('state') !== 'all', fn ($w) => $w->where('is_active', true))
            ->when($category, fn ($w) => $w->where('category', $category))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%{$q}%")->orWhere('tax_id', 'like', "%{$q}%")->orWhere('contact_name', 'like', "%{$q}%")))
            ->orderBy('name')->paginate(30)->withQueryString();
        return view('purchasing.suppliers.index', ['suppliers' => $suppliers, 'q' => $q, 'category' => $category, 'state' => $request->query('state')]);
    }

    public function show(Request $request, Supplier $supplier): View
    {
        $user = $request->user();
        return view('purchasing.suppliers.show', [
            'supplier' => $supplier,
            'orders' => $supplier->orders()->limit(20)->get(),
            'invoices' => $user->can('supplier-invoices.edit') ? $supplier->invoices()->limit(30)->get() : collect(),
            'costs' => $user->can('supplier-invoices.edit') ? $supplier->recurringCosts()->orderByDesc('is_active')->get() : collect(),
            'due' => SupplierInvoice::query()->where('supplier_id', $supplier->id)->whereIn('status', ['to_pay', 'partial'])->get()->sum(fn ($i) => $i->balance()),
        ]);
    }

    public function create(): View
    {
        return view('purchasing.suppliers.form', ['supplier' => new Supplier(['currency' => Setting::get('company.currency', 'TND'), 'country' => 'TN', 'is_active' => true]), 'currencies' => $this->currencies()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $supplier = Supplier::query()->create($this->validated($request));
        return redirect()->route('suppliers.show', $supplier)->with('status', __('crm.saved'));
    }

    public function edit(Supplier $supplier): View
    {
        return view('purchasing.suppliers.form', ['supplier' => $supplier, 'currencies' => $this->currencies()]);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($this->validated($request));
        return redirect()->route('suppliers.show', $supplier)->with('status', __('crm.saved'));
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->orders()->exists() || $supplier->invoices()->exists() || $supplier->recurringCosts()->exists()) {
            return back()->withErrors(['supplier' => __('crm.suppliers.in_use')]);
        }
        AuditLog::record('suppliers.deleted', null, ['id' => $supplier->id, 'name' => $supplier->name]);
        $supplier->delete();
        return redirect()->route('suppliers.index')->with('status', __('crm.deleted'));
    }

    private function currencies()
    {
        return Currency::query()->where('is_active', true)->orderBy('code')->pluck('code');
    }

    /** @return array<string,mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['nullable', Rule::in(Supplier::CATEGORIES)],
            'tax_id' => ['nullable', 'string', 'max:40'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'website' => ['nullable', 'url:https', 'max:190'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:80'],
            'country' => ['required', 'string', 'size:2', 'alpha'],
            'currency' => ['required', 'string', 'size:3', Rule::exists('currencies', 'code')],
            'payment_terms_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'rib' => ['nullable', 'string', 'max:40'],
            'iban' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $data['country'] = strtoupper($data['country']);
        $data['withholding_tax'] = $request->boolean('withholding_tax');
        $data['is_active'] = $request->boolean('is_active');
        return $data;
    }
}

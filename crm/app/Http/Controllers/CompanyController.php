<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Currency;
use App\Models\Event;
use App\Models\User;
use App\Services\SiteClientImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $companies = Company::query()
            ->withCount('contacts')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('tax_id', 'like', "%{$q}%")))
            ->when(in_array($status, Company::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->orderBy('name')
            ->paginate(30)->withQueryString();
        return view('companies.index', ['companies' => $companies, 'q' => $q, 'status' => $status]);
    }

    public function show(Company $company): View
    {
        $company->load(['contacts.clientAccount', 'leads.stage', 'owner.admin']);
        $events = Event::query()->where('related_type', 'company')->where('related_id', $company->id)
            ->where('starts_at', '>=', now()->startOfDay())->orderBy('starts_at')->limit(10)->get();
        return view('companies.show', [
            'company' => $company,
            'activities' => $company->activities()->with('user.admin')->limit(50)->get(),
            'events' => $events,
            'projects' => auth()->user()->can('projects.view') ? \App\Models\Project::query()->where('company_id', $company->id)->with('tasks:id,project_id,status,estimate_hours')->latest('id')->get() : collect(),
        ]);
    }

    public function create(): View
    {
        return view('companies.form', $this->formData(new Company(['country' => 'TN', 'locale' => 'fr', 'currency' => 'TND', 'type' => 'company', 'status' => 'prospect'])));
    }

    public function store(Request $request): RedirectResponse
    {
        $company = Company::query()->create($this->validated($request) + ['source' => 'manual']);
        return redirect()->route('companies.show', $company)->with('status', __('crm.saved'));
    }

    public function edit(Company $company): View
    {
        return view('companies.form', $this->formData($company));
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $company->update($this->validated($request));
        return redirect()->route('companies.show', $company)->with('status', __('crm.saved'));
    }

    /** Crée les sociétés citées comme clients dans les projets du site vitrine. */
    public function importFromSite(SiteClientImporter $importer): RedirectResponse
    {
        return back()->with('status', trans_choice('crm.companies.imported', $n = $importer->import(), ['n' => $n]));
    }

    /** @return array<string,mixed> */
    private function formData(Company $company): array
    {
        return [
            'company' => $company,
            'currencies' => Currency::query()->where('is_active', true)->orderBy('code')->pluck('code'),
            'owners' => User::query()->with('admin')->where('is_active', true)->get()->mapWithKeys(fn (User $u) => [$u->id => $u->name]),
        ];
    }

    /** @return array<string,mixed> */
    private function validated(Request $request): array
    {
        $request->merge(['country' => strtoupper((string) $request->input('country'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(Company::TYPES)],
            'status' => ['required', Rule::in(Company::STATUSES)],
            'tax_id' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'website' => ['nullable', 'url:http,https', 'max:150'],
            'address' => ['nullable', 'string', 'max:300'],
            'city' => ['nullable', 'string', 'max:80'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'country' => ['required', 'string', 'size:2', 'alpha'],
            'locale' => ['required', Rule::in(['fr', 'en', 'ar'])],
            'currency' => ['required', 'string', 'size:3', Rule::exists('currencies', 'code')->where('is_active', true)],
            'payment_terms_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'owner_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
        ]);
        $data['withholding_tax'] = $request->boolean('withholding_tax');
        return $data;
    }
}

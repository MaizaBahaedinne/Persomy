<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Contact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function create(Company $company): View
    {
        return view('contacts.form', ['company' => $company, 'contact' => new Contact(['locale' => $company->locale, 'is_primary' => !$company->contacts()->exists()])]);
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($company, $data): void {
            $contact = $company->contacts()->create($data);
            $this->keepSinglePrimary($contact);
        });
        return redirect()->route('companies.show', $company)->with('status', __('crm.saved'));
    }

    public function edit(Contact $contact): View
    {
        return view('contacts.form', ['company' => $contact->company, 'contact' => $contact]);
    }

    public function update(Request $request, Contact $contact): RedirectResponse
    {
        $contact->update($this->validated($request));
        $this->keepSinglePrimary($contact);
        return redirect()->route('companies.show', $contact->company_id)->with('status', __('crm.saved'));
    }

    public function destroy(Contact $contact): RedirectResponse
    {
        $companyId = $contact->company_id;
        $contact->delete();
        return redirect()->route('companies.show', $companyId)->with('status', __('crm.deleted'));
    }

    private function keepSinglePrimary(Contact $contact): void
    {
        if ($contact->is_primary && $contact->company_id) {
            Contact::query()->where('company_id', $contact->company_id)->whereKeyNot($contact->id)->update(['is_primary' => false]);
        }
    }

    /** @return array<string,mixed> */
    private function validated(Request $request): array
    {
        $request->merge(['email' => $request->filled('email') ? mb_strtolower(trim((string) $request->input('email'))) : null]);
        $data = $request->validate([
            'first_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'job_title' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'locale' => ['required', Rule::in(['fr', 'en', 'ar'])],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $data['is_primary'] = $request->boolean('is_primary');
        return $data;
    }
}

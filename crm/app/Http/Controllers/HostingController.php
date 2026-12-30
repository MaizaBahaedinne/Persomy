<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\HostedSite;
use App\Models\RecurringInvoice;
use App\Services\HostingSync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class HostingController extends Controller
{
    public function index(HostingSync $sync): View
    {
        $sites = HostedSite::query()->with(['company:id,name', 'recurringInvoice'])
            ->orderByRaw('missing_since IS NOT NULL')->orderBy('domain')->get();
        return view('hosting.index', [
            'groups' => HostedSite::tree($sites),
            'orphans' => $sync->orphanHostingSubscriptions(),
            'lastSync' => HostedSite::query()->max('seen_at'),
            'fileOk' => is_readable((string) config('app.hosting_file')),
        ]);
    }

    public function edit(HostedSite $site): View
    {
        return view('hosting.form', [
            'site' => $site,
            'companies' => Company::query()->orderBy('name')->get(['id', 'name']),
            'subscriptions' => RecurringInvoice::query()->with('company:id,name')
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $site->recurring_invoice_id))->orderBy('company_id')->get(),
        ]);
    }

    public function update(Request $request, HostedSite $site): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['nullable', 'integer', Rule::exists('companies', 'id')],
            'billing' => ['required', Rule::in(HostedSite::BILLING)],
            'recurring_invoice_id' => ['nullable', 'required_if:billing,billed', 'integer', Rule::exists('recurring_invoices', 'id')],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        if ($data['billing'] !== 'billed') {
            $data['recurring_invoice_id'] = null;
        }
        $old = $site->only(['company_id', 'billing', 'recurring_invoice_id']);
        $site->update($data);
        AuditLog::record('hosting.updated', $site, $old, $site->only(['company_id', 'billing', 'recurring_invoice_id']));
        return redirect()->route('hosting.index')->with('status', __('crm.saved'));
    }

    /** Relit l'export et vérifie les certificats maintenant (sinon chaque matin). */
    public function sync(HostingSync $sync): RedirectResponse
    {
        try {
            $counts = $sync->import();
        } catch (RuntimeException) {
            return back()->withErrors(['hosting' => __('crm.hosting.file_missing')]);
        }
        $sync->checkCertificates();
        return back()->with('status', __('crm.hosting.synced', ['added' => $counts['added'], 'missing' => $counts['missing']]));
    }
}

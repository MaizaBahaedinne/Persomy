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
    /** Filtres proposés par les chiffres en tête de page. */
    public const FILTERS = ['ssl_ok', 'ssl_warn', 'ssl_expired', 'ssl_unknown', 'billed', 'internal', 'free', 'unclassified', 'not_billed', 'missing'];

    public function index(Request $request, HostingSync $sync): View
    {
        $sites = HostedSite::query()->with(['company:id,name', 'recurringInvoice'])
            ->orderByRaw('missing_since IS NOT NULL')->orderBy('domain')->get();
        $present = $sites->whereNull('missing_since');
        $stats = [
            'total' => $present->count(),
            'subdomains' => array_sum(array_map(fn ($g) => count($g['children']), HostedSite::tree($present->values()))),
            'missing' => $sites->count() - $present->count(),
            'ssl' => ['ok' => 0, 'warn' => 0, 'expired' => 0, 'unknown' => 0],
            'billing' => ['billed' => 0, 'internal' => 0, 'free' => 0, 'unclassified' => 0, 'not_billed' => 0],
            'clients' => $present->pluck('company_id')->filter()->unique()->count(),
        ];
        foreach ($present as $s) {
            $stats['ssl'][$s->sslState()]++;
            $issue = $s->billingIssue();
            $stats['billing'][$issue ?? $s->billing]++;
        }

        $filter = in_array($request->query('f'), self::FILTERS, true) ? (string) $request->query('f') : null;
        if ($filter !== null) {
            $sites = $sites->filter(fn (HostedSite $s) => match (true) {
                $filter === 'missing' => $s->missing_since !== null,
                $s->missing_since !== null => false,
                str_starts_with($filter, 'ssl_') => $s->sslState() === substr($filter, 4),
                default => ($s->billingIssue() ?? $s->billing) === $filter,
            })->values();
        }

        return view('hosting.index', [
            'groups' => HostedSite::tree($sites),
            'stats' => $stats,
            'filter' => $filter,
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

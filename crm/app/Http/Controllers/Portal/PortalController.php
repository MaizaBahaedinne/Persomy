<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use App\Models\ClientRequest;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Quote;
use App\Services\PortalNotifications;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Tableau de bord de l'espace client : chiffres clés, projets en cours, factures, demandes, avis à donner. */
class PortalController extends Controller
{
    public function home(Request $request): View|RedirectResponse
    {
        $account = $request->user('client')->load('contact.company');
        if (!$account->is_active) {
            auth('client')->logout();
            return redirect()->route('portal.login')->withErrors(['email' => __('crm.account_disabled')]);
        }
        app()->setLocale(array_key_exists((string) $account->contact->locale, SetLocale::LOCALES) ? $account->contact->locale : 'fr');
        $companyId = $account->contact->company_id;
        $data = ['account' => $account, 'contact' => $account->contact, 'company' => $account->contact->company];
        if (!$companyId) {
            return view('portal.home', $data + ['empty' => true]);
        }

        $quotes = Quote::query()->where('company_id', $companyId)->where('status', 'sent')->orderBy('valid_until')->get();
        $unpaid = Invoice::query()->where('company_id', $companyId)->whereNotNull('number')->whereIn('status', ['issued', 'partial'])
            ->where('type', '!=', 'credit_note')->orderBy('due_date')->get();
        $projects = Project::query()->where('company_id', $companyId)->where('client_visible', true)->whereIn('status', Project::OPEN)
            ->with(['tasks:id,project_id,status,estimate_hours', 'milestones'])->orderBy('due_date')->get();
        $requests = ClientRequest::query()->where('company_id', $companyId)->orderByDesc('last_message_at')->limit(4)->get();
        $invoices = Invoice::query()->where('company_id', $companyId)->whereNotNull('number')->orderByDesc('issue_date')->orderByDesc('id')->limit(4)->get();

        return view('portal.home', $data + [
            'empty' => false,
            'quotes' => $quotes,
            'unpaid' => $unpaid,
            'dueByCurrency' => $unpaid->groupBy('currency')->map(fn ($g) => $g->sum(fn ($i) => $i->balance()))->filter(fn ($v) => $v > 0),
            'overdue' => $unpaid->filter->isOverdue()->count(),
            'projects' => $projects,
            'requests' => $requests,
            'openRequests' => ClientRequest::query()->where('company_id', $companyId)->where('status', '!=', 'closed')->count(),
            'invoices' => $invoices,
            'toReview' => PortalNotifications::awaitingReview($companyId),
        ]);
    }
}

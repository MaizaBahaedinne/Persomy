<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ClientAccount;
use App\Models\ClientRequest;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Demandes du client à l'équipe Persomy (question, support, modification, facturation…). */
class PortalRequestController extends Controller
{
    public function index(Request $request): View
    {
        $account = $this->account($request);
        $requests = ClientRequest::query()->where('company_id', $account->contact->company_id)->with('project:id,name')
            ->orderByRaw("CASE WHEN status = 'closed' THEN 1 ELSE 0 END")->orderByDesc('last_message_at')->get();
        return view('portal.requests', ['requests' => $requests]);
    }

    public function create(Request $request): View
    {
        $account = $this->account($request);
        return view('portal.request-form', ['projects' => $this->projects($account), 'projectId' => (int) $request->query('project'), 'category' => in_array($request->query('category'), ClientRequest::CATEGORIES, true) ? $request->query('category') : null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $account = $this->account($request);
        $data = $request->validate([
            'category' => ['required', Rule::in(ClientRequest::CATEGORIES)],
            'project_id' => ['nullable', 'integer', Rule::in($this->projects($account)->pluck('id')->all())],
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:5000'],
        ]);
        $r = ClientRequest::query()->create([
            'company_id' => $account->contact->company_id, 'contact_id' => $account->contact_id, 'project_id' => $data['project_id'] ?? null,
            'category' => $data['category'], 'subject' => trim($data['subject']), 'status' => 'open', 'last_message_at' => now(),
        ]);
        $r->addMessage('client', trim($data['body']), $account);
        return redirect()->route('portal.requests.show', $r)->with('status', __('crm.portal.requests_sent'));
    }

    public function show(Request $request, ClientRequest $clientRequest): View
    {
        $account = $this->account($request);
        abort_unless($clientRequest->company_id === $account->contact->company_id, 404);
        $clientRequest->load(['project:id,name', 'messages.account.contact']);
        $clientRequest->forceFill(['client_read_at' => now()])->saveQuietly();
        return view('portal.request', ['r' => $clientRequest]);
    }

    public function reply(Request $request, ClientRequest $clientRequest): RedirectResponse
    {
        $account = $this->account($request);
        abort_unless($clientRequest->company_id === $account->contact->company_id, 404);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $clientRequest->addMessage('client', trim($data['body']), $account);
        return redirect()->route('portal.requests.show', $clientRequest)->with('status', __('crm.portal.requests_sent'));
    }

    public function close(Request $request, ClientRequest $clientRequest): RedirectResponse
    {
        $account = $this->account($request);
        abort_unless($clientRequest->company_id === $account->contact->company_id, 404);
        $clientRequest->forceFill(['status' => 'closed', 'closed_at' => now()])->save();
        return redirect()->route('portal.requests.show', $clientRequest)->with('status', __('crm.portal.requests_closed'));
    }

    private function projects(ClientAccount $account)
    {
        return Project::query()->where('company_id', $account->contact->company_id)->where('client_visible', true)->orderBy('name')->get(['id', 'name']);
    }

    private function account(Request $request): ClientAccount
    {
        return PortalAccess::account($request);
    }
}

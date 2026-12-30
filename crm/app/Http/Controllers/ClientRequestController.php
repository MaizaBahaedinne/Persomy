<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ClientRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Demandes envoyées par les clients depuis leur espace : lecture, réponse, statut. */
class ClientRequestController extends Controller
{
    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), ClientRequest::STATUSES, true) ? (string) $request->query('status') : null;
        $requests = ClientRequest::query()->with(['company:id,name', 'contact:id,first_name,last_name', 'project:id,code,name'])
            ->when($status, fn ($q) => $q->where('status', $status), fn ($q) => $q->where('status', '!=', 'closed'))
            ->orderByRaw("CASE WHEN status IN ('open','in_progress') THEN 0 ELSE 1 END")->orderByDesc('last_message_at')
            ->paginate(30)->withQueryString();
        $counts = ClientRequest::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        return view('requests.index', ['requests' => $requests, 'status' => $status, 'counts' => $counts]);
    }

    public function show(ClientRequest $clientRequest): View
    {
        $clientRequest->load(['company:id,name', 'contact', 'project:id,code,name', 'messages.user:id,name', 'messages.account.contact']);
        return view('requests.show', ['r' => $clientRequest]);
    }

    public function reply(Request $request, ClientRequest $clientRequest): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'status' => ['required', Rule::in(['in_progress', 'answered', 'closed'])],
        ]);
        $clientRequest->addMessage('staff', trim($data['body']), user: $request->user(), status: $data['status']);
        AuditLog::record('request.replied', $clientRequest, [], ['status' => $data['status']]);
        return redirect()->route('requests.show', $clientRequest)->with('status', __('crm.requests.replied'));
    }

    public function status(Request $request, ClientRequest $clientRequest): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(ClientRequest::STATUSES)]]);
        $old = $clientRequest->status;
        $clientRequest->forceFill(['status' => $data['status'], 'closed_at' => $data['status'] === 'closed' ? now() : null])->save();
        AuditLog::record('request.status', $clientRequest, ['status' => $old], ['status' => $data['status']]);
        return back()->with('status', __('crm.saved'));
    }
}

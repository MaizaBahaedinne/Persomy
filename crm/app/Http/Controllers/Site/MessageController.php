<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Lead;
use App\Models\Site\SiteSetting;
use App\Models\Site\Submission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Demandes reçues par le formulaire de contact du site (table contact_submissions). */
class MessageController extends Controller
{
    public const STATUSES = ['new', 'in_progress', 'done', 'spam'];

    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), self::STATUSES, true) ? $request->query('status') : null;
        $messages = Submission::query()->when($status, fn ($q) => $q->where('status', $status))->orderByDesc('id')->paginate(25)->withQueryString();
        $counts = Submission::query()->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status');
        return view('site.messages.index', ['messages' => $messages, 'status' => $status, 'counts' => $counts, 'retention' => self::retention()]);
    }

    public function show(Submission $message): View
    {
        $lead = Lead::query()->where('submission_id', $message->id)->first();
        return view('site.messages.show', ['message' => $message, 'lead' => $lead]);
    }

    public function status(Request $request, Submission $message): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:' . implode(',', self::STATUSES)]]);
        $message->forceFill(['status' => $data['status'], 'updated_at' => now()])->save();
        return back()->with('status', __('site.messages.status_saved'));
    }

    public function destroy(Submission $message): RedirectResponse
    {
        AuditLog::record('site.messages.deleted', null, ['id' => $message->id]);
        $message->delete();
        return redirect()->route('site.messages.index')->with('status', __('site.deleted'));
    }

    public function purge(): RedirectResponse
    {
        $days = self::retention();
        $count = Submission::query()->where('created_at', '<', now()->subDays($days))->delete();
        AuditLog::record('site.messages.purged', null, [], ['count' => $count, 'days' => $days]);
        return redirect()->route('site.messages.index')->with('status', trans_choice('site.messages.purged', $count, ['count' => $count, 'days' => $days]));
    }

    private static function retention(): int
    {
        $days = (int) (SiteSetting::get('contact_retention_days') ?? 365);
        return $days > 0 ? $days : 365;
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Reminder;
use App\Services\PdfRenderer;
use App\Services\ReminderService;
use App\Support\Mailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReminderController extends Controller
{
    public function __construct(private readonly ReminderService $service)
    {
    }

    public function index(): View
    {
        $pending = Reminder::query()->where('status', 'pending')->with(['invoice.company', 'invoice.contact'])->orderBy('due_on')->get();
        $history = Reminder::query()->where('status', '!=', 'pending')->with(['invoice.company', 'sender.admin'])->latest('updated_at')->limit(30)->get();
        return view('reminders.index', ['pending' => $pending, 'history' => $history, 'mailReady' => Mailer::ready(), 'days' => ReminderService::days()]);
    }

    /** Recherche immédiate des factures à relancer (le planificateur le fait chaque matin). */
    public function plan(): RedirectResponse
    {
        $n = $this->service->plan();
        return back()->with('status', trans_choice('crm.reminders.planned', $n, ['n' => $n]));
    }

    public function send(Request $request, Reminder $reminder): RedirectResponse
    {
        $this->service->send($reminder, $request->user());
        return back()->with('status', __('crm.reminders.sent_to', ['email' => $reminder->fresh()->recipient]));
    }

    public function done(Request $request, Reminder $reminder): RedirectResponse
    {
        $this->service->markDone($reminder, $request->user());
        return back()->with('status', __('crm.reminders.marked_done'));
    }

    public function skip(Request $request, Reminder $reminder): RedirectResponse
    {
        $this->service->skip($reminder, $request->user());
        return back()->with('status', __('crm.reminders.marked_skipped'));
    }

    public function pdf(Reminder $reminder, PdfRenderer $pdf): Response
    {
        $name = 'relance-' . preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $reminder->invoice->number) . '-' . $reminder->level . '.pdf';
        return response($pdf->reminder($reminder), 200, [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="' . $name . '"', 'Cache-Control' => 'private, no-store',
        ]);
    }
}

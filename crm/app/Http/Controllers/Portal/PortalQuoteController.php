<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Controllers\QuoteController;
use App\Models\ClientAccount;
use App\Models\Quote;
use App\Services\PdfRenderer;
use App\Services\QuoteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Devis dans l'espace client : uniquement ceux de la société du contact connecté, une fois envoyés. */
class PortalQuoteController extends Controller
{
    private const VISIBLE = ['sent', 'accepted', 'refused', 'expired'];

    public function index(Request $request): View
    {
        $account = $this->account($request);
        $quotes = Quote::query()->where('company_id', $account->contact->company_id)->whereIn('status', self::VISIBLE)->latest('sent_at')->get();
        return view('portal.quotes', ['account' => $account, 'quotes' => $quotes]);
    }

    public function show(Request $request, Quote $quote): View
    {
        $account = $this->account($request);
        $this->authorizeQuote($account, $quote);
        return view('portal.quote', ['account' => $account, 'quote' => $quote->load('lines')]);
    }

    public function pdf(Request $request, Quote $quote, PdfRenderer $pdf): Response
    {
        $this->authorizeQuote($this->account($request), $quote);
        return QuoteController::pdfResponse($pdf->quote($quote), $quote);
    }

    public function decide(Request $request, Quote $quote, QuoteService $service): RedirectResponse
    {
        $account = $this->account($request);
        $this->authorizeQuote($account, $quote);
        $accept = $request->input('decision') === 'accept';
        $data = $request->validate($accept
            ? ['signer' => ['required', 'string', 'max:150'], 'agree' => ['accepted']]
            : ['comment' => ['nullable', 'string', 'max:500']]);
        $by = $accept ? $data['signer'] . ' <' . $account->email . '>' : $account->contact->fullName() . ' <' . $account->email . '>';
        $service->decide($quote, $accept, mb_substr($by, 0, 150), $request->ip(), $data['comment'] ?? null);
        return back()->with('status', __($accept ? 'crm.portal.quote_accepted' : 'crm.portal.quote_refused'));
    }

    private function account(Request $request): ClientAccount
    {
        $account = $request->user('client')->load('contact');
        abort_unless($account->is_active && $account->contact?->company_id, 403);
        app()->setLocale(in_array($account->contact->locale, ['fr', 'en', 'ar'], true) ? $account->contact->locale : 'fr');
        return $account;
    }

    private function authorizeQuote(ClientAccount $account, Quote $quote): void
    {
        abort_unless($quote->company_id === $account->contact->company_id && in_array($quote->status, self::VISIBLE, true), 404);
    }
}

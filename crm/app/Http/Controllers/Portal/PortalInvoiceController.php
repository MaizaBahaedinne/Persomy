<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Controllers\InvoiceController;
use App\Models\ClientAccount;
use App\Models\Invoice;
use App\Services\PdfRenderer;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Factures et avoirs émis de la société du contact connecté (jamais les brouillons). */
class PortalInvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $account = $this->account($request);
        $invoices = Invoice::query()->where('company_id', $account->contact->company_id)->whereNotNull('number')
            ->orderByDesc('issue_date')->orderByDesc('id')->get();
        return view('portal.invoices', ['account' => $account, 'invoices' => $invoices]);
    }

    public function pdf(Request $request, Invoice $invoice, PdfRenderer $pdf): Response
    {
        $account = $this->account($request);
        abort_unless($invoice->company_id === $account->contact->company_id && $invoice->number !== null, 404);
        return InvoiceController::pdfResponse($invoice, $pdf);
    }

    private function account(Request $request): ClientAccount
    {
        $account = $request->user('client')->load('contact');
        abort_unless($account->is_active && $account->contact?->company_id, 403);
        app()->setLocale(in_array($account->contact->locale, ['fr', 'en', 'ar'], true) ? $account->contact->locale : 'fr');
        return $account;
    }
}

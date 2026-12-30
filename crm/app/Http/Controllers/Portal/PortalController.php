<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Espace client : accueil (devis en attente, projets en cours) et coordonnées. */
class PortalController extends Controller
{
    public function home(Request $request): View|RedirectResponse
    {
        $account = $request->user('client')->load('contact.company');
        if (!$account->is_active) {
            auth('client')->logout();
            return redirect()->route('portal.login')->withErrors(['email' => __('crm.account_disabled')]);
        }
        app()->setLocale(array_key_exists($account->contact->locale, SetLocale::LOCALES) ? $account->contact->locale : 'fr');
        $openQuotes = $account->contact->company_id
            ? \App\Models\Quote::query()->where('company_id', $account->contact->company_id)->where('status', 'sent')->count() : 0;
        $openProjects = $account->contact->company_id
            ? \App\Models\Project::query()->where('company_id', $account->contact->company_id)->where('client_visible', true)->whereIn('status', \App\Models\Project::OPEN)->count() : 0;
        return view('portal.home', ['account' => $account, 'contact' => $account->contact, 'company' => $account->contact->company, 'openQuotes' => $openQuotes, 'openProjects' => $openProjects]);
    }
}

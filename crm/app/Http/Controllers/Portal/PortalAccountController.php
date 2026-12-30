<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

/** « Mon compte » : coordonnées (lecture), langue de l'espace et des documents, mot de passe. */
class PortalAccountController extends Controller
{
    public function show(Request $request): View
    {
        $account = PortalAccess::account($request);
        return view('portal.account', ['account' => $account, 'contact' => $account->contact, 'company' => $account->contact->company]);
    }

    public function locale(Request $request): RedirectResponse
    {
        $account = PortalAccess::account($request);
        $data = $request->validate(['locale' => ['required', Rule::in(array_keys(SetLocale::LOCALES))]]);
        $account->contact->update(['locale' => $data['locale']]);
        app()->setLocale($data['locale']);
        return redirect()->route('portal.account')->with('status', __('crm.saved'));
    }

    public function password(Request $request): RedirectResponse
    {
        $account = PortalAccess::account($request);
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)->letters()->numbers()],
        ]);
        if (!Hash::check($data['current_password'], (string) $account->password)) {
            return back()->withErrors(['current_password' => __('crm.portal.account.wrong_password')]);
        }
        $account->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        Auth::guard('client')->login($account);
        $request->session()->regenerate();
        return redirect()->route('portal.account')->with('status', __('crm.portal.account.password_changed'));
    }
}

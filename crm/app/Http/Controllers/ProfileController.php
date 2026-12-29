<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile', ['user' => $request->user(), 'locales' => SetLocale::LOCALES]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'locale' => ['required', Rule::in(array_keys(SetLocale::LOCALES))],
        ]);
        $user = $request->user();
        $user->admin->update(['name' => $data['name']]); // nom commun au site et au CRM
        $user->update(['locale' => $data['locale']]);
        return back()->with('status', __('crm.saved'));
    }

    public function password(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
        ]);
        $request->user()->setSharedPassword($request->string('password')->toString()); // vaut aussi pour le site
        return back()->with('status', __('crm.password.updated'));
    }

    /** Langue de l'écran de connexion (avant authentification). */
    public function guestLocale(Request $request): RedirectResponse
    {
        $request->validate(['locale' => ['required', Rule::in(array_keys(SetLocale::LOCALES))]]);
        $request->session()->put('locale', $request->string('locale')->toString());
        return back();
    }
}

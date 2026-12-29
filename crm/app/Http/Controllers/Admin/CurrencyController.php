<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Devises : activation uniquement (la devise de base ne peut pas être désactivée). */
class CurrencyController extends Controller
{
    public function index(): View
    {
        return view('admin.currencies', ['currencies' => Currency::query()->orderBy('code')->get(), 'base' => Setting::get('company.currency', 'TND')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate(['active' => ['array'], 'active.*' => ['string', 'exists:currencies,code']]);
        $active = $request->input('active', []);
        $base = Setting::get('company.currency', 'TND');
        foreach (Currency::all() as $currency) {
            $currency->update(['is_active' => $currency->code === $base || in_array($currency->code, $active, true)]);
        }
        return back()->with('status', __('crm.saved'));
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\Setting;
use App\Support\SettingsSchema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings', [
            'groups' => SettingsSchema::GROUPS,
            'values' => Setting::allValues(),
            'currencies' => Currency::query()->where('is_active', true)->orderBy('code')->pluck('name', 'code'),
            'logo' => Setting::get('company.logo'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate(SettingsSchema::rules() + [
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:max_width=3000,max_height=3000'],
        ], [], SettingsSchema::attributes());
        $values = [];
        foreach (SettingsSchema::GROUPS as $fields) {
            foreach ($fields as $key => [$type]) {
                $input = SettingsSchema::input($key);
                $values[$key] = $type === 'checkbox'
                    ? ($request->boolean($input) ? '1' : '0')
                    : (trim((string) $request->input($input, '')) ?: null);
            }
        }
        if ($values['company.country'] !== null) {
            $values['company.country'] = strtoupper($values['company.country']);
        }
        // Logo stocké hors racine web (disque « local »), servi par la génération des PDF uniquement.
        if ($request->hasFile('logo')) {
            $old = Setting::get('company.logo');
            $values['company.logo'] = $request->file('logo')->store('branding', 'local');
            if ($old) {
                Storage::disk('local')->delete($old);
            }
        }
        Setting::put($values);
        return back()->with('status', __('crm.saved'));
    }
}

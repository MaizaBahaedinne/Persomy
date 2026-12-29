<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Site\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Réglages du site vitrine (table site_settings) : mêmes champs et contrôles que l'ancien /admin/settings.
 * Les coordonnées (e-mail, téléphone, adresse de Tunis) sont aussi celles des devis et factures du CRM.
 */
class SettingController extends Controller
{
    /** clé => type. Aucun secret ici (SMTP, base : fichiers .env). */
    public const FIELDS = [
        'site_name' => 'text', 'default_locale' => 'locale', 'legal_name' => 'text', 'founder_name' => 'text', 'founding_date' => 'year',
        'contact_email' => 'email', 'contact_phone' => 'text', 'contact_whatsapp' => 'text', 'contact_recipient' => 'email',
        'address_paris' => 'textarea', 'address_tunis' => 'textarea', 'linkedin_url' => 'url', 'analytics_id' => 'ga_id',
        'ai_crawlers' => 'ai_crawlers', 'contact_retention_days' => 'number',
    ];
    public const LOCALES = ['fr', 'en', 'ar'];
    public const AI_MODES = ['allow', 'search_only', 'block'];

    public function edit(): View
    {
        return view('site.settings', ['fields' => self::FIELDS, 'values' => SiteSetting::all()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $values = [];
        $errors = [];
        foreach (self::FIELDS as $key => $type) {
            $label = __('site.settings.' . $key);
            $value = trim(str_replace("\r\n", "\n", (string) $request->input($key, '')));
            if (mb_strlen($value) > 500) {
                $errors[] = __('site.errors.field_too_long', ['field' => $label, 'max' => 500]);
            } elseif ($value !== '' && !self::placeholder($value) && !self::valid($type, $value)) {
                $errors[] = __('site.errors.setting_' . $type, ['field' => $label]);
            }
            if (in_array($key, ['site_name', 'default_locale'], true) && $value === '') {
                $errors[] = __('site.errors.required', ['field' => $label]);
            }
            $values[$key] = $value;
        }
        if ($errors !== []) {
            throw ValidationException::withMessages(['site' => $errors]);
        }
        $current = SiteSetting::all();
        $changed = array_filter($values, fn ($v, $k) => ($current[$k] ?? '') !== $v, ARRAY_FILTER_USE_BOTH);
        \App\Site\ContentRepository::transaction(function () use ($changed): void {
            foreach ($changed as $key => $value) {
                DB::connection('site')->table('site_settings')->updateOrInsert(['setting_key' => $key], ['setting_value' => $value, 'updated_at' => now()]);
            }
        });
        SiteSetting::flush();
        if ($changed !== []) {
            AuditLog::record('site.settings.updated', null, array_intersect_key($current, $changed), $changed);
        }
        return redirect()->route('site.settings')->with('status', __('site.saved'));
    }

    private static function valid(string $type, string $value): bool
    {
        return match ($type) {
            'email' => filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
            'url' => (bool) preg_match('#^https://[^\s]+$#i', $value) && filter_var($value, FILTER_VALIDATE_URL) !== false,
            'number' => ctype_digit($value) && (int) $value >= 1 && (int) $value <= 3650,
            'year' => (bool) preg_match('/^(19|20)\d{2}$/', $value) && (int) $value <= (int) date('Y'),
            'locale' => in_array($value, self::LOCALES, true),
            'ga_id' => (bool) preg_match('/^G-[A-Z0-9]{6,14}$/', $value),
            'ai_crawlers' => in_array($value, self::AI_MODES, true),
            default => true,
        };
    }

    /** Marqueur « [À COMPLÉTER… » toléré comme dans l'ancien /admin (le site ne l'affiche pas). */
    private static function placeholder(string $value): bool
    {
        return (bool) preg_match('/\[(À COMPLÉTER|TO BE COMPLETED|يُستكمل لاحقًا)/u', $value);
    }
}

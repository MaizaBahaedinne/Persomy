<?php

namespace App\Http\Controllers\Portal;

use App\Http\Middleware\SetLocale;
use App\Models\ClientAccount;
use Illuminate\Http\Request;

/** Compte client connecté, actif et rattaché à une société ; applique sa langue. */
final class PortalAccess
{
    public static function account(Request $request): ClientAccount
    {
        $account = $request->user('client')->load('contact.company');
        abort_unless($account->is_active && $account->contact?->company_id, 403);
        app()->setLocale(array_key_exists((string) $account->contact->locale, SetLocale::LOCALES) ? $account->contact->locale : 'fr');
        return $account;
    }
}

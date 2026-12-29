<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ClientAccount;
use App\Models\Contact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

/**
 * Accès à l'espace client d'un contact. L'invitation produit un lien personnel (valable 7 jours) par lequel le
 * client choisit son mot de passe ; le lien est affiché une seule fois pour être transmis au client.
 */
class ClientAccountController extends Controller
{
    public function invite(Contact $contact): RedirectResponse
    {
        if (!$contact->email) {
            throw ValidationException::withMessages(['email' => __('crm.portal.email_required')]);
        }
        $taken = ClientAccount::query()->where('email', $contact->email)->where('contact_id', '!=', $contact->id)->exists();
        if ($taken) {
            throw ValidationException::withMessages(['email' => __('crm.portal.email_taken')]);
        }
        $account = ClientAccount::query()->updateOrCreate(['contact_id' => $contact->id], ['email' => $contact->email, 'is_active' => true]);
        $token = Password::broker('clients')->createToken($account);
        $link = route('portal.password', ['token' => $token, 'email' => $account->email]);
        AuditLog::record('portal.invited', $contact);
        return back()->with('status', __('crm.portal.invited'))->with('invite_link', $link);
    }

    public function toggle(Contact $contact): RedirectResponse
    {
        $account = $contact->clientAccount()->firstOrFail();
        $account->update(['is_active' => !$account->is_active]);
        AuditLog::record($account->is_active ? 'portal.enabled' : 'portal.disabled', $contact);
        return back()->with('status', __('crm.saved'));
    }
}

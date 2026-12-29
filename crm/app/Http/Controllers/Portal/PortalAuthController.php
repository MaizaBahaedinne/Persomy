<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ClientAccount;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Connexion à l'espace client (garde « client »). */
class PortalAuthController extends Controller
{
    public function show(): View
    {
        return view('portal.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $key = 'portal:' . Str::lower($data['email']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)])]);
        }
        $ok = Auth::guard('client')->attempt(['email' => Str::lower($data['email']), 'password' => $data['password'], 'is_active' => true], $request->boolean('remember'));
        if (!$ok) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        Auth::guard('client')->user()->forceFill(['last_login_at' => now()])->save();
        return redirect()->intended(route('portal.home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('client')->logout();
        $request->session()->regenerateToken();
        return redirect()->route('portal.login');
    }

    public function passwordForm(Request $request, string $token): View
    {
        return view('portal.password', ['token' => $token, 'email' => (string) $request->query('email', '')]);
    }

    /** Premier mot de passe (invitation) ou nouveau mot de passe. */
    public function setPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)->letters()->numbers()],
        ]);
        $status = Password::broker('clients')->reset(
            ['email' => Str::lower($request->string('email')), 'password' => $request->string('password'), 'password_confirmation' => $request->string('password_confirmation'), 'token' => $request->string('token')],
            function (ClientAccount $account, string $password): void {
                $account->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($account));
            }
        );
        return $status === Password::PASSWORD_RESET
            ? redirect()->route('portal.login')->with('status', __('crm.portal.password_set'))
            : back()->withErrors(['email' => __($status)]);
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function __construct(private readonly TwoFactor $twoFactor)
    {
    }

    /** Saisie du code après la connexion. */
    public function challenge(Request $request): View|RedirectResponse
    {
        if (!$request->user()->hasTwoFactorEnabled()) {
            return redirect()->route('two-factor.setup');
        }
        return view('auth.two-factor-challenge');
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['nullable', 'string', 'max:20'], 'recovery_code' => ['nullable', 'string', 'max:20']]);
        $user = $request->user();
        $key = '2fa:' . $user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)])]);
        }
        $ok = $request->filled('recovery_code')
            ? $this->twoFactor->useRecoveryCode($user, (string) $request->input('recovery_code'))
            : $this->twoFactor->verify((string) $user->two_factor_secret, (string) $request->input('code'));
        if (!$ok) {
            RateLimiter::hit($key, 60);
            AuditLog::record('auth.2fa_failed', $user);
            throw ValidationException::withMessages(['code' => __('crm.2fa.invalid')]);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put('2fa.passed', true);
        return redirect()->intended(route('dashboard'));
    }

    /** Activation : QR code + confirmation par un premier code. */
    public function setup(Request $request): View
    {
        $user = $request->user();
        $secret = $request->session()->get('2fa.pending_secret');
        if ($secret === null) {
            $secret = $this->twoFactor->generateSecret();
            $request->session()->put('2fa.pending_secret', $secret);
        }
        return view('auth.two-factor-setup', [
            'qr' => $this->twoFactor->qrCodeSvg($user, $secret),
            'secret' => $secret,
            'required' => $user->requiresTwoFactor(),
            'enabled' => $user->hasTwoFactorEnabled(),
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:10']]);
        $secret = (string) $request->session()->get('2fa.pending_secret');
        if ($secret === '' || !$this->twoFactor->verify($secret, (string) $request->input('code'))) {
            throw ValidationException::withMessages(['code' => __('crm.2fa.invalid')]);
        }
        $codes = $this->twoFactor->generateRecoveryCodes();
        $request->user()->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $codes,
            'two_factor_confirmed_at' => now(),
        ])->save();
        AuditLog::record('auth.2fa_enabled', $request->user());
        $request->session()->forget('2fa.pending_secret');
        $request->session()->put('2fa.passed', true);
        return redirect()->route('two-factor.recovery')->with('recovery_codes', $codes);
    }

    /** Affichage unique des codes de secours, juste après l'activation. */
    public function recovery(Request $request): View|RedirectResponse
    {
        $codes = $request->session()->get('recovery_codes');
        if (!$codes) {
            return redirect()->route('dashboard');
        }
        return view('auth.two-factor-recovery', ['codes' => $codes]);
    }
}

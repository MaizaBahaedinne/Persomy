<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/** Double authentification TOTP (application Google Authenticator, Microsoft Authenticator, etc.). */
class TwoFactor
{
    public function __construct(private readonly Google2FA $engine = new Google2FA())
    {
    }

    public function generateSecret(): string
    {
        return $this->engine->generateSecretKey(32);
    }

    public function qrCodeSvg(User $user, string $secret): string
    {
        $url = $this->engine->getQRCodeUrl(config('app.name'), $user->email, $secret);
        $writer = new Writer(new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd()));
        return $writer->writeString($url);
    }

    /** Vérifie un code à 6 chiffres (tolérance d'un intervalle de 30 s). */
    public function verify(string $secret, string $code): bool
    {
        $code = preg_replace('/\D/', '', $code) ?? '';
        return strlen($code) === 6 && $this->engine->verifyKey($secret, $code, 1);
    }

    /** @return list<string> */
    public function generateRecoveryCodes(): array
    {
        return array_map(fn () => Str::upper(Str::random(5) . '-' . Str::random(5)), range(1, 8));
    }

    /** Consomme un code de secours (usage unique). */
    public function useRecoveryCode(User $user, string $code): bool
    {
        $codes = $user->two_factor_recovery_codes ?? [];
        $code = Str::upper(trim($code));
        $index = array_search($code, $codes, true);
        if ($index === false) {
            return false;
        }
        unset($codes[$index]);
        $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();
        return true;
    }
}

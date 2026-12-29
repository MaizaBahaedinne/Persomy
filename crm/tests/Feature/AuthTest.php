<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Site\Admin;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use PragmaRX\Google2FA\Google2FA;

class AuthTest extends CrmTestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('name="password"', false);
    }

    public function test_login_success_and_failure(): void
    {
        $user = $this->makeUser();
        $user->assignRole('marketing');

        $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong-password-1'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertTrue(AuditLog::where('action', 'auth.failed')->exists());

        $this->post(route('login'), ['email' => $user->email, 'password' => 'Correct-horse-42'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_inactive_account_cannot_log_in(): void
    {
        $user = $this->makeUser('Correct-horse-42', [], ['is_active' => false]);
        $this->post(route('login'), ['email' => $user->email, 'password' => 'Correct-horse-42'])->assertSessionHasErrors('email');
        $this->assertGuest();
        // Compte désactivé sur le site : pas d'accès au CRM non plus.
        $other = $this->makeUser('Correct-horse-42', ['is_active' => false]);
        $this->post(route('login'), ['email' => $other->email, 'password' => 'Correct-horse-42'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_failures(): void
    {
        $user = $this->makeUser();
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), ['email' => $user->email, 'password' => 'nope-nope-nope']);
        }
        $this->post(route('login'), ['email' => $user->email, 'password' => 'Correct-horse-42'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_site_admin_without_crm_access_cannot_log_in(): void
    {
        Admin::register('site-only@example.test', 'Site seulement', 'Correct-horse-42');
        $this->post(route('login'), ['email' => 'site-only@example.test', 'password' => 'Correct-horse-42'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_password_is_shared_with_the_site(): void
    {
        $user = $this->makeUser('Old-password-123');
        $user->assignRole('marketing');
        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'Old-password-123', 'password' => 'New-password-456', 'password_confirmation' => 'New-password-456',
        ])->assertSessionHasNoErrors();
        $hash = Admin::find($user->admin_id)->password_hash;
        $this->assertTrue(password_verify('New-password-456', $hash), 'le site doit accepter le nouveau mot de passe');
        $this->assertStringStartsWith('$2y$', $hash);
    }

    public function test_password_reset_updates_the_site_account(): void
    {
        Notification::fake();
        $user = $this->makeUser('Old-password-123');
        $this->post(route('password.email'), ['email' => strtoupper($user->email)])->assertSessionHas('status');
        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $n) use (&$token) {
            $token = $n->token;
            return true;
        });
        $this->post(route('password.update'), [
            'token' => $token, 'email' => $user->email, 'password' => 'Brand-new-pass-789', 'password_confirmation' => 'Brand-new-pass-789',
        ])->assertRedirect(route('login'));
        $this->assertTrue(Admin::find($user->admin_id)->checkPassword('Brand-new-pass-789'));
        // Adresse inconnue : même réponse, aucun envoi.
        $this->post(route('password.email'), ['email' => 'inconnu@example.test'])->assertSessionHas('status');
    }

    public function test_role_requiring_2fa_is_sent_to_setup(): void
    {
        $user = $this->makeUser();
        $user->assignRole('finance');
        $this->actingAs($user)->get('/')->assertRedirect(route('two-factor.setup'));
        $this->actingAs($user)->get(route('two-factor.setup'))->assertOk()->assertSee('<svg', false);
    }

    public function test_2fa_challenge_with_totp_and_recovery_code(): void
    {
        $engine = new Google2FA();
        $secret = $engine->generateSecretKey();
        $user = User::factory()->create();
        $user->assignRole('admin');
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_recovery_codes' => ['AAAAA-BBBBB'], 'two_factor_confirmed_at' => now()])->save();

        $this->actingAs($user)->get('/')->assertRedirect(route('two-factor.challenge'));
        $this->post(route('two-factor.challenge'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post(route('two-factor.challenge'), ['code' => $engine->getCurrentOtp($secret)])->assertRedirect(route('dashboard'));
        $this->get('/')->assertOk();

        // Nouvelle session : code de secours, utilisable une seule fois.
        $this->flushSession();
        $this->actingAs($user)->post(route('two-factor.challenge'), ['recovery_code' => 'aaaaa-bbbbb'])->assertRedirect(route('dashboard'));
        $this->assertSame([], $user->fresh()->two_factor_recovery_codes);
    }

    public function test_2fa_setup_confirmation_enables_it(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');
        $this->actingAs($user)->get(route('two-factor.setup'))->assertOk();
        $secret = session('2fa.pending_secret');
        $this->post(route('two-factor.confirm'), ['code' => (new Google2FA())->getCurrentOtp($secret)])->assertRedirect(route('two-factor.recovery'));
        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());
        $this->assertCount(8, $user->fresh()->two_factor_recovery_codes);
        $this->get('/')->assertOk();
    }
}

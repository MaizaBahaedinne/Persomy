<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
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
        $user = User::factory()->create(['password' => 'Correct-horse-42']);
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
        $user = User::factory()->create(['password' => 'Correct-horse-42', 'is_active' => false]);
        $this->post(route('login'), ['email' => $user->email, 'password' => 'Correct-horse-42'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_failures(): void
    {
        $user = User::factory()->create(['password' => 'Correct-horse-42']);
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), ['email' => $user->email, 'password' => 'nope-nope-nope']);
        }
        $this->post(route('login'), ['email' => $user->email, 'password' => 'Correct-horse-42'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_role_requiring_2fa_is_sent_to_setup(): void
    {
        $user = User::factory()->create();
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

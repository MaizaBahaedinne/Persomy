<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\NumberSequence;
use App\Models\Setting;
use App\Models\TaxRate;
use App\Models\Site\Admin;
use App\Models\Site\SiteSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Support\Permissions;

class AdminTest extends CrmTestCase
{
    public function test_every_role_has_a_permission_set(): void
    {
        // Le super admin a tout via Gate::before ; les autres rôles ont une liste explicite.
        foreach (array_diff(array_keys(Permissions::ROLES), ['super-admin']) as $role) {
            $this->assertArrayHasKey($role, Permissions::matrix());
            $this->assertNotEmpty(Permissions::matrix()[$role]);
        }
    }

    public function test_marketing_cannot_reach_admin_pages(): void
    {
        $this->actingAsRole('marketing');
        $this->get('/')->assertOk();
        $this->get(route('admin.settings.edit'))->assertForbidden();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.audit.index'))->assertForbidden();
    }

    public function test_admin_cannot_manage_settings_but_super_admin_can(): void
    {
        $this->actingAsRole('admin');
        $this->get(route('admin.settings.edit'))->assertForbidden();
        $this->actingAsRole('super-admin');
        foreach (['admin.settings.edit', 'admin.users.index', 'admin.tax-rates.index', 'admin.currencies.index', 'admin.sequences.index', 'admin.audit.index', 'profile.edit'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_settings_update_is_saved_and_audited(): void
    {
        $this->actingAsRole('super-admin');
        $payload = collect(\App\Support\SettingsSchema::GROUPS)->flatMap(fn ($f) => array_keys($f))
            ->mapWithKeys(fn ($k) => [\App\Support\SettingsSchema::input($k) => Setting::get($k)])->all();
        $payload['company__name'] = 'Société test';
        $payload['company__tax_id'] = '1234567/A/M/000';
        $this->put(route('admin.settings.update'), $payload)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('Société test', Setting::get('company.name'));
        $this->assertTrue(AuditLog::where('action', 'settings.updated')->exists());
    }

    public function test_tax_rate_validation_and_single_default(): void
    {
        $this->actingAsRole('super-admin');
        $this->post(route('admin.tax-rates.store'), ['name' => 'X', 'rate' => '150'])->assertSessionHasErrors('rate');
        $this->post(route('admin.tax-rates.store'), ['name' => 'Taux test', 'rate' => '12.5', 'is_default' => '1', 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(1, TaxRate::where('is_default', true)->count());
        $this->assertTrue(TaxRate::where('name', 'Taux test')->value('is_default'));
    }

    public function test_cannot_remove_last_super_admin_or_disable_self(): void
    {
        $me = $this->actingAsRole('super-admin');
        $this->put(route('admin.users.update', $me), ['name' => $me->name, 'email' => $me->email, 'locale' => 'fr', 'roles' => ['admin'], 'is_active' => '1'])
            ->assertSessionHasErrors('roles');
        $this->assertTrue($me->fresh()->hasRole('super-admin'));
        $other = $this->makeUser();
        $other->assignRole('super-admin');
        $this->put(route('admin.users.update', $me), ['name' => $me->name, 'email' => $me->email, 'locale' => 'fr', 'roles' => ['super-admin'], 'is_active' => '0'])
            ->assertSessionHasErrors('is_active');
    }

    public function test_user_creation_with_roles(): void
    {
        $this->actingAsRole('super-admin');
        $this->post(route('admin.users.store'), [
            'name' => 'Nouvelle', 'email' => 'Nouvelle@Example.test', 'locale' => 'ar', 'roles' => ['finance', 'purchasing'],
            'password' => 'Long-password-123', 'password_confirmation' => 'Long-password-123', 'is_active' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.users.index'));
        $admin = Admin::findByEmail('nouvelle@example.test');
        $this->assertNotNull($admin, 'le compte doit être créé sur le site');
        $this->assertTrue($admin->checkPassword('Long-password-123'));
        $u = User::where('admin_id', $admin->id)->firstOrFail();
        $this->assertTrue($u->hasAllRoles(['finance', 'purchasing']));
        $this->assertTrue($u->requiresTwoFactor());
    }

    public function test_existing_site_admin_can_be_granted_access(): void
    {
        $this->actingAsRole('super-admin');
        $admin = Admin::register('existant@example.test', 'Existant', 'Correct-horse-42');
        $this->get(route('admin.users.index'))->assertOk()->assertSee('existant@example.test');
        $this->post(route('admin.users.grant', $admin))->assertRedirect();
        $this->assertTrue(User::where('admin_id', $admin->id)->exists());
    }

    public function test_grant_access_command(): void
    {
        $admin = Admin::register('owner@example.test', 'Owner', 'Correct-horse-42');
        $this->artisan('crm:grant-access', ['email' => 'OWNER@example.test'])->assertSuccessful();
        $this->assertTrue(User::where('admin_id', $admin->id)->firstOrFail()->hasRole('super-admin'));
        $this->artisan('crm:grant-access', ['email' => 'owner@example.test', '--role' => 'nope'])->assertFailed();
        $this->artisan('crm:grant-access', ['email' => 'new@example.test'])
            ->expectsConfirmation("Aucun compte du site pour new@example.test. Le créer (il aura aussi accès à l'administration du site) ?", 'yes')
            ->expectsQuestion('Nom', 'Nouveau')
            ->expectsQuestion('Mot de passe (12 caractères minimum, lettres et chiffres)', 'Correct-horse-42')
            ->assertSuccessful();
        $this->assertTrue(Admin::findByEmail('new@example.test')->checkPassword('Correct-horse-42'));
    }

    public function test_company_contact_comes_from_site_settings(): void
    {
        DB::connection('site')->table('site_settings')->insert([
            ['setting_key' => 'contact_email', 'setting_value' => 'contact@site.test'],
            ['setting_key' => 'address_tunis', 'setting_value' => 'Adresse Tunis test'],
        ]);
        SiteSetting::flush();
        $this->assertSame('contact@site.test', Setting::get('company.email'));
        $this->actingAsRole('super-admin');
        $this->get(route('admin.settings.edit'))->assertOk()->assertSee('Adresse Tunis test');
        // Le CRM n'écrit jamais dans les paramètres du site.
        Setting::put(['company.email' => 'autre@crm.test']);
        $this->assertSame('contact@site.test', DB::connection('site')->table('site_settings')->where('setting_key', 'contact_email')->value('setting_value'));
    }

    public function test_number_sequence_is_continuous_and_restarts_each_year(): void
    {
        $year = (int) now()->format('Y');
        $this->assertSame("FAC-$year-0001", NumberSequence::next('invoice', $year));
        $this->assertSame("FAC-$year-0002", NumberSequence::next('invoice', $year));
        $this->assertSame('FAC-' . ($year + 1) . '-0001', NumberSequence::next('invoice', $year + 1));
        $this->assertSame("DEV-$year-0001", NumberSequence::next('quote', $year));
    }

    public function test_sequence_next_number_cannot_decrease(): void
    {
        $this->actingAsRole('super-admin');
        $year = (int) now()->format('Y');
        NumberSequence::next('invoice', $year);
        NumberSequence::next('invoice', $year); // prochain = 3
        $seq = fn ($n) => ['seq' => [
            'quote' => ['prefix' => 'DEV', 'padding' => 4, 'next_number' => 1],
            'invoice' => ['prefix' => 'FAC', 'padding' => 4, 'next_number' => $n],
            'credit_note' => ['prefix' => 'AV', 'padding' => 4, 'next_number' => 1],
            'project' => ['prefix' => 'PRJ', 'padding' => 4, 'next_number' => 1],
            'purchase_order' => ['prefix' => 'BC', 'padding' => 4, 'next_number' => 1],
        ]];
        $this->put(route('admin.sequences.update'), $seq(2))->assertSessionHasErrors('seq.invoice.next_number');
        $this->put(route('admin.sequences.update'), $seq(50))->assertSessionHasNoErrors();
        $this->assertSame("FAC-$year-0050", NumberSequence::next('invoice', $year));
    }

    public function test_arabic_interface_is_rtl(): void
    {
        $this->actingAsRole('marketing', ['locale' => 'ar']);
        $this->get('/')->assertOk()->assertSee('dir="rtl"', false)->assertSee('lang="ar"', false);
    }

    public function test_security_headers_are_sent(): void
    {
        $r = $this->get(route('login'));
        $r->assertHeader('X-Frame-Options', 'DENY');
        $this->assertStringContainsString("script-src 'self'", $r->headers->get('Content-Security-Policy'));
    }
}

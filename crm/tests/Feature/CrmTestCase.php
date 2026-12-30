<?php

namespace Tests\Feature;

use App\Models\Site\Admin;
use App\Models\Site\SiteSetting;
use App\Models\User;
use App\Support\SiteSchema;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

abstract class CrmTestCase extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;
    protected string $seeder = DatabaseSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();
        // Base de test en mémoire : la connexion « site » (sans préfixe) partage la même base que le CRM.
        DB::connection('site')->setPdo(DB::connection()->getPdo());
        SiteSchema::create();
        SiteSetting::flush();
    }

    /** Compte du site + accès CRM. */
    protected function makeUser(string $password = 'Correct-horse-42', array $admin = [], array $user = []): User
    {
        $a = Admin::register($admin['email'] ?? fake()->unique()->safeEmail(), $admin['name'] ?? fake()->name(), $password);
        if (array_key_exists('is_active', $admin)) {
            $a->forceFill(['is_active' => $admin['is_active']])->save();
        }
        return User::factory()->create(['admin_id' => $a->id] + $user);
    }

    /** Utilisateur connecté, double authentification considérée comme validée pour la session. */
    protected function actingAsRole(string $role, array $attributes = []): User
    {
        $user = $this->makeUser('Correct-horse-42', array_intersect_key($attributes, ['name' => 1, 'email' => 1]), array_diff_key($attributes, ['name' => 1, 'email' => 1]));
        $user->assignRole($role);
        $this->actingAs($user, 'web')->withSession(['2fa.passed' => true]);
        if ($user->requiresTwoFactor()) {
            $user->forceFill(['two_factor_secret' => 'JBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => now()])->save();
        }
        return $user;
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Site\Admin;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Installation : donne l'accès au CRM à un compte administrateur du site (même e-mail, même mot de passe).
 * Si le compte n'existe pas encore sur le site, il est créé.
 *   php artisan crm:grant-access vous@example.com            (rôle super admin)
 *   php artisan crm:grant-access vous@example.com --role=finance
 */
class GrantAccess extends Command
{
    protected $signature = 'crm:grant-access {email} {--role=super-admin}';
    protected $description = 'Donne l\'accès au CRM à un compte administrateur du site (le crée si besoin)';

    public function handle(): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));
        $role = (string) $this->option('role');
        if (!array_key_exists($role, Permissions::ROLES)) {
            $this->error('Rôle inconnu. Rôles : ' . implode(', ', array_keys(Permissions::ROLES)));
            return self::FAILURE;
        }
        $admin = Admin::findByEmail($email);
        if ($admin === null) {
            if (!$this->confirm("Aucun compte du site pour {$email}. Le créer (il aura aussi accès à l'administration du site) ?", true)) {
                return self::FAILURE;
            }
            $name = (string) $this->ask('Nom');
            $password = (string) $this->secret('Mot de passe (12 caractères minimum, lettres et chiffres)');
            $v = Validator::make(compact('name', 'email', 'password'), [
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'email', 'max:190'],
                'password' => ['required', Password::min(12)->letters()->numbers()],
            ]);
            if ($v->fails()) {
                foreach ($v->errors()->all() as $error) {
                    $this->error($error);
                }
                return self::FAILURE;
            }
            $admin = Admin::register($email, $name, $password);
        } elseif (!$admin->is_active) {
            $this->error('Ce compte est désactivé sur le site.');
            return self::FAILURE;
        }
        $user = User::query()->firstOrCreate(['admin_id' => $admin->id], ['locale' => 'fr', 'is_active' => true]);
        $user->forceFill(['is_active' => true])->save();
        $user->assignRole($role);
        $this->info("Accès CRM ({$role}) donné à {$admin->email}. Connexion avec le mot de passe du site.");
        return self::SUCCESS;
    }
}

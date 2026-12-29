<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/** Crée le premier super admin (installation) : php artisan crm:create-admin */
class CreateAdmin extends Command
{
    protected $signature = 'crm:create-admin {--name=} {--email=}';
    protected $description = 'Crée un compte super admin (la double authentification sera demandée à la première connexion)';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Nom');
        $email = $this->option('email') ?: $this->ask('E-mail');
        $password = $this->secret('Mot de passe (12 caractères minimum, lettres et chiffres)');
        $v = Validator::make(compact('name', 'email', 'password'), [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', Password::min(12)->letters()->numbers()],
        ]);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $error) {
                $this->error($error);
            }
            return self::FAILURE;
        }
        $user = User::query()->create(['name' => $name, 'email' => $email, 'password' => Hash::make($password), 'locale' => 'fr', 'is_active' => true]);
        $user->assignRole('super-admin');
        $this->info("Super admin créé : {$email}");
        return self::SUCCESS;
    }
}

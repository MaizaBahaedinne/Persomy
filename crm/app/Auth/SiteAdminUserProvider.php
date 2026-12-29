<?php

namespace App\Auth;

use App\Models\Site\Admin;
use App\Models\User;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Authentification par les comptes du site : l'e-mail et le mot de passe sont vérifiés dans la table
 * `admins` du site, puis l'accès CRM correspondant (crm_users) est chargé.
 */
class SiteAdminUserProvider extends EloquentUserProvider
{
    public function retrieveByCredentials(array $credentials): ?Authenticatable
    {
        $email = $credentials['email'] ?? null;
        if (!is_string($email) || $email === '') {
            return null;
        }
        $admin = Admin::findByEmail($email);
        if ($admin === null || !$admin->is_active) {
            return null;
        }
        $query = User::query()->where('admin_id', $admin->id);
        foreach ($credentials as $key => $value) {
            if (!in_array($key, ['email', 'password', 'password_confirmation', 'token'], true)) {
                $query->where($key, $value);
            }
        }
        $user = $query->first();
        $user?->setRelation('admin', $admin);
        return $user;
    }

    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        /** @var User $user */
        return isset($credentials['password']) && $user->admin !== null && $user->admin->checkPassword((string) $credentials['password']);
    }

    /** Même règle que le site : nouveau hash si l'algorithme par défaut de PHP a changé. */
    public function rehashPasswordIfRequired(Authenticatable $user, array $credentials, bool $force = false): void
    {
        /** @var User $user */
        if ($user->admin !== null && ($force || password_needs_rehash((string) $user->admin->password_hash, PASSWORD_DEFAULT))) {
            $user->admin->setPassword((string) $credentials['password']);
        }
    }
}

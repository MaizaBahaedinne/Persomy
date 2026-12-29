<?php

namespace App\Models\Site;

use Illuminate\Database\Eloquent\Model;

/**
 * Compte administrateur du site vitrine (table `admins`), partagé avec le CRM :
 * même e-mail, même nom, même mot de passe. Le hash est celui de password_hash() (bcrypt),
 * lisible par le site et par le CRM.
 */
class Admin extends Model
{
    protected $connection = 'site';
    protected $table = 'admins';
    protected $fillable = ['email', 'name', 'is_active'];
    protected $hidden = ['password_hash'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'last_login_at' => 'datetime'];
    }

    public static function findByEmail(string $email): ?self
    {
        return static::query()->where('email', mb_strtolower(trim($email)))->first();
    }

    /** Crée un compte administrateur du site (il donne aussi accès à l'administration du site). */
    public static function register(string $email, string $name, string $password): self
    {
        $admin = new self(['email' => $email, 'name' => $name, 'is_active' => true]);
        $admin->forceFill(['password_hash' => password_hash($password, PASSWORD_DEFAULT)])->save();
        return $admin;
    }

    public function setPassword(string $plain): void
    {
        $this->forceFill(['password_hash' => password_hash($plain, PASSWORD_DEFAULT)])->save();
    }

    public function checkPassword(string $plain): bool
    {
        return password_verify($plain, (string) $this->password_hash);
    }

    protected function setEmailAttribute(string $value): void
    {
        $this->attributes['email'] = mb_strtolower(trim($value));
    }
}

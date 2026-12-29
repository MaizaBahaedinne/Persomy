<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Site\Admin;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/**
 * Accès au CRM d'un compte administrateur du site.
 * Nom, e-mail et mot de passe sont ceux de la table `admins` du site (un seul compte pour les deux) ;
 * cette table ne garde que ce qui est propre au CRM : rôles, langue, accès actif, double authentification.
 */
#[Fillable(['admin_id', 'locale', 'is_active'])]
#[Hidden(['remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, HasRoles, Notifiable;

    /** Rôles pour lesquels la double authentification est obligatoire. */
    public const ROLES_REQUIRING_2FA = ['super-admin', 'admin', 'finance'];

    /** Champs jamais écrits dans le journal d'audit. */
    protected array $auditExclude = ['remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'last_login_at', 'last_login_ip'];

    /** Valeurs par défaut identiques à celles de la table (disponibles avant relecture en base). */
    protected $attributes = ['locale' => 'fr', 'is_active' => true];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }

    protected function name(): Attribute
    {
        return Attribute::get(fn () => $this->admin?->name);
    }

    protected function email(): Attribute
    {
        return Attribute::get(fn () => $this->admin?->email);
    }

    /** Connexion possible : accès CRM actif et compte du site actif. */
    public function canSignIn(): bool
    {
        return $this->is_active && (bool) $this->admin?->is_active;
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getAuthPassword(): string
    {
        return (string) $this->admin?->password_hash;
    }

    /** Modifie le mot de passe commun au site et au CRM. */
    public function setSharedPassword(string $plain): void
    {
        $this->admin->setPassword($plain);
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    public function requiresTwoFactor(): bool
    {
        return $this->hasAnyRole(self::ROLES_REQUIRING_2FA);
    }
}

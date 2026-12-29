<?php

namespace Database\Factories;

use App\Models\Site\Admin;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Accès CRM rattaché à un compte du site créé pour l'occasion (tests).
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'admin_id' => fn () => Admin::register(fake()->unique()->safeEmail(), fake()->name(), 'password-123456')->id,
            'locale' => 'fr',
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }
}

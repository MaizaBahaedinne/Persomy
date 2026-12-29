<?php

namespace App\Models\Site;

use Illuminate\Database\Eloquent\Model;

/** Demande du formulaire de contact du site (table contact_submissions). Gérée depuis le CRM (section Site web > Messages). */
class Submission extends Model
{
    protected $connection = 'site';
    protected $table = 'contact_submissions';
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime', 'consent' => 'boolean'];
    }
}

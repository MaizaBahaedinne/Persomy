<?php

namespace App\Support;

/** État de l'envoi d'e-mails : tant que le SMTP n'est pas configuré (MAIL_MAILER=log), rien ne part réellement. */
final class Mailer
{
    public static function ready(): bool
    {
        return config('mail.default') !== 'log' && filled(config('mail.from.address'));
    }
}

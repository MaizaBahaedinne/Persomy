<?php

namespace App\Support;

use App\Models\Event;
use App\Models\Lead;
use Illuminate\Support\Collection;

/** Génération d'un calendrier iCalendar (RFC 5545), en lecture seule. */
final class Ical
{
    /** @param Collection<int,Event> $events @param Collection<int,Lead> $deadlines */
    public static function calendar(Collection $events, Collection $deadlines): string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'crm';
        $stamp = gmdate('Ymd\THis\Z');
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Persomy//CRM//FR', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'X-WR-CALNAME:Persomy CRM'];
        foreach ($events as $e) {
            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:event-' . $e->id . '@' . $host;
            $lines[] = 'DTSTAMP:' . $stamp;
            if ($e->all_day) {
                $lines[] = 'DTSTART;VALUE=DATE:' . $e->starts_at->format('Ymd');
                $lines[] = 'DTEND;VALUE=DATE:' . $e->ends_at->copy()->addDay()->format('Ymd');
            } else {
                $lines[] = 'DTSTART:' . $e->starts_at->copy()->utc()->format('Ymd\THis\Z');
                $lines[] = 'DTEND:' . $e->ends_at->copy()->utc()->format('Ymd\THis\Z');
            }
            $lines[] = 'SUMMARY:' . self::escape($e->title);
            if ($e->location) {
                $lines[] = 'LOCATION:' . self::escape($e->location);
            }
            if ($e->description) {
                $lines[] = 'DESCRIPTION:' . self::escape($e->description);
            }
            $lines[] = 'END:VEVENT';
        }
        foreach ($deadlines as $l) {
            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:lead-' . $l->id . '@' . $host;
            $lines[] = 'DTSTAMP:' . $stamp;
            $lines[] = 'DTSTART;VALUE=DATE:' . $l->next_action_on->format('Ymd');
            $lines[] = 'DTEND;VALUE=DATE:' . $l->next_action_on->copy()->addDay()->format('Ymd');
            $lines[] = 'SUMMARY:' . self::escape('↻ ' . $l->title);
            $lines[] = 'END:VEVENT';
        }
        $lines[] = 'END:VCALENDAR';
        return implode("\r\n", array_map(self::fold(...), $lines)) . "\r\n";
    }

    private static function escape(string $text): string
    {
        return str_replace(["\\", ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\;', '\,', '\n', '\n', '\n'], $text);
    }

    /** Lignes de 75 octets maximum, sans couper un caractère UTF-8. */
    private static function fold(string $line): string
    {
        $out = '';
        while (strlen($line) > 75) {
            $cut = 75;
            while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) {
                $cut--;
            }
            $out .= substr($line, 0, $cut) . "\r\n ";
            $line = substr($line, $cut);
        }
        return $out . $line;
    }
}

<?php

namespace App\Support;

use App\Models\Card;

/**
 * Converts a card to the vCard 3.0 format.
 * Opening the .vcf file on a phone adds the contact with a single tap.
 */
class VCard
{
    public static function fromCard(Card $card): string
    {
        [$first, $last] = self::splitName($card->full_name);

        $lines = [
            'BEGIN:VCARD',
            'VERSION:3.0',
            'N:'.self::escape($last).';'.self::escape($first).';;;',
            'FN:'.self::escape($card->full_name),
        ];

        $optional = [
            'ORG' => $card->company,
            'TITLE' => $card->title,
            'TEL;TYPE=CELL' => $card->phone,
            'EMAIL;TYPE=INTERNET' => $card->email,
            'URL' => $card->website,
            'NOTE' => $card->bio,
        ];

        foreach ($optional as $key => $value) {
            if (filled($value)) {
                $lines[] = $key.':'.self::escape($value);
            }
        }

        if (filled($card->address)) {
            $lines[] = 'ADR;TYPE=WORK:;;'.self::escape($card->address).';;;;';
        }

        foreach ($card->links as $link) {
            $lines[] = 'URL;TYPE='.self::escape(mb_strtoupper($link->label)).':'.$link->url;
        }

        $lines[] = 'END:VCARD';

        // The vCard standard requires CRLF line endings.
        return implode("\r\n", $lines)."\r\n";
    }

    /** "Mary Ann Smith" → ["Mary Ann", "Smith"] */
    public static function splitName(string $fullName): array
    {
        $parts = preg_split('/\s+/', trim($fullName));
        $last = count($parts) > 1 ? array_pop($parts) : '';

        return [implode(' ', $parts), $last];
    }

    /** Escapes the characters that have a special meaning in vCard. */
    public static function escape(string $value): string
    {
        return str_replace(
            ['\\', ';', ',', "\r\n", "\n"],
            ['\\\\', '\;', '\,', '\n', '\n'],
            $value,
        );
    }
}

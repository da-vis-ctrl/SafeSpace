<?php

namespace App\Support;

/**
 * Stops contact details being swapped in peer chats, so conversations stay on SafeSpace where
 * the safeguards apply. Explains kindly why, instead of silently deleting anything.
 */
final class ContactInfoFilter
{
    private const PATTERNS = [
        'a phone number' => '/(?:\+?\d[\s\-().]*){9,}/',
        'an email address' => '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i',
        'a link' => '/\b(?:https?:\/\/|www\.)\S+|\b[a-z0-9\-]+\.(?:com|co\.ke|ke|org|net|me|ly|io|app)\b/i',
        'a social media handle' => '/(?:^|\s)@[A-Za-z0-9_.]{3,}/',
    ];

    /** @return string|null What kind of contact detail was found, or null if none. */
    public static function find(string $text): ?string
    {
        foreach (self::PATTERNS as $label => $pattern) {
            if (preg_match($pattern, $text)) {
                return $label;
            }
        }

        return null;
    }
}

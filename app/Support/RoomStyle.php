<?php

namespace App\Support;

/**
 * How a room looks: a colour (as a hue, so it works in light and dark mode) and a simple icon.
 * Purely visual. Rooms that aren't listed here get a steady colour worked out from their name.
 */
final class RoomStyle
{
    private const KNOWN = [
        'academic-stress' => [205, 'book'],
        'relationships' => [345, 'heart'],
        'loneliness' => [265, 'people'],
        'money' => [38, 'coins'],
        'wellbeing' => [155, 'moon'],
        'general' => [185, 'chat'],
        'first-year' => [95, 'people'],
        'attachment' => [225, 'book'],
        'late-night' => [250, 'moon'],
        'exam-season' => [20, 'book'],
    ];

    /** SVG path data for each icon (24 x 24, drawn with a stroke). */
    private const ICONS = [
        'book' => 'M4 5.5A2.5 2.5 0 0 1 6.5 3H11v16H6.5A2.5 2.5 0 0 0 4 21.5zM20 5.5A2.5 2.5 0 0 0 17.5 3H13v16h4.5a2.5 2.5 0 0 1 2.5 2.5z',
        'heart' => 'M12 20s-7-4.4-9-8.6C1.6 8.2 3.6 5 6.8 5c2 0 3.4 1.1 5.2 3 1.8-1.9 3.2-3 5.2-3 3.2 0 5.2 3.2 3.8 6.4C19 15.6 12 20 12 20z',
        'people' => 'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM2.5 20c.6-3.4 3.3-5.5 6.5-5.5s5.9 2.1 6.5 5.5M16 4.6a3.3 3.3 0 0 1 0 6.3M18 14.8c2 .7 3.2 2.5 3.5 5.2',
        'coins' => 'M12 3c4.4 0 8 1.6 8 3.5S16.4 10 12 10 4 8.4 4 6.5 7.6 3 12 3zM4 6.5v5c0 1.9 3.6 3.5 8 3.5s8-1.6 8-3.5v-5M4 11.5v5c0 1.9 3.6 3.5 8 3.5s8-1.6 8-3.5v-5',
        'moon' => 'M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z',
        'chat' => 'M4 5.5A1.5 1.5 0 0 1 5.5 4h13A1.5 1.5 0 0 1 20 5.5v9a1.5 1.5 0 0 1-1.5 1.5H9l-5 4z',
    ];

    public static function hue(string $slug): int
    {
        return self::KNOWN[$slug][0] ?? crc32($slug) % 360;
    }

    public static function iconPath(string $slug): string
    {
        return self::ICONS[self::KNOWN[$slug][1] ?? 'chat'];
    }
}

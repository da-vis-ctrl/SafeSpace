<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\User;

/**
 * The mood check-in scale and feeling tags.
 *
 * The database stores the mood as a number from 1 to 5; the faces and words are only how it is shown.
 * These are SELF-REPORTED feelings. They are not a diagnosis and not a risk score.
 */
final class Moods
{
    // Emojis written as codes (\u{...}) so the file stays plain text on every computer.
    public const LEVELS = [
        1 => ['emoji' => "\u{1F61E}", 'label' => 'Very low'],
        2 => ['emoji' => "\u{1F641}", 'label' => 'Low'],
        3 => ['emoji' => "\u{1F610}", 'label' => 'Okay'],
        4 => ['emoji' => "\u{1F642}", 'label' => 'Good'],
        5 => ['emoji' => "\u{1F604}", 'label' => 'Very good'],
    ];

    public const FEELINGS = [
        'angry' => 'Angry',
        'anxious' => 'Anxious',
        'sad' => 'Sad',
        'tired' => 'Tired',
        'lonely' => 'Lonely',
        'stressed' => 'Stressed',
        'calm' => 'Calm',
        'grateful' => 'Grateful',
        'hopeful' => 'Hopeful',
        'happy' => 'Happy',
    ];

    public static function level(int $mood): array
    {
        return self::LEVELS[$mood] ?? ['emoji' => '', 'label' => 'Not recorded'];
    }

    /** Mood check-ins are for students and peer supporters, not staff accounts. */
    public static function allowedFor(?User $user): bool
    {
        return $user !== null
            && ($user->hasRole(Role::Student) || $user->hasRole(Role::PeerSupporter));
    }
}
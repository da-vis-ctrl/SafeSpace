<?php

namespace App\Services;

use App\Models\User;
use RuntimeException;

/**
 * Generates friendly, easy-to-type pseudonyms such as "CalmRiver42".
 *
 * PRIVACY: students never type their own alias, so a real name
 * (or an offensive one) cannot be chosen.
 */
class AliasGenerator
{
    /** Calm, neutral words only; nothing negative or mental-health related. */
    private const ADJECTIVES = [
        'Calm', 'Brave', 'Gentle', 'Kind', 'Bright', 'Quiet', 'Happy', 'Steady',
        'Warm', 'Clever', 'Bold', 'Cheerful', 'Golden', 'Lively', 'Lucky', 'Patient',
        'Proud', 'Swift', 'Sunny', 'Wise', 'Honest', 'Humble', 'Jolly', 'Merry',
        'Noble', 'Peaceful', 'Polite', 'Smart', 'Strong', 'Sweet', 'Tidy', 'Witty',
        'Brisk', 'Eager', 'Fair', 'Grand', 'Keen', 'Mellow', 'Neat', 'Hopeful',
    ];

    private const NOUNS = [
        'River', 'Mango', 'Cedar', 'Falcon', 'Baobab', 'Acacia', 'Zebra', 'Giraffe',
        'Eagle', 'Sunrise', 'Meadow', 'Ocean', 'Lake', 'Valley', 'Breeze', 'Comet',
        'Star', 'Moon', 'Pebble', 'Willow', 'Lantern', 'Harbor', 'Garden', 'Forest',
        'Island', 'Canyon', 'Rainbow', 'Sparrow', 'Dolphin', 'Panda', 'Otter', 'Robin',
        'Tulip', 'Lotus', 'Orchid', 'Coconut', 'Papaya', 'Pine', 'Summit', 'Horizon',
    ];

    /** Give up after this many clashes (extremely unlikely with 144,000 options). */
    private const MAX_ATTEMPTS = 20;

    public function generate(): string
    {
        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            $alias = $this->candidate();

            if (! $this->isTaken($alias)) {
                return $alias;
            }
        }

        throw new RuntimeException('Could not generate a unique alias. Please try again.');
    }

    /** One random combination, e.g. "CalmRiver42". random_int() is unpredictable. */
    public function candidate(): string
    {
        return self::ADJECTIVES[random_int(0, count(self::ADJECTIVES) - 1)]
            . self::NOUNS[random_int(0, count(self::NOUNS) - 1)]
            . random_int(10, 99);
    }

    /**
     * Case-insensitive: "calmriver42" counts as taken if "CalmRiver42" exists.
     * SECURITY: the "?" is a query binding, so the value can never be run as SQL.
     */
    public function isTaken(string $alias): bool
    {
        return User::whereRaw('LOWER(alias) = ?', [strtolower($alias)])->exists();
    }
}
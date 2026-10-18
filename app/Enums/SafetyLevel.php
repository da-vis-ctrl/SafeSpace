<?php

namespace App\Enums;

/**
 * Safety-ROUTING categories, not medical diagnoses.
 * What happens at each level must be confirmed with the counselling office.
 */
enum SafetyLevel: string
{
    case None = 'NONE';
    case Low = 'LOW';
    case Moderate = 'MODERATE';
    case High = 'HIGH';
    case Crisis = 'CRISIS';

    /** Higher number = higher risk. */
    public function rank(): int
    {
        return match ($this) {
            self::None => 0,
            self::Low => 1,
            self::Moderate => 2,
            self::High => 3,
            self::Crisis => 4,
        };
    }

    public function isAtLeast(self $other): bool
    {
        return $this->rank() >= $other->rank();
    }

    /** HIGH and CRISIS always go to a human counsellor. */
    public function needsCounsellorReview(): bool
    {
        return $this->isAtLeast(self::High);
    }
}

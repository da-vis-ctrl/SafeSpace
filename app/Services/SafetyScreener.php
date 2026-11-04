<?php

namespace App\Services;

use App\Enums\SafetyLevel;
use App\Models\SafetyEvent;
use App\Models\SafetyTerm;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Checks text against the safety word list (safety_terms).
 *
 * SAFETY: the levels are ROUTING categories, not diagnoses. The word list is a PLACEHOLDER
 * until the counselling office supplies a reviewed one (Gate C). Journals are never screened.
 */
class SafetyScreener
{
    /** @var array<int, array{phrase: string, level: SafetyLevel, weight: int}>|null */
    private ?array $terms = null;

    /** @return array{level: SafetyLevel, score: int} */
    public function assess(?string ...$texts): array
    {
        $haystack = mb_strtolower(implode("\n", array_filter($texts)));
        $level = SafetyLevel::None;
        $score = 0;

        foreach ($this->terms() as $term) {
            // Whole words only, so "stressed" doesn't match inside "unstressed".
            $pattern = '/(?<![\pL\pN])' . preg_quote($term['phrase'], '/') . '(?![\pL\pN])/u';

            if (preg_match($pattern, $haystack)) {
                $score += $term['weight'];
                if ($term['level']->rank() > $level->rank()) {
                    $level = $term['level'];
                }
            }
        }

        return ['level' => $level, 'score' => $score];
    }

    /** Should content at this level be held back until a person has looked at it? */
    public function shouldHold(SafetyLevel $level): bool
    {
        return $level->isAtLeast(SafetyLevel::from(config('safespace.safety.hold_from_level', 'HIGH')));
    }

    /**
     * Records a flag for counsellors when the level needs a person (HIGH and CRISIS).
     * PRIVACY: the flag stores the level and score only, never the text itself.
     */
    public function flag(User $author, Model $source, SafetyLevel $level, int $score): ?SafetyEvent
    {
        if (! $level->needsCounsellorReview()) {
            return null;
        }

        $event = new SafetyEvent(['level' => $level, 'score' => $score]);
        $event->user()->associate($author);
        $event->source()->associate($source);
        $event->save();

        return $event;
    }

    private function terms(): array
    {
        return $this->terms ??= SafetyTerm::active()->get()
            ->map(fn (SafetyTerm $term) => [
                'phrase' => $term->phrase,
                'level' => $term->level,
                'weight' => $term->weight,
            ])->all();
    }
}

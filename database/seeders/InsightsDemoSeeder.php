<?php

namespace Database\Seeders;

use App\Models\MoodEntry;
use App\Models\User;
use App\Models\WellnessEvent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class InsightsDemoSeeder extends Seeder
{
    /**
     * SCRIPTED demo cohort (is_seed = true) so the anonymous insights page has enough
     * students to show some numbers. These accounts only have mood check-ins and event
     * interest: no posts, chats or requests, so they don't clutter the rest of the demo.
     */
    public function run(): void
    {
        $events = WellnessEvent::orderBy('starts_at')->take(2)->get();

        foreach (range(1, 14) as $i) {
            $user = User::factory()->create(['alias' => 'Cohort' . Str::padLeft((string) $i, 2, '0') . 'Demo']);
            $user->forceFill(['is_seed' => true])->save();

            // Check-ins on most days of the last 8 weeks, gently improving towards now.
            foreach (range(0, 55) as $daysAgo) {
                if (($i + $daysAgo) % 3 === 0) {
                    continue;
                }
                $base = 2.6 + (55 - $daysAgo) / 55 * 1.1;
                MoodEntry::forceCreate([
                    'user_id' => $user->id,
                    'mood' => max(1, min(5, (int) round($base + (($i * 7 + $daysAgo) % 5 - 2) * 0.5))),
                    'entry_date' => now()->subDays($daysAgo)->toDateString(),
                    'is_seed' => true,
                ]);
            }

            if ($events->isNotEmpty() && $i <= 12) {
                $events->first()->interestedUsers()->syncWithoutDetaching([$user->id]);
            }
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\WellnessResource;
use Illuminate\Database\Seeder;

class ResourceSeeder extends Seeder
{
    /**
     * SAFETY: no phone numbers are invented. Every item is UNVERIFIED until the
     * counselling office confirms it, and pages must show a "sample" label until then.
     */
    public function run(): void
    {
        $resources = [
            [
                'category' => 'emergency',
                'title' => 'National emergency services',
                'description' => 'Police, ambulance and fire in an emergency (to be confirmed by the counselling office for display).',
                'phone' => '999 / 112',
                'show_in_crisis_panel' => true,
            ],
            [
                'category' => 'counselling',
                'title' => 'University Counselling Office',
                'description' => 'Contact details and opening hours to be provided by the counselling office.',
                'phone' => null,
                'show_in_crisis_panel' => true,
            ],
            [
                'category' => 'self_help',
                'title' => 'Box breathing (4-4-4-4)',
                'description' => 'A short breathing exercise for moments of stress.',
                'body' => "Breathe in slowly for 4 counts.\nHold for 4 counts.\nBreathe out for 4 counts.\nHold for 4 counts.\nRepeat four times.",
            ],
            [
                'category' => 'self_help',
                'title' => '5-4-3-2-1 grounding',
                'description' => 'Bring your attention back to the present moment.',
                'body' => "Notice 5 things you can see, 4 things you can touch, 3 things you can hear, 2 things you can smell and 1 thing you can taste.",
            ],
            [
                'category' => 'article',
                'title' => 'Better sleep during exams',
                'description' => 'Simple habits that help when revision keeps you up late.',
                'body' => "Keep a regular bedtime, put your phone away 30 minutes before sleep, and avoid heavy studying in bed.",
            ],
            [
                'category' => 'article',
                'title' => 'Planning revision when everything is due at once',
                'description' => 'Break big workloads into small, manageable blocks.',
                'body' => "List every deadline, start with the nearest or hardest, and study in short blocks with breaks.",
            ],
        ];

        foreach ($resources as $position => $resource) {
            WellnessResource::forceCreate($resource + [
                'is_verified' => false,
                'sort_order' => $position + 1,
                'is_seed' => true,
            ]);
        }
    }
}
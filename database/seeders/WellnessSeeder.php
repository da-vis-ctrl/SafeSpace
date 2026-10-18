<?php

namespace Database\Seeders;

use App\Models\JournalEntry;
use App\Models\MoodEntry;
use App\Models\User;
use Illuminate\Database\Seeder;

class WellnessSeeder extends Seeder
{
    /**
     * SCRIPTED wellness data for DemoStudent (is_seed = true), so the mood
     * chart and journal pages have realistic content in demos.
     */
    public function run(): void
    {
        $student = User::where('alias', 'DemoStudent')->firstOrFail();

        // 30 days of moods (oldest first), with a dip around "exam week" in the middle.
        $moods = [4, 4, 3, 4, 5, 4, 3, 3, 4, 4, 3, 2, 3, 3, 2, 2, 3, 4, 4, 3, 4, 5, 4, 4, 3, 3, 4, 4, 5, 4];
        $notes = [
            4 => 'Good group discussion in class today.',
            11 => 'Two CATs this week, feeling the pressure.',
            14 => 'Barely slept, revising late again.',
            17 => 'Exams done for now. Relieved.',
            21 => 'Went for a walk with friends.',
        ];

        foreach ($moods as $day => $mood) {
            MoodEntry::factory()->create([
                'user_id' => $student->id,
                'mood' => $mood,
                'note' => $notes[$day] ?? null,
                'entry_date' => today()->subDays(count($moods) - 1 - $day)->toDateString(),
            ]);
        }

        $journals = [
            ['Settling into the semester', 'The first weeks have been busy. I am still figuring out my timetable, but I like most of my units.'],
            ['Exam week thoughts', 'I feel behind in Data Structures. Making a plan for tomorrow helped me feel a bit calmer tonight.'],
            ['Things that helped this week', 'Studying in short blocks, sleeping before midnight twice, and talking to my roommate.'],
        ];

        foreach ($journals as $index => [$title, $body]) {
            JournalEntry::factory()->create([
                'user_id' => $student->id,
                'title' => $title,
                'body' => $body,
                'created_at' => now()->subDays(20 - ($index * 8)),
            ]);
        }
    }
}
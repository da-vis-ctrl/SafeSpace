<?php

namespace Database\Seeders;

use App\Models\Campus;
use App\Models\User;
use App\Models\WellnessEvent;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    /** SCRIPTED demo events (is_seed = true). Locations are labelled as demo data. */
    public function run(): void
    {
        $counsellor = User::where('alias', 'DemoCounsellor')->firstOrFail();
        $main = Campus::where('slug', 'main')->first();

        $events = [
            ['Exam stress workshop', 'workshop', 'Practical ways to plan revision, sleep better and calm exam nerves. Bring your timetable.', 'Counselling office (demo location)', 2, 14, 90, $main?->id],
            ['First-years support circle', 'group', 'A relaxed weekly group for first-years settling in. Come as you are; listening is fine.', 'Online', 4, 17, 60, null],
            ['Sunset walk and talk', 'activity', 'A gentle evening walk around campus with peer supporters. A good way to meet people.', 'Main gate (demo location)', 6, 17, 60, $main?->id],
            ['Money and HELB clinic', 'talk', 'Budgeting tips and how to get help when HELB is late. Finance office staff will answer questions.', 'Hall 2 (demo location)', 9, 11, 60, null],
        ];

        foreach ($events as [$title, $category, $description, $location, $inDays, $hour, $minutes, $campusId]) {
            $starts = now()->addDays($inDays)->setTime($hour, 0);
            $event = new WellnessEvent([
                'title' => $title, 'description' => $description, 'category' => $category, 'location' => $location,
                'starts_at' => $starts, 'ends_at' => $starts->clone()->addMinutes($minutes), 'campus_id' => $campusId, 'is_published' => true,
            ]);
            $event->organiser()->associate($counsellor);
            $event->is_seed = true;
            $event->save();
        }

        // SAFETY: no directory entries are seeded as confirmed. Only the counselling office can confirm them.
    }
}

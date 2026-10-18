<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;

class CommunitySeeder extends Seeder
{
    /**
     * SCRIPTED everyday posts for development and demos (is_seed = true).
     * SAFETY: no crisis or self-harm scenarios are scripted here. Those are
     * added only after review by the counselling office (Gate C).
     */
    public function run(): void
    {
        $students = User::factory()->count(5)->create(); // friendly generated aliases

        $posts = [
            ['academic-stress', 'Three CATs in one week', 'Anyone else have three CATs this week? I keep starting to revise one unit and then switching to another. How do you plan revision when everything is due at once?'],
            ['academic-stress', 'The 25-minute trick helped me', 'I tried studying for 25 minutes and then resting for 5. It made revising for Data Structures feel much less overwhelming. Sharing in case it helps someone.'],
            ['loneliness', 'First year and still finding my people', 'I moved from Kisumu for campus and most of my friends joined other universities. Weekends feel very quiet. How did you find your circle here?'],
            ['money', 'Waiting for HELB and feeling the pressure', 'My HELB disbursement has not come through yet and fees are due soon. Has anyone been through this? Who did you talk to at the finance office?'],
            ['wellbeing', 'Sleeping at 3am every night', 'My sleep has been all over the place since the semester started. Has anyone managed to fix their routine? What actually worked for you?'],
            ['relationships', 'Telling my parents I want to change course', 'I want to move from Commerce to IT but I am worried about how my parents will react. Has anyone had this conversation at home?'],
            ['general', 'Small win today', 'I went to the gym for the first time this semester. Small thing, but it felt good. What is one small win you had this week?'],
            ['general', 'Quiet study spots on campus?', 'The library gets really full in the afternoons. Where do you go when you need a calm place to read?'],
        ];

        foreach ($posts as $index => [$roomSlug, $title, $body]) {
            Post::factory()->create([
                'room_id' => Room::where('slug', $roomSlug)->value('id'),
                'user_id' => $students[$index % $students->count()]->id,
                'title' => $title,
                'body' => $body,
                'created_at' => now()->subHours(($index + 1) * 5), // spread out over the past two days
            ]);
        }
    }
}
<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Post;
use App\Models\Reaction;
use App\Models\Report;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;

class CommunitySeeder extends Seeder
{
    /**
     * SCRIPTED everyday community data for development and demos (is_seed = true).
     * SAFETY: no crisis or self-harm scenarios are scripted here. Those are
     * added only after review by the counselling office (Gate C).
     */
    public function run(): void
    {
        $students = User::factory()->count(5)->create(); // friendly generated aliases

        // --- Posts ---------------------------------------------------------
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

        $created = [];
        foreach ($posts as $index => [$roomSlug, $title, $body]) {
            $created[$title] = Post::factory()->create([
                'room_id' => Room::where('slug', $roomSlug)->value('id'),
                'user_id' => $students[$index % $students->count()]->id,
                'title' => $title,
                'body' => $body,
                'created_at' => now()->subHours(($index + 1) * 5), // spread out over the past two days
            ]);
        }

        // --- Comments: [post title, which student (0-4), text] ------------
        $comments = [
            ['Three CATs in one week', 1, 'Make a simple timetable and do the hardest unit first while your energy is high. It helped me last semester.'],
            ['First year and still finding my people', 2, 'Try joining a club. I met my closest friends at the drama club in first year.'],
            ['First year and still finding my people', 3, 'Same here. It honestly got easier by second semester, give it time.'],
            ['Waiting for HELB and feeling the pressure', 0, 'Visit the finance office early. They can sometimes give a letter allowing you to sit exams while you wait.'],
            ['Small win today', 4, 'That is great! Mine was finishing an assignment two days early.'],
        ];

        foreach ($comments as [$postTitle, $studentIndex, $body]) {
            Comment::factory()->create([
                'post_id' => $created[$postTitle]->id,
                'user_id' => $students[$studentIndex]->id,
                'body' => $body,
            ]);
        }

        // --- Reactions: two different students react to each post ---------
        $types = array_keys(config('safespace.reaction_types'));

        foreach ($created as $post) {
            foreach ($students->random(2) as $student) {
                $reaction = new Reaction(['type' => $types[array_rand($types)]]);
                $reaction->post()->associate($post);
                $reaction->user()->associate($student);
                $reaction->save();
            }
        }

        // --- One spam comment with an open report (for the moderation demo)
        $spam = Comment::factory()->create([
            'post_id' => $created['Quiet study spots on campus?']->id,
            'user_id' => $students[4]->id,
            'body' => 'Earn KSh 5,000 a day from your phone!!! DM me now',
        ]);

        $report = new Report(['reason' => 'spam', 'details' => 'Looks like a scam advert.']);
        $report->reporter()->associate($students[0]);
        $report->reportable()->associate($spam);
        $report->is_seed = true;
        $report->save();
    }
}
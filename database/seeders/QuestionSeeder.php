<?php

namespace Database\Seeders;

use App\Models\CounsellorQuestion;
use App\Models\User;
use Illuminate\Database\Seeder;

class QuestionSeeder extends Seeder
{
    /**
     * SCRIPTED demo questions for "Ask a counsellor". Synthetic text, written for the demo only.
     * The answers are general study and wellbeing information, not clinical advice, and should
     * be replaced by real counsellor answers.
     */
    public function run(): void
    {
        $student = User::where('alias', 'DemoStudent')->firstOrFail();
        $counsellor = User::where('alias', 'DemoCounsellor')->firstOrFail();

        $answered = [
            ['academic', 'I freeze when I sit down to revise and end up on my phone for hours. How do I actually start?',
             "Starting is often the hardest part, so make the first step tiny: open one set of notes and read for ten minutes. Put your phone in another room or switch on focus mode for that time. When the ten minutes are up, take a short break and decide whether to do another round.\n\nIf freezing keeps happening, or you notice it comes with a lot of worry, you're welcome to ask for a counsellor and we can work through it together.", 6],
            ['first_year', 'Everyone in my hostel already seems to have friends. Is it normal to feel this lonely in first year?',
             "Yes, it's very common, even if it doesn't look that way from the outside. Friendships at university usually take a whole semester or more to form. Small, regular contact helps: the same class, a club that meets weekly, or one of the support groups on the Events page.\n\nIf the loneliness feels heavy or doesn't ease, the support rooms and our peer mentors are good places to start.", 3],
        ];

        foreach ($answered as [$topic, $question, $answer, $daysAgo]) {
            $q = new CounsellorQuestion(['topic' => $topic, 'body' => $question]);
            $q->asker()->associate($student);
            $q->forceFill([
                'status' => 'answered',
                'public_question' => $question,
                'answer' => $answer,
                'answered_by' => $counsellor->id,
                'answered_at' => now()->subDays($daysAgo),
                'created_at' => now()->subDays($daysAgo + 1),
            ])->save();
        }

        $pending = new CounsellorQuestion(['topic' => 'money', 'body' => 'My HELB is late again and I keep worrying about rent. Who on campus can help with this?']);
        $pending->asker()->associate($student);
        $pending->save();
    }
}

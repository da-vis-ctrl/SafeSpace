<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\ChatMessage;
use App\Models\Conversation;
use App\Models\PeerApplication;
use App\Models\SupporterProfile;
use App\Models\User;
use Illuminate\Database\Seeder;

class PeerSupportSeeder extends Seeder
{
    /** SCRIPTED demo data (is_seed = true). Names and stories are invented. */
    public function run(): void
    {
        $counsellor = User::where('alias', 'DemoCounsellor')->firstOrFail();
        $peer = User::where('alias', 'DemoPeerSupporter')->firstOrFail();
        $student = User::where('alias', 'DemoStudent')->firstOrFail();

        // A demo mentor account (password: "password", like the other demo accounts).
        $mentor = User::factory()->create(['alias' => 'DemoMentor', 'role' => Role::PeerSupporter]);
        foreach (config('safespace.consent_versions') as $document => $version) {
            $mentor->consents()->create(['document' => $document, 'version' => $version, 'accepted_at' => now()]);
        }

        $profiles = [
            [$peer, [
                'kind' => 'peer',
                'headline' => 'I nearly gave up in second year, and found my way back',
                'story' => "Second year hit me hard. I failed two CATs, stopped going to class and felt like everyone else had it figured out. Talking to a counsellor and joining a study group turned it around. I'm happy to listen if you're in a similar place.",
                'topics' => ['academic', 'wellbeing', 'first_year'],
            ]],
            [$mentor, [
                'kind' => 'mentor',
                'display_name' => 'Grace W. (demo mentor)',
                'headline' => 'Graduate who balanced studies, work and family',
                'story' => "I studied while working part-time and supporting my younger siblings. Money worries and pressure from home were constant. I've learned a lot about asking for help early and planning around a busy life.",
                'credentials' => 'BSc Psychology graduate, trained peer mentor (demo data)',
                'topics' => ['money', 'relationships', 'wellbeing'],
            ]],
            [$counsellor, [
                'kind' => 'mentor',
                'headline' => 'University counsellor, here for a first conversation',
                'story' => "Sometimes it helps to talk things through before booking a session. I'm happy to listen and help you work out what kind of support would suit you.",
                'topics' => ['academic', 'relationships', 'wellbeing', 'loneliness'],
            ]],
        ];

        foreach ($profiles as [$owner, $fields]) {
            SupporterProfile::forceCreate($fields + [
                'user_id' => $owner->id,
                'accepting_chats' => true,
                'is_verified' => true,
                'verified_by' => $counsellor->id,
                'verified_at' => now()->subDays(3),
                'is_seed' => true,
            ]);
        }

        // An application waiting for a counsellor.
        $applicant = User::where('role', Role::Student)->where('alias', '!=', 'DemoStudent')->first();
        $application = new PeerApplication([
            'motivation' => 'I moved from upcountry and struggled to fit in during first year. Now I want to help new students feel less alone.',
            'experience' => 'Loneliness in first year, and learning to budget on HELB.',
            'availability' => 'Weekday evenings',
        ]);
        $application->user()->associate($applicant);
        $application->is_seed = true;
        $application->save();

        // A short demo chat between DemoStudent and DemoPeerSupporter.
        $conversation = new Conversation();
        $conversation->student()->associate($student);
        $conversation->supporter()->associate($peer);
        $conversation->forceFill(['is_seed' => true, 'last_message_at' => now()->subHour(), 'student_read_at' => now()->subHour()])->save();

        foreach ([
            [$student, 'Hi, I saw your profile. I have three CATs next week and I keep freezing when I try to revise.', 120],
            [$peer, "Hi, thanks for reaching out. That freezing feeling is really common, I had it too. Which unit feels the hardest right now?", 100],
            [$student, 'Data Structures. I do not even know where to start.', 60],
        ] as [$sender, $body, $minutesAgo]) {
            $message = new ChatMessage(['body' => $body]);
            $message->conversation()->associate($conversation);
            $message->sender()->associate($sender);
            $message->is_seed = true;
            $message->save();
            $message->forceFill(['created_at' => now()->subMinutes($minutesAgo)])->saveQuietly();
        }
    }
}

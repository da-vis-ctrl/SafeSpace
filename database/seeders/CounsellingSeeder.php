<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\SupportRequest;
use App\Models\User;
use Illuminate\Database\Seeder;

class CounsellingSeeder extends Seeder
{
    /** SCRIPTED counselling requests (is_seed = true) using the PLACEHOLDER workflow. */
    public function run(): void
    {
        $demoStudent = User::where('alias', 'DemoStudent')->firstOrFail();
        $counsellor = User::where('role', Role::Counsellor)->firstOrFail();
        $otherStudent = User::where('role', Role::Student)->where('id', '!=', $demoStudent->id)->firstOrFail();

        // 1. A new request waiting for a counsellor.
        SupportRequest::factory()->create([
            'student_id' => $demoStudent->id,
            'topic' => 'academic',
            'message' => 'I have been struggling to keep up with my units and feel overwhelmed. I would like to talk to someone.',
            'preferred_mode' => 'online',
        ]);

        // 2. A request a counsellor has accepted and scheduled.
        $scheduled = SupportRequest::factory()->create([
            'student_id' => $otherStudent->id,
            'counsellor_id' => $counsellor->id,
            'topic' => 'wellbeing',
            'message' => 'My sleep has been bad for weeks and it is affecting my classes.',
            'preferred_mode' => 'in_person',
            'status' => 'scheduled',
            'scheduled_for' => now()->addDays(2)->setTime(10, 0),
        ]);

        foreach ([
            [$counsellor, 'Hello, thank you for reaching out. Could we meet on Thursday at 10am at the counselling office?'],
            [$otherStudent, 'Yes, Thursday works. Thank you.'],
        ] as [$sender, $body]) {
            $message = new \App\Models\SupportRequestMessage(['body' => $body]);
            $message->supportRequest()->associate($scheduled);
            $message->sender()->associate($sender);
            $message->save();
        }
    }
}
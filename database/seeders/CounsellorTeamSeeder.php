<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\CounsellorProfile;
use App\Models\User;
use Illuminate\Database\Seeder;

class CounsellorTeamSeeder extends Seeder
{
    /**
     * Presentation data (is_seed = true): a small counselling team with weekly hours, so booking can be shown end to end.
     * DemoCounsellor gets a profile too. The two extra counsellors can log in with password "password".
     */
    public function run(): void
    {
        $team = [
            ['alias' => 'DemoCounsellor', 'display_name' => 'Dr. Amina Wanjiru', 'title' => 'Counselling psychologist', 'bio' => 'I support students through exam stress, sleep problems and the pressure of being far from home.', 'specialties' => 'Exam stress, sleep, loneliness', 'languages' => 'English, Kiswahili', 'meet' => 'https://meet.google.com/amn-wnjr-ucu', 'days' => [1, 2, 3, 4], 'from' => '09:00', 'to' => '13:00', 'office' => 'Counselling office, first floor'],
            ['alias' => 'DemoCounsellor2', 'display_name' => 'Mr. Brian Otieno', 'title' => 'Student counsellor', 'bio' => 'I work with students on relationships, family expectations and finding direction after setbacks.', 'specialties' => 'Relationships, family, motivation', 'languages' => 'English, Kiswahili, Dholuo', 'meet' => 'https://teams.microsoft.com/l/meetup-join/brian-otieno-room', 'days' => [2, 3, 5], 'from' => '14:00', 'to' => '17:00', 'office' => 'Student centre, room 4'],
            ['alias' => 'DemoCounsellor3', 'display_name' => 'Ms. Grace Mwangi', 'title' => 'Mental health counsellor', 'bio' => 'I help with anxiety, low mood and money worries that weigh on studies.', 'specialties' => 'Anxiety, low mood, money stress', 'languages' => 'English, Kiswahili, Kikuyu', 'meet' => 'https://meet.google.com/grc-mwng-ica', 'days' => [1, 3, 5], 'from' => '10:00', 'to' => '15:00', 'office' => 'Counselling office, first floor'],
        ];

        foreach ($team as $member) {
            $user = User::where('alias', $member['alias'])->first();

            if (! $user) {
                $user = User::factory()->create(['alias' => $member['alias'], 'role' => Role::Counsellor]);
                foreach (config('safespace.consent_versions') as $document => $version) {
                    $user->consents()->create(['document' => $document, 'version' => $version, 'accepted_at' => now()]);
                }
            }

            $profile = new CounsellorProfile([
                'display_name' => $member['display_name'], 'title' => $member['title'], 'bio' => $member['bio'],
                'specialties' => $member['specialties'], 'languages' => $member['languages'], 'meeting_url' => $member['meet'],
                'office_note' => $member['office'], 'modes' => ['online', 'phone', 'in_person'],
                'session_minutes' => 45, 'min_notice_hours' => 12, 'max_days_ahead' => 14, 'is_listed' => true,
            ]);
            $profile->user()->associate($user);
            $profile->forceFill(['is_seed' => true])->save();

            foreach ($member['days'] as $day) {
                $user->availabilities()->create(['weekday' => $day, 'start_time' => $member['from'], 'end_time' => $member['to']]);
            }
        }
    }
}

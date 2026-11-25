<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Scripted demo data (is_seed = true).
     * LOCAL DEVELOPMENT ONLY: every password is "password".
     * All seed data is wiped before the pilot.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return; // safety: never create demo data on the real server
        }

        $accounts = [
            ['alias' => 'DemoStudent', 'role' => Role::Student],
            ['alias' => 'DemoPeerSupporter', 'role' => Role::PeerSupporter],
            ['alias' => 'DemoCounsellor', 'role' => Role::Counsellor],
            ['alias' => 'DemoModerator', 'role' => Role::Moderator],
            ['alias' => 'DemoAdmin', 'role' => Role::Admin],
        ];

        foreach ($accounts as $account) {
            $user = User::factory()->create($account);

            // Each demo account has accepted the current terms and privacy notice.
            foreach (config('safespace.consent_versions') as $document => $version) {
                $user->consents()->create([
                    'document' => $document,
                    'version' => $version,
                    'accepted_at' => now(),
                ]);
            }
        }
        $this->call([
            CampusSeeder::class,
            RoomSeeder::class,
            CommunitySeeder::class,
            WellnessSeeder::class,
            ResourceSeeder::class,
            PublicDirectorySeeder::class,
            EmergencyContactDemoSeeder::class,
            CounsellingSeeder::class,
            CounsellorTeamSeeder::class,
            SafetyTermSeeder::class,
            PeerSupportSeeder::class,
            EventSeeder::class,
            QuestionSeeder::class,
            InsightsDemoSeeder::class,
        ]);  
    }
}
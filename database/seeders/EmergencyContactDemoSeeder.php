<?php

namespace Database\Seeders;

use App\Models\EmergencyContact;
use App\Models\User;
use Illuminate\Database\Seeder;

class EmergencyContactDemoSeeder extends Seeder
{
    /**
     * Presentation data (is_seed = true). The number comes from DEMO_CONTACT_PHONE in the private .env file, so a
     * personal number is never committed to the repository.
     */
    public function run(): void
    {
        $student = User::where('alias', 'DemoStudent')->firstOrFail();

        EmergencyContact::forceCreate([
            'user_id' => $student->id,
            'phone' => config('safespace.demo.contact_phone'),
            'school' => config('safespace.demo.contact_school'),
            'consented_at' => now(),
            'is_seed' => true,
        ]);
    }
}

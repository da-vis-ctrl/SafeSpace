<?php

namespace Database\Seeders;

use App\Models\EmergencyContact;
use App\Models\User;
use Illuminate\Database\Seeder;

class EmergencyContactDemoSeeder extends Seeder
{
    /** SCRIPTED demo data (is_seed = true): an obviously fake number, so nobody real is ever called. */
    public function run(): void
    {
        $student = User::where('alias', 'DemoStudent')->firstOrFail();

        EmergencyContact::forceCreate([
            'user_id' => $student->id,
            'phone' => '0700 000 000',
            'school' => 'Demo University (sample)',
            'consented_at' => now(),
            'is_seed' => true,
        ]);
    }
}

<?php

namespace Database\Seeders;

use App\Models\Campus;
use Illuminate\Database\Seeder;

class CampusSeeder extends Seeder
{
    /** PLACEHOLDER names. Admins replace these with the university's real campuses. */
    public function run(): void
    {
        $campuses = [
            ['slug' => 'main', 'name' => 'Main campus'],
            ['slug' => 'city', 'name' => 'City campus'],
            ['slug' => 'online', 'name' => 'Online and distance learning'],
        ];

        foreach ($campuses as $position => $campus) {
            Campus::forceCreate($campus + ['sort_order' => $position + 1, 'is_seed' => true]);
        }
    }
}

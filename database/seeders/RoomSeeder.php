<?php

namespace Database\Seeders;

use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    /**
     * PLACEHOLDER topics. The final list must be confirmed with the
     * university counselling office before the pilot.
     */
    public function run(): void
    {
        $rooms = [
            ['slug' => 'academic-stress', 'name' => 'Exams & Academic Stress', 'description' => 'Deadlines, CATs, exams and keeping up with coursework.'],
            ['slug' => 'relationships', 'name' => 'Relationships & Family', 'description' => 'Friends, partners, family and life at home.'],
            ['slug' => 'loneliness', 'name' => 'Loneliness & Belonging', 'description' => 'Settling in, making friends and feeling connected.'],
            ['slug' => 'money', 'name' => 'Money & Finances', 'description' => 'Fees, HELB, budgeting and financial pressure.'],
            ['slug' => 'wellbeing', 'name' => 'Sleep & Wellbeing', 'description' => 'Sleep, routines, exercise and looking after yourself.'],
            ['slug' => 'general', 'name' => 'General Chat', 'description' => 'Anything else on your mind, shared kindly.'],
        ];

        foreach ($rooms as $position => $room) {
            Room::forceCreate($room + ['sort_order' => $position + 1, 'is_seed' => true]);
        }
    }
}
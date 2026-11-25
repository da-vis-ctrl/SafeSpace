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
            ['slug' => 'first-year', 'name' => 'First Year: Settling In', 'description' => 'New to campus? Ask anything, share the small wins and the homesick days.'],
            ['slug' => 'attachment', 'name' => 'Industrial Attachment', 'description' => 'Finding a placement, surviving the workplace and the stress in between.'],
            ['slug' => 'late-night', 'name' => 'Late Night Room', 'description' => 'For the hours when everything feels louder. You are not the only one awake.'],
            ['slug' => 'exam-season', 'name' => 'Exam Season', 'description' => 'Open during exam weeks: revision plans, panic, and keeping each other going.', 'season_starts_on' => now()->subDays(10)->toDateString(), 'season_ends_on' => now()->addDays(30)->toDateString()],
        ];

        foreach ($rooms as $position => $room) {
            Room::forceCreate($room + ['sort_order' => $position + 1, 'is_seed' => true]);
        }
    }
}
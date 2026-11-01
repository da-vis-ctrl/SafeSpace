<?php

use App\Models\MoodEntry;
use App\Models\User;
use App\Services\PersonalDataExport;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('includes the mood word and feelings, in plain words, in the data download', function () {
    $student = User::factory()->create();
    MoodEntry::factory()->for($student)->create([
        'mood' => 2,
        'feelings' => ['anxious', 'tired'],
        'note' => 'Exams tomorrow',
        'entry_date' => now()->toDateString(),
    ]);

    $export = app(PersonalDataExport::class)->build($student);

    expect($export['mood_entries'][0])->toMatchArray([
        'mood' => 2,
        'mood_label' => 'Low',
        'feelings' => ['Anxious', 'Tired'],
        'note' => 'Exams tomorrow',
    ]);
});

it('shows an empty list, not an error, when no feelings were picked', function () {
    $student = User::factory()->create();
    MoodEntry::factory()->for($student)->create([
        'mood' => 4,
        'feelings' => null,
        'entry_date' => now()->toDateString(),
    ]);

    $export = app(PersonalDataExport::class)->build($student);

    expect($export['mood_entries'][0]['feelings'])->toBe([])
        ->and($export['mood_entries'][0]['mood_label'])->toBe('Good');
});
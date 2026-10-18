<?php

use App\Models\JournalEntry;
use App\Models\MoodEntry;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('encrypts journal titles and bodies in the database', function () {
    $entry = JournalEntry::factory()->create(['title' => 'My private day', 'body' => 'Something only I should read.']);
    $raw = DB::table('journal_entries')->where('id', $entry->id)->first();

    expect($raw->title)->not->toContain('My private day')
        ->and($raw->body)->not->toContain('Something only I should read.')
        ->and($entry->fresh()->body)->toBe('Something only I should read.'); // readable through the model
});

it('encrypts mood notes in the database', function () {
    $mood = MoodEntry::factory()->create(['note' => 'Rough day']);

    expect(DB::table('mood_entries')->where('id', $mood->id)->value('note'))->not->toContain('Rough day');
});

it('allows only one mood check-in per student per day', function () {
    $student = User::factory()->create();
    MoodEntry::factory()->for($student)->create(['entry_date' => '2026-10-18']);

    expect(fn () => MoodEntry::factory()->for($student)->create(['entry_date' => '2026-10-18']))
        ->toThrow(QueryException::class);

    // A different student on the same day is fine.
    expect(MoodEntry::factory()->create(['entry_date' => '2026-10-18'])->exists)->toBeTrue();
});

it('never includes journal text when an entry is turned into an array', function () {
    $entry = JournalEntry::factory()->create();

    expect($entry->toArray())->not->toHaveKeys(['title', 'body']);
});

it('deletes moods and journals with the account', function () {
    $student = User::factory()->create();
    MoodEntry::factory()->for($student)->count(3)->create();
    JournalEntry::factory()->for($student)->count(2)->create();

    $student->delete();

    expect(MoodEntry::count())->toBe(0)
        ->and(JournalEntry::count())->toBe(0);
});

it('seeds 30 days of moods and 3 journal entries for DemoStudent', function () {
    $this->seed();
    $student = User::where('alias', 'DemoStudent')->first();

    expect($student->moodEntries()->count())->toBe(30)
        ->and($student->journalEntries()->count())->toBe(3);
});
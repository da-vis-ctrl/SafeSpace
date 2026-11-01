<?php

use App\Enums\Role;
use App\Models\MoodEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('shows five faces with words and the feeling tags', function () {
    $this->actingAs(User::factory()->create())
        ->get('/mood')
        ->assertOk()
        ->assertSee('How are you today?')
        ->assertSee('Very low')
        ->assertSee('Okay')
        ->assertSee('Very good')
        ->assertSee('Anxious')
        ->assertSee('Grateful');
});

it('saves today\'s check-in with feelings and a note, both encrypted', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->post('/mood', [
        'mood' => 2,
        'feelings' => ['anxious', 'tired'],
        'note' => 'Exams tomorrow',
    ])->assertRedirect('/mood');

    $entry = MoodEntry::sole();
    expect((int) $entry->user_id)->toBe($student->id)
        ->and($entry->mood)->toBe(2)
        ->and($entry->feelings)->toBe(['anxious', 'tired'])
        ->and($entry->note)->toBe('Exams tomorrow')
        ->and($entry->entry_date->isToday())->toBeTrue();

    $raw = DB::table('mood_entries')->first();
    expect($raw->note)->not->toContain('Exams')
        ->and($raw->feelings)->not->toContain('anxious');
});

it('updates today\'s check-in instead of adding a second one', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->post('/mood', ['mood' => 2]);
    $this->actingAs($student)->post('/mood', ['mood' => 4])
        ->assertSessionHas('status', "Today's check-in has been updated.");

    expect(MoodEntry::count())->toBe(1)
        ->and(MoodEntry::sole()->mood)->toBe(4);
});

it('rejects a mood that is not one of the five faces', function ($mood) {
    $this->actingAs(User::factory()->create())
        ->post('/mood', ['mood' => $mood])
        ->assertSessionHasErrors('mood');

    expect(MoodEntry::count())->toBe(0);
})->with([0, 6, 'happy', '']);

it('rejects feelings that are not on the list', function () {
    $this->actingAs(User::factory()->create())
        ->post('/mood', ['mood' => 3, 'feelings' => ['calm', 'made-up']])
        ->assertSessionHasErrors('feelings.1');

    expect(MoodEntry::count())->toBe(0);
});

it('never changes an earlier day', function () {
    $student = User::factory()->create();
    $yesterday = MoodEntry::factory()->for($student)->create([
        'mood' => 1,
        'entry_date' => now()->subDay()->toDateString(),
    ]);

    $this->actingAs($student)->post('/mood', ['mood' => 5]);

    expect($yesterday->fresh()->mood)->toBe(1)
        ->and(MoodEntry::count())->toBe(2);
});

it('ignores a user ID typed into the form', function () {
    $student = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($student)->post('/mood', ['mood' => 3, 'user_id' => $other->id]);

    expect((int) MoodEntry::sole()->user_id)->toBe($student->id);
});

it('shows a student only their own check-ins', function () {
    $student = User::factory()->create();
    $other = User::factory()->create();
    MoodEntry::factory()->for($student)->create(['note' => 'MyOwnNote', 'entry_date' => now()->toDateString()]);
    MoodEntry::factory()->for($other)->create(['note' => 'SomeoneElsesNote', 'entry_date' => now()->toDateString()]);

    $this->actingAs($student)->get('/mood')
        ->assertSee('MyOwnNote')
        ->assertDontSee('SomeoneElsesNote');
});

it('is closed to staff accounts', function (Role $role) {
    $staff = User::factory()->create(['role' => $role]);

    $this->actingAs($staff)->get('/mood')->assertForbidden();
    $this->actingAs($staff)->post('/mood', ['mood' => 3])->assertForbidden();

    expect(MoodEntry::count())->toBe(0);
})->with([Role::Counsellor, Role::Moderator, Role::Admin]);

it('lets a peer supporter check in too', function () {
    $peer = User::factory()->create(['role' => Role::PeerSupporter]);

    $this->actingAs($peer)->post('/mood', ['mood' => 4])->assertRedirect('/mood');

    expect(MoodEntry::count())->toBe(1);
});

it('sends guests to the login page', function () {
    $this->get('/mood')->assertRedirect('/login');
    $this->post('/mood', ['mood' => 3])->assertRedirect('/login');

    expect(MoodEntry::count())->toBe(0);
});
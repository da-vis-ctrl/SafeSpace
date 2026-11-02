<?php

use App\Enums\Role;
use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('lists only the student\'s own entries', function () {
    $student = User::factory()->create();
    JournalEntry::factory()->for($student)->create(['title' => 'My own day']);
    JournalEntry::factory()->for(User::factory())->create(['title' => 'Someone else entirely']);

    $this->actingAs($student)->get('/journal')
        ->assertOk()
        ->assertSee('My own day')
        ->assertDontSee('Someone else entirely');
});

it('saves a new entry encrypted and opens it by its public ID', function () {
    $student = User::factory()->create();
    $other = User::factory()->create();

    $response = $this->actingAs($student)->post('/journal', [
        'title' => 'Rough week',
        'body' => 'I failed a CAT today.',
        'user_id' => $other->id, // must be ignored
    ]);

    $entry = JournalEntry::sole();
    $response->assertRedirect('/journal/' . $entry->public_id);

    expect((int) $entry->user_id)->toBe($student->id)
        ->and($entry->body)->toBe('I failed a CAT today.');

    $raw = DB::table('journal_entries')->first();
    expect($raw->title)->not->toContain('Rough')
        ->and($raw->body)->not->toContain('CAT');
});

it('allows an untitled entry but not an empty one', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->post('/journal', ['title' => '', 'body' => ''])
        ->assertSessionHasErrors('body');
    expect(JournalEntry::count())->toBe(0);

    $this->actingAs($student)->post('/journal', ['title' => '', 'body' => 'Just a few words.'])
        ->assertSessionHasNoErrors();
    expect(JournalEntry::sole()->title)->toBeNull();
});

it('rejects a title or entry that is too long', function () {
    $this->actingAs(User::factory()->create())
        ->post('/journal', ['title' => str_repeat('a', 121), 'body' => str_repeat('b', 20001)])
        ->assertSessionHasErrors(['title', 'body']);

    expect(JournalEntry::count())->toBe(0);
});

it('lets the owner edit and delete their entry', function () {
    $student = User::factory()->create();
    $entry = JournalEntry::factory()->for($student)->create(['body' => 'First draft']);

    $this->actingAs($student)
        ->put("/journal/{$entry->public_id}", ['title' => 'New title', 'body' => 'Second draft'])
        ->assertRedirect("/journal/{$entry->public_id}");
    expect($entry->fresh()->body)->toBe('Second draft');

    $this->actingAs($student)
        ->delete("/journal/{$entry->public_id}", ['confirm' => '1'])
        ->assertRedirect('/journal');
    expect(JournalEntry::count())->toBe(0);
});

it('keeps the entry unless the delete box is ticked', function () {
    $student = User::factory()->create();
    $entry = JournalEntry::factory()->for($student)->create();

    $this->actingAs($student)->delete("/journal/{$entry->public_id}")
        ->assertSessionHasErrorsIn('delete', 'confirm');

    expect(JournalEntry::count())->toBe(1);
});

it('treats another student\'s entry as if it does not exist', function () {
    $owner = User::factory()->create();
    $entry = JournalEntry::factory()->for($owner)->create(['body' => 'Private thoughts']);
    $intruder = User::factory()->create();
    $url = "/journal/{$entry->public_id}";

    $this->actingAs($intruder)->get($url)->assertNotFound();
    $this->actingAs($intruder)->get("{$url}/edit")->assertNotFound();
    $this->actingAs($intruder)->put($url, ['body' => 'Changed by someone else'])->assertNotFound();
    $this->actingAs($intruder)->delete($url, ['confirm' => '1'])->assertNotFound();

    expect($entry->fresh()->body)->toBe('Private thoughts');
});

it('never opens an entry by its internal number', function () {
    $student = User::factory()->create();
    $entry = JournalEntry::factory()->for($student)->create();

    $this->actingAs($student)->get("/journal/{$entry->id}")->assertNotFound();
});

it('is closed to staff accounts, including admins', function (Role $role) {
    $student = User::factory()->create();
    $entry = JournalEntry::factory()->for($student)->create(['body' => 'Private thoughts']);
    $staff = User::factory()->create(['role' => $role]);

    $this->actingAs($staff)->get('/journal')->assertForbidden();
    $this->actingAs($staff)->get("/journal/{$entry->public_id}")
        ->assertForbidden()
        ->assertDontSee('Private thoughts');
    $this->actingAs($staff)->post('/journal', ['body' => 'Test'])->assertForbidden();
})->with([Role::Counsellor, Role::Moderator, Role::Admin]);

it('shows journal text as plain text, never as code', function () {
    $student = User::factory()->create();
    $entry = JournalEntry::factory()->for($student)->create(['body' => '<script>alert(1)</script>']);

    $this->actingAs($student)->get("/journal/{$entry->public_id}")
        ->assertSee('&lt;script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('shows ten entries per page', function () {
    $student = User::factory()->create();
    JournalEntry::factory()->for($student)->count(12)->create();

    $this->actingAs($student)->get('/journal')->assertSee('Page 1 of 2');
});

it('sends guests to the login page', function () {
    $this->get('/journal')->assertRedirect('/login');
    $this->post('/journal', ['body' => 'x'])->assertRedirect('/login');
});
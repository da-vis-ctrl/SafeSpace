<?php

use App\Enums\Role;
use App\Models\JournalEntry;
use App\Models\MoodEntry;
use App\Models\Post;
use App\Models\SupportRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function userWithRole(Role $role): User
{
    return User::factory()->create(['role' => $role]);
}

/** One fresh account of EVERY role: none of them is the owner. */
function oneOfEachRole(): array
{
    return array_map(fn (Role $role) => userWithRole($role), Role::cases());
}

it('opens each staff area only to its own role', function (string $url, Role $allowed) {
    foreach (Role::cases() as $role) {
        $this->actingAs(userWithRole($role))
            ->get($url)
            ->assertStatus($role === $allowed ? 200 : 403);
    }
})->with([
    'counsellor area' => ['/counsellor', Role::Counsellor],
    'moderation area' => ['/moderation', Role::Moderator],
    'admin area' => ['/admin', Role::Admin],
]);

it('sends guests to the login page instead of a staff area', function () {
    $this->get('/admin')->assertRedirect('/login');
});

it('keeps journals private to their owner, even from staff', function () {
    $owner = userWithRole(Role::Student);
    $journal = JournalEntry::factory()->create(['user_id' => $owner->id]);

    expect($owner->can('view', $journal))->toBeTrue();

    foreach (oneOfEachRole() as $other) {
        expect($other->can('view', $journal))->toBeFalse()
            ->and($other->can('update', $journal))->toBeFalse()
            ->and($other->can('delete', $journal))->toBeFalse();
    }
});

it('keeps mood check-ins private to their owner, even from staff', function () {
    $owner = userWithRole(Role::Student);
    $mood = MoodEntry::factory()->create(['user_id' => $owner->id]);

    expect($owner->can('view', $mood))->toBeTrue();

    foreach (oneOfEachRole() as $other) {
        expect($other->can('view', $mood))->toBeFalse();
    }
});

it('shows a counselling request only to the student and the assigned counsellor', function () {
    $student = userWithRole(Role::Student);
    $assigned = userWithRole(Role::Counsellor);
    $supportRequest = SupportRequest::factory()->create([
        'student_id' => $student->id,
        'counsellor_id' => $assigned->id,
    ]);

    expect($student->can('view', $supportRequest))->toBeTrue()
        ->and($assigned->can('view', $supportRequest))->toBeTrue();

    // Includes ANOTHER counsellor, a moderator and an admin: all refused.
    foreach (oneOfEachRole() as $other) {
        expect($other->can('view', $supportRequest))->toBeFalse();
    }
});

it('lets only the author edit or delete a post', function () {
    $author = userWithRole(Role::Student);
    $post = Post::factory()->create(['user_id' => $author->id]);

    expect($author->can('update', $post))->toBeTrue()
        ->and($author->can('delete', $post))->toBeTrue();

    foreach (oneOfEachRole() as $other) {
        expect($other->can('update', $post))->toBeFalse()
            ->and($other->can('delete', $post))->toBeFalse();
    }
});

it('lets only moderators hide posts', function () {
    $post = Post::factory()->create();

    foreach (Role::cases() as $role) {
        expect(userWithRole($role)->can('moderate', $post))->toBe($role === Role::Moderator);
    }
});

it('shows hidden posts only to their author and moderators', function () {
    $author = userWithRole(Role::Student);
    $post = Post::factory()->create(['user_id' => $author->id, 'status' => 'hidden']);

    expect($author->can('view', $post))->toBeTrue()
        ->and(userWithRole(Role::Moderator)->can('view', $post))->toBeTrue()
        ->and(userWithRole(Role::Student)->can('view', $post))->toBeFalse()
        ->and(userWithRole(Role::Admin)->can('view', $post))->toBeFalse();
});

it('signs out an account that is suspended while logged in', function () {
    $student = userWithRole(Role::Student);
    $this->actingAs($student);

    $student->forceFill(['status' => 'suspended'])->save();

    $this->get('/dashboard')->assertRedirect('/login');
    $this->assertGuest();
});
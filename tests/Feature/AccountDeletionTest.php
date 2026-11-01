<?php

use App\Enums\Role;
use App\Models\Comment;
use App\Models\JournalEntry;
use App\Models\MoodEntry;
use App\Models\Post;
use App\Models\Report;
use App\Models\SupportRequest;
use App\Models\User;
use App\Services\RecoveryCodes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function deletingStudent(array $attributes = []): User
{
    return User::factory()->create(array_merge(['password' => 'current-pass-1'], $attributes));
}

function confirmDelete(): array
{
    return ['current_password' => 'current-pass-1', 'confirm' => 'DELETE'];
}

it('deletes the account and everything in it, then logs out', function () {
    $student = deletingStudent();
    JournalEntry::factory()->create(['user_id' => $student->id]);
    MoodEntry::factory()->create(['user_id' => $student->id]);
    Post::factory()->create(['user_id' => $student->id]);
    SupportRequest::factory()->create(['student_id' => $student->id]);
    app(RecoveryCodes::class)->regenerate($student);

    $this->actingAs($student)
        ->delete('/settings/account', confirmDelete())
        ->assertRedirect('/')
        ->assertSessionHas('status');

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['id' => $student->id]);
    foreach (['journal_entries', 'mood_entries', 'posts', 'recovery_codes', 'consents'] as $table) {
        expect(DB::table($table)->where('user_id', $student->id)->count())->toBe(0);
    }
    expect(DB::table('support_requests')->where('student_id', $student->id)->count())->toBe(0);
});

it('removes other students\' reports about the deleted student\'s posts', function () {
    $student = deletingStudent();
    $post = Post::factory()->create(['user_id' => $student->id]);
    $reporter = User::factory()->create();
    Report::factory()->create([
        'reporter_id' => $reporter->id,
        'reportable_type' => 'post',
        'reportable_id' => $post->id,
    ]);

    $this->actingAs($student)->delete('/settings/account', confirmDelete());

    expect(Report::count())->toBe(0);
});

it('leaves other students\' data alone', function () {
    $student = deletingStudent();
    $other = User::factory()->create();
    $otherPost = Post::factory()->create(['user_id' => $other->id]);
    Comment::factory()->create(['post_id' => $otherPost->id, 'user_id' => $other->id]);

    $this->actingAs($student)->delete('/settings/account', confirmDelete());

    $this->assertDatabaseHas('users', ['id' => $other->id]);
    $this->assertDatabaseHas('posts', ['id' => $otherPost->id]);
    expect(Comment::count())->toBe(1);
});

it('keeps the account when the password is wrong', function () {
    $student = deletingStudent();

    $this->actingAs($student)
        ->delete('/settings/account', ['current_password' => 'a-wrong-guess-9', 'confirm' => 'DELETE'])
        ->assertSessionHasErrorsIn('delete', 'current_password');

    $this->assertDatabaseHas('users', ['id' => $student->id]);
});

it('keeps the account unless DELETE is typed exactly', function (string $typed) {
    $student = deletingStudent();

    $this->actingAs($student)
        ->delete('/settings/account', ['current_password' => 'current-pass-1', 'confirm' => $typed])
        ->assertSessionHasErrorsIn('delete', 'confirm');

    $this->assertDatabaseHas('users', ['id' => $student->id]);
})->with(['delete', 'DELET', 'yes']);

it('signs the account out on every other device', function () {
    $student = deletingStudent();
    DB::table('sessions')->insert([
        'id' => 'other-device-session',
        'user_id' => $student->id,
        'ip_address' => '10.0.0.1',
        'user_agent' => 'test',
        'payload' => '',
        'last_activity' => time(),
    ]);

    $this->actingAs($student)->delete('/settings/account', confirmDelete());

    $this->assertDatabaseMissing('sessions', ['id' => 'other-device-session']);
});

it('does not let staff accounts delete themselves', function () {
    $counsellor = deletingStudent(['role' => Role::Counsellor]);

    $this->actingAs($counsellor)->delete('/settings/account', confirmDelete())->assertStatus(403);

    $this->assertDatabaseHas('users', ['id' => $counsellor->id]);
});

it('cannot log in with a deleted account', function () {
    $student = deletingStudent();
    $alias = $student->alias;

    $this->actingAs($student)->delete('/settings/account', confirmDelete());

    $this->post('/login', ['alias' => $alias, 'password' => 'current-pass-1'])
        ->assertSessionHasErrors('alias');
    $this->assertGuest();
});

it('sends guests to the login page instead of deleting', function () {
    $this->delete('/settings/account', confirmDelete())->assertRedirect('/login');
});

it('only deletes from the form, never from a plain link', function () {
    $this->actingAs(deletingStudent())->get('/settings/account')->assertStatus(405);
});
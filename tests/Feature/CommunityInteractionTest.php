<?php

use App\Models\Comment;
use App\Models\Post;
use App\Models\Reaction;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function react(Post $post, User $user, string $type): Reaction
{
    $reaction = new Reaction(['type' => $type]);
    $reaction->post()->associate($post);
    $reaction->user()->associate($user);
    $reaction->save();

    return $reaction;
}

it('shows only visible comments and removes them with their post', function () {
    $post = Post::factory()->create();
    Comment::factory()->for($post)->create(['body' => 'Kind reply']);
    Comment::factory()->for($post)->create(['body' => 'Hidden reply', 'status' => 'hidden']);

    expect($post->comments()->visible()->pluck('body')->all())->toBe(['Kind reply']);

    $post->delete();
    expect(Comment::count())->toBe(0);
});

it('lets a student give each reaction only once per post', function () {
    $post = Post::factory()->create();
    $student = User::factory()->create();
    react($post, $student, 'support');

    expect(fn () => react($post, $student, 'support'))->toThrow(QueryException::class);
});

it('removes a student\'s comments and reactions when they delete their account', function () {
    $student = User::factory()->create();
    $post = Post::factory()->create();
    Comment::factory()->for($student, 'author')->for($post)->create();
    react($post, $student, 'relate');

    $student->delete();

    expect(Comment::count())->toBe(0)
        ->and(Reaction::count())->toBe(0);
});

it('can report a post or a comment, storing short type names', function () {
    $comment = Comment::factory()->create();
    $report = new Report(['reason' => 'harassment']);
    $report->reporter()->associate(User::factory()->create());
    $report->reportable()->associate($comment);
    $report->save();

    expect($report->fresh()->reportable->is($comment))->toBeTrue()
        ->and(DB::table('reports')->value('reportable_type'))->toBe('comment'); // not "App\Models\Comment"
});

it('stops the same student reporting the same item twice', function () {
    $report = Report::factory()->create();

    expect(fn () => Report::factory()->create([
        'reporter_id' => $report->reporter_id,
        'reportable_type' => 'post',
        'reportable_id' => $report->reportable_id,
    ]))->toThrow(QueryException::class);
});

it('seeds scripted comments, reactions and one open spam report', function () {
    $this->seed();

    expect(Comment::count())->toBe(6)          // 5 helpful + 1 spam
        ->and(Reaction::count())->toBe(16)     // 2 per post x 8 posts
        ->and(Report::open()->count())->toBe(1);
});
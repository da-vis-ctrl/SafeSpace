<?php

use App\Enums\Role;
use App\Enums\SafetyLevel;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Report;
use App\Models\Room;
use App\Models\SafetyEvent;
use App\Models\SafetyTerm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->room = Room::factory()->create(['is_active' => true]);
    // A test marker, not a real phrase (the real word list comes from the counselling office).
    SafetyTerm::forceCreate(['phrase' => '[test-high]', 'language' => 'en', 'level' => SafetyLevel::High, 'weight' => 5]);
    SafetyTerm::forceCreate(['phrase' => 'stressed', 'language' => 'en', 'level' => SafetyLevel::Low, 'weight' => 1]);
});

it('lets a student write a post that goes live under their alias', function () {
    $student = User::factory()->create(['alias' => 'BraveLion7']);

    $response = $this->actingAs($student)->post("/rooms/{$this->room->slug}/posts", [
        'title' => 'Exams next week',
        'body' => 'I am stressed but trying.',
        'user_id' => User::factory()->create()->id, // must be ignored
        'status' => 'hidden',                       // must be ignored
    ]);

    $post = Post::sole();
    $response->assertRedirect("/posts/{$post->public_id}");
    expect((int) $post->user_id)->toBe($student->id)
        ->and($post->room_id)->toBe($this->room->id)
        ->and($post->status)->toBe('visible')
        ->and($post->risk_level)->toBe('LOW');

    $this->get("/rooms/{$this->room->slug}")->assertSee('Exams next week')->assertSee('BraveLion7');
});

it('holds back a high-risk post, alerts a counsellor and shows the author help', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->followingRedirects()
        ->post("/rooms/{$this->room->slug}/posts", ['title' => 'Hard day', 'body' => 'Feeling [test-high] today'])
        ->assertSee('We want to make sure you')
        ->assertSee(route('help'), false);

    $post = Post::sole();
    expect($post->status)->toBe('held');

    $event = SafetyEvent::sole();
    expect($event->level)->toBe(SafetyLevel::High)
        ->and($event->source_type)->toBe('post')
        ->and((int) $event->source_id)->toBe($post->id);

    // Other students can't see it; a counsellor can, so they can respond.
    $this->actingAs(User::factory()->create())->get("/posts/{$post->public_id}")->assertNotFound();
    $this->actingAs(User::factory()->create())->get("/rooms/{$this->room->slug}")->assertDontSee('Hard day');
    $this->actingAs(User::factory()->create(['role' => Role::Counsellor]))->get("/posts/{$post->public_id}")->assertOk();
});

it('does not hold ordinary posts or create safety flags for them', function () {
    $this->actingAs(User::factory()->create())
        ->post("/rooms/{$this->room->slug}/posts", ['title' => 'Small win', 'body' => 'Went to the gym']);

    expect(Post::sole()->status)->toBe('visible')
        ->and(SafetyEvent::count())->toBe(0);
});

it('needs a title and a body, within the limits', function () {
    $this->actingAs(User::factory()->create())
        ->post("/rooms/{$this->room->slug}/posts", ['title' => '', 'body' => str_repeat('x', 5001)])
        ->assertSessionHasErrors(['title', 'body']);

    expect(Post::count())->toBe(0);
});

it('lets students reply to a visible post', function () {
    $post = Post::factory()->for($this->room)->create(['status' => 'visible']);
    $student = User::factory()->create();

    $this->actingAs($student)->get("/posts/{$post->public_id}")->assertSee('Write a reply');

    $this->actingAs($student)->post("/posts/{$post->public_id}/replies", [
        'body' => 'You are not alone in this.',
        'user_id' => User::factory()->create()->id,   // must be ignored
    ])->assertSessionHasNoErrors();

    $comment = Comment::sole();
    expect((int) $comment->user_id)->toBe($student->id)
        ->and($comment->status)->toBe('visible');

    $this->get("/posts/{$post->public_id}")->assertSee('You are not alone in this.');
});

it('holds back a high-risk reply and alerts a counsellor', function () {
    $post = Post::factory()->for($this->room)->create(['status' => 'visible']);

    $this->actingAs(User::factory()->create())
        ->post("/posts/{$post->public_id}/replies", ['body' => 'me too [test-high]'])
        ->assertSessionHas('safety_held');

    expect(Comment::sole()->status)->toBe('held')
        ->and(SafetyEvent::sole()->source_type)->toBe('comment');

    $this->actingAs(User::factory()->create())->get("/posts/{$post->public_id}")->assertDontSee('me too');
});

it('does not allow replies to hidden or held posts', function () {
    $author = User::factory()->create();
    $post = Post::factory()->for($this->room)->for($author, 'author')->create(['status' => 'held']);

    $this->actingAs($author)->get("/posts/{$post->public_id}")->assertDontSee('Write a reply');
    $this->actingAs($author)->post("/posts/{$post->public_id}/replies", ['body' => 'hello'])->assertForbidden();
    $this->actingAs(User::factory()->create())->post("/posts/{$post->public_id}/replies", ['body' => 'hello'])->assertNotFound();

    expect(Comment::count())->toBe(0);
});

it('keeps staff accounts from posting or replying', function (Role $role) {
    $post = Post::factory()->for($this->room)->create(['status' => 'visible']);
    $staff = User::factory()->create(['role' => $role]);

    $this->actingAs($staff)->get("/rooms/{$this->room->slug}/new")->assertForbidden();
    $this->actingAs($staff)->post("/rooms/{$this->room->slug}/posts", ['title' => 'x', 'body' => 'y'])->assertForbidden();
    $this->actingAs($staff)->post("/posts/{$post->public_id}/replies", ['body' => 'y'])->assertForbidden();

    expect(Post::count())->toBe(1)->and(Comment::count())->toBe(0);
})->with([Role::Counsellor, Role::Moderator, Role::Admin]);

it('lets an author delete their own post and reply, but nobody else\'s', function () {
    $author = User::factory()->create();
    $post = Post::factory()->for($this->room)->for($author, 'author')->create(['status' => 'visible']);
    $reply = Comment::factory()->for($post)->for($author, 'author')->create();
    Report::forceCreate(['reporter_id' => User::factory()->create()->id, 'reportable_type' => 'comment', 'reportable_id' => $reply->id, 'reason' => 'spam']);
    $other = User::factory()->create();

    $this->actingAs($other)->delete("/replies/{$reply->public_id}")->assertNotFound();
    $this->actingAs($other)->delete("/posts/{$post->public_id}")->assertNotFound();
    expect(Post::count())->toBe(1)->and(Comment::count())->toBe(1);

    $this->actingAs($author)->delete("/replies/{$reply->public_id}")->assertRedirect("/posts/{$post->public_id}");
    expect(Comment::count())->toBe(0)->and(Report::count())->toBe(0);

    $this->actingAs($author)->delete("/posts/{$post->public_id}")->assertRedirect("/rooms/{$this->room->slug}");
    expect(Post::count())->toBe(0);
});

it('cannot post into a switched-off room', function () {
    $closed = Room::factory()->create(['is_active' => false]);

    $this->actingAs(User::factory()->create())
        ->post("/rooms/{$closed->slug}/posts", ['title' => 'x', 'body' => 'y'])
        ->assertNotFound();
});

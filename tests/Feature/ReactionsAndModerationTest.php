<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\ChatMessage;
use App\Models\Comment;
use App\Models\Conversation;
use App\Models\Post;
use App\Models\Reaction;
use App\Models\Report;
use App\Models\Room;
use App\Models\SupporterProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->room = Room::factory()->create(['is_active' => true]);
    $this->post = Post::factory()->for($this->room)->create(['status' => 'visible', 'title' => 'Reported title']);
});

it('lets students give supportive reactions and take them back, showing counts only', function () {
    $student = User::factory()->create(['alias' => 'KindFox22']);

    $this->actingAs($student)->post("/posts/{$this->post->public_id}/reactions", ['type' => 'hug']);
    expect(Reaction::count())->toBe(1);

    $this->actingAs(User::factory()->create())->get("/posts/{$this->post->public_id}")
        ->assertSee('Virtual hug')
        ->assertDontSee('KindFox22');

    $this->actingAs($student)->post("/posts/{$this->post->public_id}/reactions", ['type' => 'hug']);
    expect(Reaction::count())->toBe(0);
});

it('only accepts the supportive reaction types', function () {
    $this->actingAs(User::factory()->create())
        ->post("/posts/{$this->post->public_id}/reactions", ['type' => 'dislike'])
        ->assertSessionHasErrors('type');
});

it('lets a student report a post once, without telling the author who', function () {
    $student = User::factory()->create(['alias' => 'QuietReporter1']);
    $form = ['type' => 'post', 'item' => $this->post->public_id, 'reason' => 'harassment', 'details' => 'Mean words'];

    $this->actingAs($student)->post('/reports', $form)->assertSessionHas('status');
    $this->actingAs($student)->post('/reports', $form);

    expect(Report::count())->toBe(1);
    $this->actingAs($this->post->author)->get("/posts/{$this->post->public_id}")->assertDontSee('QuietReporter1');
});

it('does not let people report their own words or things they cannot see', function () {
    $this->actingAs($this->post->author)
        ->post('/reports', ['type' => 'post', 'item' => $this->post->public_id, 'reason' => 'spam'])
        ->assertNotFound();

    $hidden = Post::factory()->for($this->room)->create(['status' => 'hidden']);
    $this->actingAs(User::factory()->create())
        ->post('/reports', ['type' => 'post', 'item' => $hidden->public_id, 'reason' => 'spam'])
        ->assertNotFound();

    expect(Report::count())->toBe(0);
});

it('shows moderators the reported item and lets them hide it, with an audit record', function () {
    Report::forceCreate(['reporter_id' => User::factory()->create()->id, 'reportable_type' => 'post', 'reportable_id' => $this->post->id, 'reason' => 'harmful', 'details' => 'Unsafe advice']);
    $moderator = User::factory()->create(['role' => Role::Moderator]);

    $this->actingAs($moderator)->get('/moderation')
        ->assertOk()
        ->assertSee('Reported title')
        ->assertSee('Unsafe advice');

    $this->actingAs($moderator)->post('/moderation/decisions', ['type' => 'post', 'item' => $this->post->public_id, 'decision' => 'hide', 'note' => 'Unsafe advice'])
        ->assertRedirect('/moderation');

    expect($this->post->fresh()->status)->toBe('hidden')
        ->and(Report::sole()->status)->toBe('actioned')
        ->and(AuditLog::where('action', 'POST_HIDDEN')->where('actor_id', $moderator->id)->exists())->toBeTrue();

    $this->actingAs(User::factory()->create())->get("/posts/{$this->post->public_id}")->assertNotFound();

    $this->actingAs($moderator)->post("/moderation/posts/{$this->post->public_id}/restore");
    expect($this->post->fresh()->status)->toBe('visible');
});

it('lets moderators dismiss a report and leave the post up', function () {
    $comment = Comment::factory()->for($this->post)->create();
    Report::forceCreate(['reporter_id' => User::factory()->create()->id, 'reportable_type' => 'comment', 'reportable_id' => $comment->id, 'reason' => 'spam']);

    $this->actingAs(User::factory()->create(['role' => Role::Moderator]))
        ->post('/moderation/decisions', ['type' => 'comment', 'item' => $comment->public_id, 'decision' => 'dismiss']);

    expect($comment->fresh()->status)->toBe('visible')->and(Report::sole()->status)->toBe('dismissed');
});

it('shows a moderator only the reported chat message, and lets them remove it', function () {
    $student = User::factory()->create();
    $peer = User::factory()->create(['role' => Role::PeerSupporter]);
    $conversation = new Conversation();
    $conversation->student()->associate($student);
    $conversation->supporter()->associate($peer);
    $conversation->save();

    foreach (['An innocent hello', 'Something hurtful'] as $body) {
        $message = new ChatMessage(['body' => $body]);
        $message->conversation()->associate($conversation);
        $message->sender()->associate($peer);
        $message->save();
    }
    $hurtful = ChatMessage::latest('id')->first();

    $this->actingAs($student)->post('/reports', ['type' => 'chat_message', 'item' => $hurtful->public_id, 'reason' => 'harassment'])->assertSessionHas('status');
    $moderator = User::factory()->create(['role' => Role::Moderator]);

    $this->actingAs($moderator)->get('/moderation')
        ->assertSee('Something hurtful')
        ->assertDontSee('An innocent hello');
    $this->actingAs($moderator)->get("/chats/{$conversation->public_id}")->assertNotFound();

    $this->actingAs($moderator)->post('/moderation/decisions', ['type' => 'chat_message', 'item' => $hurtful->public_id, 'decision' => 'hide']);

    expect($hurtful->fresh()->is_removed)->toBeTrue()->and($hurtful->fresh()->body)->toBe('[removed]');
    $this->actingAs($student)->get("/chats/{$conversation->public_id}")->assertSee('removed by a moderator')->assertDontSee('Something hurtful');
});

it('keeps the moderation queue to moderators only', function (Role $role) {
    $this->actingAs(User::factory()->create(['role' => $role]))->get('/moderation')->assertForbidden();
})->with([Role::Student, Role::PeerSupporter, Role::Counsellor, Role::Admin]);

<?php

use App\Enums\Role;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lists only active rooms, counting only visible posts', function () {
    $open = Room::factory()->create(['name' => 'Open Room', 'is_active' => true]);
    Room::factory()->create(['name' => 'Closed Room', 'is_active' => false]);
    Post::factory()->for($open)->create(['status' => 'visible']);
    Post::factory()->for($open)->create(['status' => 'hidden']);

    $this->actingAs(User::factory()->create())->get('/rooms')
        ->assertOk()
        ->assertSee('Open Room')
        ->assertDontSee('Closed Room')
        ->assertSeeText('1 post');
});

it('shows a room\'s visible posts with the author\'s alias', function () {
    $room = Room::factory()->create(['is_active' => true]);
    $author = User::factory()->create(['alias' => 'QuietOwl12']);
    Post::factory()->for($room)->for($author, 'author')->create(['title' => 'Visible worry', 'status' => 'visible']);
    Post::factory()->for($room)->create(['title' => 'Hidden worry', 'status' => 'hidden']);

    $this->actingAs(User::factory()->create())->get("/rooms/{$room->slug}")
        ->assertOk()
        ->assertSee('Visible worry')
        ->assertSee('QuietOwl12')
        ->assertDontSee('Hidden worry');
});

it('treats a switched-off room and its posts as not found', function () {
    $room = Room::factory()->create(['is_active' => false]);
    $post = Post::factory()->for($room)->create(['status' => 'visible']);
    $student = User::factory()->create();

    $this->actingAs($student)->get("/rooms/{$room->slug}")->assertNotFound();
    $this->actingAs($student)->get("/posts/{$post->public_id}")->assertNotFound();
});

it('shows a hidden post only to its author and moderators', function () {
    $room = Room::factory()->create(['is_active' => true]);
    $author = User::factory()->create();
    $post = Post::factory()->for($room)->for($author, 'author')->create(['status' => 'hidden']);
    $url = "/posts/{$post->public_id}";

    $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
    $this->actingAs(User::factory()->create(['role' => Role::Counsellor]))->get($url)->assertNotFound();
    $this->actingAs($author)->get($url)->assertOk()->assertSee('hidden from other students');
    $this->actingAs(User::factory()->create(['role' => Role::Moderator]))->get($url)->assertOk();
});

it('shows visible replies, and a student\'s own hidden reply, but not other hidden replies', function () {
    $room = Room::factory()->create(['is_active' => true]);
    $post = Post::factory()->for($room)->create(['status' => 'visible']);
    $reader = User::factory()->create();

    Comment::factory()->for($post)->create(['body' => 'A kind visible reply', 'status' => 'visible']);
    Comment::factory()->for($post)->create(['body' => 'Someone else hidden reply', 'status' => 'hidden']);
    Comment::factory()->for($post)->for($reader, 'author')->create(['body' => 'My own hidden reply', 'status' => 'hidden']);

    $this->actingAs($reader)->get("/posts/{$post->public_id}")
        ->assertOk()
        ->assertSee('A kind visible reply')
        ->assertSee('My own hidden reply')
        ->assertSee('Only you can see this reply')
        ->assertDontSee('Someone else hidden reply');
});

it('marks trained peer supporters with a badge', function () {
    $room = Room::factory()->create(['is_active' => true]);
    $peer = User::factory()->create(['role' => Role::PeerSupporter]);
    $post = Post::factory()->for($room)->for($peer, 'author')->create(['status' => 'visible']);

    $this->actingAs(User::factory()->create())->get("/posts/{$post->public_id}")
        ->assertSee('Peer supporter');
});

it('shows post text as plain text, never as code', function () {
    $room = Room::factory()->create(['is_active' => true]);
    $post = Post::factory()->for($room)->create(['status' => 'visible', 'body' => '<script>alert(1)</script>']);

    $this->actingAs(User::factory()->create())->get("/posts/{$post->public_id}")
        ->assertSee('&lt;script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('never opens a post by its internal number', function () {
    $room = Room::factory()->create(['is_active' => true]);
    $post = Post::factory()->for($room)->create(['status' => 'visible']);

    $this->actingAs(User::factory()->create())->get("/posts/{$post->id}")->assertNotFound();
});

it('sends guests to the login page', function () {
    $room = Room::factory()->create(['is_active' => true]);

    $this->get('/rooms')->assertRedirect('/login');
    $this->get("/rooms/{$room->slug}")->assertRedirect('/login');
});

<?php

use App\Models\Post;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('gives each post a random public ID and safe defaults', function () {
    $post = Post::factory()->create()->fresh();

    expect(Str::isUlid($post->public_id))->toBeTrue()
        ->and($post->status)->toBe('visible')
        ->and($post->risk_level)->toBe('NONE');
});

it('ignores attempts to set the author, room or status from a form', function () {
    $post = new Post(['title' => 'Hi', 'body' => 'Hello', 'user_id' => 99, 'room_id' => 99, 'status' => 'hidden']);

    expect($post->user_id)->toBeNull()
        ->and($post->room_id)->toBeNull()
        ->and($post->status)->toBeNull();
});

it('shows students only visible posts', function () {
    $room = Room::factory()->create();
    Post::factory()->for($room)->create(['title' => 'Visible post']);
    Post::factory()->for($room)->create(['title' => 'Hidden post', 'status' => 'hidden']);

    expect($room->posts()->visible()->pluck('title')->all())->toBe(['Visible post']);
});

it('removes a student\'s posts when they delete their account', function () {
    $user = User::factory()->create();
    Post::factory()->for($user, 'author')->count(2)->create();

    $user->delete();

    expect(Post::count())->toBe(0);
});

it('seeds six placeholder rooms and scripted posts that are all marked as test data', function () {
    $this->seed();

    expect(Room::count())->toBe(6)
        ->and(Post::count())->toBe(8)
        ->and(Post::where('is_seed', false)->count())->toBe(0);
});
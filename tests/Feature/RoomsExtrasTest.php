<?php

use App\Enums\Role;
use App\Models\Post;
use App\Models\Reaction;
use App\Models\Room;
use App\Models\RoomTip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

afterEach(fn () => Carbon::setTestNow());

// ----- Kenyan reactions -----------------------------------------------------------

it('lets students use the Kiswahili reactions', function (string $type) {
    $post = Post::factory()->create();
    $student = User::factory()->create();

    $this->actingAs($student)->post(route('reactions.toggle', $post), ['type' => $type])->assertSessionHasNoErrors();
    expect(Reaction::where('post_id', $post->id)->where('type', $type)->count())->toBe(1);

    $this->actingAs($student)->get(route('posts.show', $post))->assertOk()->assertSee(config("safespace.reaction_types.$type"));
})->with(['pole', 'pamoja', 'nakuelewa']);

it('still refuses a reaction that is not on the list', function () {
    $post = Post::factory()->create();

    $this->actingAs(User::factory()->create())->post(route('reactions.toggle', $post), ['type' => 'thumbs_down'])->assertSessionHasErrors('type');
    expect(Reaction::count())->toBe(0);
});

// ----- Seasonal rooms -------------------------------------------------------------

it('opens a seasonal room only inside its dates', function () {
    Carbon::setTestNow('2026-11-25 10:00:00');
    $room = Room::factory()->create(['name' => 'Exam Season', 'season_starts_on' => '2026-11-20', 'season_ends_on' => '2026-12-10', 'is_active' => true]);
    $student = User::factory()->create();

    $this->actingAs($student)->get('/rooms')->assertSee('Exam Season')->assertSee('Open until 10 Dec');
    $this->actingAs($student)->get(route('rooms.show', $room))->assertOk();

    Carbon::setTestNow('2026-12-11 10:00:00');
    $this->actingAs($student)->get('/rooms')->assertDontSee('Exam Season');
    $this->actingAs($student)->get(route('rooms.show', $room))->assertNotFound();

    Carbon::setTestNow('2026-11-10 10:00:00');
    $this->actingAs($student)->get('/rooms')->assertDontSee('Exam Season');
});

it('stops posts, replies and reactions in a closed seasonal room', function () {
    Carbon::setTestNow('2026-12-20 10:00:00');
    $room = Room::factory()->create(['season_starts_on' => '2026-11-20', 'season_ends_on' => '2026-12-10', 'is_active' => true]);
    $post = Post::factory()->for($room)->create();
    $student = User::factory()->create();

    $this->actingAs($student)->get(route('posts.show', $post))->assertNotFound();
    $this->actingAs($student)->get(route('posts.create', $room))->assertNotFound();
    $this->actingAs($student)->post(route('comments.store', $post), ['body' => 'hello'])->assertNotFound();
    $this->actingAs($student)->post(route('reactions.toggle', $post), ['type' => 'support'])->assertNotFound();
});

it('keeps rooms with no season open all year', function () {
    Carbon::setTestNow('2027-03-03 10:00:00');
    Room::factory()->create(['name' => 'Always Open', 'is_active' => true]);

    $this->actingAs(User::factory()->create())->get('/rooms')->assertSee('Always Open');
});

it('seeds seasonal and everyday rooms that students can open', function () {
    $this->seed();

    $this->actingAs(User::where('alias', 'DemoStudent')->first())->get('/rooms')->assertSee('First Year: Settling In')->assertSee('Late Night Room')->assertSee('Exam Season')->assertSee('Open until');
});

// ----- Reply coach ----------------------------------------------------------------

it('shows a gentle reply checklist above the reply box', function () {
    $post = Post::factory()->create();

    $this->actingAs(User::factory()->create())->get(route('posts.show', $post))->assertSee('Before you reply')->assertSee('Listen first')->assertSee('Get help now');
});

// ----- Counsellor tips ------------------------------------------------------------

it('lets a counsellor add tips for one room or every room, and students read them', function () {
    $counsellor = User::factory()->create(['role' => Role::Counsellor]);
    $room = Room::factory()->create(['is_active' => true]);
    $other = Room::factory()->create(['is_active' => true]);

    $this->actingAs($counsellor)->post('/counsellor/tips', ['room_id' => $room->id, 'body' => 'Take a 5 minute break every hour.'])->assertSessionHasNoErrors();
    $this->actingAs($counsellor)->post('/counsellor/tips', ['room_id' => '', 'body' => 'Be gentle with yourself today.'])->assertSessionHasNoErrors();

    $student = User::factory()->create();
    $this->actingAs($student)->get(route('rooms.show', $room))->assertSee('From the counselling team')->assertSee('Take a 5 minute break')->assertSee('Be gentle with yourself');
    $this->actingAs($student)->get(route('rooms.show', $other))->assertSee('Be gentle with yourself')->assertDontSee('Take a 5 minute break');

    $tip = RoomTip::where('room_id', $room->id)->sole();
    expect($tip->created_by)->toBe($counsellor->id);

    $this->actingAs($counsellor)->delete("/counsellor/tips/{$tip->id}")->assertRedirect();
    $this->actingAs($student)->get(route('rooms.show', $room))->assertDontSee('Take a 5 minute break');
});

it('refuses contact details and empty tips', function () {
    $counsellor = User::factory()->create(['role' => Role::Counsellor]);

    $this->actingAs($counsellor)->post('/counsellor/tips', ['body' => 'Call me on 0712 345 678'])->assertSessionHasErrors('body');
    $this->actingAs($counsellor)->post('/counsellor/tips', ['body' => ''])->assertSessionHasErrors('body');
    $this->actingAs($counsellor)->post('/counsellor/tips', ['room_id' => 9999, 'body' => 'x'])->assertSessionHasErrors('room_id');
    expect(RoomTip::count())->toBe(0);
});

it('keeps tip writing to counsellors', function () {
    $tip = RoomTip::forceCreate(['body' => 'A tip', 'is_active' => true]);

    foreach ([Role::Student, Role::PeerSupporter, Role::Moderator, Role::Admin] as $role) {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user)->get('/counsellor/tips')->assertForbidden();
        $this->actingAs($user)->post('/counsellor/tips', ['body' => 'Sneaky'])->assertForbidden();
        $this->actingAs($user)->delete("/counsellor/tips/{$tip->id}")->assertForbidden();
    }

    expect(RoomTip::count())->toBe(1);
});

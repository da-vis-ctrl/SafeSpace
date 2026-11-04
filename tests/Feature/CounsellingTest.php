<?php

use App\Enums\Role;
use App\Enums\SafetyLevel;
use App\Models\Post;
use App\Models\Room;
use App\Models\SafetyEvent;
use App\Models\SafetyTerm;
use App\Models\SupportRequest;
use App\Models\SupportRequestMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function validRequest(array $overrides = []): array
{
    return $overrides + ['topic' => 'academic', 'preferred_mode' => 'online', 'message' => 'I keep falling behind and feel overwhelmed.'];
}

it('lets a student ask for a counsellor, with the message encrypted', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->get('/counselling/new')->assertOk()->assertSee('What would you like to talk about?');

    $response = $this->actingAs($student)->post('/counselling', validRequest([
        'counsellor_id' => User::factory()->create(['role' => Role::Counsellor])->id, // must be ignored
        'status' => 'closed',                                                         // must be ignored
    ]));

    $request = SupportRequest::sole();
    $response->assertRedirect("/counselling/{$request->public_id}");
    expect((int) $request->student_id)->toBe($student->id)
        ->and($request->counsellor_id)->toBeNull()
        ->and($request->status)->toBe('submitted')
        ->and($request->priority)->toBe('normal')
        ->and(DB::table('support_requests')->value('message'))->not->toContain('overwhelmed');

    $this->get("/counselling/{$request->public_id}")->assertSee('Waiting for a counsellor')->assertSee('overwhelmed');
});

it('needs a topic, a way to talk and a message', function () {
    $this->actingAs(User::factory()->create())
        ->post('/counselling', ['topic' => 'nonsense', 'preferred_mode' => '', 'message' => ''])
        ->assertSessionHasErrors(['topic', 'preferred_mode', 'message']);

    expect(SupportRequest::count())->toBe(0);
});

it('marks a high-risk request as urgent and raises a safety alert', function () {
    SafetyTerm::forceCreate(['phrase' => '[test-high]', 'language' => 'en', 'level' => SafetyLevel::High, 'weight' => 5]);

    $this->actingAs(User::factory()->create())
        ->followingRedirects()
        ->post('/counselling', validRequest(['message' => 'I feel [test-high]']))
        ->assertSee('marked this as urgent');

    expect(SupportRequest::sole()->priority)->toBe('urgent')
        ->and(SafetyEvent::sole()->source_type)->toBe('support_request');
});

it('routes the request to the student\'s campus', function () {
    $campus = \App\Models\Campus::factory()->create();
    $student = User::factory()->create(['campus_id' => $campus->id]);

    $this->actingAs($student)->post('/counselling', validRequest());

    expect(SupportRequest::sole()->campus_id)->toBe($campus->id);
});

it('keeps a request away from other students, moderators, admins and unassigned counsellors', function (?Role $role) {
    $request = SupportRequest::factory()->create();
    $viewer = User::factory()->create(['role' => $role ?? Role::Student]);

    $this->actingAs($viewer)->get("/counselling/{$request->public_id}")->assertNotFound();
    $this->actingAs($viewer)->post("/counselling/{$request->public_id}/messages", ['body' => 'hi'])->assertNotFound();
})->with([null, Role::Moderator, Role::Admin, Role::Counsellor]);

it('shows counsellors a waiting queue without the message, and lets one take a request', function () {
    $request = SupportRequest::factory()->create(['message' => 'Very private words']);
    $counsellor = User::factory()->create(['role' => Role::Counsellor]);

    $this->actingAs($counsellor)->get('/counsellor')
        ->assertOk()
        ->assertSee('Waiting for a counsellor')
        ->assertSee('Studies and exams')
        ->assertDontSee('Very private words');

    $this->actingAs($counsellor)->post("/counsellor/requests/{$request->public_id}/claim")
        ->assertRedirect("/counselling/{$request->public_id}");

    expect((int) $request->fresh()->counsellor_id)->toBe($counsellor->id)
        ->and($request->fresh()->status)->toBe('accepted');

    $this->actingAs($counsellor)->get("/counselling/{$request->public_id}")->assertOk()->assertSee('Very private words');
});

it('lets only one counsellor take a request', function () {
    $request = SupportRequest::factory()->create();
    $first = User::factory()->create(['role' => Role::Counsellor]);
    $second = User::factory()->create(['role' => Role::Counsellor]);

    $this->actingAs($first)->post("/counsellor/requests/{$request->public_id}/claim");
    $this->actingAs($second)->post("/counsellor/requests/{$request->public_id}/claim")->assertForbidden();

    expect((int) $request->fresh()->counsellor_id)->toBe($first->id);
    $this->actingAs($second)->get("/counselling/{$request->public_id}")->assertNotFound();
});

it('lets the student and their counsellor message each other, encrypted', function () {
    $counsellor = User::factory()->create(['role' => Role::Counsellor]);
    $request = SupportRequest::factory()->create(['counsellor_id' => $counsellor->id, 'status' => 'accepted']);
    $student = $request->student;

    $this->actingAs($counsellor)->post("/counselling/{$request->public_id}/messages", ['body' => 'Hello, I can meet on Tuesday.'])
        ->assertSessionHasNoErrors();
    $this->actingAs($student)->post("/counselling/{$request->public_id}/messages", ['body' => 'Tuesday works for me.']);

    expect(SupportRequestMessage::count())->toBe(2)
        ->and(DB::table('support_request_messages')->pluck('body')->implode(' '))->not->toContain('Tuesday');

    $this->actingAs($student)->get("/counselling/{$request->public_id}")
        ->assertSee('Hello, I can meet on Tuesday.')
        ->assertSee('Tuesday works for me.');
});

it('lets the assigned counsellor book a session and close the request', function () {
    $counsellor = User::factory()->create(['role' => Role::Counsellor]);
    $request = SupportRequest::factory()->create(['counsellor_id' => $counsellor->id, 'status' => 'accepted']);
    $when = now()->addDays(3)->setTime(10, 0);

    $this->actingAs($counsellor)->put("/counsellor/requests/{$request->public_id}", [
        'status' => 'scheduled', 'priority' => 'normal', 'scheduled_for' => $when->format('Y-m-d\TH:i'),
    ])->assertSessionHasNoErrors();

    expect($request->fresh()->status)->toBe('scheduled')
        ->and($request->fresh()->scheduled_for->format('Y-m-d H:i'))->toBe($when->format('Y-m-d H:i'));

    $this->actingAs($request->student)->get("/counselling/{$request->public_id}")->assertSee('Session booked');

    $this->actingAs($counsellor)->put("/counsellor/requests/{$request->public_id}", ['status' => 'closed', 'priority' => 'normal']);
    expect($request->fresh()->status)->toBe('closed');

    // Once closed, nobody can add messages.
    $this->actingAs($request->student)->post("/counselling/{$request->public_id}/messages", ['body' => 'one more'])->assertForbidden();
});

it('does not let another counsellor manage someone else\'s request', function () {
    $request = SupportRequest::factory()->create(['counsellor_id' => User::factory()->create(['role' => Role::Counsellor])->id]);

    $this->actingAs(User::factory()->create(['role' => Role::Counsellor]))
        ->put("/counsellor/requests/{$request->public_id}", ['status' => 'closed', 'priority' => 'normal'])
        ->assertNotFound();

    expect($request->fresh()->status)->toBe('submitted');
});

it('lets the student cancel their own open request', function () {
    $request = SupportRequest::factory()->create();

    $this->actingAs($request->student)->post("/counselling/{$request->public_id}/cancel")
        ->assertRedirect("/counselling/{$request->public_id}");

    expect($request->fresh()->status)->toBe('cancelled');
});

it('closes the counsellor area to everyone except counsellors', function (Role $role) {
    $this->actingAs(User::factory()->create(['role' => $role]))->get('/counsellor')->assertForbidden();
})->with([Role::Student, Role::PeerSupporter, Role::Moderator, Role::Admin]);

it('lets a counsellor close an alert and release held content to the room', function () {
    $room = Room::factory()->create(['is_active' => true]);
    $post = Post::factory()->for($room)->create(['status' => 'held', 'risk_level' => 'HIGH']);
    $event = new SafetyEvent(['level' => SafetyLevel::High, 'score' => 5]);
    $event->user()->associate($post->author);
    $event->source()->associate($post);
    $event->save();
    $counsellor = User::factory()->create(['role' => Role::Counsellor]);

    $this->actingAs($counsellor)->get('/counsellor')->assertSee('Room post')->assertSee('Held back from the room');

    $this->actingAs($counsellor)->put("/counsellor/safety-events/{$event->public_id}", ['status' => 'closed', 'release' => '1'])
        ->assertRedirect('/counsellor');

    expect($event->fresh()->status)->toBe('closed')
        ->and((int) $event->fresh()->handled_by)->toBe($counsellor->id)
        ->and($post->fresh()->status)->toBe('visible');
});

it('keeps staff from making counselling requests', function (Role $role) {
    $this->actingAs(User::factory()->create(['role' => $role]))->post('/counselling', validRequest())->assertForbidden();
})->with([Role::Counsellor, Role::Moderator, Role::Admin]);

it('includes the counselling conversation in the student\'s data download', function () {
    $counsellor = User::factory()->create(['role' => Role::Counsellor]);
    $request = SupportRequest::factory()->create(['counsellor_id' => $counsellor->id, 'status' => 'accepted']);
    $this->actingAs($counsellor)->post("/counselling/{$request->public_id}/messages", ['body' => 'See you Thursday.']);

    $export = app(\App\Services\PersonalDataExport::class)->build($request->student);

    expect($export['counselling_requests'][0]['messages'][0])->toMatchArray([
        'from' => 'your counsellor',
        'message' => 'See you Thursday.',
    ]);
});

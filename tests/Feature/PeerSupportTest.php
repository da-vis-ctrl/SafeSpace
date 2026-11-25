<?php

use App\Enums\Role;
use App\Enums\SafetyLevel;
use App\Models\AuditLog;
use App\Models\ChatMessage;
use App\Models\Conversation;
use App\Models\PeerApplication;
use App\Models\SafetyEvent;
use App\Models\SafetyTerm;
use App\Models\SupporterProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(fn () => config(['safespace.peer_training.required' => false]));   // academy has its own tests

function supporter(array $profile = [], array $user = []): SupporterProfile
{
    $person = User::factory()->create($user + ['role' => Role::PeerSupporter]);

    return SupporterProfile::forceCreate($profile + [
        'user_id' => $person->id,
        'kind' => 'peer',
        'headline' => 'I struggled in first year too',
        'story' => 'I failed two units in my first year and found my way back with help.',
        'topics' => ['academic'],
        'accepting_chats' => true,
        'is_verified' => true,
        'verified_at' => now(),
    ]);
}

function chatBetween(User $student, SupporterProfile $profile): Conversation
{
    test()->actingAs($student)->post("/supporters/{$profile->public_id}/chat");

    return Conversation::where('student_id', $student->id)->where('supporter_id', $profile->user_id)->firstOrFail();
}

// ----- Applications -------------------------------------------------------

it('lets a student apply to become a peer supporter, once at a time', function () {
    $student = User::factory()->create();
    $form = ['motivation' => 'I went through a hard first year and want to help others feel less alone.', 'agree' => '1'];

    $this->actingAs($student)->post('/peer-support', $form)->assertRedirect('/peer-support');
    $this->actingAs($student)->post('/peer-support', $form)->assertStatus(409);

    expect(PeerApplication::count())->toBe(1)
        ->and(DB::table('peer_applications')->value('motivation'))->not->toContain('first year')
        ->and($student->fresh()->role)->toBe(Role::Student);
});

it('needs a real reason and the commitments ticked', function () {
    $this->actingAs(User::factory()->create())
        ->post('/peer-support', ['motivation' => 'short'])
        ->assertSessionHasErrors(['motivation', 'agree']);
});

it('lets a counsellor approve a trained applicant, which makes them a peer supporter', function () {
    $student = User::factory()->create();
    $application = new PeerApplication(['motivation' => str_repeat('I want to help. ', 5)]);
    $application->user()->associate($student)->save();
    $counsellor = User::factory()->create(['role' => Role::Counsellor]);

    $this->actingAs($counsellor)->get('/counsellor/applications')->assertOk()->assertSee($student->alias);

    // Training must be confirmed first.
    $this->actingAs($counsellor)->put("/counsellor/applications/{$application->public_id}", ['decision' => 'approve'])
        ->assertSessionHasErrors('trained');
    expect($student->fresh()->role)->toBe(Role::Student);

    $this->actingAs($counsellor)->put("/counsellor/applications/{$application->public_id}", ['decision' => 'approve', 'trained' => '1']);

    expect($student->fresh()->role)->toBe(Role::PeerSupporter)
        ->and($application->fresh()->status)->toBe('approved')
        ->and(AuditLog::where('action', 'ROLE_CHANGED')->exists())->toBeTrue();
});

it('shows a declined student the counsellor\'s note', function () {
    $student = User::factory()->create();
    $application = new PeerApplication(['motivation' => str_repeat('I want to help. ', 5)]);
    $application->user()->associate($student)->save();

    $this->actingAs(User::factory()->create(['role' => Role::Counsellor]))
        ->put("/counsellor/applications/{$application->public_id}", ['decision' => 'decline', 'decision_note' => 'Please join the next training in January.']);

    $this->actingAs($student)->get('/peer-support')->assertSee('Please join the next training in January.');
});

it('keeps application reviews to counsellors', function (Role $role) {
    $this->actingAs(User::factory()->create(['role' => $role]))->get('/counsellor/applications')->assertForbidden();
})->with([Role::Student, Role::PeerSupporter, Role::Moderator, Role::Admin]);

// ----- Profiles and directory ---------------------------------------------

it('lists a supporter only after a counsellor checks the profile, and again after changes', function () {
    $peer = User::factory()->create(['role' => Role::PeerSupporter]);
    $form = ['kind' => 'peer', 'headline' => 'Exams got me too', 'story' => 'I nearly dropped out in second year, and talking to someone helped me stay.', 'topics' => ['academic'], 'accepting_chats' => '1'];

    $this->actingAs($peer)->put('/my-supporter-profile', $form)->assertSessionHasNoErrors();
    $profile = SupporterProfile::sole();
    expect($profile->is_verified)->toBeFalse();
    $this->actingAs(User::factory()->create())->get('/supporters')->assertDontSee('Exams got me too');

    $this->actingAs(User::factory()->create(['role' => Role::Counsellor]))
        ->put("/counsellor/profiles/{$profile->public_id}", ['verify' => '1']);
    $this->actingAs(User::factory()->create())->get('/supporters')->assertSee('Exams got me too');

    // Changing the story sends it back to be checked.
    $this->actingAs($peer)->put('/my-supporter-profile', ['story' => 'A brand new story that is long enough to be accepted here.'] + $form);
    expect($profile->fresh()->is_verified)->toBeFalse();
});

it('shows a real name only when the supporter chooses to share it', function () {
    $profile = supporter(['display_name' => 'Wanjiru Kamau', 'kind' => 'mentor', 'credentials' => 'BA Psychology']);

    $this->actingAs(User::factory()->create())->get("/supporters/{$profile->public_id}")
        ->assertSee('Wanjiru Kamau')
        ->assertSee('Mentor')
        ->assertSee('BA Psychology')
        ->assertSee('Checked by the counselling office');
});

it('does not let students write supporter profiles', function () {
    $this->actingAs(User::factory()->create())->get('/my-supporter-profile')->assertForbidden();
});

it('hides unchecked and suspended supporters from the directory', function () {
    supporter(['headline' => 'Not checked yet', 'is_verified' => false]);
    supporter(['headline' => 'Suspended person'], ['status' => 'suspended']);
    supporter(['headline' => 'Ready to help']);

    $this->actingAs(User::factory()->create())->get('/supporters')
        ->assertSee('Ready to help')
        ->assertDontSee('Not checked yet')
        ->assertDontSee('Suspended person');
});

// ----- Chats --------------------------------------------------------------

it('lets a student start a chat, and reuses it if they ask again', function () {
    $student = User::factory()->create();
    $profile = supporter();

    $first = chatBetween($student, $profile);
    $this->actingAs($student)->post("/supporters/{$profile->public_id}/chat")->assertRedirect("/chats/{$first->public_id}");

    expect(Conversation::count())->toBe(1);
});

it('never lets a supporter or staff member start a chat with a student', function () {
    $profile = supporter();
    $counsellor = User::factory()->create(['role' => Role::Counsellor]);

    $this->actingAs($counsellor)->post("/supporters/{$profile->public_id}/chat")->assertForbidden();
    $this->actingAs($profile->user)->post("/supporters/{$profile->public_id}/chat")->assertStatus(422);

    expect(Conversation::count())->toBe(0);
});

it('cannot start a chat with an unchecked supporter or one not taking chats', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->post('/supporters/' . supporter(['is_verified' => false])->public_id . '/chat')->assertNotFound();
    $this->actingAs($student)->post('/supporters/' . supporter(['accepting_chats' => false])->public_id . '/chat')->assertNotFound();
});

it('keeps a chat private to the two people in it', function (Role $role) {
    $conversation = chatBetween(User::factory()->create(), supporter());

    $this->actingAs(User::factory()->create(['role' => $role]))->get("/chats/{$conversation->public_id}")->assertNotFound();
})->with([Role::Student, Role::PeerSupporter, Role::Counsellor, Role::Moderator, Role::Admin]);

it('sends encrypted messages both ways', function () {
    $student = User::factory()->create();
    $profile = supporter();
    $conversation = chatBetween($student, $profile);

    $this->actingAs($student)->post("/chats/{$conversation->public_id}/messages", ['body' => 'Hi, exams are scaring me.'])->assertSessionHasNoErrors();
    $this->actingAs($profile->user)->post("/chats/{$conversation->public_id}/messages", ['body' => 'I hear you. What is worrying you most?']);

    expect(ChatMessage::count())->toBe(2)
        ->and(DB::table('chat_messages')->pluck('body')->implode(' '))->not->toContain('exams');

    $this->actingAs($student)->get("/chats/{$conversation->public_id}")->assertSee('What is worrying you most?');
});

it('refuses phone numbers, emails, links and handles in chats', function (string $text) {
    $student = User::factory()->create();
    $conversation = chatBetween($student, supporter());

    $this->actingAs($student)->post("/chats/{$conversation->public_id}/messages", ['body' => $text])
        ->assertSessionHasErrors('body');

    expect(ChatMessage::count())->toBe(0);
})->with([
    'phone' => ['call me on 0712 345 678'],
    'international phone' => ['+254712345678'],
    'email' => ['my email is someone@example.com'],
    'link' => ['look at www.example.com'],
    'handle' => ['DM me on IG @someone_here'],
]);

it('alerts a counsellor about a flagged message, who sees only that message', function () {
    SafetyTerm::forceCreate(['phrase' => '[test-crisis]', 'language' => 'en', 'level' => SafetyLevel::Crisis, 'weight' => 10]);
    $student = User::factory()->create();
    $profile = supporter();
    $conversation = chatBetween($student, $profile);

    $this->actingAs($student)->post("/chats/{$conversation->public_id}/messages", ['body' => 'An ordinary message']);
    $this->actingAs($student)->post("/chats/{$conversation->public_id}/messages", ['body' => 'I feel [test-crisis]'])
        ->assertSessionHas('safety_held');

    // Still delivered, so the supporter can respond, with a prompt to involve a counsellor.
    $this->actingAs($profile->user)->get("/chats/{$conversation->public_id}")
        ->assertSee('I feel [test-crisis]')
        ->assertSee('A counsellor has been alerted');

    $event = SafetyEvent::sole();
    expect($event->source_type)->toBe('chat_message')->and($event->level)->toBe(SafetyLevel::Crisis);

    $counsellor = User::factory()->create(['role' => Role::Counsellor]);
    $this->actingAs($counsellor)->get('/counsellor')->assertSee('Peer chat message');
    $this->actingAs($counsellor)->get("/counsellor/chat-alerts/{$event->public_id}")
        ->assertOk()
        ->assertSee('I feel [test-crisis]')
        ->assertDontSee('An ordinary message');
});

it('stops all messages once a chat has ended', function () {
    $student = User::factory()->create();
    $profile = supporter();
    $conversation = chatBetween($student, $profile);

    $this->actingAs($profile->user)->post("/chats/{$conversation->public_id}/end");
    $this->actingAs($student)->post("/chats/{$conversation->public_id}/messages", ['body' => 'hello?'])->assertForbidden();

    expect($conversation->fresh()->status)->toBe('ended')->and(ChatMessage::count())->toBe(0);
});

it('lets a student block a supporter, who can then never be matched with them again', function () {
    $student = User::factory()->create();
    $profile = supporter();
    $conversation = chatBetween($student, $profile);

    $this->actingAs($profile->user)->post("/chats/{$conversation->public_id}/block")->assertForbidden(); // supporters can't block students
    $this->actingAs($student)->post("/chats/{$conversation->public_id}/block")->assertRedirect('/chats');

    $this->actingAs($profile->user)->post("/chats/{$conversation->public_id}/messages", ['body' => 'hi'])->assertForbidden();
    $this->actingAs($student)->post("/supporters/{$profile->public_id}/chat");

    expect(Conversation::count())->toBe(1)->and($conversation->fresh()->blocked_by_student)->toBeTrue();
});

it('limits how many chats a student can have open at once', function () {
    config(['safespace.chat.max_open_per_student' => 2]);
    $student = User::factory()->create();

    chatBetween($student, supporter());
    chatBetween($student, supporter());
    $this->actingAs($student)->post('/supporters/' . supporter()->public_id . '/chat')->assertSessionHas('status');

    expect(Conversation::count())->toBe(2);
});

it('shows a new-message badge until the chat is opened', function () {
    $student = User::factory()->create();
    $profile = supporter();
    $conversation = chatBetween($student, $profile);
    $this->actingAs($profile->user)->post("/chats/{$conversation->public_id}/messages", ['body' => 'Hello there']);

    $this->actingAs($student)->get('/chats')->assertSee('New message');
    $this->actingAs($student)->get("/chats/{$conversation->public_id}");
    $this->actingAs($student)->get('/chats')->assertDontSee('New message');
});

it('deletes chat messages after the retention period', function () {
    $conversation = chatBetween(User::factory()->create(), supporter());
    $old = new ChatMessage(['body' => 'old']);
    $old->conversation()->associate($conversation);
    $old->sender()->associate($conversation->student);
    $old->save();
    $old->forceFill(['created_at' => now()->subDays(181)])->saveQuietly();

    $this->artisan('model:prune', ['--model' => [ChatMessage::class]])->assertSuccessful();

    expect(ChatMessage::count())->toBe(0);
});

it('offers a one-to-one chat from a post written by a checked peer supporter', function () {
    $profile = supporter();
    $room = \App\Models\Room::factory()->create(['is_active' => true]);
    $post = \App\Models\Post::factory()->for($room)->for($profile->user, 'author')->create(['status' => 'visible']);

    $this->actingAs(User::factory()->create())->get("/posts/{$post->public_id}")
        ->assertSee('Talk to them one-to-one')
        ->assertSee(route('supporters.show', $profile), false);
});

it('includes a person\'s own chat messages and application in their data download', function () {
    $student = User::factory()->create();
    $profile = supporter();
    $conversation = chatBetween($student, $profile);
    $this->actingAs($student)->post("/chats/{$conversation->public_id}/messages", ['body' => 'My own words']);
    $this->actingAs($profile->user)->post("/chats/{$conversation->public_id}/messages", ['body' => 'Their words']);

    $export = app(\App\Services\PersonalDataExport::class)->build($student);

    expect($export['chats'][0]['messages_you_sent'][0]['message'])->toBe('My own words')
        ->and(json_encode($export))->not->toContain('Their words');
});

it('removes a person\'s chats, and reports about them, when they delete their account', function () {
    $student = User::factory()->create();
    $profile = supporter();
    $conversation = chatBetween($student, $profile);
    $this->actingAs($profile->user)->post("/chats/{$conversation->public_id}/messages", ['body' => 'Hello']);
    \App\Models\Report::forceCreate(['reporter_id' => $student->id, 'reportable_type' => 'chat_message', 'reportable_id' => ChatMessage::sole()->id, 'reason' => 'other']);

    app(\App\Services\AccountDeletion::class)->delete($profile->user);

    expect(Conversation::count())->toBe(0)
        ->and(ChatMessage::count())->toBe(0)
        ->and(\App\Models\Report::count())->toBe(0);
});

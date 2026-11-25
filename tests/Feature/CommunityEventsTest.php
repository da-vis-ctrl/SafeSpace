<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Report;
use App\Models\User;
use App\Models\WellnessEvent;
use App\Services\AccountDeletion;
use App\Support\PosterStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function eventForm(array $overrides = []): array
{
    return $overrides + [
        'title' => 'Sunrise stretch club',
        'description' => 'Gentle stretching on the grass. Bring water. Everyone is welcome.',
        'category' => 'activity',
        'location' => 'Library lawn',
        'starts_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
    ];
}

/** A real 1x1 picture: passes the "is it an image" check without needing the GD extension. */
function tinyPng(string $name = 'poster.png'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
}

function studentEvent(User $owner, array $overrides = []): WellnessEvent
{
    return WellnessEvent::forceCreate($overrides + [
        'title' => 'Study group', 'description' => 'Revising together.', 'category' => 'group', 'location' => 'Hall 3',
        'starts_at' => now()->addDays(2), 'is_published' => true,
        'is_community' => true, 'approval' => 'pending', 'organiser_id' => $owner->id,
    ]);
}

// ----- Posting ----------------------------------------------------------------

it('lets a student post an event, but keeps it private until a moderator approves it', function () {
    $student = User::factory()->create(['alias' => 'QuietOtter42']);

    $this->actingAs($student)->post('/events/submit', eventForm())->assertRedirect('/events/mine');

    $event = WellnessEvent::sole();
    expect($event->approval)->toBe('pending')->and($event->is_community)->toBeTrue()->and($event->organiser_id)->toBe($student->id)
        ->and(AuditLog::where('action', 'EVENT_SUBMITTED')->where('actor_id', $student->id)->exists())->toBeTrue();

    $other = User::factory()->create();
    $this->actingAs($other)->get('/events')->assertDontSee('Sunrise stretch club');
    $this->actingAs($other)->get("/events/{$event->public_id}")->assertNotFound();
    $this->actingAs($other)->get("/events/{$event->public_id}/calendar")->assertNotFound();
    $this->actingAs($other)->post("/events/{$event->public_id}/interest")->assertNotFound();
    expect($event->interestedUsers()->count())->toBe(0);
});

it('lets peer supporters post events, but not staff or visitors', function () {
    $this->actingAs(User::factory()->create(['role' => Role::PeerSupporter]))->post('/events/submit', eventForm())->assertRedirect('/events/mine');

    foreach ([Role::Counsellor, Role::Moderator, Role::Admin] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]))->get('/events/submit')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => $role]))->post('/events/submit', eventForm(['title' => 'Nope']))->assertForbidden();
    }

    auth()->logout();
    $this->get('/events/submit')->assertRedirect('/login');
    expect(WellnessEvent::count())->toBe(1);
});

it('refuses contact details in what everyone can read', function (string $field, string $value) {
    $this->actingAs(User::factory()->create())->post('/events/submit', eventForm([$field => $value]))->assertSessionHasErrors($field);
    expect(WellnessEvent::count())->toBe(0);
})->with([
    'phone in the description' => ['description', 'Come along! Call me on 0712 345 678 to join.'],
    'email in the title' => ['title', 'Chat with jane@example.com'],
    'link in the location' => ['location', 'Join at https://chat.example.com/room'],
    'social handle in the description' => ['description', 'Follow us @sunrise_club for news'],
]);

it('checks the times and the required fields', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->post('/events/submit', eventForm(['starts_at' => now()->subDay()->format('Y-m-d\TH:i')]))->assertSessionHasErrors('starts_at');
    $this->actingAs($student)->post('/events/submit', eventForm(['ends_at' => now()->addDay()->format('Y-m-d\TH:i')]))->assertSessionHasErrors('ends_at');
    $this->actingAs($student)->post('/events/submit', eventForm(['title' => '', 'category' => 'party']))->assertSessionHasErrors(['title', 'category']);
    expect(WellnessEvent::count())->toBe(0);
});

it('limits how many events a student can have waiting for review', function () {
    config(['safespace.events.max_pending_per_student' => 2]);
    $student = User::factory()->create();

    $this->actingAs($student)->post('/events/submit', eventForm(['title' => 'One']))->assertSessionHasNoErrors();
    $this->actingAs($student)->post('/events/submit', eventForm(['title' => 'Two']))->assertSessionHasNoErrors();
    $this->actingAs($student)->post('/events/submit', eventForm(['title' => 'Three']))->assertSessionHasErrors('title');

    expect(WellnessEvent::count())->toBe(2);
});

// ----- Posters ----------------------------------------------------------------

it('needs a description of the poster for screen readers', function () {
    Storage::fake('local');

    $this->actingAs(User::factory()->create())->post('/events/submit', eventForm(['poster' => tinyPng()]))->assertSessionHasErrors('poster_alt');
    expect(WellnessEvent::count())->toBe(0)->and(Storage::disk('local')->allFiles())->toBeEmpty();
});

it('refuses a file that is not really a picture, whatever its name says', function () {
    Storage::fake('local');
    $fake = UploadedFile::fake()->createWithContent('poster.png', '<?php echo "hello"; ?>');

    $this->actingAs(User::factory()->create())->post('/events/submit', eventForm(['poster' => $fake, 'poster_alt' => 'A poster']))->assertSessionHasErrors('poster');
    expect(WellnessEvent::count())->toBe(0)->and(Storage::disk('local')->allFiles())->toBeEmpty();
});

it('stores a clean re-drawn copy of the poster on the private disk, under a random name', function () {
    if (! PosterStore::available()) {
        $this->markTestSkipped('Needs the GD extension (Herd has it).');
    }
    Storage::fake('local');
    $student = User::factory()->create();

    $this->actingAs($student)->post('/events/submit', eventForm([
        'poster' => UploadedFile::fake()->image('my-holiday-photo-nairobi.png', 1600, 2000),
        'poster_alt' => 'Green poster that says Sunrise stretch club',
    ]))->assertSessionHasNoErrors();

    $event = WellnessEvent::sole();
    expect($event->poster_path)->toStartWith('posters/')->and($event->poster_path)->toEndWith('.jpg')
        ->and($event->poster_path)->not->toContain('holiday')
        ->and($event->poster_alt)->toBe('Green poster that says Sunrise stretch club');

    [$w, $h] = getimagesizefromstring(Storage::disk('local')->get($event->poster_path));
    expect(max($w, $h))->toBeLessThanOrEqual(1200);
});

it('only shows a pending poster to the student who posted it and the reviewers', function () {
    Storage::fake('local');
    Storage::disk('local')->put('posters/test.jpg', 'jpegbytes');
    $owner = User::factory()->create();
    $event = studentEvent($owner, ['poster_path' => 'posters/test.jpg', 'poster_alt' => 'A poster']);

    $this->actingAs($owner)->get("/events/{$event->public_id}/poster")->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->actingAs(User::factory()->create(['role' => Role::Moderator]))->get("/events/{$event->public_id}/poster")->assertOk();
    $this->actingAs(User::factory()->create(['role' => Role::Admin]))->get("/events/{$event->public_id}/poster")->assertOk();
    $this->actingAs(User::factory()->create())->get("/events/{$event->public_id}/poster")->assertNotFound();

    $event->forceFill(['approval' => 'approved'])->save();
    $this->actingAs(User::factory()->create())->get("/events/{$event->public_id}/poster")->assertOk();
});

it('deletes the poster file when the event goes', function () {
    Storage::fake('local');
    Storage::disk('local')->put('posters/gone.jpg', 'x');
    $owner = User::factory()->create();
    $event = studentEvent($owner, ['poster_path' => 'posters/gone.jpg']);

    $this->actingAs($owner)->delete("/events/mine/{$event->public_id}")->assertRedirect('/events/mine');

    expect(WellnessEvent::count())->toBe(0);
    Storage::disk('local')->assertMissing('posters/gone.jpg');
});

// ----- Review ----------------------------------------------------------------

it('lets moderators and admins approve an event, which then shows the alias only', function () {
    $owner = User::factory()->create(['alias' => 'QuietOtter42']);
    $event = studentEvent($owner, ['title' => 'Study group']);
    $moderator = User::factory()->create(['role' => Role::Moderator]);

    $this->actingAs($moderator)->get('/events/review')->assertOk()->assertSee('Study group')->assertSee('QuietOtter42');
    $this->actingAs($moderator)->post("/events/review/{$event->public_id}", ['decision' => 'approve'])->assertRedirect('/events/review');

    expect($event->fresh()->approval)->toBe('approved')->and($event->fresh()->reviewed_by)->toBe($moderator->id)
        ->and(AuditLog::where('action', 'EVENT_APPROVED')->where('actor_id', $moderator->id)->exists())->toBeTrue();

    $viewer = User::factory()->create();
    $this->actingAs($viewer)->get('/events')->assertSee('Study group')->assertSee('Posted by a student');
    $this->actingAs($viewer)->get("/events/{$event->public_id}")->assertOk()->assertSee('QuietOtter42');

    $admin = User::factory()->create(['role' => Role::Admin]);
    $second = studentEvent($owner, ['title' => 'Second']);
    $this->actingAs($admin)->post("/events/review/{$second->public_id}", ['decision' => 'approve'])->assertRedirect();
    expect($second->fresh()->approval)->toBe('approved');
});

it('needs a reason to turn an event down, and tells the student', function () {
    $owner = User::factory()->create();
    $event = studentEvent($owner);
    $moderator = User::factory()->create(['role' => Role::Moderator]);

    $this->actingAs($moderator)->post("/events/review/{$event->public_id}", ['decision' => 'reject'])->assertSessionHasErrors('note');
    expect($event->fresh()->approval)->toBe('pending');

    $this->actingAs($moderator)->post("/events/review/{$event->public_id}", ['decision' => 'reject', 'note' => 'Please remove the QR code from the poster.'])->assertRedirect();
    expect($event->fresh()->approval)->toBe('rejected');

    $this->actingAs($owner)->get('/events/mine')->assertSee('Not approved')->assertSee('Please remove the QR code');
    $this->actingAs(User::factory()->create())->get('/events')->assertDontSee('Study group');
});

it('keeps the review pages away from students, counsellors and visitors', function () {
    $event = studentEvent(User::factory()->create());

    foreach ([Role::Student, Role::PeerSupporter, Role::Counsellor] as $role) {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user)->get('/events/review')->assertForbidden();
        $this->actingAs($user)->post("/events/review/{$event->public_id}", ['decision' => 'approve'])->assertForbidden();
    }

    expect($event->fresh()->approval)->toBe('pending');
});

it('only lets a moderator decide on an event that is still waiting', function () {
    $event = studentEvent(User::factory()->create(), ['approval' => 'approved']);

    $this->actingAs(User::factory()->create(['role' => Role::Moderator]))->post("/events/review/{$event->public_id}", ['decision' => 'reject', 'note' => 'x'])->assertStatus(409);
    expect($event->fresh()->approval)->toBe('approved');
});

it('does not let staff-posted events or students skip the approval step', function () {
    // Staff events still go public straight away (the column defaults to approved).
    $counsellor = User::factory()->create(['role' => Role::Counsellor]);
    $this->actingAs($counsellor)->post('/events/manage', ['title' => 'Staff workshop', 'description' => 'x', 'category' => 'workshop', 'location' => 'Office', 'starts_at' => now()->addDay()->format('Y-m-d\TH:i'), 'is_published' => '1']);
    expect(WellnessEvent::sole()->approval)->toBe('approved');
    $this->actingAs(User::factory()->create())->get('/events')->assertSee('Staff workshop');

    // A student cannot slip "approved" in through the form.
    $this->actingAs(User::factory()->create())->post('/events/submit', eventForm(['title' => 'Sneaky', 'approval' => 'approved', 'is_community' => 0]));
    $sneaky = WellnessEvent::where('title', 'Sneaky')->sole();
    expect($sneaky->approval)->toBe('pending')->and($sneaky->is_community)->toBeTrue();
});

// ----- My events ----------------------------------------------------------------

it('lets a student remove only their own event', function () {
    $owner = User::factory()->create();
    $event = studentEvent($owner);

    $this->actingAs(User::factory()->create())->delete("/events/mine/{$event->public_id}")->assertNotFound();
    expect(WellnessEvent::count())->toBe(1);

    $this->actingAs($owner)->delete("/events/mine/{$event->public_id}")->assertRedirect('/events/mine');
    expect(WellnessEvent::count())->toBe(0)->and(AuditLog::where('action', 'EVENT_WITHDRAWN')->exists())->toBeTrue();
});

it('never lets a student remove a staff event through the student route', function () {
    $staff = WellnessEvent::forceCreate(['title' => 'Staff', 'description' => 'x', 'category' => 'talk', 'location' => 'Hall', 'starts_at' => now()->addDay(), 'is_published' => true]);

    $this->actingAs(User::factory()->create())->delete("/events/mine/{$staff->public_id}")->assertNotFound();
    expect(WellnessEvent::count())->toBe(1);
});

it('deletes a student\'s events and posters with their account', function () {
    Storage::fake('local');
    Storage::disk('local')->put('posters/mine.jpg', 'x');
    $student = User::factory()->create();
    $event = studentEvent($student, ['poster_path' => 'posters/mine.jpg', 'approval' => 'approved']);
    $reporter = User::factory()->create();
    $this->actingAs($reporter)->post('/reports', ['type' => 'event', 'item' => $event->public_id, 'reason' => 'spam']);
    expect(Report::count())->toBe(1);

    app(AccountDeletion::class)->delete($student);

    expect(WellnessEvent::count())->toBe(0)->and(Report::count())->toBe(0);
    Storage::disk('local')->assertMissing('posters/mine.jpg');
});

// ----- Reports ----------------------------------------------------------------

it('lets students report an approved student event, and a moderator take it down', function () {
    $owner = User::factory()->create();
    $event = studentEvent($owner, ['approval' => 'approved']);
    $reporter = User::factory()->create();

    $this->actingAs($reporter)->post('/reports', ['type' => 'event', 'item' => $event->public_id, 'reason' => 'harmful'])->assertSessionHasNoErrors();
    expect(Report::sole()->reportable_type)->toBe('event');

    $moderator = User::factory()->create(['role' => Role::Moderator]);
    $this->actingAs($moderator)->get('/moderation')->assertOk()->assertSee('Student event')->assertSee('Study group');

    $this->actingAs($moderator)->post('/moderation/decisions', ['type' => 'event', 'item' => $event->public_id, 'decision' => 'hide', 'note' => 'Unsafe meeting place'])->assertRedirect('/moderation');

    expect($event->fresh()->approval)->toBe('rejected')->and($event->fresh()->review_note)->toBe('Unsafe meeting place')
        ->and(AuditLog::where('action', 'EVENT_HIDDEN')->exists())->toBeTrue();
    $this->actingAs($reporter)->get("/events/{$event->public_id}")->assertNotFound();
});

it('does not let you report your own event, a pending one, or a staff event', function () {
    $owner = User::factory()->create();
    $mine = studentEvent($owner, ['approval' => 'approved']);
    $pending = studentEvent($owner);
    $staff = WellnessEvent::forceCreate(['title' => 'Staff', 'description' => 'x', 'category' => 'talk', 'location' => 'Hall', 'starts_at' => now()->addDay(), 'is_published' => true]);
    $other = User::factory()->create();

    $this->actingAs($owner)->post('/reports', ['type' => 'event', 'item' => $mine->public_id, 'reason' => 'spam'])->assertNotFound();
    $this->actingAs($other)->post('/reports', ['type' => 'event', 'item' => $pending->public_id, 'reason' => 'spam'])->assertNotFound();
    $this->actingAs($other)->post('/reports', ['type' => 'event', 'item' => $staff->public_id, 'reason' => 'spam'])->assertNotFound();
    expect(Report::count())->toBe(0);
});

it('pages through a long list of events on the management page', function () {
    foreach (range(1, 25) as $i) {
        WellnessEvent::forceCreate(['title' => "Event $i", 'description' => 'x', 'category' => 'talk', 'location' => 'Hall', 'starts_at' => now()->addDays($i), 'is_published' => true]);
    }
    $admin = User::factory()->create(['role' => Role::Admin]);

    $this->actingAs($admin)->get('/events/manage')->assertOk()->assertSee('Older &rarr;', false)->assertDontSee('&larr; Newer', false);
    $this->actingAs($admin)->get('/events/manage?page=2')->assertOk()->assertSee('&larr; Newer', false)->assertDontSee('Older &rarr;', false);
});

// ----- Poster cards, filters and enquiries numbers --------------------------------

function approvedEvent(array $o = []): WellnessEvent
{
    return WellnessEvent::forceCreate($o + ['title' => 'Open mic', 'description' => 'Bring a friend.', 'category' => 'activity', 'location' => 'Student centre', 'starts_at' => now()->addDays(2), 'is_published' => true, 'approval' => 'approved']);
}

it('shows the next event as a feature card and the rest as poster cards', function () {
    approvedEvent(['title' => 'First up', 'starts_at' => now()->addDay()]);
    approvedEvent(['title' => 'Second one', 'starts_at' => now()->addDays(3)]);
    approvedEvent(['title' => 'Third one', 'starts_at' => now()->addDays(5)]);

    $this->actingAs(User::factory()->create())->get('/events')->assertOk()->assertSee('Next up')->assertSee('First up')->assertSee('Second one')->assertSee('Third one')->assertSee('More events');
});

it('shows a poster image when there is one, and a coloured date card when there is not', function () {
    Storage::fake('local');
    Storage::disk('local')->put('posters/p.jpg', 'x');
    $with = approvedEvent(['title' => 'Has poster', 'starts_at' => now()->addDay(), 'poster_path' => 'posters/p.jpg', 'poster_alt' => 'Orange poster for the open mic']);
    approvedEvent(['title' => 'No poster', 'starts_at' => now()->addDays(2)]);

    $html = $this->actingAs(User::factory()->create())->get('/events')->assertOk()->getContent();

    expect($html)->toContain("/events/{$with->public_id}/poster")->toContain('alt="Orange poster for the open mic"')->toContain('class="art"');
});

it('filters events by type', function () {
    approvedEvent(['title' => 'A workshop', 'category' => 'workshop']);
    approvedEvent(['title' => 'A chat group', 'category' => 'group']);
    $student = User::factory()->create();

    $this->actingAs($student)->get('/events?category=workshop')->assertSee('A workshop')->assertDontSee('A chat group');
    $this->actingAs($student)->get('/events?category=group')->assertSee('A chat group')->assertDontSee('A workshop');
    $this->actingAs($student)->get('/events?category=nonsense')->assertSessionHasErrors('category');
    $this->actingAs($student)->get('/events?category=talk')->assertOk()->assertSee('Nothing in this category');
});

it('lets staff add an enquiries number that students can tap to call', function () {
    $counsellor = User::factory()->create(['role' => Role::Counsellor]);

    $this->actingAs($counsellor)->post('/events/manage', ['title' => 'Wellness fair', 'description' => 'Stalls and talks.', 'category' => 'activity', 'location' => 'Main hall', 'starts_at' => now()->addDays(4)->format('Y-m-d\TH:i'), 'is_published' => '1', 'contact_name' => 'Counselling office', 'contact_phone' => '0712 345 678'])->assertSessionHasNoErrors();

    $event = WellnessEvent::sole();
    $student = User::factory()->create();
    $this->actingAs($student)->get('/events')->assertSee('tel:0712345678', false)->assertSee('Counselling office');
    $this->actingAs($student)->get("/events/{$event->public_id}")->assertSee('Questions?')->assertSee('tel:0712345678', false);
});

it('checks the staff enquiries number', function () {
    $counsellor = User::factory()->create(['role' => Role::Counsellor]);

    $this->actingAs($counsellor)->post('/events/manage', ['title' => 'Fair', 'description' => 'x', 'category' => 'activity', 'location' => 'Hall', 'starts_at' => now()->addDays(4)->format('Y-m-d\TH:i'), 'contact_phone' => 'ring me'])->assertSessionHasErrors('contact_phone');
    expect(WellnessEvent::count())->toBe(0);
});

it('lets a student add a club number only after confirming it is not personal, and the moderator sees it', function () {
    $student = User::factory()->create();
    $base = eventForm(['contact_name' => 'Drama Club', 'contact_phone' => '0712 345 678']);

    $this->actingAs($student)->post('/events/submit', $base)->assertSessionHasErrors('contact_shared');
    expect(WellnessEvent::count())->toBe(0);

    $this->actingAs($student)->post('/events/submit', $base + ['contact_shared' => '1'])->assertSessionHasNoErrors();
    $event = WellnessEvent::sole();
    expect($event->contact_phone)->toBe('0712 345 678')->and($event->contact_name)->toBe('Drama Club')->and($event->approval)->toBe('pending');

    $this->actingAs(User::factory()->create())->get('/events')->assertDontSee('0712 345 678');   // not public until approved
    $this->actingAs(User::factory()->create(['role' => Role::Moderator]))->get('/events/review')->assertSee('Check this number')->assertSee('0712 345 678');

    $event->forceFill(['approval' => 'approved'])->save();
    $this->actingAs(User::factory()->create())->get('/events')->assertSee('tel:0712345678', false);
});

it('needs a name for the number and a valid number', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->post('/events/submit', eventForm(['contact_phone' => '0712 345 678', 'contact_shared' => '1']))->assertSessionHasErrors('contact_name');
    $this->actingAs($student)->post('/events/submit', eventForm(['contact_name' => 'Club', 'contact_phone' => 'ring me', 'contact_shared' => '1']))->assertSessionHasErrors('contact_phone');
    $this->actingAs($student)->post('/events/submit', eventForm(['contact_name' => 'Call 0712 345 678', 'contact_phone' => '0712 345 678', 'contact_shared' => '1']))->assertSessionHasErrors('contact_name');
    expect(WellnessEvent::count())->toBe(0);
});

it('still posts fine with no number at all', function () {
    $this->actingAs(User::factory()->create())->post('/events/submit', eventForm())->assertSessionHasNoErrors();

    expect(WellnessEvent::sole()->contact_phone)->toBeNull();
});

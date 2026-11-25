<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\CounsellorAvailability;
use App\Models\CounsellorProfile;
use App\Models\CounsellorTimeOff;
use App\Models\SupportRequest;
use App\Models\User;
use App\Services\SlotFinder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-11-25 08:00:00'));   // a Wednesday morning
});

afterEach(fn () => Carbon::setTestNow());

function bookable(array $profile = [], bool $hours = true): CounsellorProfile
{
    $user = User::factory()->create(['role' => Role::Counsellor]);
    $p = new CounsellorProfile($profile + ['display_name' => 'Dr. Amina Wanjiru', 'title' => 'Counselling psychologist', 'meeting_url' => 'https://meet.google.com/abc-defg-hij', 'modes' => ['online', 'phone', 'in_person'], 'session_minutes' => 45, 'min_notice_hours' => 1, 'max_days_ahead' => 7, 'is_listed' => true]);
    $p->user()->associate($user);
    $p->save();

    if ($hours) {
        foreach (range(1, 7) as $day) {
            $user->availabilities()->create(['weekday' => $day, 'start_time' => '09:00', 'end_time' => '12:00']);
        }
    }

    return $p;
}

function bookingForm(array $overrides = []): array
{
    return $overrides + ['slot' => '2026-11-26T09:00', 'topic' => 'academic', 'mode' => 'online', 'note' => 'Exams are stressing me out.'];
}

// ----- Seeing the team -----------------------------------------------------------

it('shows students the listed counsellors with their next free time', function () {
    $profile = bookable();
    bookable(['display_name' => 'Hidden Counsellor', 'is_listed' => false]);

    $this->actingAs(User::factory()->create())->get('/counselling/team')->assertOk()
        ->assertSee('Dr. Amina Wanjiru')->assertSee('Counselling psychologist')->assertSee('Next available')->assertDontSee('Hidden Counsellor');

    $this->actingAs(User::factory()->create())->get("/counselling/team/{$profile->public_id}")->assertOk()->assertSee('9:00 am');
});

it('keeps staff and visitors out of the booking pages', function () {
    $profile = bookable();

    foreach ([Role::Counsellor, Role::Moderator, Role::Admin] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]))->get('/counselling/team')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => $role]))->post("/counselling/team/{$profile->public_id}/book", bookingForm())->assertForbidden();
    }

    auth()->logout();
    $this->get('/counselling/team')->assertRedirect('/login');
    expect(SupportRequest::count())->toBe(0);
});

it('does not open a counsellor who is not listed', function () {
    $profile = bookable(['is_listed' => false]);

    $this->actingAs(User::factory()->create())->get("/counselling/team/{$profile->public_id}")->assertNotFound();
    $this->actingAs(User::factory()->create())->post("/counselling/team/{$profile->public_id}/book", bookingForm())->assertNotFound();
});

// ----- Which times are offered ----------------------------------------------------

it('offers slots from the weekly hours, using the session length', function () {
    $profile = bookable();
    $days = app(SlotFinder::class)->forProfile($profile);

    expect($days->get('2026-11-26')->map->format('H:i')->all())->toBe(['09:00', '09:45', '10:30', '11:15']);
});

it('leaves out times that are too soon, days off, and times already booked', function () {
    $profile = bookable(['min_notice_hours' => 3]);   // now is 08:00, so nothing before 11:00 today
    $profile->user->timeOff()->create(['on_date' => '2026-11-27']);

    $finder = app(SlotFinder::class);
    $days = $finder->forProfile($profile);

    expect($days->get('2026-11-25')->map->format('H:i')->all())->toBe(['11:15'])
        ->and($days->has('2026-11-27'))->toBeFalse();

    $student = User::factory()->create();
    $this->actingAs($student)->post("/counselling/team/{$profile->public_id}/book", bookingForm())->assertSessionHasNoErrors();
    expect($finder->forProfile($profile)->get('2026-11-26')->map->format('H:i')->all())->toBe(['09:45', '10:30', '11:15']);
});

it('offers nothing when the counsellor has set no hours', function () {
    $profile = bookable([], false);

    $this->actingAs(User::factory()->create())->get("/counselling/team/{$profile->public_id}")->assertOk()->assertSee('No times are open');
});

// ----- Booking --------------------------------------------------------------------

it('books a video session as a counselling request assigned to that counsellor', function () {
    $profile = bookable();
    $student = User::factory()->create();

    $this->actingAs($student)->post("/counselling/team/{$profile->public_id}/book", bookingForm())->assertSessionHasNoErrors();

    $session = SupportRequest::sole();
    expect($session->status)->toBe('scheduled')->and($session->counsellor_id)->toBe($profile->user_id)->and($session->student_id)->toBe($student->id)
        ->and($session->booked_directly)->toBeTrue()->and($session->scheduled_for->format('Y-m-d H:i'))->toBe('2026-11-26 09:00')
        ->and($session->duration_minutes)->toBe(45)->and($session->meeting_url)->toBe('https://meet.google.com/abc-defg-hij')
        ->and($session->preferred_mode)->toBe('online')->and($session->message)->toBe('Exams are stressing me out.')
        ->and(AuditLog::where('action', 'SESSION_BOOKED')->where('actor_id', $student->id)->exists())->toBeTrue();

    $this->actingAs($student)->get("/counselling/{$session->public_id}")->assertOk()->assertSee('Your session')->assertSee('Dr. Amina Wanjiru');
});

it('stores the note and the phone number encrypted', function () {
    $profile = bookable();
    $this->actingAs(User::factory()->create())->post("/counselling/team/{$profile->public_id}/book", bookingForm(['mode' => 'phone', 'phone' => '0712 345 678', 'note' => 'a very private note']));

    $raw = DB::table('support_requests')->first();
    expect($raw->session_phone)->not->toContain('0712')->and($raw->message)->not->toContain('private note')->and($raw->meeting_url)->toBeNull();
    expect(SupportRequest::sole()->session_phone)->toBe('0712 345 678');
});

it('does not let two students take the same time', function () {
    $profile = bookable();
    $first = User::factory()->create();
    $second = User::factory()->create();

    $this->actingAs($first)->post("/counselling/team/{$profile->public_id}/book", bookingForm())->assertSessionHasNoErrors();
    $this->actingAs($second)->post("/counselling/team/{$profile->public_id}/book", bookingForm())->assertSessionHasErrors('slot');

    expect(SupportRequest::count())->toBe(1);
});

it('stops a double booking at the database even if the page check is skipped', function () {
    $profile = bookable();
    $start = Carbon::parse('2026-11-26 09:00');
    $make = fn () => DB::table('support_requests')->insert([
        'public_id' => (string) \Illuminate\Support\Str::ulid(), 'student_id' => User::factory()->create()->id, 'counsellor_id' => $profile->user_id, 'topic' => 'academic',
        'message' => 'x', 'preferred_mode' => 'online', 'status' => 'scheduled', 'priority' => 'normal', 'scheduled_for' => $start, 'booked_directly' => true,
        'slot_key' => SlotFinder::key($profile->user_id, $start), 'created_at' => now(), 'updated_at' => now(),
    ]);

    $make();
    expect($make)->toThrow(\Illuminate\Database\QueryException::class);
});

it('checks the booking form', function (array $change, string $field) {
    $profile = bookable();

    $this->actingAs(User::factory()->create())->post("/counselling/team/{$profile->public_id}/book", bookingForm($change))->assertSessionHasErrors($field);
    expect(SupportRequest::count())->toBe(0);
})->with([
    'no time chosen' => [['slot' => ''], 'slot'],
    'a time that is not offered' => [['slot' => '2026-11-26T14:00'], 'slot'],
    'a time in the past' => [['slot' => '2026-11-24T09:00'], 'slot'],
    'too far ahead' => [['slot' => '2026-12-30T09:00'], 'slot'],
    'unknown topic' => [['topic' => 'gossip'], 'topic'],
    'unknown way to talk' => [['mode' => 'carrier_pigeon'], 'mode'],
    'phone call without a number' => [['mode' => 'phone'], 'phone'],
    'a phone number that is not a number' => [['mode' => 'phone', 'phone' => 'call me'], 'phone'],
    'a very long note' => [['note' => str_repeat('a', 1001)], 'note'],
]);

it('only offers the ways of talking the counsellor chose', function () {
    $profile = bookable(['modes' => ['phone']]);

    $this->actingAs(User::factory()->create())->post("/counselling/team/{$profile->public_id}/book", bookingForm(['mode' => 'online']))->assertSessionHasErrors('mode');
    expect(SupportRequest::count())->toBe(0);
});

it('does not take a video booking when there is no link', function () {
    $profile = bookable(['meeting_url' => null, 'modes' => ['online', 'phone']]);

    $this->actingAs(User::factory()->create())->post("/counselling/team/{$profile->public_id}/book", bookingForm())->assertSessionHasErrors('mode');
    expect(SupportRequest::count())->toBe(0);
});

it('limits how many upcoming sessions a student can hold', function () {
    config(['safespace.booking.max_upcoming_per_student' => 1]);
    $profile = bookable();
    $student = User::factory()->create();

    $this->actingAs($student)->post("/counselling/team/{$profile->public_id}/book", bookingForm())->assertSessionHasNoErrors();
    $this->actingAs($student)->post("/counselling/team/{$profile->public_id}/book", bookingForm(['slot' => '2026-11-26T09:45']))->assertSessionHasErrors('slot');

    expect(SupportRequest::count())->toBe(1);
});

// ----- Joining, privacy, cancelling -----------------------------------------------

it('shows the video link to the student only close to the session', function () {
    $profile = bookable();
    $student = User::factory()->create();
    $this->actingAs($student)->post("/counselling/team/{$profile->public_id}/book", bookingForm());
    $session = SupportRequest::sole();

    $this->actingAs($student)->get("/counselling/{$session->public_id}")->assertOk()->assertDontSee('meet.google.com')->assertSee('join button appears');

    Carbon::setTestNow(Carbon::parse('2026-11-26 08:55:00'));
    $this->actingAs($student)->get("/counselling/{$session->public_id}")->assertSee('https://meet.google.com/abc-defg-hij', false)->assertSee('Join video session');

    Carbon::setTestNow(Carbon::parse('2026-11-26 10:30:00'));   // long after it ended
    $this->actingAs($student)->get("/counselling/{$session->public_id}")->assertDontSee('meet.google.com');
});

it('shows the counsellor their own link at any time, and nobody else the session', function () {
    $profile = bookable();
    $student = User::factory()->create();
    $this->actingAs($student)->post("/counselling/team/{$profile->public_id}/book", bookingForm());
    $session = SupportRequest::sole();

    $this->actingAs($profile->user)->get("/counselling/{$session->public_id}")->assertOk()->assertSee('https://meet.google.com/abc-defg-hij', false);
    $this->actingAs(User::factory()->create())->get("/counselling/{$session->public_id}")->assertNotFound();
    $this->actingAs(User::factory()->create(['role' => Role::Counsellor]))->get("/counselling/{$session->public_id}")->assertNotFound();
    $this->actingAs(User::factory()->create(['role' => Role::Admin]))->get("/counselling/{$session->public_id}")->assertNotFound();
});

it('shows the phone number only to the booked counsellor, and records each look', function () {
    $profile = bookable();
    $student = User::factory()->create();
    $this->actingAs($student)->post("/counselling/team/{$profile->public_id}/book", bookingForm(['mode' => 'phone', 'phone' => '0712 345 678']));
    $session = SupportRequest::sole();

    $this->actingAs($student)->get("/counselling/{$session->public_id}")->assertOk()->assertDontSee('0712 345 678')->assertSee('will call the number you gave');
    expect(AuditLog::where('action', 'SESSION_PHONE_VIEWED')->count())->toBe(0);

    $this->actingAs($profile->user)->get("/counselling/{$session->public_id}")->assertOk()->assertSee('0712 345 678')->assertSee('tel:0712345678', false);
    expect(AuditLog::where('action', 'SESSION_PHONE_VIEWED')->where('actor_id', $profile->user_id)->where('target_id', $student->id)->count())->toBe(1);

    $this->actingAs($student)->get('/settings/data-access')->assertSee('looked at the phone number you gave');
});

it('frees the slot and deletes the phone number when the student cancels', function () {
    $profile = bookable();
    $student = User::factory()->create();
    $this->actingAs($student)->post("/counselling/team/{$profile->public_id}/book", bookingForm(['mode' => 'phone', 'phone' => '0712 345 678']));
    $session = SupportRequest::sole();

    $this->actingAs($student)->post("/counselling/{$session->public_id}/cancel")->assertRedirect();

    $session->refresh();
    expect($session->status)->toBe('cancelled')->and($session->slot_key)->toBeNull()->and($session->session_phone)->toBeNull();
    expect(app(SlotFinder::class)->isAvailable($profile, Carbon::parse('2026-11-26 09:00')))->toBeTrue();

    $this->actingAs(User::factory()->create())->post("/counselling/team/{$profile->public_id}/book", bookingForm())->assertSessionHasNoErrors();
});

it('frees the slot and deletes the phone number when the counsellor closes the session', function () {
    $profile = bookable();
    $this->actingAs(User::factory()->create())->post("/counselling/team/{$profile->public_id}/book", bookingForm(['mode' => 'phone', 'phone' => '0712 345 678']));
    $session = SupportRequest::sole();

    $this->actingAs($profile->user)->put("/counsellor/requests/{$session->public_id}", ['status' => 'closed', 'priority' => 'normal'])->assertRedirect();

    $session->refresh();
    expect($session->status)->toBe('closed')->and($session->session_phone)->toBeNull()->and($session->slot_key)->toBeNull();
});

it('deletes leftover phone numbers a day after the session', function () {
    $profile = bookable();
    $this->actingAs(User::factory()->create())->post("/counselling/team/{$profile->public_id}/book", bookingForm(['mode' => 'phone', 'phone' => '0712 345 678']));

    $this->artisan('appointments:tidy')->assertSuccessful();
    expect(SupportRequest::sole()->session_phone)->toBe('0712 345 678');   // not over yet

    Carbon::setTestNow(Carbon::parse('2026-11-28 09:00:00'));
    $this->artisan('appointments:tidy')->assertSuccessful();
    expect(SupportRequest::sole()->session_phone)->toBeNull();
});

it('gives the student and the counsellor a calendar file without the video link', function () {
    $profile = bookable();
    $student = User::factory()->create();
    $this->actingAs($student)->post("/counselling/team/{$profile->public_id}/book", bookingForm());
    $session = SupportRequest::sole();

    $response = $this->actingAs($student)->get("/counselling/{$session->public_id}/calendar");
    $response->assertOk();
    $ics = $response->streamedContent();
    expect($ics)->toContain('BEGIN:VCALENDAR')->toContain('DTSTART:20261126T060000Z')->toContain('SUMMARY:Counselling session')->not->toContain('meet.google.com');

    $this->actingAs($profile->user)->get("/counselling/{$session->public_id}/calendar")->assertOk();
    $this->actingAs(User::factory()->create())->get("/counselling/{$session->public_id}/calendar")->assertNotFound();
});

// ----- Counsellor setup -----------------------------------------------------------

it('lets a counsellor set up and list their profile', function () {
    $counsellor = User::factory()->create(['role' => Role::Counsellor]);

    $this->actingAs($counsellor)->get('/counsellor/profile')->assertOk();
    $this->actingAs($counsellor)->put('/counsellor/profile', [
        'display_name' => 'Mr. Brian Otieno', 'title' => 'Counsellor', 'specialties' => 'Exam stress, sleep', 'languages' => 'English, Kiswahili',
        'modes' => ['online', 'phone'], 'meeting_url' => 'https://teams.microsoft.com/l/meetup-join/abc', 'session_minutes' => 30, 'min_notice_hours' => 6, 'max_days_ahead' => 10, 'is_listed' => '1',
    ])->assertSessionHasNoErrors();

    $profile = $counsellor->fresh()->counsellorProfile;
    expect($profile->display_name)->toBe('Mr. Brian Otieno')->and($profile->is_listed)->toBeTrue()->and($profile->modes)->toBe(['online', 'phone'])->and($profile->session_minutes)->toBe(30);
});

it('only accepts a secure Meet or Teams link', function (string $url) {
    $counsellor = User::factory()->create(['role' => Role::Counsellor]);

    $this->actingAs($counsellor)->put('/counsellor/profile', ['display_name' => 'X', 'modes' => ['online'], 'meeting_url' => $url, 'session_minutes' => 45, 'min_notice_hours' => 1, 'max_days_ahead' => 7])
        ->assertSessionHasErrors('meeting_url');
    expect(CounsellorProfile::count())->toBe(0);
})->with(['http://meet.google.com/abc', 'https://evil.example.com/meet', 'https://meet.google.com.evil.example/abc', 'javascript:alert(1)']);

it('needs a link before video sessions can be offered', function () {
    $counsellor = User::factory()->create(['role' => Role::Counsellor]);

    $this->actingAs($counsellor)->put('/counsellor/profile', ['display_name' => 'X', 'modes' => ['online'], 'session_minutes' => 45, 'min_notice_hours' => 1, 'max_days_ahead' => 7])->assertSessionHasErrors('meeting_url');
});

it('keeps counsellor setup pages to counsellors', function () {
    foreach (['/counsellor/profile', '/counsellor/availability', '/counsellor/sessions'] as $url) {
        foreach ([Role::Student, Role::PeerSupporter, Role::Moderator, Role::Admin] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->get($url)->assertForbidden();
        }
        auth()->logout();
        $this->get($url)->assertRedirect('/login');
    }
});

it('lets a counsellor add, overlap-check and remove weekly hours', function () {
    $counsellor = User::factory()->create(['role' => Role::Counsellor]);
    $this->actingAs($counsellor)->post('/counsellor/availability', ['weekday' => 1, 'start_time' => '09:00', 'end_time' => '12:00'])->assertSessionHasNoErrors();
    expect($counsellor->availabilities()->count())->toBe(1);

    $this->actingAs($counsellor)->post('/counsellor/availability', ['weekday' => 1, 'start_time' => '11:00', 'end_time' => '13:00'])->assertSessionHasErrors('start_time');
    $this->actingAs($counsellor)->post('/counsellor/availability', ['weekday' => 1, 'start_time' => '14:00', 'end_time' => '13:00'])->assertSessionHasErrors('end_time');
    $this->actingAs($counsellor)->post('/counsellor/availability', ['weekday' => 9, 'start_time' => '09:00', 'end_time' => '10:00'])->assertSessionHasErrors('weekday');
    expect($counsellor->availabilities()->count())->toBe(1);

    $this->actingAs($counsellor)->delete('/counsellor/availability/' . $counsellor->availabilities()->first()->id)->assertRedirect();
    expect($counsellor->availabilities()->count())->toBe(0);
});

it('never lets a counsellor change another counsellor\'s hours or days off', function () {
    $owner = User::factory()->create(['role' => Role::Counsellor]);
    $rule = $owner->availabilities()->create(['weekday' => 2, 'start_time' => '09:00', 'end_time' => '12:00']);
    $off = $owner->timeOff()->create(['on_date' => '2026-12-01']);
    $other = User::factory()->create(['role' => Role::Counsellor]);

    $this->actingAs($other)->delete("/counsellor/availability/{$rule->id}")->assertNotFound();
    $this->actingAs($other)->delete("/counsellor/time-off/{$off->id}")->assertNotFound();
    expect(CounsellorAvailability::count())->toBe(1)->and(CounsellorTimeOff::count())->toBe(1);
});

it('blocks days off from today onwards only', function () {
    $counsellor = User::factory()->create(['role' => Role::Counsellor]);

    $this->actingAs($counsellor)->post('/counsellor/time-off', ['on_date' => '2026-11-20'])->assertSessionHasErrors('on_date');
    $this->actingAs($counsellor)->post('/counsellor/time-off', ['on_date' => '2026-12-02'])->assertSessionHasNoErrors();
    expect($counsellor->timeOff()->count())->toBe(1);
});

it('lists a counsellor\'s upcoming sessions and nobody else\'s', function () {
    $profile = bookable();
    $other = bookable(['display_name' => 'Other One']);
    $this->actingAs(User::factory()->create(['alias' => 'QuietOtter42']))->post("/counselling/team/{$profile->public_id}/book", bookingForm());
    $this->actingAs(User::factory()->create(['alias' => 'BraveHeron11']))->post("/counselling/team/{$other->public_id}/book", bookingForm());

    $this->actingAs($profile->user)->get('/counsellor/sessions')->assertOk()->assertSee('QuietOtter42')->assertDontSee('BraveHeron11');
});

it('seeds a counselling team with hours so booking can be demonstrated', function () {
    $this->seed();

    $listed = CounsellorProfile::listed()->count();
    expect($listed)->toBe(3);

    $student = User::where('alias', 'DemoStudent')->first();
    $this->actingAs($student)->get('/counselling/team')->assertOk()->assertSee('Dr. Amina Wanjiru')->assertSee('Mr. Brian Otieno')->assertSee('Ms. Grace Mwangi');
});

it('reminds a student of their next session on the dashboard', function () {
    $profile = bookable();
    $student = User::factory()->create();
    $this->actingAs($student)->post("/counselling/team/{$profile->public_id}/book", bookingForm());

    $this->actingAs($student)->get('/dashboard')->assertOk()->assertSee('Your next counselling session')->assertSee('Thursday 26 Nov, 9:00 am');
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertDontSee('Your next counselling session');
});

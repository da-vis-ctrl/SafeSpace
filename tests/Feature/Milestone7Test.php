<?php

use App\Enums\Role;
use App\Enums\SafetyLevel;
use App\Models\MoodEntry;
use App\Models\Post;
use App\Models\Room;
use App\Models\SafetyEvent;
use App\Models\User;
use App\Services\Insights;
use App\Services\ReportBuilder;
use App\Support\AcademicCalendar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

afterEach(fn () => Carbon::setTestNow());

function alertAt(User $student, Carbon $raised, ?Carbon $handled = null, string $status = 'open'): SafetyEvent
{
    $post = Post::factory()->for(Room::factory()->create())->create(['user_id' => $student->id, 'status' => 'held']);
    $event = new SafetyEvent(['level' => SafetyLevel::High, 'score' => 5]);
    $event->user()->associate($student);
    $event->source()->associate($post);
    $event->save();
    $event->forceFill(['status' => $handled ? 'closed' : $status, 'created_at' => $raised, 'handled_at' => $handled])->save();

    return $event;
}

// ----- Academic calendar ----------------------------------------------------------

it('knows which week a key date falls in', function () {
    expect(AcademicCalendar::labelForWeek(Carbon::parse('2026-11-30')))->toBe('Exam weeks')
        ->and(AcademicCalendar::labelForWeek(Carbon::parse('2026-12-07')))->toBe('Exam weeks')
        ->and(AcademicCalendar::labelForWeek(Carbon::parse('2026-10-12')))->toBe('Mid-semester CATs')
        ->and(AcademicCalendar::labelForWeek(Carbon::parse('2026-11-02')))->toBeNull();
});

it('marks key dates on the insights chart and in the report', function () {
    Carbon::setTestNow('2026-12-10 10:00:00');
    config(['safespace.insights.min_group_size' => 2]);
    User::factory()->count(3)->create()->each(fn ($u) => MoodEntry::forceCreate(['user_id' => $u->id, 'mood' => 2, 'entry_date' => now()->toDateString()]));
    $admin = User::factory()->create(['role' => Role::Admin]);

    $this->actingAs($admin)->get('/admin/insights')->assertOk()->assertSee('Exam weeks')->assertSee('Shaded: a key date');

    $report = app(ReportBuilder::class)->build(now()->subDays(20), now());
    expect($report['mood']['weeks']->pluck('term')->filter()->contains('Exam weeks'))->toBeTrue();
    $this->actingAs($admin)->get(route('admin.reports.view', ['from' => now()->subDays(20)->format('Y-m-d'), 'to' => now()->format('Y-m-d')]))->assertSee('Exam weeks');
    expect(app(ReportBuilder::class)->rows($report)->pluck(1)->join(' '))->toContain('[Exam weeks]');
});

// ----- Alert response -------------------------------------------------------------

it('shows how fast alerts are handled, without any names', function () {
    Carbon::setTestNow('2026-11-25 12:00:00');
    config(['safespace.insights.min_group_size' => 3]);
    foreach (range(1, 3) as $i) {
        alertAt(User::factory()->create(['alias' => "PrivateAlias{$i}"]), now()->subDays(2), now()->subDays(2)->addHours(4));
    }
    alertAt(User::factory()->create(['alias' => 'WaitingAlias']), now()->subHours(6));

    $page = $this->actingAs(User::factory()->create(['role' => Role::Admin]))->get('/admin/alerts');

    $page->assertOk()->assertSee('How quickly safety alerts are handled')->assertSee('4 hours')->assertSee('6 hours');
    foreach (['PrivateAlias1', 'PrivateAlias2', 'PrivateAlias3', 'WaitingAlias'] as $alias) {
        $page->assertDontSee($alias);
    }
});

it('hides alert figures that come from too few students', function () {
    config(['safespace.insights.min_group_size' => 10]);
    alertAt(User::factory()->create(), now()->subDays(1), now()->subDays(1)->addHours(2));

    $this->actingAs(User::factory()->create(['role' => Role::Admin]))->get('/admin/alerts')->assertOk()->assertSee('hidden')->assertDontSee('2 hours');
});

it('keeps the alert response page to admins', function () {
    foreach ([Role::Student, Role::PeerSupporter, Role::Counsellor, Role::Moderator] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]))->get('/admin/alerts')->assertForbidden();
    }
    auth()->logout();
    $this->get('/admin/alerts')->assertRedirect('/login');
});

// ----- Privacy centre -------------------------------------------------------------

it('shows a plain-language privacy centre to anyone', function () {
    config(['safespace.chat.retention_days' => 90]);

    $this->get('/privacy')->assertOk()->assertSee('Privacy centre')->assertSee('The short version')->assertSee('Who can see what')->assertSee('deleted after 90 days')
        ->assertSee('Data Protection Act, 2019')->assertSee('pseudonymous')->assertSee('Moderators')->assertSee('Honest limits');
});

it('never promises absolute anonymity or secrecy', function () {
    $html = $this->get('/privacy')->getContent();

    expect(strtolower($html))->not->toContain('completely anonymous')->not->toContain('100% anonymous')->not->toContain('nobody will ever')->not->toContain('guaranteed');
});

// ----- Look and feel --------------------------------------------------------------

it('shows the woven band under the header and a friendly picture on empty lists', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->get('/dashboard')->assertSee('pattern-band', false);
    $this->actingAs($student)->get('/events')->assertSee('empty-art', false)->assertSee('No events coming up');
    $this->actingAs($student)->get('/events/mine')->assertSee('empty-art', false);
});

it('grows a plant for each day a student checked in, only for that student', function () {
    $student = User::factory()->create();
    foreach ([0, 1, 3] as $daysAgo) {
        MoodEntry::forceCreate(['user_id' => $student->id, 'mood' => 4, 'entry_date' => now()->subDays($daysAgo)->toDateString()]);
    }

    $this->actingAs($student)->get('/mood')->assertOk()->assertSee('Your garden')->assertSee('A garden of 3 plants');
    $this->actingAs(User::factory()->create())->get('/mood')->assertSee('A garden of 0 plants');
});

it('no longer says contacts are still to be confirmed', function () {
    $this->get('/')->assertDontSee('will be added after confirmation');
});

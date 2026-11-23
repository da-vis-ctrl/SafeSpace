<?php

use App\Enums\Role;
use App\Enums\SafetyLevel;
use App\Models\AuditLog;
use App\Models\MoodEntry;
use App\Models\Post;
use App\Models\Room;
use App\Models\SafetyEvent;
use App\Models\SupportRequest;
use App\Models\User;
use App\Models\WellnessEvent;
use App\Services\ReportBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function reportUrl(string $route = 'admin.reports.view', ?string $from = null, ?string $to = null): string
{
    return route($route, ['from' => $from ?? now()->subDays(29)->format('Y-m-d'), 'to' => $to ?? now()->format('Y-m-d')]);
}

function moodFrom(int $students, int $mood = 4): void
{
    User::factory()->count($students)->create()->each(fn ($u) => MoodEntry::forceCreate(['user_id' => $u->id, 'mood' => $mood, 'entry_date' => now()->toDateString()]));
}

it('lets only admins create reports', function (Role $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)->get(route('admin.reports'))->assertForbidden();
    $this->actingAs($user)->get(reportUrl())->assertForbidden();
    $this->actingAs($user)->get(reportUrl('admin.reports.csv'))->assertForbidden();
})->with([Role::Student, Role::PeerSupporter, Role::Counsellor, Role::Moderator]);

it('sends visitors to log in', function () {
    $this->get(route('admin.reports'))->assertRedirect('/login');
    $this->get(reportUrl())->assertRedirect('/login');
    $this->get(reportUrl('admin.reports.csv'))->assertRedirect('/login');
});

it('shows the report form with quick choices to an admin', function () {
    $this->actingAs(User::factory()->create(['role' => Role::Admin]))->get(route('admin.reports'))
        ->assertOk()->assertSee('Last 30 days')->assertSee('This month')->assertSee('Download spreadsheet')->assertSee('fewer than 10 different students');
});

it('builds a report with the real figures once enough students are included', function () {
    config(['safespace.insights.min_group_size' => 10]);
    moodFrom(10, 4);

    $this->actingAs(User::factory()->create(['role' => Role::Admin]))->get(reportUrl())
        ->assertOk()->assertSee('Wellbeing and usage report')->assertSee('4')->assertSee('Print or save as PDF')
        ->assertSee('Help directory')->assertSee('Safety alerts')->assertSee('Counselling requests');

    $report = app(ReportBuilder::class)->build(now()->subDays(29), now());
    expect($report['mood']['students'])->toBe(10)->and($report['mood']['average'])->toBe(4.0)->and($report['mood']['checkins'])->toBe(10)
        ->and($report['mood']['spread'][4])->toBe(10);
});

it('hides any figure that comes from fewer than the minimum number of students', function () {
    config(['safespace.insights.min_group_size' => 10]);
    moodFrom(9, 1);
    $post = Post::factory()->create();
    Post::factory()->count(20)->create(['room_id' => $post->room_id, 'user_id' => $post->user_id]);   // many posts, one author
    SupportRequest::factory()->count(3)->create(['topic' => config('safespace.support_request.topics') ? array_key_first(config('safespace.support_request.topics')) : 'stress']);

    $report = app(ReportBuilder::class)->build(now()->subDays(29), now());

    expect($report['mood']['average'])->toBeNull()->and($report['mood']['students'])->toBeNull()->and($report['mood']['spread'])->toBeNull()
        ->and($report['rooms']['posts'])->toBeNull()
        ->and($report['rooms']['by_room']->firstWhere('room', $post->room->name)['posts'])->toBeNull()
        ->and($report['counselling']['requests'])->toBeNull();

    $this->actingAs(User::factory()->create(['role' => Role::Admin]))->get(reportUrl())->assertOk()->assertSee('hidden');
});

it('shows request counts by topic and status when enough different students asked', function () {
    config(['safespace.insights.min_group_size' => 10]);
    $topic = array_key_first(config('safespace.support_request.topics'));
    SupportRequest::factory()->count(10)->create(['topic' => $topic, 'status' => 'submitted']);

    $report = app(ReportBuilder::class)->build(now()->subDays(29), now());

    expect($report['counselling']['requests'])->toBe(10)
        ->and($report['counselling']['by_topic']->firstWhere('topic', config("safespace.support_request.topics.$topic"))['requests'])->toBe(10)
        ->and($report['counselling']['by_status']->firstWhere('status', 'Waiting for a counsellor')['requests'])->toBe(10);
});

it('works out the median time to handle safety alerts, but only from enough students', function () {
    config(['safespace.insights.min_group_size' => 10]);
    $make = function (int $hours): void {
        $student = User::factory()->create();
        $room = Room::factory()->create();
        $post = Post::factory()->for($room)->create(['user_id' => $student->id, 'status' => 'held']);
        $event = new SafetyEvent(['level' => SafetyLevel::High, 'score' => 5]);
        $event->user()->associate($student);
        $event->source()->associate($post);
        $event->save();
        $event->forceFill(['status' => 'closed', 'created_at' => now()->subDays(2), 'handled_at' => now()->subDays(2)->addHours($hours)])->save();
    };

    foreach (range(1, 9) as $i) { $make(2); }
    $few = app(ReportBuilder::class)->build(now()->subDays(29), now());
    expect($few['safety']['alerts'])->toBeNull()->and($few['safety']['median_hours'])->toBeNull();

    $make(6);
    $report = app(ReportBuilder::class)->build(now()->subDays(29), now());
    expect($report['safety']['alerts'])->toBe(10)->and($report['safety']['handled'])->toBe(10)->and($report['safety']['median_hours'])->toBe(2.0);
});

it('only counts activity inside the chosen dates', function () {
    config(['safespace.insights.min_group_size' => 2]);
    User::factory()->count(3)->create()->each(fn ($u) => MoodEntry::forceCreate(['user_id' => $u->id, 'mood' => 5, 'entry_date' => now()->subDays(100)->toDateString()]));
    User::factory()->count(3)->create()->each(fn ($u) => MoodEntry::forceCreate(['user_id' => $u->id, 'mood' => 2, 'entry_date' => now()->subDays(3)->toDateString()]));

    $report = app(ReportBuilder::class)->build(now()->subDays(29), now());
    expect($report['mood']['checkins'])->toBe(3)->and($report['mood']['average'])->toBe(2.0);
});

it('lists the events held in the period, never ones waiting for approval', function () {
    $held = WellnessEvent::forceCreate(['title' => 'Held workshop', 'description' => 'x', 'category' => 'workshop', 'location' => 'Hall', 'starts_at' => now()->subDays(5), 'is_published' => true, 'approval' => 'approved']);
    WellnessEvent::forceCreate(['title' => 'Pending one', 'description' => 'x', 'category' => 'group', 'location' => 'Hall', 'starts_at' => now()->subDays(4), 'is_published' => true, 'is_community' => true, 'approval' => 'pending']);

    $report = app(ReportBuilder::class)->build(now()->subDays(29), now());
    expect($report['events']['held'])->toBe(1)->and($report['events']['waiting'])->toBe(1);

    $this->actingAs(User::factory()->create(['role' => Role::Admin]))->get(reportUrl())->assertSee('Held workshop')->assertDontSee('Pending one');
});

it('never puts aliases or anything students wrote in a report', function () {
    config(['safespace.insights.min_group_size' => 2]);
    $student = User::factory()->create(['alias' => 'SecretAlias11']);
    Post::factory()->count(3)->create(['title' => 'Very private title', 'body' => 'Very private body']);
    MoodEntry::forceCreate(['user_id' => $student->id, 'mood' => 2, 'note' => 'my private note', 'entry_date' => now()->toDateString()]);
    SupportRequest::factory()->count(3)->create(['message' => 'Counselling words nobody else may read']);
    $admin = User::factory()->create(['role' => Role::Admin]);

    foreach (['admin.reports.view', 'admin.reports.csv'] as $route) {
        $response = $this->actingAs($admin)->get(reportUrl($route));
        $body = $response->streamedContent ?? null;
        $text = $response->baseResponse instanceof \Symfony\Component\HttpFoundation\StreamedResponse ? $response->streamedContent() : $response->getContent();
        foreach (['SecretAlias11', 'Very private title', 'Very private body', 'my private note', 'Counselling words nobody else may read'] as $secret) {
            expect($text)->not->toContain($secret);
        }
    }
});

it('checks the dates', function (array $query) {
    $this->actingAs(User::factory()->create(['role' => Role::Admin]))->get(route('admin.reports.view', $query))->assertSessionHasErrors();
})->with([
    'missing dates' => [[]],
    'not a date' => [['from' => 'yesterday', 'to' => 'today']],
    'end before start' => [fn () => ['from' => now()->format('Y-m-d'), 'to' => now()->subDays(3)->format('Y-m-d')]],
    'end in the future' => [fn () => ['from' => now()->format('Y-m-d'), 'to' => now()->addDays(3)->format('Y-m-d')]],
    'longer than a year' => [fn () => ['from' => now()->subDays(500)->format('Y-m-d'), 'to' => now()->format('Y-m-d')]],
]);

it('downloads the numbers as a spreadsheet file', function () {
    config(['safespace.insights.min_group_size' => 10]);
    moodFrom(10, 3);

    $response = $this->actingAs(User::factory()->create(['role' => Role::Admin]))->get(reportUrl('admin.reports.csv'));
    $response->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    expect($response->headers->get('Content-Disposition'))->toContain('safespace-report-')->toContain('.csv');

    $csv = $response->streamedContent();
    expect($csv)->toContain('Section,Measure,Value')->toMatch('/"Average mood \(1 to 5\)",3/')->toContain('Fewer than 10 students')->toContain('Help directory');
});

it('defuses spreadsheet formulas hidden in names', function () {
    config(['safespace.insights.min_group_size' => 2]);
    $room = Room::factory()->create(['name' => '=HYPERLINK("http://evil.example","click")']);
    Post::factory()->count(3)->create(['room_id' => $room->id]);

    $csv = $this->actingAs(User::factory()->create(['role' => Role::Admin]))->get(reportUrl('admin.reports.csv'))->streamedContent();

    expect($csv)->not->toMatch('/(^|,)"?=HYPERLINK/m');
});

it('records every report in the audit log', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);

    $this->actingAs($admin)->get(reportUrl())->assertOk();
    $this->actingAs($admin)->get(reportUrl('admin.reports.csv'))->assertOk();

    expect(AuditLog::where('action', 'REPORT_GENERATED')->where('actor_id', $admin->id)->count())->toBe(2)
        ->and(AuditLog::where('action', 'REPORT_GENERATED')->where('reason', 'like', '%(spreadsheet)')->exists())->toBeTrue();
});

it('links to reports from the admin area', function () {
    $this->actingAs(User::factory()->create(['role' => Role::Admin]))->get(route('admin.home'))->assertSee('Create a wellbeing and usage report');
});

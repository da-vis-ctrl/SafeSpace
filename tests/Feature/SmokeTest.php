<?php

use App\Models\CounsellorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Opens every main page, as the right demo account, against the full seeded demo data.
 * Catches errors that only appear with realistic data (long lists, paging, many rows).
 */
beforeEach(fn () => $this->seed());

/** Opens each page and lists the ones that did not load, so a failure names the page. */
function failingPages($test, ?User $as, array $urls): array
{
    $failed = [];
    foreach ($urls as $url) {
        $response = ($as ? $test->actingAs($as) : $test)->get($url);
        if (! $response->isSuccessful()) {
            $failed[] = $url . ' => ' . $response->getStatusCode();
        }
    }

    return $failed;
}

function demo(string $alias): User
{
    return User::where('alias', $alias)->firstOrFail();
}

it('opens every student page with the demo data', function () {
    $student = demo('DemoStudent');
    $profile = CounsellorProfile::listed()->first();
    $room = \App\Models\Room::active()->first();

    $urls = [
        '/dashboard', '/rooms', "/rooms/{$room->slug}", '/events', '/events?category=workshop', '/events?campus=all', '/events/submit', '/events/mine',
        '/counselling', '/counselling/team', "/counselling/team/{$profile->public_id}", '/counselling/new',
        '/programmes', '/programmes/exam-reset', '/programmes/first-year', '/academy', '/academy/role', '/academy/boundaries',
        '/mood', '/journal', '/calm', '/coping', '/safety-plan', '/help', '/help/directory', '/supporters', '/chats', '/ask', '/peer-support',
        '/settings', '/settings/appearance', '/settings/emergency-contact', '/settings/data-access', '/settings/export', '/settings/password',
    ];

    expect(failingPages($this, $student, $urls))->toBe([]);
});

it('opens every counsellor page with the demo data', function () {
    $counsellor = demo('DemoCounsellor');

    expect(failingPages($this, $counsellor, ['/counsellor', '/counsellor/profile', '/counsellor/availability', '/counsellor/sessions', '/counsellor/tips', '/counsellor/applications', '/counsellor/profiles', '/chats', '/events', '/events/manage']))->toBe([]);
});

it('opens every admin and moderator page with the demo data', function () {
    $admin = demo('DemoAdmin');
    $moderator = demo('DemoModerator');

    expect(failingPages($this, $admin, ['/admin', '/admin/insights', '/admin/reports', '/admin/resources', '/admin/campuses', '/events/manage', '/events/review', '/admin/reports/view?from=' . now()->subDays(29)->format('Y-m-d') . '&to=' . now()->format('Y-m-d')]))->toBe([]);
    expect(failingPages($this, $moderator, ['/moderation', '/events/review']))->toBe([]);
});

it('opens the public pages with the demo data', function () {
    expect(failingPages($this, null, ['/', '/help', '/help/directory', '/privacy', '/terms', '/login', '/register']))->toBe([]);
});

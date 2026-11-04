<?php

use App\Enums\Role;
use App\Models\Campus;
use App\Models\User;
use App\Models\WellnessEvent;
use App\Models\WellnessResource;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function wellnessEvent(array $overrides = []): WellnessEvent
{
    return WellnessEvent::forceCreate($overrides + [
        'title' => 'Exam stress workshop',
        'description' => 'Plan revision and calm your nerves.',
        'category' => 'workshop',
        'location' => 'Counselling office',
        'starts_at' => now()->addDays(2),
        'is_published' => true,
    ]);
}

it('lists upcoming published events, not drafts or past ones', function () {
    wellnessEvent(['title' => 'Coming soon']);
    wellnessEvent(['title' => 'A draft', 'is_published' => false]);
    wellnessEvent(['title' => 'Long gone', 'starts_at' => now()->subDays(3)]);

    $this->actingAs(User::factory()->create())->get('/events')
        ->assertOk()
        ->assertSee('Coming soon')
        ->assertDontSee('A draft')
        ->assertDontSee('Long gone');
});

it('lets a student say they are interested, showing only the count', function () {
    $event = wellnessEvent();
    $student = User::factory()->create(['alias' => 'SecretAlias11']);

    $this->actingAs($student)->post("/events/{$event->public_id}/interest");
    expect($event->interestedUsers()->count())->toBe(1);

    $this->actingAs(User::factory()->create())->get("/events/{$event->public_id}")
        ->assertSee('1 student')
        ->assertDontSee('SecretAlias11');

    // Tapping again undoes it.
    $this->actingAs($student)->post("/events/{$event->public_id}/interest");
    expect($event->interestedUsers()->count())->toBe(0);
});

it('shows events for the student\'s own campus first, with an option for all', function () {
    $mine = Campus::factory()->create(['name' => 'Home campus']);
    $other = Campus::factory()->create();
    wellnessEvent(['title' => 'Here', 'campus_id' => $mine->id]);
    wellnessEvent(['title' => 'Everywhere', 'campus_id' => null]);
    wellnessEvent(['title' => 'Over there', 'campus_id' => $other->id]);
    $student = User::factory()->create(['campus_id' => $mine->id]);

    $this->actingAs($student)->get('/events')->assertSee('Here')->assertSee('Everywhere')->assertDontSee('Over there');
    $this->actingAs($student)->get('/events?campus=all')->assertSee('Over there');
});

it('offers a calendar file for an event', function () {
    $event = wellnessEvent();

    $this->actingAs(User::factory()->create())->get("/events/{$event->public_id}/calendar")
        ->assertOk()
        ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')
        ->assertSee('SUMMARY:Exam stress workshop', false);
});

it('lets counsellors and admins add events, but not students or moderators', function () {
    $form = ['title' => 'Support circle', 'description' => 'Weekly group', 'category' => 'group', 'location' => 'Online', 'starts_at' => now()->addDay()->format('Y-m-d\TH:i'), 'is_published' => '1'];

    $this->actingAs(User::factory()->create())->post('/events/manage', $form)->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => Role::Moderator]))->post('/events/manage', $form)->assertForbidden();
    expect(WellnessEvent::count())->toBe(0);

    $this->actingAs(User::factory()->create(['role' => Role::Counsellor]))->post('/events/manage', $form)->assertRedirect('/events/manage');
    $this->actingAs(User::factory()->create(['role' => Role::Admin]))->post('/events/manage', ['title' => 'Second'] + $form);
    expect(WellnessEvent::count())->toBe(2);
});

it('checks the end time comes after the start', function () {
    $this->actingAs(User::factory()->create(['role' => Role::Counsellor]))->post('/events/manage', [
        'title' => 'x', 'description' => 'y', 'category' => 'talk', 'location' => 'z',
        'starts_at' => now()->addDays(2)->format('Y-m-d\TH:i'), 'ends_at' => now()->addDay()->format('Y-m-d\TH:i'),
    ])->assertSessionHasErrors('ends_at');
});

// ----- Help directory -----------------------------------------------------

it('lists only confirmed places in the help directory, open to everyone', function () {
    WellnessResource::factory()->create(['title' => 'Confirmed clinic', 'service_type' => 'clinic', 'is_verified' => true, 'phone' => '0700 000 000', 'whatsapp' => '+254 700 000000', 'latitude' => -1.28, 'longitude' => 36.82]);
    WellnessResource::factory()->create(['title' => 'Unconfirmed clinic', 'service_type' => 'clinic', 'is_verified' => false]);

    $this->get('/help/directory')
        ->assertOk()
        ->assertSee('Confirmed clinic')
        ->assertDontSee('Unconfirmed clinic')
        ->assertSee('tel:0700000000', false)
        ->assertSee('https://wa.me/254700000000', false)
        ->assertSee('google.com/maps/search', false)
        ->assertSee('SafeSpace can\'t keep you anonymous there', false);
});

it('says so honestly when no places have been confirmed', function () {
    $this->get('/help/directory')->assertSee('No confirmed places yet');
});

it('lets only admins manage help entries, and records who confirmed them', function () {
    $form = ['category' => 'counselling', 'service_type' => 'counselling', 'title' => 'Campus counselling', 'is_active' => '1', 'confirmed' => '1'];

    $this->actingAs(User::factory()->create(['role' => Role::Counsellor]))->post('/admin/resources', $form)->assertForbidden();

    $admin = User::factory()->create(['role' => Role::Admin]);
    $this->actingAs($admin)->post('/admin/resources', $form)->assertRedirect('/admin/resources');

    $resource = WellnessResource::sole();
    expect($resource->is_verified)->toBeTrue()
        ->and($resource->verified_at)->not->toBeNull()
        ->and(\App\Models\AuditLog::where('action', 'RESOURCE_VERIFIED')->where('actor_id', $admin->id)->exists())->toBeTrue();
});

it('refuses made-up characters in phone numbers and insecure links', function () {
    $this->actingAs(User::factory()->create(['role' => Role::Admin]))->post('/admin/resources', [
        'category' => 'counselling', 'title' => 'x', 'phone' => 'call me maybe', 'url' => 'http://insecure.example',
    ])->assertSessionHasErrors(['phone', 'url']);
});

it('lets admins add and rename campuses', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);

    $this->actingAs($admin)->post('/admin/campuses', ['name' => 'Lakeside campus']);
    $campus = Campus::sole();
    $this->actingAs($admin)->put("/admin/campuses/{$campus->id}", ['name' => 'Lakeside', 'is_active' => '1']);

    expect($campus->fresh()->name)->toBe('Lakeside');
    $this->actingAs(User::factory()->create())->post('/admin/campuses', ['name' => 'Nope'])->assertForbidden();
});

it('lets a student choose a campus, but only an active one', function () {
    $active = Campus::factory()->create();
    $closed = Campus::factory()->create(['is_active' => false]);
    $student = User::factory()->create();

    $this->actingAs($student)->put('/settings/campus', ['campus_id' => $closed->id])->assertSessionHasErrors('campus_id');
    $this->actingAs($student)->put('/settings/campus', ['campus_id' => $active->id])->assertSessionHasNoErrors();

    expect($student->fresh()->campus_id)->toBe($active->id);
});

<?php

use App\Enums\Role;
use App\Models\SafetyPlan;
use App\Models\User;
use App\Models\WellnessResource;
use App\Support\OfflineKit;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function crisisEntry(array $o = []): WellnessResource
{
    return WellnessResource::forceCreate($o + ['category' => 'counselling', 'service_type' => 'helpline', 'title' => 'Test line', 'phone' => '1199', 'is_active' => true, 'is_verified' => true, 'show_in_crisis_panel' => true, 'is_seed' => false]);
}

// ----- Offline safety kit ---------------------------------------------------------

it('builds a kit with the confirmed crisis contacts, breathing and grounding', function () {
    crisisEntry(['title' => 'Kenya Red Cross counselling line', 'phone' => '1199', 'opening_hours' => '24 hours, every day']);

    OfflineKit::build();
    $html = file_get_contents(OfflineKit::path());

    expect($html)->toContain('Safety kit')->toContain('Kenya Red Cross counselling line')->toContain('tel:1199')->toContain('24 hours, every day')
        ->toContain('Slow your breathing')->toContain('5, 4, 3, 2, 1')->toContain('prefers-reduced-motion');
});

it('leaves out entries that are unconfirmed, switched off, or not for the crisis panel', function () {
    crisisEntry(['title' => 'Shown line']);
    crisisEntry(['title' => 'Unconfirmed line', 'is_verified' => false]);
    crisisEntry(['title' => 'Switched off line', 'is_active' => false]);
    crisisEntry(['title' => 'Directory only line', 'show_in_crisis_panel' => false]);

    OfflineKit::build();
    $html = file_get_contents(OfflineKit::path());

    expect($html)->toContain('Shown line')->not->toContain('Unconfirmed line')->not->toContain('Switched off line')->not->toContain('Directory only line');
});

it('contains nothing about any student, so it is safe to keep on a phone', function () {
    $student = User::factory()->create(['alias' => 'SecretAlias77']);
    SafetyPlan::forceCreate(['user_id' => $student->id, 'people' => 'my private people', 'trusted_name' => 'Trusted Tom', 'trusted_phone' => '0712 345 678']);
    crisisEntry();

    OfflineKit::build();
    $html = file_get_contents(OfflineKit::path());

    expect($html)->not->toContain('SecretAlias77')->not->toContain('my private people')->not->toContain('Trusted Tom')->not->toContain('0712')
        ->not->toContain('csrf')->not->toContain('<form');
});

it('rebuilds the kit when an admin adds or changes a help entry', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);

    $this->actingAs($admin)->post('/admin/resources', ['category' => 'counselling', 'service_type' => 'helpline', 'title' => 'Freshly added line', 'phone' => '0800 111 222', 'is_active' => '1', 'confirmed' => '1', 'show_in_crisis_panel' => '1'])->assertSessionHasNoErrors();
    expect(file_get_contents(OfflineKit::path()))->toContain('Freshly added line');

    $entry = WellnessResource::where('title', 'Freshly added line')->sole();
    $this->actingAs($admin)->put("/admin/resources/{$entry->id}", ['category' => 'counselling', 'service_type' => 'helpline', 'title' => 'Renamed line', 'phone' => '0800 111 222', 'is_active' => '1', 'confirmed' => '1', 'show_in_crisis_panel' => '1'])->assertSessionHasNoErrors();
    expect(file_get_contents(OfflineKit::path()))->toContain('Renamed line')->not->toContain('Freshly added line');
});

it('ships a real kit file that the app keeps on the phone', function () {
    $sw = file_get_contents(public_path('sw.js'));
    $kit = file_get_contents(public_path('safety-kit.html'));

    expect($sw)->toContain("'/safety-kit.html'")->and($kit)->toContain('Safety kit')->toContain('tel:')->not->toContain('<form');
});

it('links to the kit from Get help now', function () {
    $this->get('/help')->assertOk()->assertSee('/safety-kit.html', false)->assertSee('Open the safety kit');
});

// ----- Text my trusted person -----------------------------------------------------

function planFor(User $u, array $o = []): SafetyPlan
{
    return SafetyPlan::forceCreate($o + ['user_id' => $u->id, 'people' => 'friends']);
}

it('lets a student save one trusted person, stored encrypted', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->put('/safety-plan', ['trusted_name' => 'Mum', 'trusted_phone' => '0712 345 678'])->assertSessionHasNoErrors();

    $plan = SafetyPlan::where('user_id', $student->id)->sole();
    expect($plan->trusted_name)->toBe('Mum')->and($plan->trusted_phone)->toBe('0712 345 678');
    $raw = \Illuminate\Support\Facades\DB::table('safety_plans')->first();
    expect($raw->trusted_phone)->not->toContain('0712')->and($raw->trusted_name)->not->toContain('Mum');
});

it('checks the trusted person\'s number', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->put('/safety-plan', ['trusted_name' => 'Mum', 'trusted_phone' => 'call her'])->assertSessionHasErrors('trusted_phone');
    $this->actingAs($student)->put('/safety-plan', ['trusted_name' => 'Mum', 'trusted_phone' => ''])->assertSessionHasErrors('trusted_phone');
    expect(SafetyPlan::count())->toBe(0);
});

it('shows a one-tap text and call button on the plan and on Get help now', function () {
    $student = User::factory()->create();
    planFor($student, ['trusted_name' => 'Aunty Wambui', 'trusted_phone' => '0712 345 678']);

    $plan = $this->actingAs($student)->get('/safety-plan')->assertOk()->assertSee('Aunty Wambui')->assertSee('tel:0712345678', false);
    $plan->assertSee('sms:0712345678?&amp;body=', false)->assertSee('not%20doing%20okay', false);
    $this->actingAs($student)->get('/help')->assertSee('Aunty Wambui')->assertSee('sms:0712345678', false);
});

it('never shows one student\'s trusted person to anyone else', function () {
    $owner = User::factory()->create();
    planFor($owner, ['trusted_name' => 'Aunty Wambui', 'trusted_phone' => '0712 345 678']);

    foreach ([User::factory()->create(), User::factory()->create(['role' => Role::Counsellor]), User::factory()->create(['role' => Role::Admin]), User::factory()->create(['role' => Role::Moderator])] as $viewer) {
        $this->actingAs($viewer)->get('/help')->assertDontSee('Aunty Wambui')->assertDontSee('0712345678');
    }

    auth()->logout();
    $this->get('/help')->assertDontSee('Aunty Wambui')->assertDontSee('0712345678');
});

it('keeps the safety plan owner-only', function () {
    foreach ([Role::Counsellor, Role::Moderator, Role::Admin] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]))->get('/safety-plan')->assertForbidden();
    }
});

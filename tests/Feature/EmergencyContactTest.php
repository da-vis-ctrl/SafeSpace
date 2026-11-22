<?php

use App\Enums\Role;
use App\Enums\SafetyLevel;
use App\Models\AuditLog;
use App\Models\EmergencyContact;
use App\Models\Post;
use App\Models\Room;
use App\Models\SafetyEvent;
use App\Models\User;
use App\Services\AccountDeletion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function contactForm(array $overrides = []): array
{
    return $overrides + ['phone' => '0712 345 678', 'school' => 'School of Computing, Demo campus', 'consent' => '1'];
}

function alertFor(User $student, SafetyLevel $level = SafetyLevel::High, string $status = 'open'): SafetyEvent
{
    $room = Room::factory()->create(['is_active' => true]);
    $post = Post::factory()->for($room)->create(['user_id' => $student->id, 'status' => 'held', 'risk_level' => $level->value]);
    $event = new SafetyEvent(['level' => $level, 'score' => 5]);
    $event->user()->associate($student);
    $event->source()->associate($post);
    $event->save();
    $event->forceFill(['status' => $status])->save();

    return $event;
}

// ----- The student's setting ----------------------------------------------------

it('lets a student leave an optional emergency contact, stored encrypted', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->put('/settings/emergency-contact', contactForm())->assertRedirect('/settings/emergency-contact');

    $contact = $student->fresh()->emergencyContact;
    expect($contact->phone)->toBe('0712 345 678')->and($contact->school)->toBe('School of Computing, Demo campus')->and($contact->consented_at)->not->toBeNull();

    // Scrambled in the database, readable only through the model.
    $raw = DB::table('emergency_contacts')->first();
    expect($raw->phone)->not->toContain('0712')->and($raw->school)->not->toContain('Computing');
});

it('does not need an emergency contact to use SafeSpace, and asks only gently', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->get('/dashboard')->assertOk()->assertSee('Optional: if you want')->assertSee('You can skip this');
    $this->actingAs($student)->get('/rooms')->assertOk();

    EmergencyContact::forceCreate(['user_id' => $student->id, 'phone' => '0712 345 678', 'school' => 'x', 'consented_at' => now()]);
    $this->actingAs($student->fresh())->get('/dashboard')->assertDontSee('Optional: if you want');
});

it('checks the number, the school and the consent box', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->put('/settings/emergency-contact', contactForm(['phone' => 'call me']))->assertSessionHasErrors('phone');
    $this->actingAs($student)->put('/settings/emergency-contact', contactForm(['phone' => '123']))->assertSessionHasErrors('phone');
    $this->actingAs($student)->put('/settings/emergency-contact', contactForm(['school' => '']))->assertSessionHasErrors('school');
    $this->actingAs($student)->put('/settings/emergency-contact', contactForm(['consent' => '']))->assertSessionHasErrors('consent');

    expect(EmergencyContact::count())->toBe(0);
});

it('lets a student change or remove it, and keeps only one per student', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->put('/settings/emergency-contact', contactForm());
    $this->actingAs($student)->put('/settings/emergency-contact', contactForm(['phone' => '0798 765 432']));
    expect(EmergencyContact::count())->toBe(1)->and($student->fresh()->emergencyContact->phone)->toBe('0798 765 432');

    $this->actingAs($student)->delete('/settings/emergency-contact')->assertRedirect('/settings/emergency-contact');
    expect(EmergencyContact::count())->toBe(0);
});

it('keeps the setting to students and peer supporters', function () {
    foreach ([Role::Counsellor, Role::Moderator, Role::Admin] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]))->get('/settings/emergency-contact')->assertForbidden();
    }

    $this->actingAs(User::factory()->create(['role' => Role::PeerSupporter]))->put('/settings/emergency-contact', contactForm())->assertSessionHasNoErrors();
    auth()->logout();
    $this->get('/settings/emergency-contact')->assertRedirect('/login');
});

it('can be switched off in the settings file', function () {
    config(['safespace.emergency_contact.enabled' => false]);
    $student = User::factory()->create();

    $this->actingAs($student)->put('/settings/emergency-contact', contactForm())->assertNotFound();
    $this->actingAs($student)->get('/dashboard')->assertDontSee('Optional: if you want');
    expect(EmergencyContact::count())->toBe(0);
});

it('is deleted with the account and included in the student\'s own data export', function () {
    $student = User::factory()->create();
    $this->actingAs($student)->put('/settings/emergency-contact', contactForm());

    $export = app(\App\Services\PersonalDataExport::class)->build($student->fresh());
    expect($export['emergency_contact']['phone'])->toBe('0712 345 678');

    app(AccountDeletion::class)->delete($student);
    expect(EmergencyContact::count())->toBe(0);
});

// ----- What a counsellor can do ---------------------------------------------------

it('lets a counsellor view the contact for an open high-risk alert, and records it where the student can see', function () {
    $student = User::factory()->create(['alias' => 'QuietOtter42']);
    EmergencyContact::forceCreate(['user_id' => $student->id, 'phone' => '0712 345 678', 'school' => 'Demo campus', 'consented_at' => now()]);
    $alert = alertFor($student, SafetyLevel::Crisis);
    $counsellor = User::factory()->create(['role' => Role::Counsellor]);

    $this->actingAs($counsellor)->get('/counsellor')->assertSee('left an emergency contact');
    $this->actingAs($counsellor)->post("/counsellor/safety-events/{$alert->public_id}/emergency-contact")
        ->assertOk()->assertSee('0712 345 678')->assertSee('Demo campus')->assertSee('not verified')->assertSee('Suggested steps')->assertSee('tel:0712345678', false);

    expect(AuditLog::where('action', 'EMERGENCY_CONTACT_VIEWED')->where('actor_id', $counsellor->id)->where('target_type', 'User')->where('target_id', $student->id)->exists())->toBeTrue();

    $this->actingAs($student)->get('/settings/data-access')->assertSee('looked at the emergency contact you saved');
});

it('keeps the contact hidden for lower alerts, closed alerts, and students who left none', function () {
    $student = User::factory()->create();
    $counsellor = User::factory()->create(['role' => Role::Counsellor]);

    $none = alertFor($student);
    $this->actingAs($counsellor)->post("/counsellor/safety-events/{$none->public_id}/emergency-contact")->assertNotFound();

    EmergencyContact::forceCreate(['user_id' => $student->id, 'phone' => '0712 345 678', 'school' => 'Demo campus', 'consented_at' => now()]);
    $none->forceFill(['status' => 'closed'])->save();   // the student has a contact now, so close the earlier alert
    $low = alertFor($student, SafetyLevel::Moderate);
    $closed = alertFor($student, SafetyLevel::High, 'closed');

    $this->actingAs($counsellor)->post("/counsellor/safety-events/{$low->public_id}/emergency-contact")->assertForbidden();
    $this->actingAs($counsellor)->post("/counsellor/safety-events/{$closed->public_id}/emergency-contact")->assertForbidden();
    $this->actingAs($counsellor)->get('/counsellor')->assertDontSee('left an emergency contact: view it', false);   // button only for the open high alert, none here
    expect(AuditLog::where('action', 'EMERGENCY_CONTACT_VIEWED')->count())->toBe(0);
});

it('never shows the contact to moderators, admins, students or visitors', function () {
    $student = User::factory()->create();
    EmergencyContact::forceCreate(['user_id' => $student->id, 'phone' => '0712 345 678', 'school' => 'Demo campus', 'consented_at' => now()]);
    $alert = alertFor($student);

    foreach ([Role::Moderator, Role::Admin, Role::Student, Role::PeerSupporter] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]))->post("/counsellor/safety-events/{$alert->public_id}/emergency-contact")->assertForbidden();
    }
    $this->actingAs($student)->post("/counsellor/safety-events/{$alert->public_id}/emergency-contact")->assertForbidden();

    auth()->logout();
    $this->post("/counsellor/safety-events/{$alert->public_id}/emergency-contact")->assertRedirect('/login');
    expect(AuditLog::where('action', 'EMERGENCY_CONTACT_VIEWED')->count())->toBe(0);
});

it('never puts the number on pages other people can open', function () {
    $student = User::factory()->create(['alias' => 'QuietOtter42']);
    EmergencyContact::forceCreate(['user_id' => $student->id, 'phone' => '0712 345 678', 'school' => 'Secret Demo School', 'consented_at' => now()]);
    $alert = alertFor($student);
    $viewer = User::factory()->create();

    foreach (['/dashboard', '/rooms', '/events', '/help', '/help/directory', '/supporters'] as $url) {
        $this->actingAs($viewer)->get($url)->assertDontSee('0712 345 678')->assertDontSee('Secret Demo School');
    }
    $this->actingAs(User::factory()->create(['role' => Role::Counsellor]))->get('/counsellor')->assertDontSee('0712 345 678')->assertDontSee('Secret Demo School');
    $this->actingAs(User::factory()->create(['role' => Role::Moderator]))->get('/moderation')->assertDontSee('0712 345 678');
});

it('takes the demo contact from the private settings, with a harmless placeholder if none is set', function () {
    User::factory()->create(['alias' => 'DemoStudent']);

    config(['safespace.demo.contact_phone' => '0711 222 333', 'safespace.demo.contact_school' => 'Test School']);
    (new \Database\Seeders\EmergencyContactDemoSeeder())->run();

    $contact = EmergencyContact::sole();
    expect($contact->phone)->toBe('0711 222 333')->and($contact->school)->toBe('Test School')->and($contact->is_seed)->toBeTrue();
    expect(str_replace('0700 000 000', '', file_get_contents(base_path('config/safespace.php'))))->not->toMatch('/\b0?7\d{2}[\s-]?\d{3}[\s-]?\d{3}\b/');   // no real mobile number lives in code
});

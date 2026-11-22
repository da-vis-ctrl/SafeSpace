<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\WellnessResource;
use Database\Seeders\PublicDirectorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function seedPublicDirectory(): void
{
    (new PublicDirectorySeeder())->run();
}

it('adds real public helplines, hospitals and clinics, each with its source and the date it was checked', function () {
    seedPublicDirectory();

    $entries = WellnessResource::where('listing_basis', 'public')->get();
    expect($entries->count())->toBeGreaterThanOrEqual(10);

    foreach ($entries as $entry) {
        expect($entry->is_verified)->toBeTrue()
            ->and($entry->is_seed)->toBeFalse()                       // real data: not wiped with the demo data
            ->and($entry->source_url)->toStartWith('https://')
            ->and($entry->last_checked_on)->not->toBeNull()
            ->and($entry->service_type)->toBeIn(array_keys(config('safespace.service_types')));
    }
});

it('only uses phone numbers a student can actually tap to dial', function () {
    seedPublicDirectory();

    foreach (WellnessResource::where('listing_basis', 'public')->whereNotNull('phone')->get() as $entry) {
        expect($entry->phone)->toMatch('/^[0-9+\s\/()-]+$/')                    // the same rule the admin form enforces
            ->and($entry->telHref())->not->toBeNull()
            ->and(preg_match('/[\/]/', $entry->phone))->toBe(0);                // "999 / 112" would dial 999112
    }

    expect(WellnessResource::where('title', 'Kenya Red Cross counselling line')->sole()->telHref())->toBe('tel:1199');
});

it('can be run again without making duplicates, and keeps an entry switched off', function () {
    seedPublicDirectory();
    $count = WellnessResource::count();
    WellnessResource::where('title', 'Befrienders Kenya')->update(['is_active' => false]);

    seedPublicDirectory();

    expect(WellnessResource::count())->toBe($count)
        ->and(WellnessResource::where('title', 'Befrienders Kenya')->sole()->is_active)->toBeFalse();
});

it('shows the emergency and support lines on the Get help now page, marked as publicly listed', function () {
    seedPublicDirectory();

    $this->get('/help')->assertOk()
        ->assertSee('Befrienders Kenya')
        ->assertSee('tel:1199', false)
        ->assertSee('tel:999', false)
        ->assertSee('tel:+254722178177', false)
        ->assertSee('https://wa.me/254722178177', false)
        ->assertSee('Publicly listed')
        ->assertSee('See the source')
        ->assertDontSee('NACADA');                                              // directory only, not the crisis panel
});

it('lists hospitals, clinics and free public therapy in the directory, with maps links and no embedded map', function () {
    seedPublicDirectory();

    $this->get('/help/directory')->assertOk()
        ->assertSee('Mathari National Teaching and Referral Hospital')
        ->assertSee('tel:+254202337694', false)
        ->assertSee('google.com/maps/search/?api=1&amp;query=-1.259229,36.845459', false)
        ->assertSee('Mama Lucy Kibaki Hospital')
        ->assertSee('check before you go')
        ->assertSee('NACADA alcohol and drug helpline')
        ->assertDontSee('<iframe', false);

    $this->get('/help/directory?type=hospital')->assertSee('Thika Level 5 Hospital')->assertDontSee('NACADA');
    $this->get('/help/directory?type=therapy')->assertSee('Mutuini Hospital')->assertDontSee('Thika Level 5 Hospital');
});

it('never invents details: no phone for places where none was confirmed', function () {
    seedPublicDirectory();

    expect(WellnessResource::where('title', 'Kenyatta National Hospital')->sole()->phone)->toBeNull()
        ->and(WellnessResource::where('title', 'Thika Level 5 Hospital')->sole()->phone)->toBeNull();
});

it('still hides entries that are switched off or not confirmed', function () {
    seedPublicDirectory();
    WellnessResource::where('title', 'NACADA alcohol and drug helpline')->update(['is_active' => false]);
    WellnessResource::where('title', 'Thika Level 5 Hospital')->update(['is_verified' => false]);

    $this->get('/help/directory')->assertDontSee('NACADA alcohol and drug helpline')->assertDontSee('Thika Level 5 Hospital');
});

it('lets an admin add a public listing only with its source page and date', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $form = ['category' => 'counselling', 'service_type' => 'helpline', 'title' => 'Example line', 'phone' => '0800 000 000', 'is_active' => '1', 'confirmed' => '1', 'listing_basis' => 'public'];

    $this->actingAs($admin)->post('/admin/resources', $form)->assertSessionHasErrors(['source_url', 'last_checked_on']);
    $this->actingAs($admin)->post('/admin/resources', $form + ['source_url' => 'http://insecure.example', 'last_checked_on' => now()->format('Y-m-d')])->assertSessionHasErrors('source_url');
    $this->actingAs($admin)->post('/admin/resources', $form + ['source_url' => 'https://example.org/line', 'last_checked_on' => now()->addDay()->format('Y-m-d')])->assertSessionHasErrors('last_checked_on');
    expect(WellnessResource::count())->toBe(0);

    $this->actingAs($admin)->post('/admin/resources', $form + ['source_url' => 'https://example.org/line', 'last_checked_on' => now()->format('Y-m-d')])->assertRedirect('/admin/resources');

    $resource = WellnessResource::sole();
    expect($resource->isPublicListing())->toBeTrue()
        ->and(AuditLog::where('action', 'RESOURCE_VERIFIED')->where('reason', 'Checked against a public source')->exists())->toBeTrue();
});

it('keeps office-confirmed entries working as before, without a source', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);

    $this->actingAs($admin)->post('/admin/resources', ['category' => 'counselling', 'service_type' => 'counselling', 'title' => 'Campus counselling', 'is_active' => '1', 'confirmed' => '1', 'listing_basis' => 'office'])
        ->assertSessionHasNoErrors();

    expect(WellnessResource::sole()->isPublicListing())->toBeFalse();
    $this->get('/help/directory')->assertSee('Campus counselling')->assertDontSee('Publicly listed');
});

it('lets only admins see and change the source details', function () {
    seedPublicDirectory();
    $entry = WellnessResource::where('title', 'Befrienders Kenya')->sole();

    $this->actingAs(User::factory()->create(['role' => Role::Counsellor]))->get("/admin/resources/{$entry->id}/edit")->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => Role::Admin]))->get("/admin/resources/{$entry->id}/edit")->assertOk()->assertSee('befrienders.org');
});

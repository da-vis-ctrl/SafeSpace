<?php

use App\Enums\Role;
use App\Models\CopingItem;
use App\Models\MoodEntry;
use App\Models\SafetyPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('opens the calm tools to everyone, even without an account', function () {
    $this->get('/calm')->assertOk()->assertSee('Box breathing')->assertSee('5-4-3-2-1 grounding');
});

it('shows a student their own year in colour, and nobody else\'s', function () {
    $student = User::factory()->create();
    $other = User::factory()->create();
    MoodEntry::factory()->for($student)->create(['mood' => 5, 'entry_date' => now()->toDateString()]);
    MoodEntry::factory()->for($other)->create(['mood' => 1, 'entry_date' => now()->toDateString()]);

    $html = $this->actingAs($student)->get('/mood/year')->assertOk()->getContent();

    // Each mood appears once in the page's colour styles; a day square adds one more.
    expect(substr_count($html, 'data-m="5"'))->toBe(2)
        ->and(substr_count($html, 'data-m="1"'))->toBe(1);

    $this->actingAs(User::factory()->create(['role' => Role::Admin]))->get('/mood/year')->assertForbidden();
});

it('keeps a private, encrypted coping toolbox', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->post('/coping', ['text' => 'Walk to the lake'])->assertRedirect('/coping');
    expect(DB::table('coping_items')->value('text'))->not->toContain('lake');

    $this->actingAs($student)->get('/coping')->assertSee('Walk to the lake');
    $this->actingAs(User::factory()->create())->get('/coping')->assertDontSee('Walk to the lake');

    $item = CopingItem::sole();
    $this->actingAs(User::factory()->create())->delete("/coping/{$item->public_id}")->assertNotFound();
    $this->actingAs($student)->delete("/coping/{$item->public_id}");
    expect(CopingItem::count())->toBe(0);
});

it('hides suggestions the student has already added', function () {
    $first = config('safespace.coping_suggestions')[0];
    $student = User::factory()->create();

    $this->actingAs($student)->post('/coping', ['text' => $first]);

    $this->actingAs($student)->get('/coping')
        ->assertSeeText($first)                                       // in the toolbox
        ->assertDontSee('name="text" value="' . e($first) . '"', false); // no longer offered as a suggestion
});

it('saves a private, encrypted safety plan the student can edit', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->get('/safety-plan')->assertOk()->assertSee('My warning signs');
    $this->actingAs($student)->put('/safety-plan', ['warning_signs' => 'I stop replying to friends', 'reasons' => 'My little sister'])
        ->assertRedirect('/safety-plan');

    $raw = DB::table('safety_plans')->first();
    expect($raw->warning_signs)->not->toContain('friends')->and($raw->reasons)->not->toContain('sister');

    $this->actingAs($student)->get('/safety-plan')->assertSee('I stop replying to friends')->assertSee('Edit my plan');
    $this->actingAs(User::factory()->create())->get('/safety-plan')->assertDontSee('I stop replying to friends');
});

it('keeps the safety plan and toolbox away from staff', function (Role $role) {
    $staff = User::factory()->create(['role' => $role]);

    $this->actingAs($staff)->get('/safety-plan')->assertForbidden();
    $this->actingAs($staff)->get('/coping')->assertForbidden();
})->with([Role::Counsellor, Role::Moderator, Role::Admin]);

it('offers a gentle prompt when writing in the journal', function () {
    $this->actingAs(User::factory()->create())->get('/journal/new')->assertSee('Not sure what to write?');
});

it('includes the toolbox and safety plan in the data download, and deletes them with the account', function () {
    $student = User::factory()->create();
    $this->actingAs($student)->post('/coping', ['text' => 'Music']);
    $this->actingAs($student)->put('/safety-plan', ['coping_steps' => 'Breathe']);

    $export = app(\App\Services\PersonalDataExport::class)->build($student);
    expect($export['coping_toolbox'][0]['idea'])->toBe('Music')
        ->and($export['safety_plan']['coping_steps'])->toBe('Breathe');

    app(\App\Services\AccountDeletion::class)->delete($student);
    expect(CopingItem::count())->toBe(0)->and(SafetyPlan::count())->toBe(0);
});

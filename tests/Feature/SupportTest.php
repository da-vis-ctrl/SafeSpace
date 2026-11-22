<?php

use App\Enums\Role;
use App\Models\SupportRequest;
use App\Models\User;
use App\Models\WellnessResource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('encrypts counselling messages and hides them from arrays', function () {
    $request = SupportRequest::factory()->create(['message' => 'I need to talk to someone.']);

    expect(DB::table('support_requests')->where('id', $request->id)->value('message'))->not->toContain('I need to talk')
        ->and($request->fresh()->message)->toBe('I need to talk to someone.')
        ->and($request->toArray())->not->toHaveKey('message');
});

it('ignores attempts to set the counsellor, status, priority or identity disclosure from a form', function () {
    $request = new SupportRequest([
        'topic' => 'academic', 'message' => 'Hi', 'preferred_mode' => 'online',
        'counsellor_id' => 5, 'status' => 'closed', 'priority' => 'high', 'identity_disclosed' => true,
    ]);

    expect($request->counsellor_id)->toBeNull()
        ->and($request->status)->toBeNull()
        ->and($request->priority)->toBeNull()
        ->and($request->identity_disclosed)->toBeNull();
});

it('keeps identity hidden unless the student chooses to share it', function () {
    expect(SupportRequest::factory()->create()->fresh()->identity_disclosed)->toBeFalse();
});

it('keeps the request when the assigned counsellor account is deleted', function () {
    $counsellor = User::factory()->role(Role::Counsellor)->create();
    $request = SupportRequest::factory()->create(['counsellor_id' => $counsellor->id]);

    $counsellor->delete();

    expect($request->fresh())->not->toBeNull()
        ->and($request->fresh()->counsellor_id)->toBeNull();
});

it('shows only active crisis-panel contacts in the crisis panel', function () {
    WellnessResource::factory()->create(['title' => 'Crisis line', 'show_in_crisis_panel' => true]);
    WellnessResource::factory()->create(['title' => 'Switched off', 'show_in_crisis_panel' => true, 'is_active' => false]);
    WellnessResource::factory()->create(['title' => 'Sleep tips']);

    expect(WellnessResource::crisisPanel()->pluck('title')->all())->toBe(['Crisis line']);
});

it('seeds unverified resources and two scripted counselling requests', function () {
    $this->seed();

    // The scripted demo entries stay unverified until counselling confirms them. (The real public
    // helplines from PublicDirectorySeeder are separate: is_seed = false, each with its own source.)
    expect(WellnessResource::where('is_seed', true)->count())->toBe(6)
        ->and(WellnessResource::where('is_seed', true)->where('is_verified', true)->count())->toBe(0)
        ->and(SupportRequest::count())->toBe(2);
});
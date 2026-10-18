<?php

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('knows when a student has accepted the current terms', function () {
    $user = User::factory()->create();
    $user->consents()->create(['document' => 'terms', 'version' => config('safespace.consent_versions.terms'), 'accepted_at' => now()]);

    expect($user->hasAcceptedCurrent('terms'))->toBeTrue();
});

it('asks again when the terms are updated to a new version', function () {
    $user = User::factory()->create();
    $user->consents()->create(['document' => 'terms', 'version' => '2025-01', 'accepted_at' => now()]);

    expect($user->hasAcceptedCurrent('terms'))->toBeFalse();
});

it('blocks accepting the same version twice', function () {
    $user = User::factory()->create();
    $data = ['document' => 'terms', 'version' => '2026-10', 'accepted_at' => now()];
    $user->consents()->create($data);

    expect(fn () => $user->consents()->create($data))->toThrow(QueryException::class);
});